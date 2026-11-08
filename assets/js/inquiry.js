(function () {
	'use strict';

	function plainText(html) {
		var element = document.createElement('div');
		element.innerHTML = html || '';
		return (element.textContent || '').trim();
	}

	function formatPrice(value, currency) {
		var number = Number(value);
		var parts;
		var whole;
		var decimal;
		var formatted;
		if (!Number.isFinite(number)) {
			return '';
		}
		parts = number.toFixed(currency.decimals).split('.');
		whole = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, currency.thousand_separator);
		decimal = parts.length > 1 ? currency.decimal_separator + parts[1] : '';
		formatted = whole + decimal;
		return currency.format.replace('%1$s', currency.symbol).replace('%2$s', formatted).replace(/&nbsp;/g, '\u00a0');
	}

	function selectedVariationText() {
		var values = [];
		document.querySelectorAll('form.variations_form select').forEach(function (select) {
			var option = select.options[select.selectedIndex];
			var label;
			if (!option || !option.value) {
				return;
			}
			label = select.closest('tr') ? select.closest('tr').querySelector('label') : null;
			values.push((label ? label.textContent.trim() + ': ' : '') + option.textContent.trim());
		});
		return values.join(', ');
	}

	function replacePlaceholders(template, values) {
		return template.replace(/\{(product_name|product_url|price|sku|quantity|variation|stock_status|customer_note|inquiry_type)\}/g, function (match, key) {
			return values[key] || '';
		}).replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
	}

	document.querySelectorAll('[data-sowc-inquiry]').forEach(function (root) {
		var trigger = root.previousElementSibling;
		var panel = root.querySelector('.sowc-inquiry__panel');
		var form = root.querySelector('[data-sowc-inquiry-form]');
		var dataNode = root.querySelector('[data-sowc-inquiry-data]');
		var productLabel = trigger.querySelector('[data-sowc-product-label]');
		var config;
		var variation = {};
		var previousFocus = null;

		try {
			config = JSON.parse(dataNode.textContent);
		} catch (error) {
			return;
		}

		function openPanel() {
			previousFocus = document.activeElement;
			root.hidden = false;
			document.documentElement.classList.add('sowc-inquiry-open');
			trigger.setAttribute('aria-expanded', 'true');
			panel.focus();
		}

		function closePanel() {
			root.hidden = true;
			document.documentElement.classList.remove('sowc-inquiry-open');
			trigger.setAttribute('aria-expanded', 'false');
			if (previousFocus && document.contains(previousFocus)) {
				previousFocus.focus();
			}
		}

		trigger.addEventListener('click', openPanel);
		root.querySelectorAll('[data-sowc-inquiry-close]').forEach(function (control) {
			control.addEventListener('click', closePanel);
		});

		root.addEventListener('keydown', function (event) {
			var focusable;
			var first;
			var last;
			if ('Escape' === event.key) {
				event.preventDefault();
				closePanel();
				return;
			}
			if ('Tab' !== event.key) {
				return;
			}
			focusable = panel.querySelectorAll('button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), a[href]');
			if (!focusable.length) {
				return;
			}
			first = focusable[0];
			last = focusable[focusable.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		});

		if (window.jQuery) {
			window.jQuery(document).on('found_variation.sowcInquiry', 'form.variations_form', function (event, data) {
				variation = data || {};
				if (config.smartLabels.enabled && productLabel) {
					if (variation.is_on_backorder || /available-on-backorder/.test(variation.availability_html || '') || (variation.backorders_allowed && variation.is_in_stock && '' === variation.max_qty)) {
						productLabel.textContent = config.smartLabels.backorder;
					} else if (variation.is_in_stock) {
						productLabel.textContent = config.smartLabels.in_stock;
					} else {
						productLabel.textContent = config.smartLabels.out_of_stock;
					}
				}
			});
			window.jQuery(document).on('reset_data.sowcInquiry hide_variation.sowcInquiry', 'form.variations_form', function () {
				variation = {};
				if (config.smartLabels.enabled && productLabel) {
					productLabel.textContent = config.smartLabels.parent;
				}
			});
		}

		form.addEventListener('submit', function (event) {
			var selected = form.querySelector('input[name="sowc_inquiry_type"]:checked');
			var note = form.querySelector('[data-sowc-inquiry-note]');
			var quantity = document.querySelector('form.cart input.qty');
			var values = Object.assign({}, config.context);
			var template;
			var message;
			var contextLines = [];
			var selectedOptions;
			event.preventDefault();
			if (!selected) {
				return;
			}

			values.quantity = quantity && quantity.value ? quantity.value : values.quantity;
			selectedOptions = selectedVariationText();
			values.variation = selectedOptions;
			values.selected_options = selectedOptions;
			if (variation.variation_id) {
				values.variation = '#' + variation.variation_id + (selectedOptions ? ', ' + selectedOptions : '');
				values.sku = variation.sku || values.sku;
				values.price = formatPrice(variation.display_price, config.currency) || values.price;
				values.stock_status = plainText(variation.availability_html) || values.stock_status;
			}
			values.customer_note = note ? note.value.trim() : '';
			values.inquiry_type = selected.nextElementSibling ? selected.nextElementSibling.textContent.trim() : selected.value;
			Object.keys(config.include).forEach(function (key) {
				if (!config.include[key]) {
					values[key] = '';
				}
			});
			template = selected.getAttribute('data-template') || '';
			message = replacePlaceholders(template, values);

			[
				['product_name', config.labels.product_name, values.product_name],
				['variation', config.labels.variation, values.selected_options],
				['quantity', config.labels.quantity, values.quantity],
				['price', config.labels.price, values.price],
				['sku', config.labels.sku, values.sku],
				['stock_status', config.labels.stock_status, values.stock_status]
			].forEach(function (item) {
				if (config.include[item[0]] && item[2] && template.indexOf('{' + item[0] + '}') === -1) {
					contextLines.push(item[1] + ': ' + item[2]);
				}
			});
			if (contextLines.length) {
				message += (message ? '\n\n' : '') + contextLines.join('\n');
			}
			if (values.customer_note && template.indexOf('{customer_note}') === -1) {
				message += (message ? '\n\n' : '') + config.labels.question + ':\n' + values.customer_note;
			}
			if (config.include.product_url && values.product_url && template.indexOf('{product_url}') === -1) {
				message += (message ? '\n\n' : '') + config.labels.product_url + ':\n' + values.product_url;
			}

			window.open('https://wa.me/' + encodeURIComponent(config.phone) + '?text=' + encodeURIComponent(message), '_blank', 'noopener,noreferrer');
			closePanel();
		});
	});
}());
