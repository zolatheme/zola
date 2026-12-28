/*
 * Zola Builder: the header. Submenus open when pointed at, in CSS alone; this
 * adds their buttons, keeps them inside the screen, moves a header that stays
 * while the page scrolls, and closes the Announcement Bar.
 */
(function () {
	'use strict';

	const ITEM = '.zola-el-nav__item';

	/* ---------- submenus ---------- */

	function openOnes(root) {
		return root.querySelectorAll('.zola-el-nav__item.is-open');
	}

	function setOpen(item, isOpen) {
		item.classList.toggle('is-open', isOpen);
		item.querySelector('.zola-el-nav__open').setAttribute('aria-expanded', String(isOpen));
	}

	/** Close every submenu that does not hold this element. */
	function closeOthers(element) {
		openOnes(document).forEach(function (item) {
			if (!element || !item.contains(element)) {
				setOpen(item, false);
			}
		});
	}

	/** Move a submenu that would leave the screen: one under the bar to the side, one beside its parent to the other side. */
	function keepInside(item) {
		const sub = item.querySelector(':scope > .zola-el-nav__sub');
		if (!sub || (item.matches('.has-mega') && !item.matches('.has-mega--fit'))) {
			return;
		}
		sub.classList.remove('is-turned');
		sub.style.removeProperty('--zb-nav-shift');
		const box = sub.getBoundingClientRect();
		const right = document.documentElement.clientWidth - 8;
		if (!box.width || (box.left >= 8 && box.right <= right)) {
			return;
		}
		if (item.parentElement.closest(ITEM) || item.closest('.zola-el-nav--upright')) {
			sub.classList.add('is-turned');
		} else {
			sub.style.setProperty('--zb-nav-shift', (box.left < 8 ? 8 - box.left : Math.max(right - box.right, 8 - box.left)) + 'px');
		}
	}

	document.addEventListener('click', function (event) {
		const button = event.target.closest('.zola-el-nav__open');
		if (!button) {
			closeOthers(event.target);
			return;
		}
		const item = button.closest(ITEM);
		const isOpen = !item.classList.contains('is-open');
		closeOthers(item);
		setOpen(item, isOpen);
		if (isOpen) {
			keepInside(item);
		}
	});

	document.addEventListener('keydown', function (event) {
		const item = 'Escape' === event.key && event.target.closest ? event.target.closest('.zola-el-nav__item.is-open') : null;
		if (item) {
			setOpen(item, false);
			item.querySelector('.zola-el-nav__open').focus();
		}
	});

	document.addEventListener('focusin', function (event) {
		closeOthers(event.target);
	});

	document.addEventListener('pointerover', function (event) {
		const item = event.target.closest('.zola-el-nav__item.has-children');
		if (item && !item.contains(event.relatedTarget)) {
			keepInside(item);
		}
	});

	/* ---------- a header that stays while the page scrolls ---------- */

	function follow(header) {
		const first = header.querySelector('.zola-el-header--sticky');
		// In the editor the header is edited where it lies.
		if (!first || document.querySelector('[data-zb-start]')) {
			return;
		}
		const mark = document.createElement('div');
		const comesLater = null !== header.querySelector('.zola-el-header--slide, .zola-el-header--fade');
		const hides = null !== header.querySelector('.zola-el-header--hides');
		let above = 0;
		let height = 0;
		let last = window.scrollY;
		let waits = false;
		header.before(mark);

		function measure() {
			if (header.classList.contains('is-stuck')) {
				return;
			}
			header.style.height = '';
			above = first.getBoundingClientRect().top - header.getBoundingClientRect().top;
			height = Array.from(header.children).reduce(function (sum, row) {
				return sum + row.getBoundingClientRect().height;
			}, 0);
			header.style.setProperty('--zb-above', -above + 'px');
			// What a link on the page leads to stops below the header.
			document.documentElement.style.scrollPaddingTop = first.offsetHeight + 16 + 'px';
		}

		function update() {
			const bar = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--wp-admin--admin-bar--height')) || 0;
			const gone = bar - mark.getBoundingClientRect().top;
			const isStuck = gone > (comesLater ? height + 80 : above) && gone > 0;
			waits = false;
			if (isStuck !== header.classList.contains('is-stuck')) {
				// Rows that shrink or leave must not move the page under them.
				header.style.height = isStuck && !header.classList.contains('zola-site-header--overlay') ? height + 'px' : '';
				header.classList.toggle('is-stuck', isStuck);
			}
			if (hides && Math.abs(window.scrollY - last) > 6) {
				header.classList.toggle('is-away', isStuck && window.scrollY > last && gone > height && !header.querySelector('.is-open'));
				last = window.scrollY;
			}
		}

		window.addEventListener('scroll', function () {
			if (!waits) {
				waits = true;
				window.requestAnimationFrame(update);
			}
		}, { passive: true });
		header.addEventListener('focusin', function () {
			header.classList.remove('is-away');
		});
		new ResizeObserver(measure).observe(header);
		measure();
		update();
	}

	document.querySelectorAll('.zola-site-header').forEach(follow);

	/* ---------- the Announcement Bar ---------- */

	document.addEventListener('click', function (event) {
		const button = event.target.closest('.zola-el-announcement__close');
		const bar = button ? button.closest('.zola-el-announcement') : null;
		if (!bar) {
			return;
		}
		bar.hidden = true;
		try {
			window.localStorage.setItem(bar.dataset.zolaKey, String(Date.now()));
		} catch (error) {
			// Private windows can refuse storage: the bar is closed for this page only.
		}
	});
}());
