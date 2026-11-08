(function () {
	'use strict';

	function initializeWidgets() {
		var widgets = document.querySelectorAll('[data-sowc-floating]');

		widgets.forEach(function (widget) {
			var trigger = widget.querySelector('[data-sowc-trigger]');
			var popupId = trigger ? trigger.getAttribute('aria-controls') : '';
			var popup = popupId ? document.getElementById(popupId) : null;
			var closeButton = popup ? popup.querySelector('[data-sowc-close]') : null;

			if ('true' === widget.getAttribute('data-sowc-initialized') || !trigger || !popup || !widget.contains(popup) || !closeButton) {
				return;
			}

			widget.setAttribute('data-sowc-initialized', 'true');

			function closePopup(returnFocus) {
				popup.classList.remove('is-open');
				popup.hidden = true;
				trigger.setAttribute('aria-expanded', 'false');

				if (returnFocus) {
					trigger.focus();
				}
			}

			function openPopup() {
				popup.hidden = false;
				popup.classList.add('is-open');
				trigger.setAttribute('aria-expanded', 'true');
				closeButton.focus();
			}

			trigger.addEventListener('click', function (event) {
				event.preventDefault();
				event.stopPropagation();

				if (popup.hidden) {
					openPopup();
				} else {
					closePopup(false);
				}
			});

			closeButton.addEventListener('click', function (event) {
				event.preventDefault();
				event.stopPropagation();
				closePopup(true);
			});

			document.addEventListener('click', function (event) {
				if (!popup.hidden && !widget.contains(event.target)) {
					closePopup(false);
				}
			});

			document.addEventListener('keydown', function (event) {
				if ('Escape' === event.key && !popup.hidden) {
					closePopup(true);
				}
			});
		});
	}

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', initializeWidgets, { once: true });
	} else {
		initializeWidgets();
	}
}());
