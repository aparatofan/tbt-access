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
