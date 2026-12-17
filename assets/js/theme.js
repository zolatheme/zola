/**
 * Small, dependency-free interactions shared by the theme.
 *
 * @package Zola
 */
(function () {
	'use strict';

	const root = document.documentElement;
	const strings = window.ZolaStrings || {};
	root.classList.add('has-js');

	const cookieNotice = document.querySelector('[data-zola-cookie-notice]');
	if (cookieNotice) {
		const storageKey = cookieNotice.dataset.storageKey;
		const version = cookieNotice.dataset.version;
		const isPreview = cookieNotice.dataset.preview === '1';
		let savedChoice = null;
		try {
			savedChoice = JSON.parse(window.localStorage.getItem(storageKey) || 'null');
		} catch (error) {
			savedChoice = null;
		}
		const hasChoice = savedChoice && savedChoice.version === version &&
			(savedChoice.choice === 'accepted' || savedChoice.choice === 'rejected');
		cookieNotice.hidden = !isPreview && Boolean(hasChoice);
		if (hasChoice && !isPreview) {
			window.dispatchEvent(new CustomEvent('zola:cookie-consent', { detail: savedChoice }));
		}
		cookieNotice.querySelectorAll('[data-zola-cookie-choice]').forEach(function (button) {
			button.addEventListener('click', function () {
				const choice = button.dataset.zolaCookieChoice;
				if (choice !== 'accepted' && choice !== 'rejected') {
					return;
				}
				const consent = { version: version, choice: choice };
				if (!isPreview) {
					try {
						window.localStorage.setItem(storageKey, JSON.stringify(consent));
					} catch (error) {
						// The notice will be shown again if browser storage is unavailable.
					}
					window.dispatchEvent(new CustomEvent('zola:cookie-consent', { detail: consent }));
				}
				cookieNotice.hidden = true;
			});
		});
	}

	const menuToggles = Array.from(document.querySelectorAll('.menu-toggle'));
	const openMenus = new Set();
	const desktopViewport = window.matchMedia && window.matchMedia('(min-width: 783px)');

	function syncMobileOverlayPosition(menu) {
		if (!menu.matches('.zola-mobile-menu-overlay')) {
			return;
		}
		const mainRow = menu.closest('.site-header-builder__row--main');
		if (mainRow) {
			menu.style.setProperty('--zola-mobile-overlay-top', Math.max(0, mainRow.getBoundingClientRect().bottom) + 'px');
		}
	}

	// Without a visible toggle the menu is always shown, as in the desktop header.
	function syncMenuVisibility(toggle, menu) {
		const isClosed = toggle.getClientRects().length > 0 && toggle.getAttribute('aria-expanded') !== 'true';
		if (isClosed) {
			menu.setAttribute('aria-hidden', 'true');
		} else {
			menu.removeAttribute('aria-hidden');
		}
	}

	function setMenuOpen(toggle, menu, isOpen) {
		if (isOpen) {
			syncMobileOverlayPosition(menu);
		}
		toggle.setAttribute('aria-expanded', String(isOpen));
		syncMenuVisibility(toggle, menu);
		menu.classList.toggle('is-open', isOpen);
		if (menu.matches('.zola-mobile-menu-overlay')) {
			document.body.classList.toggle('zola-mobile-menu-is-open', isOpen);
		}
		openMenus.add({ toggle: toggle, menu: menu });
		if (!isOpen) {
			for (const entry of openMenus) {
				if (entry.toggle === toggle) {
					openMenus.delete(entry);
				}
			}
		}
		const label = toggle.querySelector('.screen-reader-text');
		if (label) {
			label.textContent = isOpen ? (strings.menuClose || 'Close navigation') : (strings.menuOpen || 'Open navigation');
		}
	}

	menuToggles.forEach(function (toggle) {
		const controlledId = toggle.getAttribute('aria-controls');
		const menu = controlledId ? document.getElementById(controlledId) : null;
		if (!menu) {
			return;
		}
		syncMenuVisibility(toggle, menu);
		if (desktopViewport && desktopViewport.addEventListener) {
			desktopViewport.addEventListener('change', function () {
				syncMenuVisibility(toggle, menu);
			});
		}

		toggle.addEventListener('click', function () {
			const isOpen = toggle.getAttribute('aria-expanded') !== 'true';
			setMenuOpen(toggle, menu, isOpen);
			if (isOpen && menu.matches('.zola-mobile-menu-overlay')) {
				const firstControl = menu.querySelector('a[href], button, input:not([type="hidden"])');
				if (firstControl) {
					firstControl.focus({ preventScroll: true });
				}
			}
		});
	});

	function closeMenus(restoreFocus) {
		for (const entry of Array.from(openMenus)) {
			setMenuOpen(entry.toggle, entry.menu, false);
			if (restoreFocus) {
				entry.toggle.focus();
			}
		}
	}

	window.addEventListener('resize', function () {
		for (const entry of openMenus) {
			syncMobileOverlayPosition(entry.menu);
		}
	}, { passive: true });
	if (desktopViewport) {
		const closeMobileOverlays = function (event) {
			if (!event.matches) {
				return;
			}
			for (const entry of Array.from(openMenus)) {
				if (entry.menu.matches('.zola-mobile-menu-overlay')) {
					setMenuOpen(entry.toggle, entry.menu, false);
				}
			}
		};
		if (desktopViewport.addEventListener) {
			desktopViewport.addEventListener('change', closeMobileOverlays);
		} else if (desktopViewport.addListener) {
			desktopViewport.addListener(closeMobileOverlays);
		}
	}

	document.addEventListener('click', function (event) {
		const closeButton = event.target.closest('[data-zola-menu-close]');
		if (closeButton) {
			const menu = closeButton.closest('.zola-mobile-menu-overlay');
			if (menu) {
				const controlledId = menu.id;
				const toggle = menuToggles.find(function (item) {
					return item.getAttribute('aria-controls') === controlledId;
				});
				if (toggle) {
					setMenuOpen(toggle, menu, false);
					toggle.focus();
				}
			}
			return;
		}
		for (const entry of Array.from(openMenus)) {
			if (!entry.menu.contains(event.target) && !entry.toggle.contains(event.target)) {
				setMenuOpen(entry.toggle, entry.menu, false);
			}
		}
	});

	document.addEventListener('keydown', function (event) {
		if ('Escape' === event.key) {
			const expandedSubmenu = document.querySelector('[data-zola-submenu-toggle][aria-expanded="true"]');
			if (expandedSubmenu) {
				setSubmenuOpen(expandedSubmenu, false, true);
				return;
			}
			closeMenus(true);
			return;
		}
		if ('Tab' === event.key) {
			const activeOverlay = Array.from(openMenus).find(function (entry) {
				return entry.menu.matches('.zola-mobile-menu-overlay')
					&& entry.menu.classList.contains('is-open')
					&& entry.menu.querySelector('[data-zola-menu-close]');
			});
			if (!activeOverlay) {
				return;
			}
			const focusable = Array.from(activeOverlay.menu.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')).filter(function (element) {
				return element.getClientRects().length > 0;
			});
			if (!focusable.length) {
				event.preventDefault();
				return;
			}
			const first = focusable[0];
			const last = focusable[focusable.length - 1];
			if (event.shiftKey && (document.activeElement === first || !activeOverlay.menu.contains(document.activeElement))) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && (document.activeElement === last || !activeOverlay.menu.contains(document.activeElement))) {
				event.preventDefault();
				first.focus();
			}
		}
	});

	let submenuIndex = 0;
	const submenuToggles = [];

	function setSubmenuOpen(toggle, isOpen, restoreFocus) {
		const item = toggle.closest('.menu-item-has-children');
		const submenuId = toggle.getAttribute('aria-controls');
		const submenu = submenuId ? document.getElementById(submenuId) : null;
		if (!item || !submenu) {
			return;
		}
		item.classList.toggle('is-submenu-open', isOpen);
		toggle.setAttribute('aria-expanded', String(isOpen));
		const link = Array.from(item.children).find(function (child) {
			return child.matches('a');
		});
		if (link) {
			toggle.setAttribute('aria-label', (isOpen ? (strings.submenuClose || 'Close submenu') : (strings.submenuOpen || 'Open submenu')) + ': ' + link.textContent.trim());
		}
		if (restoreFocus) {
			toggle.focus();
		}
	}

	document.querySelectorAll('.site-nav').forEach(function (navigation) {
		navigation.querySelectorAll('li.menu-item-has-children').forEach(function (item) {
			const submenu = Array.from(item.children).find(function (child) {
				return child.matches('ul.sub-menu, ul.children');
			});
			const link = Array.from(item.children).find(function (child) {
				return child.matches('a');
			});
			if (!submenu || !link) {
				return;
			}

			do {
				submenuIndex += 1;
				submenu.id = 'zola-submenu-' + submenuIndex;
			} while (document.getElementById(submenu.id) !== submenu);

			const toggle = document.createElement('button');
			toggle.type = 'button';
			toggle.className = 'site-nav__submenu-toggle';
			toggle.setAttribute('data-zola-submenu-toggle', '');
			toggle.setAttribute('aria-expanded', 'false');
			toggle.setAttribute('aria-controls', submenu.id);
			toggle.setAttribute('aria-label', (strings.submenuOpen || 'Open submenu') + ': ' + link.textContent.trim());
			const icon = document.createElement('span');
			icon.setAttribute('aria-hidden', 'true');
			icon.textContent = '⌄';
			toggle.appendChild(icon);
			link.insertAdjacentElement('afterend', toggle);
			submenuToggles.push(toggle);
		});
	});

	// A third-level menu that would leave the screen opens on the other side.
	document.querySelectorAll('.site-nav .sub-menu .menu-item-has-children').forEach(function (item) {
		const nested = item.querySelector(':scope > .sub-menu');
		const place = function () {
			if (!nested || window.innerWidth <= 782) {
				return;
			}
			nested.classList.remove('is-flipped');
			const box = nested.getBoundingClientRect();
			nested.classList.toggle('is-flipped', box.right > document.documentElement.clientWidth || box.left < 0);
		};
		item.addEventListener('mouseenter', place);
		item.addEventListener('focusin', place);
	});

	submenuToggles.forEach(function (toggle) {
		toggle.addEventListener('click', function () {
			const isOpen = toggle.getAttribute('aria-expanded') !== 'true';
			setSubmenuOpen(toggle, isOpen, false);
		});
	});

	document.querySelectorAll('.site-nav[data-submenu-behavior="toggle-submenu"]').forEach(function (navigation) {
		navigation.addEventListener('click', function (event) {
			if (window.innerWidth > 782) {
				return;
			}
			const link = event.target.closest('.menu-item-has-children > a');
			const item = link ? link.closest('.menu-item-has-children') : null;
			const toggle = item ? item.querySelector(':scope > [data-zola-submenu-toggle]') : null;
			if (toggle) {
				event.preventDefault();
				setSubmenuOpen(toggle, !item.classList.contains('is-submenu-open'), false);
			}
		});
	});

	const header = document.querySelector('[data-site-header]');
	if (header) {
		let frame = 0;
		let previousScrollY = Math.max(0, window.scrollY || 0);
		const updateHeader = function () {
			const currentScrollY = Math.max(0, window.scrollY || 0);
			header.classList.toggle('is-scrolled', currentScrollY > 16);

			if (header.classList.contains('site-header--hide-on-scroll-down')) {
				const scrollDelta = currentScrollY - previousScrollY;
				if (currentScrollY <= 80 || scrollDelta < -3) {
					header.classList.remove('is-hidden');
				} else if (currentScrollY > 80 && scrollDelta > 3) {
					header.classList.add('is-hidden');
				}
			}

			previousScrollY = currentScrollY;
			frame = 0;
		};
		window.addEventListener('scroll', function () {
			if (!frame) {
				frame = window.requestAnimationFrame(updateHeader);
			}
		}, { passive: true });
		updateHeader();
	}

	document.querySelectorAll('[data-copy-link]').forEach(function (button) {
		button.addEventListener('click', function () {
			const value = button.getAttribute('data-copy-link');
			if (!value || !navigator.clipboard || !navigator.clipboard.writeText) {
				return;
			}
			navigator.clipboard.writeText(value).then(function () {
				const originalLabel = button.textContent;
				button.textContent = strings.copied || 'Copied';
				window.setTimeout(function () {
					button.textContent = originalLabel;
				}, 1800);
			}).catch(function () {});
		});
	});

	const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (!reduceMotion && 'IntersectionObserver' in window) {
		const revealItems = document.querySelectorAll('[data-reveal]');
		if (revealItems.length) {
			const viewportHeight = window.innerHeight || root.clientHeight;
			const deferredRevealItems = [];
			revealItems.forEach(function (item) {
				const bounds = item.getBoundingClientRect();
				if (bounds.top < viewportHeight && bounds.bottom > 0) {
					item.classList.add('is-visible');
				} else {
					deferredRevealItems.push(item);
				}
			});

			const observer = new IntersectionObserver(function (entries, currentObserver) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						entry.target.classList.add('is-visible');
						currentObserver.unobserve(entry.target);
					}
				});
			}, { rootMargin: '0px 0px -48px 0px', threshold: 0.08 });
			deferredRevealItems.forEach(function (item) {
				observer.observe(item);
			});
			root.classList.add('has-motion');
		}
	}
})();

