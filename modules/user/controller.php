<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Pair\Core\Application;
use Pair\Core\Env;
use Pair\Helpers\Translator;
use Pair\Html\Breadcrumb;
use Pair\Html\Escape;
use Pair\Html\Form;
use Pair\Models\Audit;
use Pair\Models\Session;
use Pair\Models\User;
use Pair\Web\Controller;
use Pair\Web\PageResponse;

class UserController extends Controller {

	/**
	 * User module form factory.
	 */
	private UserModel $model;

	/**
	 * Prepare the explicit user controller.
	 */
	protected function boot(): void {

		$this->model = new UserModel();
		Breadcrumb::path($this->translate('USER'), 'user');

	}

	/**
	 * Redirect to the login page or to the authenticated user profile.
	 */
	public function defaultAction(): void {

		// Pair represents a guest with an unloaded User object.
		if ($this->app->currentUser?->isLoaded()) {
			$this->redirect('user/profile');
		}

		$this->redirect('user/login');

	}

	/**
	 * Render or submit the sign-in form using the native Pair session.
	 */
	public function loginAction(): ?PageResponse {

		// Pair represents a guest with an unloaded User object.
		if ($this->app->currentUser?->isLoaded()) {
			$this->redirect('user/profile');
		}

		if ($this->input()->method() !== 'POST') {
			return $this->loginPage();
		}

		if (!$this->model->getLoginForm()->checkToken()) {
			return $this->loginPage($this->translate('SESSION_EXPIRED_RELOAD_PAGE'));
		}

		$username = trim((string)$this->input()->string('username', ''));
		$password = (string)$this->input()->string('password', '');
		$timezone = User::getValidTimeZone((string)$this->input()->string('timezone', ''))->getName();
		$remember = $this->input()->bool('remember', false) ?? false;

		if ($username === '' or $password === '') {
			return $this->loginPage($this->translate('AUTHENTICATION_REQUIRES_USERNAME_AND_PASSWORD'));
		}

		$result = User::doLogin($username, $password, $timezone);

		if ($result->error) {
			sleep(3);
			return $this->loginPage((string)$result->message);
		}

		$user = new User((int)$result->userId);

		if ($remember) {
			$user->createRememberMe($timezone);
		}

		// Restore the interrupted destination when the user was redirected to login.
		$page = Application::sanitizeInternalRedirectUrl((string)$this->getPersistentState('lastRequestedUrl'));
		$this->unsetPersistentState('lastRequestedUrl');

		if (is_string($page) and !in_array(trim($page, '/ '), ['', 'login', 'user/login'], true)) {
			$this->redirect($page);
		}

		$landing = $user->landing();
		$this->redirect($landing ? rtrim($landing->module . '/' . $landing->action, '/') : 'user/profile');

		return null;

	}

	/**
	 * Give new administrators a starting point without exposing developer tools to other users.
	 */
	public function welcomeAction(): PageResponse {

		$user = $this->currentUser();
		if (!$user->super) {
			$this->redirect($user->canAccess('users') ? 'users' : 'user/profile');
		}

		$this->app->style = 'login';
		$state = new UserWelcomePageState(
			(string)$user->name,
			(string)Env::get('APP_NAME'),
			(string)InstalledVersions::getPrettyVersion('viames/pair'),
			'development' === Application::getEnvironment()
		);

		return $this->page('welcome', $state, Escape::html($state->application));

	}

	/**
	 * Render the personal profile page with explicit typed state.
	 */
	public function profileAction(): PageResponse {

		$user = $this->currentUser();
		$form = $this->buildProfileForm($user, true);

		return $this->page(
			'profile',
			new UserProfilePageState($form),
			Escape::html($this->translate('USER_PROFILE_OF', $user->fullName))
		);

	}

	/**
	 * Render the editable profile page with explicit typed state.
	 */
	public function profileEditAction(): PageResponse {

		$user = $this->currentUser();
		$form = $this->buildProfileForm($user);
		$this->loadScript('js/user.js?' . Assets::suffix(), true);
		$title = Escape::html($this->translate('USER_EDIT', $user->fullName));
		$this->pageHeading($title);

		return $this->page(
			'profileEdit',
			new UserProfileEditPageState($form, (string)$user->fullName),
			$title
		);

	}

	/**
	 * Stop the active session and redirect back to login.
	 */
	public function logoutAction(): void {

		$session = Session::current();
		$formerUser = $session->getFormerUser();

		if ($formerUser) {
			$formerUser->impersonateStop();
			$this->redirect('user/profile');
		}

		User::doLogout(session_id());

		header('Location: ' . BASE_HREF . 'login');
		exit();

	}

	/**
	 * Persist the editable profile form.
	 */
	public function profileChangeAction(): void {

		$user = new User($this->currentUser()->id);
		$oldUser = clone $user;
		$form = $this->model->getUserForm();

		if (!$form->checkToken() or !$form->isValid()) {
			$this->toastError($this->translate('ERROR_FORM_IS_NOT_VALID'));
			$this->redirect('user/profileEdit');
		}

		$user->name = trim((string)$this->input()->string('name', ''));
		$user->surname = trim((string)$this->input()->string('surname', ''));
		$user->email = trim((string)$this->input()->string('email', '')) ?: null;
		$user->username = trim((string)$this->input()->string('username', ''));
		$user->localeId = $this->input()->int('localeId');

		$password = (string)$this->input()->string('password', '');

		if ($password !== '') {
			$user->hash = User::getHashedPasswordWithSalt($password);
		}

		if (!$user->store()) {
			$this->redirectToProfileEditWithErrors($user);
		}

		Audit::userChanged($oldUser, $user);

		if ($password !== '') {
			Audit::passwordChanged($user);
		}

		$this->toast($this->translate('YOUR_PROFILE_HAS_BEEN_CHANGED'));
		$this->redirect('user/profile');

	}

	/**
	 * Build the explicit login page response.
	 */
	private function loginPage(?string $error = null): PageResponse {

		$this->app->style = 'login';

		return $this->page(
			'login',
			new UserLoginPageState($this->model->getLoginForm(), $error),
			Escape::html(Env::get('APP_NAME'))
		);

	}

	/**
	 * Return the authenticated user as a concrete Pair model.
	 */
	private function currentUser(): User {

		$currentUser = $this->app->currentUser;

		if (!$currentUser instanceof User) {
			throw new RuntimeException('Expected an authenticated user for the user module.');
		}

		return $currentUser;

	}

	/**
	 * Build the profile form with the current user values.
	 */
	private function buildProfileForm(User $user, bool $readonly = false): Form {

		$form = $this->model->getUserForm();
		$form->values($user);

		if ($readonly) {
			$form->allReadonly();
		}

		return $form;

	}

	/**
	 * Translate a language key within the user module.
	 */
	private function translate(string $key, string|array|null $vars = null): string {

		return Translator::do($key, $vars);

	}

	/**
	 * Redirect back to the profile editor after a failed store operation.
	 */
	private function redirectToProfileEditWithErrors(User $user): void {

		$errors = $user->getErrors();
		$message = count($errors)
			? implode(" \n", $errors)
			: $this->translate('ERROR_ON_LAST_REQUEST');

		$this->toastError($message);
		$this->redirect('user/profileEdit');

	}

}
