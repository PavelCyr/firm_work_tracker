<?php

declare(strict_types=1);

namespace App\Presentation\Front\Profile;

use App\Model\UserFacade;
use App\Model\UserSettingFacade;
use Nette;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette\Application\UI\Form;

final class ProfilePresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;

    public function __construct(
        private UserFacade $userFacade,
        private UserSettingFacade $userSettingFacade,
    ) {
    }

    public function renderSettings(): void
    {
        $this->template->active = 'settings'; // Highlights menu item
        $userId = $this->getUser()->getId();

        $user = $this->userFacade->get($userId);
        $this->template->userData = $user;

        // Fetch current settings
        $settings = $this->userSettingFacade->getByUserId($userId);
        $this->template->settings = $settings;
    }

    protected function createComponentSettingsForm(): Form
    {
        $form = new Form;
        $userId = $this->getUser()->getId();

        // --- ICO Configuration ---
        $form->addCheckbox('has_ico', 'Enable ICO');
        $form->addText('ico', 'ICO (Company ID)')
            ->setNullable()
            ->setHtmlAttribute('placeholder', 'e.g. 12345678')
            ->addConditionOn($form['has_ico'], $form::Equal, true)
                ->setRequired('You must enter an ICO value when it is enabled.');

        // --- DIC Configuration ---
        $form->addCheckbox('has_dic', 'Enable DIC');
        $form->addText('dic', 'DIC (Tax ID)')
            ->setNullable()
            ->setHtmlAttribute('placeholder', 'e.g. CZ1234567890')
            ->addConditionOn($form['has_dic'], $form::Equal, true)
                ->setRequired('You must enter a DIC value when it is enabled.');

        // --- Payment Settings ---
        $form->addCheckbox('has_fixed_payment', 'Fixed Payment Mode');
        $form->addInteger('fixed_payment', 'Payment Amount')
            ->setDefaultValue(50000)
            ->addConditionOn($form['has_fixed_payment'], $form::Equal, true)
                ->setRequired('Please specify the payment amount.');

        // --- Emergency Settings ---
        $form->addCheckbox('auto_emergency', 'Auto Emergency');
        $form->addInteger('auto_emergency_threshold', 'Threshold Limit')
            ->setDefaultValue(30)
            ->addConditionOn($form['auto_emergency'], $form::Equal, true)
                ->setRequired('Threshold is required.');

        $form->addSubmit('save', 'Save Configuration');

        // Set Defaults
        $settings = $this->userSettingFacade->getByUserId($userId);
        if ($settings) {
            $form->setDefaults($settings->toArray());
        }

        $form->onSuccess[] = function (Form $form, array $data) use ($userId): void {
            try {
                // Ensure data consistency if toggles are off
                if (!$data['has_ico']) $data['ico'] = null;
                if (!$data['has_dic']) $data['dic'] = null;
                if (!$data['has_fixed_payment']) $data['fixed_payment'] = null; // or keep 0/default
                
                $this->userSettingFacade->update($userId, $data);
                
                $this->flashMessage('Your settings have been updated.', 'success');
            } catch (\Exception $e) {
                $this->flashMessage('Error saving settings: ' . $e->getMessage(), 'error');
            }
            $this->redirect('this');
        };

        return $form;
    }
}