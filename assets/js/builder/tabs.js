/*
 * Zola Builder: tabs. The server prints the buttons and the panels; this adds
 * the behavior and the ARIA roles. The editor sends "zola:drawn" when it has
 * put new elements in the page, and "zola:show" from the element it is on.
 */
(function () {
	'use strict';

	let made = 0;

	function setUp(tabs) {
		const list = tabs.querySelector(':scope > .zola-el-tabs__list');
		const buttons = list ? Array.from(list.children) : [];
		const panels = Array.from(tabs.children).filter(function (child) {
			return child.classList.contains('zola-el-tab');
		});
		if (!panels.length || buttons.length !== panels.length || tabs.classList.contains('is-ready')) {
			return;
		}
		const number = made++;

		function show(index) {
			buttons.forEach(function (button, position) {
				const isActive = position === index;
				button.classList.toggle('is-active', isActive);
				button.setAttribute('aria-selected', String(isActive));
				button.tabIndex = isActive ? 0 : -1;
				panels[position].classList.toggle('is-active', isActive);
			});
			// In a line to swipe, the chosen title comes into sight.
			if (list.scrollWidth > list.clientWidth) {
				list.scrollTo({ left: buttons[index].offsetLeft - (list.clientWidth - buttons[index].offsetWidth) / 2 });
			}
		}

		list.setAttribute('role', 'tablist');
		if (tabs.classList.contains('zola-el-tabs--side')) {
			list.setAttribute('aria-orientation', 'vertical');
		}
		buttons.forEach(function (button, index) {
			const id = 'zola-tab-' + number + '-' + index;
			button.id = id;
			button.setAttribute('role', 'tab');
			panels[index].id = panels[index].id || id + '-panel';
			panels[index].setAttribute('role', 'tabpanel');
			panels[index].setAttribute('aria-labelledby', id);
			button.setAttribute('aria-controls', panels[index].id);
			button.addEventListener('click', function () {
				show(index);
			});
		});
		list.addEventListener('keydown', function (event) {
			const rtl = getComputedStyle(list).direction === 'rtl';
			const moves = { ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1 };
			if (tabs.classList.contains('zola-el-tabs--side')) {
				moves.ArrowDown = 1;
				moves.ArrowUp = -1;
			}
			let next = buttons.indexOf(document.activeElement) + (moves[event.key] || 0);
			if (event.key === 'Home') {
				next = 0;
			} else if (event.key === 'End') {
				next = buttons.length - 1;
			} else if (!moves[event.key]) {
				return;
			}
			event.preventDefault();
			next = (next + buttons.length) % buttons.length;
			show(next);
			buttons[next].focus();
		});

		function panelOf(target) {
			return target ? panels.findIndex(function (panel) {
				return panel === target || panel.contains(target);
			}) : -1;
		}

		// A link to a tab's anchor, or to anything inside it (such as a product's #reviews), opens that tab.
		function open(hash) {
			let target = null;
			try {
				target = hash && hash.length > 1 ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;
			} catch (error) {
				return;
			}
			const index = panelOf(target);
			if (index >= 0) {
				show(index);
			}
		}
		show(0);
		open(window.location.hash);
		document.addEventListener('click', function (event) {
			const link = event.target.closest && event.target.closest('a[href*="#"]');
			if (link && link.pathname === window.location.pathname) {
				open(link.hash);
			}
		});
		window.addEventListener('hashchange', function () {
			open(window.location.hash);
		});
		tabs.addEventListener('zola:show', function (event) {
			const index = panelOf(event.target);
			if (index >= 0) {
				show(index);
			}
		});
		tabs.classList.add('is-ready');
	}

	function setUpAll() {
		document.querySelectorAll('.zola-el-tabs').forEach(setUp);
	}

	setUpAll();
	document.addEventListener('zola:drawn', setUpAll);
})();
