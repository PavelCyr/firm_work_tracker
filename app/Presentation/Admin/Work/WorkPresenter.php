<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Work;

use App\Model\WorkFacade;
use App\Model\ClientFacade;
use Nette;
use App\Presentation\Accessory\RequireAdminRole; // Or just RequireLoggedUser if non-admins track time
use App\Presentation\Accessory\RequireLoggedUser;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Form;

/**
 * Presenter for tracking work logs.
 */
final class WorkPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;
    use RequireAdminRole;

    #[Persistent]
    public $query = '';

    public $limit = 6;

    public function __construct(
        private WorkFacade $workFacade,
        private ClientFacade $clientFacade,
    ) {
    }

    public function renderDefault(int $page = 1): void
    {
        $this->template->active = "work"; // Active menu item
        $this->template->query = $this->query;
        $this->template->page = $page;
        $this->template->limit = $this->limit;

        $offset = ($page - 1) * $this->limit;

        // Ensure your WorkFacade has searchWork($query) and countWork($query)
        $totalLogs = $this->query ? count($this->workFacade->searchWork($this->query)) : $this->workFacade->countWork();

        $this->template->hasMore = ($offset + $this->limit) < $totalLogs;

        if (!isset($this->template->workLogs)) {
            if ($this->query !== '') {
                $this->template->workLogs = $this->workFacade->searchWork($this->query, $this->limit, $offset);
            } else {
                $this->template->workLogs = $this->workFacade->getAll($this->limit, $offset);
            }
        }

        $this->template->searchQuery = $this->query;

        if ($this->isAjax()) {
            $this->redrawControl('workList');
            $this->redrawControl('workPagination');
        }
    }

    public function renderEdit(?int $id = null): void
    {
        $this->template->active = "work";
        $this->template->isEdit = false;

        if ($id !== null) {
            $work = $this->workFacade->get($id);
            if (!$work) {
                $this->error('Work log not found');
            }
            $this->template->workData = $work;
            $this->template->isEdit = true;
        }
    }

    public function createComponentWorkForm(): Form
    {
        $form = new Form;
        $id = (int) $this->getParameter('id');

        // Fetch clients for dropdown: [id => name]
        $clients = $this->clientFacade->getPairs('id', 'name');

        $form->addSelect('client_id', 'Client:', $clients)
            ->setPrompt('Select a client...')
            ->setRequired('Please select a client.');

        // DateTime fields
        $form->addText('start_time', 'Start Time:')
            ->setHtmlType('datetime-local')
            ->setRequired('Start time is required.');

        $form->addText('end_time', 'End Time:')
            ->setHtmlType('datetime-local')
            ->setRequired('End time is required.')
            ->addRule(function (Nette\Forms\Control $control) use ($form) {
                $start = $form['start_time']->getValue();
                return $start < $control->getValue();
            }, 'End time must be after start time.');

        $form->addTextArea('description', 'Description:')
            ->setRequired('Please describe the work done.');

        $form->addSubmit('send', $id ? 'Update Log' : 'Log Work');

        if ($id) {
            $workData = $this->workFacade->get($id);
            if ($workData) {
                // We need to format DateTime objects for HTML5 datetime-local inputs
                $defaults = $workData->toArray();
                $defaults['start_time'] = $workData->start_time->format('Y-m-d\TH:i');
                $defaults['end_time'] = $workData->end_time->format('Y-m-d\TH:i');

                $form->setDefaults($defaults);
            }
        } else {
            // Set default start time to now
            $form->setDefaults([
                'start_time' => (new \DateTime())->format('Y-m-d\TH:i'),
            ]);
        }

        $form->onSuccess[] = function (Form $form, array $data) use ($id): void {
            // Assign logged-in user ID
            if ($id === null) {
                $data['user_id'] = $this->getUser()->getId();
            }

            if ($id !== 0) {
                try {
                    $this->workFacade->update($id, $data);
                    $this->flashMessage('Work log updated successfully.', 'success');
                } catch (\Exception $e) {
                    $this->flashMessage('Error updating log: ' . $e->getMessage(), 'error');
                    $this->redirect('this');
                }
            } else {
                try {
                    $this->workFacade->add($data);
                    $this->flashMessage('Work logged successfully.', 'success');
                } catch (\Exception $e) {
                    $this->flashMessage('Error logging work: ' . $e->getMessage(), 'error');
                    $this->redirect('this');
                }
            }
            $this->redirect('default');
        };
        return $form;
    }

    public function handleSearch(string $query = ''): void
    {
        $this->query = $query;
        if ($this->isAjax()) {
            $this->redrawControl('workList');
            $this->redrawControl('workPagination');
        } else {
            $this->redirect('this', ['page' => 1, 'query' => $query]);
        }
    }

    public function handleDelete(int $id): void
    {
        $this->workFacade->delete($id);
        if ($this->isAjax()) {
            $this->redrawControl('workList');
            $this->redrawControl('workPagination');
        } else {
            $this->redirect('this');
        }
    }
}