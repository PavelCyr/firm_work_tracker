<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Client;

use App\Model\ClientFacade;
use App\Model\ClientSettingFacade;
use App\Model\UserFacade;
use Nette;
use App\Presentation\Accessory\RequireAdminRole;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Form;

/**
 * Presenter for managing clients.
 */
final class ClientPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;
    use RequireAdminRole;

    #[Persistent]
    public $query = '';

    public $limit = 6;

    public function __construct(
        private ClientFacade $clientFacade,
        private ClientSettingFacade $clientSettingFacade,
        private UserFacade $userFacade,
    ) {
    }

    public function renderDefault(int $page = 1): void
    {
        $this->template->query = $this->query;
        $this->template->active = "clients";

        $this->template->page = $page;
        $this->template->limit = $this->limit;

        $offset = ($page - 1) * $this->limit;

        $totalClients = $this->query ? count($this->clientFacade->searchClients($this->query)) : $this->clientFacade->countClients();

        $this->template->hasMore = ($offset + $this->limit) < $totalClients;

        if (!isset($this->template->clients)) {
            if ($this->query !== '') {
                $this->template->clients = $this->clientFacade->searchClients($this->query, $this->limit, $offset);
            } else {
                $this->template->clients = $this->clientFacade->getAll($this->limit, $offset);
            }
        }

        $this->template->searchQuery = $this->query;

        if ($this->isAjax()) {
            $this->redrawControl('clientList');
            $this->redrawControl('clientPagination');
        }
    }

    public function renderEdit(?int $id = null): void
    {
        $this->template->active = "clients";
        $this->template->isEdit = false;

        if ($id !== null) {
            $client = $this->clientFacade->get($id);
            if (!$client) {
                $this->error('Client not found');
            }
            $this->template->clientData = $client;
            $this->template->isEdit = true;
        }
    }

    public function renderSettings(int $id): void
    {
        $this->template->active = "clients";

        $client = $this->clientFacade->get($id);
        if (!$client) {
            $this->error('Client not found');
        }
        $this->template->clientData = $client;

        $settings = $this->clientSettingFacade->getByClientId($id);
        $this->template->settings = $settings;
    }

    public function createComponentClientSettingForm(): Form
    {
        $form = new Form;
        $clientId = (int) $this->getParameter('id');

        // --- ICO Configuration ---
        $form->addCheckbox('has_ico', 'Enable ICO');
        $form->addText('ico', 'ICO (Company ID)')
            ->setNullable()
            ->setHtmlAttribute('placeholder', 'e.g. 12345678')
            // Only validate if enabled
            ->addConditionOn($form['has_ico'], $form::EQUAL, true)
            ->setRequired('ICO is required when enabled.');

        // --- DIC Configuration ---
        $form->addCheckbox('has_dic', 'Enable DIC');
        $form->addText('dic', 'DIC (Tax ID)')
            ->setNullable()
            ->setHtmlAttribute('placeholder', 'e.g. CZ1234567890')
            // Only validate if enabled
            ->addConditionOn($form['has_dic'], $form::EQUAL, true)
            ->setRequired('DIC is required when enabled.');

        // --- Emergency ---
        $form->addCheckbox('include_in_emergencies', 'Include in Emergencies');

        $form->addSubmit('save', 'Save Configuration');

        if ($clientId) {
            $settings = $this->clientSettingFacade->getByClientId($clientId);
            if ($settings) {
                $form->setDefaults($settings->toArray());
            }
        }

        $form->onSuccess[] = function (Form $form, array $data) use ($clientId): void {
            try {
                $this->clientSettingFacade->create($clientId, $data);
                $this->flashMessage('Client settings updated successfully.', 'success');
            } catch (\Exception $e) {
                $this->flashMessage('Error saving settings: ' . $e->getMessage(), 'error');
            }
            $this->redirect('this');
        };

        return $form;
    }

    public function createComponentClientForm(): Form
    {
        $form = new Form;
        $id = (int) $this->getParameter('id');

        $form->addText('name', 'Client Name:')
            ->setRequired('Please enter the client name.');

        $form->addEmail('contact_email', 'Contact Email:')
            ->setNullable()
            ->addRule($form::EMAIL, 'Please enter a valid email address.');

        $form->addText('phone_number', 'Phone Number:')
            ->setNullable();

        $form->addText('ico', 'ICO:')
            ->setNullable();

        $form->addText('dic', 'DIC:')
            ->setNullable();

        $form->addTextArea('address', 'Address:')
            ->setNullable();

        $form->addSubmit('send', $id ? 'Update Client' : 'Create Client');

        if ($id) {
            $clientData = $this->clientFacade->get($id);
            if ($clientData) {
                $form->setDefaults($clientData);
            }
        }

        $form->onSuccess[] = function (Form $form, array $data) use ($id): void {
            if ($id !== 0) {
                try {
                    $this->clientFacade->update($id, $data);
                    $this->flashMessage('Client updated successfully.', 'success');
                } catch (\Exception $e) {
                    $this->flashMessage('Error updating client: ' . $e->getMessage(), 'error');
                    $this->redirect('this');
                }
            } else {
                try {
                    $data['user_id'] = $this->getUser()->getId();
                    $this->clientFacade->add($data);
                    $this->flashMessage('Client created successfully.', 'success');
                } catch (\Exception $e) {
                    $this->flashMessage('Error creating client: ' . $e->getMessage(), 'error');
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
            $this->redrawControl('clientList');
            $this->redrawControl('clientPagination');
        } else {
            $this->redirect('this', ['page' => 1, 'query' => $query]);
        }
    }

    public function handleDelete(int $id): void
    {
        $this->clientFacade->delete($id);
        if ($this->isAjax()) {
            $this->redrawControl('clientList');
            $this->redrawControl('clientPagination');
        } else {
            $this->redirect('this');
        }
    }
}