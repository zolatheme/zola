/* Zola Builder: Image Comparer and Age Gate. Loaded only on pages that use them. */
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
	var KEY = 'zola-age-ok';
	var remembered = function () {
		try {
			return Number(window.localStorage.getItem(KEY) || 0) > Date.now();
		} catch (error) {
			return false;
		}
	};
	document.querySelectorAll('dialog.zola-el-age-gate').forEach(function (gate) {
		if (remembered() || gate.closest('[data-zb-id]') || 'function' !== typeof gate.showModal) {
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
					window.localStorage.setItem(KEY, String(Date.now() + days * 86400000));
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
}());
