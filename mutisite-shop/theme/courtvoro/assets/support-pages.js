(() => {
	'use strict';

	const layout = document.querySelector('.hv-support-layout');
	const toc = layout?.querySelector('.hv-support-toc');
	if (!toc) {
		return;
	}

	const headings = [...layout.querySelectorAll('.hv-support-content h2')].filter(
		(heading) => heading.textContent.trim()
	);
	if (headings.length < 2) {
		return;
	}

	const list = toc.querySelector('ul');
	headings.forEach((heading, index) => {
		if (!heading.id) {
			const base = `hv-support-section-${index + 1}`;
			let id = base;
			let suffix = 2;
			while (document.getElementById(id)) {
				id = `${base}-${suffix++}`;
			}
			heading.id = id;
		}

		const item = document.createElement('li');
		const link = document.createElement('a');
		link.href = `#${encodeURIComponent(heading.id)}`;
		link.textContent = heading.textContent.trim();
		item.append(link);
		list.append(item);
	});

	toc.open = window.matchMedia('(min-width: 800px)').matches;
	toc.hidden = false;
	layout.classList.add('hv-support-layout--with-toc');
})();