/** Count-up animation for the Zola Counter block. Numbers stay visible without JS. */
(function () {
	'use strict';

	const numbers = document.querySelectorAll('.zola-counter__number[data-count]');
	if (!numbers.length || !('IntersectionObserver' in window)) {
		return;
	}
	if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		return;
	}

	const observer = new IntersectionObserver(function (entries, self) {
		entries.forEach(function (entry) {
			if (!entry.isIntersecting) {
				return;
			}
			self.unobserve(entry.target);
			const node = entry.target;
			const target = parseFloat(node.getAttribute('data-count')) || 0;
			const display = node.getAttribute('data-display') || String(target);
			const decimals = (String(node.getAttribute('data-count')).split('.')[1] || '').length;
			const duration = 1600;
			let start = null;
			function tick(now) {
				if (start === null) {
					start = now;
				}
				const progress = Math.min(1, (now - start) / duration);
				if (progress < 1) {
					node.textContent = (target * progress).toFixed(decimals);
					window.requestAnimationFrame(tick);
				} else {
					node.textContent = display;
				}
			}
			node.textContent = (0).toFixed(decimals);
			window.requestAnimationFrame(tick);
		});
	}, { threshold: 0.4 });

	numbers.forEach(function (node) {
		observer.observe(node);
	});
})();

