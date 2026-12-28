/* The button between a light and a dark page (inc/functions/palette.php). Until the
   visitor presses it, the page follows their device; what they chose is kept in their browser. */
(function () {
	'use strict';
	const page = document.documentElement;
	const device = window.matchMedia('(prefers-color-scheme: dark)');
	const buttons = document.querySelectorAll('[data-zola-scheme-switch]');

	function isDark() {
		return 'dark' === (page.dataset.zolaScheme || (device.matches ? 'dark' : 'light'));
	}

	function show() {
		buttons.forEach((button) => button.setAttribute('aria-pressed', String(isDark())));
	}

	buttons.forEach((button) => button.addEventListener('click', () => {
		page.dataset.zolaScheme = isDark() ? 'light' : 'dark';
		try {
			window.localStorage.setItem('zola-scheme', page.dataset.zolaScheme);
		} catch (error) {
			// Private browsing: the choice lasts for this page only.
		}
		show();
	}));
	device.addEventListener('change', show);
	show();
}());
