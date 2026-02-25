<?php

declare(strict_types=1);

namespace App\Presentation\Admin\User; // Adjust namespace if needed (e.g., just Admin)

use App\Model\UserFacade;
use App\Model\UserSettingFacade;
use Nette;
use App\Presentation\Accessory\RequireAdminRole;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Form;

/**
 * Presenter for managing users (CRUD).
 */
final class UserPresenter extends Nette\Application\UI\Presenter
{
    // Traits for security
    use RequireLoggedUser;
    use RequireAdminRole;

    #[Persistent]
    public $query = '';

    public $limit = 6;

    public function __construct(
        private UserFacade $userFacade,
        private UserSettingFacade $userSettingFacade,
    ) {
    }

    /**
     * Was 'renderUsers'. Now 'renderDefault' so it loads at /admin/user
     */
    public function renderDefault(int $page = 1): void
    {
        // Ensure query is passed to template so pagination links persist it
        $this->template->query = $this->query;
        $this->template->active = "users"; // For menu highlighting

        $this->template->page = $page;
        $this->template->limit = $this->limit;

        // Calculate Offset
        $offset = ($page - 1) * $this->limit;

        // Count for "Next" button logic
        // Note: You need a getCount() method in Facade that accepts query!
        // If not, using countUsers() is okay but inaccurate for search results.
        $totalUsers = $this->query ? count($this->userFacade->searchUsers($this->query)) : $this->userFacade->countUsers();

        $this->template->hasMore = ($offset + $this->limit) < $totalUsers;

        // Fetch Data
        if (!isset($this->template->users)) {
            if ($this->query !== '') {
                $this->template->users = $this->userFacade->searchUsers($this->query, $this->limit, $offset);
            } else {
                $this->template->users = $this->userFacade->getAll($this->limit, $offset);
            }
        }

        $this->template->searchQuery = $this->query;

        if ($this->isAjax()) {
            $this->redrawControl('userList');
            // Assuming pagination is inside userList snippet, or redraw separate snippet
            $this->redrawControl('userPagination');
        }
    }

    public function renderEdit(?int $id = null): void
    {
        $this->template->active = "users";
        $this->template->isEdit = false;

        if ($id !== null) {
            $user = $this->userFacade->get($id);
            if (!$user) {
                $this->error('User not found');
            }
            $this->template->userData = $user;
            $this->template->isEdit = true;
            $this->template->checkedRole = $user->role;
        } else {
            $this->template->checkedRole = 'user';
        }
    }

    public function createComponentUserForm(): Form
    {
        $form = new Form;
        $id = (int) $this->getParameter('id');

        $form->addText('username', 'Username:')
            ->setRequired('Please enter a username.');

        $form->addEmail('email', 'Email:')
            ->setRequired('Please enter an email address.')
            ->addRule($form::EMAIL, 'Please enter a valid email address.');

        $form->addRadioList('role', 'Role:', [
            'user' => 'User',
            'admin' => 'Admin',
        ])->setDefaultValue('user');

        $password = $form->addPassword('password', 'Password:')
            ->addRule($form::MIN_LENGTH, 'Password must be at least %d characters long.', 6);

        $confirmPassword = $form->addPassword('confirmPassword', 'Confirm Password:')
            ->addRule($form::EQUAL, 'Passwords do not match.', $password);

        if ($id) {
            $userData = $this->userFacade->get($id);
            if ($userData) {
                $form->setDefaults($userData->toArray());
            }
        } else {
            $password->setRequired('Please enter a password.');
            $confirmPassword->setRequired('Please confirm your password.');
        }

        $form->addSubmit('send', $id ? 'Update User' : 'Create User');

        $form->onSuccess[] = function (Form $form, array $data) use ($id): void {
            if ($id !== null) {
                try {
                    $this->userFacade->update($id, $data);
                    $this->flashMessage('User updated successfully.', 'success');
                } catch (\Exception $e) {
                    $this->flashMessage('Error updating user: ' . $e->getMessage(), 'error');
                    $this->redirect('this');
                }
            } else {
                try {
                    $this->userFacade->add($data);
                    $this->flashMessage('User created successfully.', 'success');
                } catch (\Exception $e) {
                    $this->flashMessage('Error creating user: ' . $e->getMessage(), 'error');
                    $this->redirect('this');
                }
            }
            // Redirect to 'default' (the list)
            $this->redirect('default');
        };
        return $form;
    }

    public function handleSearch(string $query = ''): void
    {
        $this->query = $query;
        // Reset to page 1 on new search
        if ($this->isAjax()) {
            $this->redrawControl('userList');
            $this->redrawControl('userPagination');
        } else {
            $this->redirect('this', ['page' => 1, 'query' => $query]);
        }
    }

    public function handleDelete(int $id): void
    {
        $this->userFacade->delete($id);
        if ($this->isAjax()) {
            $this->redrawControl('userList');
            $this->redrawControl('userPagination');
        } else {
            $this->redirect('this');
        }
    }

    public function renderSettings(int $id): void
    {
        $this->template->active = "users";

        $user = $this->userFacade->get($id);
        if (!$user) {
            $this->error('User not found');
        }
        $this->template->userData = $user;

        // Fetch current settings to pass default toggle states to template (optional for JS)
        $settings = $this->userSettingFacade->getByUserId($id);
        $this->template->settings = $settings;
    }

    public function createComponentUserSettingForm(): Form
    {
        $form = new Form;
        $userId = (int) $this->getParameter('id');

        // Group 1: Company Details
        $form->addCheckbox('has_ico', 'Enable ICO');
        $form->addText('ico', 'ICO Value')
            ->setNullable()
            ->addConditionOn($form['has_ico'], $form::EQUAL, true)
            ->setRequired('ICO is required when enabled.');

        $form->addCheckbox('has_dic', 'Enable DIC');
        $form->addText('dic', 'DIC Value')
            ->setNullable()
            ->addConditionOn($form['has_dic'], $form::EQUAL, true)
            ->setRequired('DIC is required when enabled.');

        // Group 2: Payment Settings
        $form->addCheckbox('has_fixed_payment', 'Fixed Payment Mode');
        $form->addInteger('fixed_payment', 'Payment Amount')
            ->setDefaultValue(50000)
            ->addConditionOn($form['has_fixed_payment'], $form::EQUAL, true)
            ->setRequired('Please specify the payment amount.');

        // Group 3: Emergency Settings
        $form->addCheckbox('auto_emergency', 'Auto Emergency');
        $form->addInteger('auto_emergency_threshold', 'Threshold Limit')
            ->setDefaultValue(30)
            ->addConditionOn($form['auto_emergency'], $form::EQUAL, true)
            ->setRequired('Threshold is required.');

        $form->addSubmit('save', 'Save Configuration');

        // Set Defaults if they exist
        if ($userId) {
            $settings = $this->userSettingFacade->getByUserId($userId);
            if ($settings) {
                $form->setDefaults($settings->toArray());
            }
        }

        $form->onSuccess[] = function (Form $form, array $data) use ($userId): void {
            try {
                $this->userSettingFacade->update($userId, $data);
                $this->flashMessage('User settings updated successfully.', 'success');
            } catch (\Exception $e) {
                $this->flashMessage('Error saving settings: ' . $e->getMessage(), 'error');
            }
            $this->redirect('this');
        };

        return $form;
    }
}