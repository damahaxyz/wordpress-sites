(() => {
	const carousel = document.querySelector('[data-hero-carousel]');
	if (!carousel) return;

	const slides = [...carousel.querySelectorAll('[data-hero-slide]')];
	const controls = carousel.querySelector('[data-hero-controls]');
	const selectors = [...controls.querySelectorAll('[data-hero-jump]')];
	const pause = controls.querySelector('[data-hero-pause]');
	const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
	let active = 0;
	let timer;
	let paused = false;
	let hovered = false;

	function schedule() {
		window.clearTimeout(timer);
		if (!paused && !hovered && !motion.matches && !document.hidden && !carousel.contains(document.activeElement)) {
			timer = window.setTimeout(() => show(active + 1), 8500);
		}
	}

	function show(index) {
		active = (index + slides.length) % slides.length;
		slides.forEach((slide, i) => { slide.hidden = i !== active; });
		selectors.forEach((button, i) => {
			if (i === active) button.setAttribute('aria-current', 'true');
			else button.removeAttribute('aria-current');
		});
		schedule();
	}

	function changePause() {
		paused = !paused;
		pause.setAttribute('aria-pressed', String(paused));
		schedule();
	}

	controls.addEventListener('click', (event) => {
		const button = event.target.closest('button');
		if (!button) return;
		if ('heroJump' in button.dataset) show(Number(button.dataset.heroJump));
		if ('heroStep' in button.dataset) show(active + Number(button.dataset.heroStep));
		if (button === pause) changePause();
	});
	controls.addEventListener('keydown', (event) => {
		if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
		event.preventDefault();
		const forward = (event.key === 'ArrowRight') !== (getComputedStyle(controls).direction === 'rtl');
		show(active + (forward ? 1 : -1));
	});
	carousel.addEventListener('pointerenter', (event) => {
		if (event.pointerType !== 'mouse') return;
		hovered = true;
		schedule();
	});
	carousel.addEventListener('pointerleave', (event) => {
		if (event.pointerType !== 'mouse') return;
		hovered = false;
		schedule();
	});
	carousel.addEventListener('focusin', schedule);
	carousel.addEventListener('focusout', () => window.requestAnimationFrame(schedule));
	document.addEventListener('visibilitychange', schedule);
	motion.addEventListener('change', () => {
		pause.hidden = motion.matches;
		schedule();
	});

	pause.hidden = motion.matches;
	controls.hidden = false;
	show(0);
})();
