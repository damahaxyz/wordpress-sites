(() => {
	const desktop = document.querySelector('.hv-desktop-nav');
	const mobile = document.querySelector('.hv-mobile-nav');
	const shopMenus = desktop.querySelectorAll('.hv-category-disclosure--shop');

	desktop.querySelectorAll('.hv-category-disclosure:not(.hv-category-disclosure--shop)').forEach((group) => {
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

	shopMenus.forEach((group) => {
		group.addEventListener('focusout', (event) => {
			if (!group.contains(event.relatedTarget)) group.open = false;
		});
	});

	document.addEventListener('keydown', (event) => {
		if (event.key !== 'Escape') return;
		const group = event.target.closest('.hv-nav-divisions details[open], .hv-category-disclosure[open], .hv-mobile-nav[open]')
			|| desktop.querySelector('.hv-category-disclosure[open]');
		if (group) {
			group.open = false;
			if (group.contains(event.target)) group.querySelector('summary').focus();
		}
	});

	document.addEventListener('click', (event) => {
		shopMenus.forEach((group) => {
			if (group.open && !group.contains(event.target)) group.open = false;
		});
	});

	const allTeams = document.getElementById('all-teams');
	if (allTeams) {
		const openDirectory = () => {
			if (location.hash === '#all-teams') {
				allTeams.open = true;
				mobile.open = false;
				shopMenus.forEach((group) => { group.open = false; });
				allTeams.scrollIntoView();
			}
		};
		window.addEventListener('hashchange', openDirectory);
		document.querySelector('.hv-header').addEventListener('click', (event) => {
			if (event.target.closest('a')?.hash === '#all-teams' && location.hash === '#all-teams') openDirectory();
		});
		openDirectory();
	}
})();
