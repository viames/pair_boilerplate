'use strict';

// Preserve the server-rendered fields when optional browser APIs are unavailable.
const timezone = document.querySelector('input[name="timezone"]');
if (timezone && window.Intl) {
	timezone.value = Intl.DateTimeFormat().resolvedOptions().timeZone || timezone.value;
}

document.querySelector('.entry-error')?.focus();

/** Toggle visibility without replacing the input or interrupting password managers. */
function enableReveal(button) {
	const input = document.getElementById(button.getAttribute('aria-controls'));
	const show = button.textContent;
	button.hidden = false;

	// Use a changing action label so the current operation is announced.
	button.addEventListener('click', () => {
		input.type = input.type === 'password' ? 'text' : 'password';
		button.textContent = input.type === 'password' ? show : button.dataset.hide;
	});
}

/** Copy only on request, leaving selectable text for insecure origins or denied permission. */
function enableCopy(button) {
	const source = document.getElementById(button.dataset.copy);
	const label = button.textContent;
	let reset;
	button.hidden = false;

	// Announce success only after the clipboard actually accepts the text.
	button.addEventListener('click', async () => {
		try {
			await navigator.clipboard.writeText(source.textContent);
			button.textContent = button.dataset.done;
		} catch {
			window.getSelection()?.selectAllChildren(source);
			button.textContent = button.dataset.failed;
		}
		clearTimeout(reset);
		reset = setTimeout(() => { button.textContent = label; }, 2500);
	});
}

document.querySelectorAll('[data-reveal]').forEach(enableReveal);
if (navigator.clipboard?.writeText) {
	document.querySelectorAll('[data-copy]').forEach(enableCopy);
}
