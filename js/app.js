(function () {
	'use strict';

	if ('serviceWorker' in navigator && location.protocol !== 'file:' && !/\/(?:Admin|Vendor)\//i.test(location.pathname)) {
		window.addEventListener('load', function () {
			navigator.serviceWorker.register('sw.js').catch(function () {});
		});
	}

	document.querySelectorAll('input[type="password"]').forEach(function (input, index) {
		var wrapper = document.createElement('span');
		var toggle = document.createElement('button');
		if (!input.id) {
			input.id = 'ce-password-' + index;
		}

		wrapper.className = 'ce-password-wrap';
		input.parentNode.insertBefore(wrapper, input);
		wrapper.appendChild(input);
		toggle.type = 'button';
		toggle.className = 'ce-password-toggle';
		toggle.textContent = 'Show';
		var label = input.closest('label');
		var fieldName = label ? label.textContent.trim().toLowerCase() : 'password';
		toggle.setAttribute('aria-label', 'Show ' + fieldName);
		toggle.setAttribute('aria-controls', input.id);
		toggle.setAttribute('aria-pressed', 'false');
		wrapper.appendChild(toggle);

		toggle.addEventListener('click', function () {
			var visible = input.type === 'password';
			input.type = visible ? 'text' : 'password';
			toggle.textContent = visible ? 'Hide' : 'Show';
			toggle.setAttribute('aria-label', (visible ? 'Hide ' : 'Show ') + fieldName);
			toggle.setAttribute('aria-pressed', String(visible));
		});
	});
}());
