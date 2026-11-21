(function ($) {
	'use strict';

	document.querySelectorAll('form.variations_form').forEach((form) => {
		const groups = [];
		const reset = form.querySelector('.reset_variations');
		const size = form.querySelector('.variations select[name="attribute_pa_size"], .variations select[name="attribute_size"]');
		const heading = (size?.closest('tr') || form.querySelector('.variations tr'))?.querySelector('th.label');
		if (reset && heading) {
			// Retain WooCommerce's native reset link and delegated reset handling.
			heading.classList.add('cv-variation-heading');
			heading.append(reset);
		}

		form.querySelectorAll('.variations select').forEach((select) => {
			const label = select.labels[0];
			const options = Array.from(select.options).filter((option) => option.value);
			if (!label || !options.length || select.hidden) {
				return;
			}

			const group = document.createElement('div');
			group.className = 'hv-product-options';
			group.setAttribute('role', 'group');
			group.setAttribute('aria-label', label.textContent.trim());

			const buttons = options.map((option) => {
				const button = document.createElement('button');
				button.type = 'button';
				button.className = 'hv-product-option';
				button.textContent = option.text;
				button.value = option.value;
				button.addEventListener('click', () => {
					select.value = button.value;
					$(select).trigger('change');
				});
				group.append(button);
				return button;
			});

			select.after(group);
			select.hidden = true;
			groups.push({ select, buttons });
		});

		function sync() {
			groups.forEach(({ select, buttons }) => {
				const options = new Map(Array.from(select.options, (option) => [option.value, option]));
				buttons.forEach((button) => {
					const option = options.get(button.value);
					button.disabled = select.disabled || !option || option.disabled;
					button.setAttribute('aria-pressed', String(button.value === select.value));
				});
			});
		}

		$(form).on('change woocommerce_update_variation_values woocommerce_variation_has_changed wc_variation_form', sync);
		$(form).on('reset_focus', () => {
			groups[0]?.buttons.find((button) => !button.disabled)?.focus();
		});
		sync();
	});
})(jQuery);
