<?php

declare(strict_types=1);

namespace App\Presentation\Front\Work;

use App\Model\WorkFacade;
use App\Model\ClientFacade;
use Nette;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Form;

final class WorkPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;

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
        $userId = $this->getUser()->getId();

        $this->template->active = "work";
        $this->template->query = $this->query;
        $this->template->page = $page;
        $this->template->limit = $this->limit;

        $offset = ($page - 1) * $this->limit;

        // Fetch counts scoped to the logged-in user
        $totalLogs = $this->workFacade->countWorkByUser($userId, $this->query);
        $this->template->hasMore = ($offset + $this->limit) < $totalLogs;

        if (!isset($this->template->workLogs)) {
            if ($this->query !== '') {
                $this->template->workLogs = $this->workFacade->searchWorkByUser($userId, $this->query, $this->limit, $offset);
            } else {
                $this->template->workLogs = $this->workFacade->getAllByUser($userId, $this->limit, $offset);
            }
        }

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

            // SECURITY CHECK: Ensure log belongs to user
            if (!$work || $work->user_id !== $this->getUser()->getId()) {
                $this->error('Access denied');
            }

            $this->template->workData = $work;
            $this->template->isEdit = true;
        }
    }

    public function createComponentWorkForm(): Form
    {
        $form = new Form;
        $id = (int) $this->getParameter('id');
        $userId = $this->getUser()->getId();

        // 1. Fetch ONLY this user's clients for the dropdown
        // (Assuming you added getAllByUser to ClientFacade in previous step)
        $clients = $this->clientFacade->getAllByUser($userId)->fetchPairs('id', 'name');

        $form->addSelect('client_id', 'Client:', $clients)
            ->setPrompt('Select a client...')
            ->setRequired('Please select a client.');

        // 2. DateTime fields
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

        // 3. Set Defaults
        if ($id) {
            $workData = $this->workFacade->get($id);
            // Security check before pre-filling form
            if ($workData && $workData->user_id === $userId) {
                $defaults = $workData->toArray();
                // Format for HTML5 inputs
                $defaults['start_time'] = $workData->start_time->format('Y-m-d\TH:i');
                $defaults['end_time'] = $workData->end_time->format('Y-m-d\TH:i');

                $form->setDefaults($defaults);
            }
        } else {
            // Default start time: Now
            $form->setDefaults([
                'start_time' => (new \DateTime())->format('Y-m-d\TH:i'),
            ]);
        }

        $form->onSuccess[] = function (Form $form, array $data) use ($id, $userId): void {
            // Force the current user ID
            $data['user_id'] = $userId;

            if ($id !== 0 && $id !== null) {
                // Check ownership before update
                $existing = $this->workFacade->get($id);
                if (!$existing || $existing->user_id !== $userId) {
                    $this->error('Forbidden');
                }

                try {
                    $this->workFacade->update($id, $data);
                    $this->flashMessage('Work log updated.', 'success');
                } catch (\Exception $e) {
                    $this->flashMessage('Error: ' . $e->getMessage(), 'error');
                }
            } else {
                try {
                    $this->workFacade->add($data);
                    $this->flashMessage('Work logged successfully.', 'success');
                } catch (\Exception $e) {
                    $this->flashMessage('Error: ' . $e->getMessage(), 'error');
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
        $work = $this->workFacade->get($id);

        // SECURITY CHECK
        if ($work && $work->user_id === $this->getUser()->getId()) {
            $this->workFacade->delete($id);
            $this->flashMessage('Log deleted.', 'success');
        } else {
            $this->flashMessage('Access denied.', 'error');
        }

        if ($this->isAjax()) {
            $this->redrawControl('workList');
            $this->redrawControl('workPagination');
        } else {
            $this->redirect('this');
        }
    }
}