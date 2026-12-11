(function () {
	'use strict';

	const clocks = Array.from(document.querySelectorAll('[data-campaign-ends]'), (element) => ({
		deadline: Number(element.dataset.campaignEnds) * 1000,
		clock: element.querySelector('[data-campaign-clock]'),
		scheduledEnd: element.querySelector('[data-campaign-deadline]'),
		ended: element.querySelector('[data-campaign-ended]'),
		units: element.querySelectorAll('[data-clock-unit]'),
	})).filter((entry) => Number.isFinite(entry.deadline) && entry.deadline > 0);

	function tick() {
		const now = Date.now();
		let nextTick = Infinity;
		for (const entry of clocks) {
			const remaining = entry.deadline - now;
			if (remaining <= 0) {
				entry.clock.hidden = true;
				entry.scheduledEnd.hidden = true;
				entry.ended.hidden = false;
				continue;
			}

			const seconds = Math.ceil(remaining / 1000);
			const units = {
				days: Math.floor(seconds / 86400),
				hours: Math.floor(seconds / 3600) % 24,
				minutes: Math.floor(seconds / 60) % 60,
				seconds: seconds % 60,
			};
			for (const unit of entry.units) {
				const value = String(units[unit.dataset.clockUnit]).padStart(2, '0');
				if (unit.textContent !== value) {
					unit.textContent = value;
				}
			}
			entry.clock.hidden = false;
			entry.scheduledEnd.hidden = false;
			entry.ended.hidden = true;
			nextTick = Math.min(nextTick, remaining % 1000 || 1000);
		}
		if (Number.isFinite(nextTick)) {
			window.setTimeout(tick, nextTick);
		}
	}

	tick();
})();
