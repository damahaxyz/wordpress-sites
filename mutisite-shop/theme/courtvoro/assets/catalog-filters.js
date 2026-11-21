(() => {
	const desktop = window.matchMedia('(min-width: 881px)');
	document.querySelectorAll('[data-cv-filters]').forEach((form) => {
		form.classList.add('hv-auto-filters');
		form.addEventListener('change', (event) => {
			if (desktop.matches && event.target.matches('input[type="checkbox"]')) {
				form.requestSubmit();
			}
		});

		const sidebar = form.closest('.hv-shop-filters');
		const catalog = sidebar.closest('.hv-catalog');
		const opener = catalog.querySelector('[data-cv-filter-open]');
		const dialog = document.createElement('dialog');
		if (typeof dialog.showModal !== 'function') return;

		dialog.id = opener.getAttribute('aria-controls');
		dialog.className = 'hv-filter-dialog';
		dialog.setAttribute('aria-labelledby', 'hv-filters-title');
		const placeholder = document.createComment('Product filter sidebar');
		sidebar.before(placeholder);
		document.body.append(dialog);
		catalog.classList.add('hv-drawer-ready');

		const updateLayout = () => {
			if (desktop.matches) {
				if (dialog.open) dialog.close();
				placeholder.after(sidebar);
			} else {
				dialog.append(sidebar);
			}
		};
		updateLayout();
		desktop.addEventListener('change', updateLayout);

		opener.addEventListener('click', () => {
			dialog.showModal();
			opener.setAttribute('aria-expanded', 'true');
			document.documentElement.classList.add('hv-filters-open');
		});
		sidebar.querySelector('[data-cv-filter-close]').addEventListener('click', () => dialog.close());
		dialog.addEventListener('click', (event) => {
			const bounds = dialog.getBoundingClientRect();
			if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) {
				dialog.close();
			}
		});
		dialog.addEventListener('close', () => {
			opener.setAttribute('aria-expanded', 'false');
			document.documentElement.classList.remove('hv-filters-open');
		});
	});
})();