/* Tabs made with the Zola Builder. The server prints the buttons and panels; this adds the behavior. */
(function () {
	document.querySelectorAll('.zola-el-tabs').forEach(function (tabs, number) {
		const list = tabs.querySelector('.zola-el-tabs__list');
		const buttons = Array.from(list.children);
		const panels = Array.from(tabs.children).filter(function (child) {
			return child.classList.contains('zola-el-tab');
		});
		if (!panels.length || buttons.length !== panels.length) {
			return;
		}

		function show(index) {
			buttons.forEach(function (button, position) {
				const isActive = position === index;
				button.classList.toggle('is-active', isActive);
				button.setAttribute('aria-selected', String(isActive));
				button.tabIndex = isActive ? 0 : -1;
				panels[position].classList.toggle('is-active', isActive);
			});
		}

		list.setAttribute('role', 'tablist');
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
			const current = buttons.indexOf(document.activeElement);
			const moves = { ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1 };
			let next = current + (moves[event.key] || 0);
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

		// A link to a tab's anchor opens that tab.
		const linked = panels.findIndex(function (panel) {
			return ['#' + panel.id, '#' + encodeURIComponent(panel.id)].includes(window.location.hash);
		});
		show(linked > 0 ? linked : 0);
		tabs.classList.add('is-ready');
	});
})();
