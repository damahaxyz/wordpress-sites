(() => {
	const desktop = document.querySelector('.hv-desktop-nav');

	desktop.querySelectorAll('.hv-category-disclosure').forEach((group) => {
		group.addEventListener('pointerenter', (event) => {
			if (event.pointerType === 'mouse') group.open = true;
		});
		group.addEventListener('pointerleave', (event) => {
			if (event.pointerType === 'mouse' && !group.contains(document.activeElement)) group.open = false;
		});
		group.addEventListener('focusout', (event) => {
			if (!group.contains(event.relatedTarget) && !group.matches(':hover')) group.open = false;
		});
	});

	document.addEventListener('keydown', (event) => {
		if (event.key !== 'Escape') return;
		const group = event.target.closest('.hv-category-disclosure[open], .hv-mobile-nav[open]')
			|| desktop.querySelector('.hv-category-disclosure[open]');
		if (group) {
			group.open = false;
			if (group.contains(event.target)) group.querySelector('summary').focus();
		}
	});
})();
