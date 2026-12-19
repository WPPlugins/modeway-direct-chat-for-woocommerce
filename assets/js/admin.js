(function () {
	'use strict';

	document.querySelectorAll('.mwc-color-control input').forEach(function (input) {
		var label = input.parentElement.querySelector('[data-mwc-color-value]');
		input.addEventListener('input', function () {
			label.textContent = input.value.toUpperCase();
		});
	});

	document.querySelectorAll('.mwc-mobile-menu a[href^="#"]').forEach(function (link) {
		link.addEventListener('click', function () {
			link.closest('details').open = false;
		});
	});

	document.querySelectorAll('[data-mwc-responsive-section]').forEach(function (section) {
		var buttons = section.querySelectorAll('[data-mwc-device]');
		var panels = section.querySelectorAll('[data-mwc-device-panel]');

		function activateDevice(button) {
			var device = button.getAttribute('data-mwc-device');

			buttons.forEach(function (candidate) {
				var active = candidate === button;
				candidate.classList.toggle('is-active', active);
				candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
			});

			panels.forEach(function (panel) {
				panel.hidden = panel.getAttribute('data-mwc-device-panel') !== device;
			});
		}

		buttons.forEach(function (button, index) {
			button.addEventListener('click', function () {
				activateDevice(button);
			});

			button.addEventListener('keydown', function (event) {
				var targetIndex = index;

				if ('ArrowRight' === event.key || 'ArrowDown' === event.key) {
					targetIndex = (index + 1) % buttons.length;
				} else if ('ArrowLeft' === event.key || 'ArrowUp' === event.key) {
					targetIndex = (index - 1 + buttons.length) % buttons.length;
				} else if ('Home' === event.key) {
					targetIndex = 0;
				} else if ('End' === event.key) {
					targetIndex = buttons.length - 1;
				} else {
					return;
				}

				event.preventDefault();
				buttons[targetIndex].focus();
				activateDevice(buttons[targetIndex]);
			});
		});
	});

	document.querySelectorAll('[data-mwc-intent-card]').forEach(function (card) {
		var toggle = card.querySelector('[data-mwc-intent-toggle]');
		var panel = card.querySelector('[data-mwc-intent-panel]');
		var title = card.querySelector('[data-mwc-intent-title]');
		var labelInput = card.querySelector('[data-mwc-intent-label]');
		var orderText = card.querySelector('[data-mwc-intent-order]');
		var orderInput = card.querySelector('[data-mwc-intent-order-input]');
		var state = card.querySelector('[data-mwc-intent-state]');
		var enabledInput = card.querySelector('[data-mwc-intent-enabled]');

		function setOpen(open) {
			card.classList.toggle('is-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			panel.hidden = !open;
		}

		function updateTitle() {
			var value = labelInput.value.trim();
			title.textContent = value || title.getAttribute('data-fallback');
		}

		function updateState() {
			state.textContent = enabledInput.checked ? '✓' : '—';
			state.setAttribute('aria-label', state.getAttribute(enabledInput.checked ? 'data-enabled-label' : 'data-disabled-label'));
		}

		toggle.addEventListener('click', function () {
			setOpen('true' !== toggle.getAttribute('aria-expanded'));
		});
		labelInput.addEventListener('input', updateTitle);
		orderInput.addEventListener('input', function () {
			orderText.textContent = orderInput.value;
		});
		enabledInput.addEventListener('change', updateState);

		if (card.querySelector('.error, [aria-invalid="true"]')) {
			setOpen(true);
		}
	});

	document.querySelectorAll('[data-mwc-category-rules]').forEach(function (editor) {
		var list = editor.querySelector('[data-mwc-rule-list]');
		var template = editor.querySelector('[data-mwc-rule-template]');
		var addButton = editor.querySelector('[data-mwc-add-rule]');
		var nextIndex = list.querySelectorAll('[data-mwc-category-rule]').length;

		addButton.addEventListener('click', function () {
			var wrapper = document.createElement('div');
			wrapper.innerHTML = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
			nextIndex += 1;
			while (wrapper.firstChild) {
				list.appendChild(wrapper.firstChild);
			}
		});

		editor.addEventListener('click', function (event) {
			var removeButton = event.target.closest('[data-mwc-remove-rule]');
			var rule;
			if (!removeButton) {
				return;
			}
			rule = removeButton.closest('[data-mwc-category-rule]');
			if (rule) {
				rule.remove();
			}
		});
	});

	document.querySelectorAll('[data-mwc-placeholder]').forEach(function (button) {
		button.addEventListener('click', function () {
			var placeholder = button.getAttribute('data-mwc-placeholder');
			var list = button.closest('.mwc-placeholder-list');
			var status = list ? list.querySelector('[data-mwc-copy-status]') : null;
			var original = button.textContent;

			function fallbackCopy() {
				var field = document.createElement('textarea');
				field.value = placeholder;
				field.setAttribute('readonly', '');
				field.style.position = 'fixed';
				field.style.opacity = '0';
				document.body.appendChild(field);
				field.select();
				document.execCommand('copy');
				field.remove();
			}

			function showCopied() {
				button.textContent = button.getAttribute('data-mwc-copied-label');
				button.classList.add('is-copied');
				if (status) {
					status.textContent = list.getAttribute('data-mwc-copied-announcement').replace('%s', placeholder);
				}
				window.setTimeout(function () {
					button.textContent = original;
					button.classList.remove('is-copied');
					if (status) {
						status.textContent = '';
					}
				}, 1000);
			}

			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(placeholder).then(showCopied).catch(function () {
					fallbackCopy();
					showCopied();
				});
			} else {
				fallbackCopy();
				showCopied();
			}
		});
	});
}());
