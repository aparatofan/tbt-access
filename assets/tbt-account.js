/* TBT Access 0.7.0 — "Moje konto": growing skill bars, counting points,
   "Anuluj" in the delete panel. No jQuery. Without JS everything is shown
   in its final state; with reduced motion nothing animates. */
(function () {
	'use strict';

	var frame = document.querySelector('.tbt-shop-frame.tbt-account');
	if (!frame) {
		return;
	}

	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	// 0.7.1: the sticky menu sits 16 px under whatever is fixed at the top
	// (Divi's #main-header with et_fixed_nav, its #top-header, the admin
	// bar). Divi shrinks its header on scroll, so re-measure then too.
	var fixedTop = ['#wpadminbar', '#top-header', '#main-header', '.et-l--header'];
	var queued = false;

	function measure() {
		queued = false;
		var bottom = 0;
		fixedTop.forEach(function (sel) {
			var el = document.querySelector(sel);
			if (!el) {
				return;
			}
			var pos = window.getComputedStyle(el).position;
			if (pos !== 'fixed' && pos !== 'sticky') {
				return;
			}
			var r = el.getBoundingClientRect();
			if (r.height > 0 && r.top < 200 && r.bottom > bottom) {
				bottom = r.bottom;
			}
		});
		if (bottom > 0) {
			frame.style.setProperty('--tbt-acct-sticky-top', Math.round(bottom + 16) + 'px');
		} else {
			frame.style.removeProperty('--tbt-acct-sticky-top');
		}
	}

	function queue() {
		if (!queued) {
			queued = true;
			window.requestAnimationFrame(measure);
		}
	}

	measure();
	window.addEventListener('scroll', queue, { passive: true });
	window.addEventListener('resize', queue);
	window.addEventListener('load', queue);

	// "Anuluj" closes the <details> panel.
	frame.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('[data-tbt-close]') : null;
		var box = btn ? btn.closest('details') : null;
		if (box) {
			box.open = false;
			var summary = box.querySelector('summary');
			if (summary) {
				summary.focus();
			}
		}
	});

	if (reduce) {
		return;
	}

	frame.classList.add('tbt-account--js');

	function grow(card) {
		card.querySelectorAll('.tbt-acct-bar').forEach(function (bar, i) {
			window.setTimeout(function () {
				bar.classList.add('is-grown');
			}, 150 + i * 140);
		});

		card.querySelectorAll('[data-tbt-count]').forEach(function (el) {
			var to = parseInt(el.getAttribute('data-tbt-count'), 10) || 0;
			var start = null;
			function step(t) {
				if (start === null) {
					start = t;
				}
				var p = Math.min((t - start) / 1000, 1);
				el.textContent = String(Math.round(to * (1 - Math.pow(1 - p, 3))));
				if (p < 1) {
					window.requestAnimationFrame(step);
				}
			}
			el.textContent = '0';
			window.requestAnimationFrame(step);
		});
	}

	var cards = frame.querySelectorAll('[data-tbt-animate]');

	if (!('IntersectionObserver' in window)) {
		cards.forEach(grow);
		return;
	}

	var io = new IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			if (entry.isIntersecting) {
				io.unobserve(entry.target);
				grow(entry.target);
			}
		});
	}, { threshold: 0.3 });

	cards.forEach(function (card) {
		io.observe(card);
	});
}());
