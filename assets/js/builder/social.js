/* Zola Builder: the copy button of Share Icons. Loaded only on pages that have one. */
(function () {
	'use strict';
	var strings = window.zolaSocial || {};
	document.querySelectorAll('.zola-el-social__copy[data-zola-copy]').forEach(function (button) {
		// Inside the builder a click picks the element instead.
		if (button.closest('[data-zb-id]')) {
			return;
		}
		button.addEventListener('click', function () {
			if (!navigator.clipboard || !navigator.clipboard.writeText) {
				return;
			}
			navigator.clipboard.writeText(button.getAttribute('data-zola-copy')).then(function () {
				var status = button.closest('.zola-el-social').querySelector('.zola-el-social__status');
				button.classList.add('is-copied');
				if (status) {
					status.textContent = strings.copied || 'Link copied';
				}
				window.setTimeout(function () {
					button.classList.remove('is-copied');
					if (status) {
						status.textContent = '';
					}
				}, 2000);
			}).catch(function () {});
		});
	});
})();
