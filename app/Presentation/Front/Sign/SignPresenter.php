<?php

declare(strict_types=1);

namespace App\Presentation\Front\Sign;

use App\Model\DuplicateNameException;
use App\Model\UserFacade;
use App\Presentation\Accessory\FormFactory;
use Nette;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Form;
use Nette\Utils\Html;


/**
 * Presenter for sign-in and sign-up actions.
 */
final class SignPresenter extends Nette\Application\UI\Presenter
{
	/**
	 * Stores the previous page hash to redirect back after successful login.
	 */
	#[Persistent]
	public string $backlink = '';


	// Dependency injection of form factory and user management facade
	public function __construct(
		private UserFacade $userFacade,
		private FormFactory $formFactory,
	) {
	}


	/**
	 * Create a sign-in form with fields for username and password.
	 * On successful submission, the user is redirected to the dashboard or back to the previous page.
	 */
	protected function createComponentSignInForm(): Form
	{
		$form = $this->formFactory->create();

		$form->addText('username', 'Username:')
			->setRequired('Please enter your username.');

		$form->addPassword('password', 'Password:')
			->setRequired('Please enter your password.');

		$form->addCheckbox('remember', 'Remember me');

		$form->addSubmit('send', 'Sign in');

		$form->onSuccess[] = function (Form $form, \stdClass $data): void {
			try {
				// Set expiration based on 'remember me' checkbox
				if ($data->remember) {
					$this->user->setExpiration('30 days', false);
				} else {
					$this->user->setExpiration('20 minutes', true);
				}

				// Attempt to login
				$this->user->login($data->username, $data->password);

				// Redirect to destination or dashboard
				$this->restoreRequest($this->backlink);
				if ($this->getUser()->getRoles()[0] === 'admin') {
					$this->redirect(':Admin:Adminpage:default');
				}
				$this->redirect('Dashboard:');

			} catch (Nette\Security\AuthenticationException $e) {
				// Handle the case where the username is already taken
				// Vytvoření kontejneru pro zprávu
				$errorMessage = Nette\Utils\Html::el('div')->style('line-height: 1.6; margin-top: 5px;');

				// Hlavní text
				$errorMessage->addHtml(
					'<strong>The username or password you entered is incorrect.</strong><br>' .
					'If you have trouble creating your account or signing into your current account, please '
				);

				// Odkaz na ticket (předpokládám externí URL nebo cestu)
				$errorMessage->addHtml(
					Nette\Utils\Html::el('a')
						->href('https://vas-ticket-system.cz') // Změňte na vaši URL
						->style('color: #d9534f; font-weight: bold; text-decoration: underline;')
						->setText('raise a ticket')
				);

				$errorMessage->addHtml('.');

				// Přidání chyby k prvku
				$form['username']->addError($errorMessage);
			}
		};

		return $form;
	}


	/**
	 * Create a sign-up form with fields for username, email, and password.
	 * On successful submission, the user is redirected to the dashboard.
	 */
	protected function createComponentSignUpForm(): Form
	{
		$form = $this->formFactory->create();
		$form->addText('username', 'Pick a username:')
			->setRequired('Please pick a username.');

		$form->addEmail('email', 'Your e-mail:')
			->setRequired('Please enter your e-mail.');

		$form->addPassword('password', 'Create a password:')
			->setOption('description', sprintf('at least %d characters', $this->userFacade::PasswordMinLength))
			->setRequired('Please create a password.')
			->addRule($form::MinLength, null, $this->userFacade::PasswordMinLength)
			->setHtmlAttribute('autocomplete', 'new-password');

		$form->addSubmit('send', 'Sign up');

		// Handle form submission
		$form->onSuccess[] = function (Form $form, \stdClass $data): void {
			try {
				// Attempt to register a new user
				$this->userFacade->add((array) $data);
				$this->redirect('Dashboard:');
			} catch (DuplicateNameException) {
				// Handle the case where the username is already taken
				// Vytvoření kontejneru pro zprávu
				$errorMessage = Nette\Utils\Html::el('div')->style('line-height: 1.6; margin-top: 5px;');

				// Hlavní text
				$errorMessage->addHtml(
					'<strong>Username or email is already taken.</strong><br>' .
					'If you have trouble creating your account or signing into your current account, please '
				);

				// Odkaz na ticket (předpokládám externí URL nebo cestu)
				$errorMessage->addHtml(
					Nette\Utils\Html::el('a')
						->href('https://vas-ticket-system.cz') // Změňte na vaši URL
						->style('color: #d9534f; font-weight: bold; text-decoration: underline;')
						->setText('raise a ticket')
				);

				$errorMessage->addHtml('.');

				// Přidání chyby k prvku
				$form['username']->addError($errorMessage);
			}
		};

		return $form;
	}


	/**
	 * Logs out the currently authenticated user.
	 */
	public function actionOut(): void
	{
		$this->getUser()->logout();
		$this->redirect('in');
	}
}
