<?php

declare(strict_types=1);

namespace App\Presentation\Front\Client;

use App\Model\ClientFacade;
use Nette;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Form;

final class ClientPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;

    #[Persistent]
    public $query = '';

    public $limit = 6;

    public function __construct(
        private ClientFacade $clientFacade,
    ) {
    }

    public function renderDefault(int $page = 1): void
    {
        $userId = $this->getUser()->getId();

        $this->template->active = "clients";
        $this->template->query = $this->query;
        $this->template->page = $page;
        $this->template->limit = $this->limit;

        $offset = ($page - 1) * $this->limit;

        // Fetch counts scoped to the logged-in user
        $totalClients = $this->clientFacade->countClientsByUser($userId, $this->query);
        $this->template->hasMore = ($offset + $this->limit) < $totalClients;

        if (!isset($this->template->clients)) {
            if ($this->query !== '') {
                $this->template->clients = $this->clientFacade->searchClientsByUser($userId, $this->query, $this->limit, $offset);
            } else {
                $this->template->clients = $this->clientFacade->getAllByUser($userId, $this->limit, $offset);
            }
        }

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

            // SECURITY CHECK: Ensure the client belongs to the logged-in user
            if (!$client || $client->user_id !== $this->getUser()->getId()) {
                $this->error('Client not found or access denied');
            }

            $this->template->clientData = $client;
            $this->template->isEdit = true;
        }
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
            // Security check before setting defaults
            if ($clientData && $clientData->user_id === $this->getUser()->getId()) {
                $form->setDefaults($clientData);
            }
        }

        $form->onSuccess[] = function (Form $form, array $data) use ($id): void {
            $userId = $this->getUser()->getId();

            if ($id !== 0 && $id !== null) {
                // Update Logic
                $existingClient = $this->clientFacade->get($id);
                if (!$existingClient || $existingClient->user_id !== $userId) {
                    $this->error('Forbidden');
                }

                try {
                    $this->clientFacade->update($id, $data);
                    $this->flashMessage('Client updated successfully.', 'success');
                } catch (\Exception $e) {
                    $this->flashMessage('Error: ' . $e->getMessage(), 'error');
                }
            } else {
                // Create Logic - Force current user ID
                try {
                    $data['user_id'] = $userId;
                    $this->clientFacade->add($data);
                    $this->flashMessage('Client created successfully.', 'success');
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
            $this->redrawControl('clientList');
            $this->redrawControl('clientPagination');
        } else {
            $this->redirect('this', ['page' => 1, 'query' => $query]);
        }
    }

    public function handleDelete(int $id): void
    {
        $client = $this->clientFacade->get($id);

        // SECURITY CHECK
        if ($client && $client->user_id === $this->getUser()->getId()) {
            $this->clientFacade->delete($id);
            $this->flashMessage('Client deleted.', 'success');
        } else {
            $this->flashMessage('Access denied.', 'error');
        }

        if ($this->isAjax()) {
            $this->redrawControl('clientList');
            $this->redrawControl('clientPagination');
        } else {
            $this->redirect('this');
        }
    }
}