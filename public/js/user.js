'use strict';

const passwordToggle = document.getElementById('showPassword');
const profilePassword = document.getElementById('password');

if (passwordToggle && profilePassword) {
	passwordToggle.closest('[data-password-toggle]').hidden = false;

	// Keep the same input so password managers retain the new value.
	passwordToggle.addEventListener('change', () => {
		profilePassword.type = passwordToggle.checked ? 'text' : 'password';
	});
}
