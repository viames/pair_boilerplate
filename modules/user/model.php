<?php

use Pair\Core\Env;
use Pair\Core\Model;
use Pair\Html\Form;
use Pair\Models\Locale;
use Pair\Helpers\Options;

class UserModel extends Model {

	/**
	 * Returns login form.
	 */
	public function getLoginForm(): Form {
		
		$form = new Form();
		
		$form->classForControls('form-control');
		
		$attributes = ['autocomplete' => 'username', 'autocorrect' => 'off', 'autocapitalize' => 'none'];
		if (Env::get('PAIR_AUTH_BY_EMAIL')) {
			$form->email('username', $attributes)->id('username')->required()->label('EMAIL');
		} else {
			$form->text('username', $attributes)->id('username')->required()->minLength(3)->label('USER_LOGIN_USERNAME_LABEL');
		}
		$form->password('password', ['autocomplete' => 'current-password'])
			->id('password')->required()->label('USER_LOGIN_PASSWORD_LABEL');
		$form->hidden('timezone')->value(date_default_timezone_get());
		
		return $form;
		
	}
	
	/**
	 * Returns the Form object for create/edit Users objects.
	 */
	public function getUserForm(): Form {

		$minLength = Options::get('password_min');

		$form = new Form();
		
		$form->classForControls('form-control');
		
		$locales = Locale::getExistentTranslations();

		$form->text('name')->id('name')->required()->minLength(2);
		$form->text('surname')->id('surname')->required()->minLength(2);
		$form->email('email')->id('email');
		$form->text('username')->id('username')->required()->minLength(3)->placeholder('Username');
		$form->password('password', ['autocomplete' => 'new-password'])
			->id('password')->minLength($minLength)->class('pwstrength');
		$form->checkbox('showPassword')->id('showPassword');
		$form->select('localeId')->id('localeId')->options($locales,'id','languageCountry')->required();

		return $form;

	}
}
