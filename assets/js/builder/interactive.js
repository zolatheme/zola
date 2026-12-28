/* Zola Builder: Image Comparer, Age Gate and background videos. Loaded only on pages that use them. */
(function () {
	'use strict';

	/* Image Comparer: the slider moves the edge between the two pictures. */
	document.querySelectorAll('.zola-el-compare__range').forEach(function (range) {
		var box = range.closest('.zola-el-compare');
		var move = function () {
			box.style.setProperty('--zb-compare', range.value + '%');
		};
		range.addEventListener('input', move);
		move();
	});

	/* Age Gate: opens over the page until the visitor answers, and remembers a yes. */
	var remembered = function (key) {
		try {
			return Number(window.localStorage.getItem(key) || 0) > Date.now();
		} catch (error) {
			return false;
		}
	};
	document.querySelectorAll('dialog.zola-el-age-gate').forEach(function (gate) {
		// A raised number in Zola > Settings asks everyone again.
		var key = 'zola-age-ok' + (gate.dataset.version ? '-' + gate.dataset.version : '');
		if (remembered(key) || gate.closest('[data-zb-id]') || 'function' !== typeof gate.showModal) {
			return;
		}
		// Esc does not get past it: the visitor has to answer.
		gate.addEventListener('cancel', function (event) {
			event.preventDefault();
		});
		gate.querySelector('[data-age-yes]').addEventListener('click', function () {
			var days = Number(gate.dataset.days || 0);
			if (days > 0) {
				try {
					window.localStorage.setItem(key, String(Date.now() + days * 86400000));
				} catch (error) {
					// Private browsing: the answer lasts for this page only.
				}
			}
			gate.close();
		});
		var no = gate.querySelector('[data-age-no]');
		if (no) {
			no.addEventListener('click', function () {
				var sorry = gate.querySelector('.zola-el-age-gate__sorry');
				sorry.hidden = false;
				gate.querySelector('.zola-el-age-gate__actions').hidden = true;
			});
		}
		gate.showModal();
	});

	/* Background videos: one is fetched when it comes near the screen and plays only while it is on it. On a device asking for less motion or less data it waits for its button. */
	var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches || !!(navigator.connection && navigator.connection.saveData);
	document.querySelectorAll('.zola-el-bg__video').forEach(function (video) {
		var button = video.parentNode.nextElementSibling;
		var stopped = calm;
		var near = false;
		var names = { pause: button.getAttribute('aria-label'), play: button.dataset.play };
		var run = function () {
			if (near && !stopped) {
				// A browser that does not let it start leaves it to the button.
				video.play().catch(function () {
					stopped = true;
					show();
				});
			} else {
				video.pause();
			}
		};
		var show = function () {
			button.classList.toggle('is-paused', stopped);
			button.setAttribute('aria-label', stopped ? names.play : names.pause);
		};
		button.addEventListener('click', function () {
			stopped = !stopped;
			show();
			run();
		});
		button.hidden = false;
		show();
		new IntersectionObserver(function (entries) {
			near = entries[0].isIntersecting;
			run();
		}, { rootMargin: '200px' }).observe(video);
	});
}());
