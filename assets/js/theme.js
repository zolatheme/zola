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

	// The site's cookie notice and any Cookie Notice element share one stored choice.
	// A notice laid over the page hides once answered; one placed in the content
	// (data-inline) stays and shows which choice was made, so it can be changed.
	const cookieNotices = Array.from(document.querySelectorAll('[data-zola-cookie-notice]'));
	if (cookieNotices.length) {
		const storageKey = cookieNotices[0].dataset.storageKey;
		const version = cookieNotices[0].dataset.version;
		const isPreview = cookieNotices[0].dataset.preview === '1';
		let savedChoice = null;
		try {
			savedChoice = JSON.parse(window.localStorage.getItem(storageKey) || 'null');
		} catch (error) {
			savedChoice = null;
		}
		const hasChoice = savedChoice && savedChoice.version === version &&
			(savedChoice.choice === 'accepted' || savedChoice.choice === 'rejected');
		const showChoice = function (consent, answered) {
			cookieNotices.forEach(function (notice) {
				const inline = notice.dataset.inline === '1';
				notice.hidden = !inline && answered;
				notice.querySelectorAll('[data-zola-cookie-choice]').forEach(function (button) {
					if (inline) {
						button.setAttribute('aria-pressed', String(Boolean(consent) && consent.choice === button.dataset.zolaCookieChoice));
					}
				});
			});
		};
		showChoice(hasChoice ? savedChoice : null, !isPreview && Boolean(hasChoice));
		if (hasChoice && !isPreview) {
			window.dispatchEvent(new CustomEvent('zola:cookie-consent', { detail: savedChoice }));
		}
		cookieNotices.forEach(function (notice) {
			notice.querySelectorAll('[data-zola-cookie-choice]').forEach(function (button) {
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
					showChoice(consent, true);
				});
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
				return child.matches('ul.sub-menu, ul.children, div.zola-mega');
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
		// The theme's own reveal, any builder element given an animation of its own, and progress bars that fill up.
		const revealItems = document.querySelectorAll('[data-reveal], .zola-anim, .zola-el-progress--animate');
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

/** Count-up animation for the Zola Builder Counter element. Numbers stay visible without JS. */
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

		// A link to a tab's anchor, or to anything inside it (such as a product's #reviews), opens that tab.
		function panelFor(hash) {
			let target = null;
			try {
				target = hash && hash.length > 1 ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;
			} catch (error) {
				return -1;
			}
			return target ? panels.findIndex(function (panel) {
				return panel === target || panel.contains(target);
			}) : -1;
		}
		const linked = panelFor(window.location.hash);
		show(linked > 0 ? linked : 0);
		document.addEventListener('click', function (event) {
			const link = event.target.closest && event.target.closest('a[href*="#"]');
			if (link && link.pathname === window.location.pathname) {
				const index = panelFor(link.hash);
				if (index >= 0) {
					show(index);
				}
			}
		});
		window.addEventListener('hashchange', function () {
			const index = panelFor(window.location.hash);
			if (index >= 0) {
				show(index);
			}
		});
		tabs.classList.add('is-ready');
	});
})();

/* Sliders made with the Zola Builder. Scrolling and swiping need no script; this adds the arrows, the dots and moving on its own. */
(function () {
	const slow = window.matchMedia('(prefers-reduced-motion: reduce)');

	document.querySelectorAll('.zola-el-slider').forEach(function (slider) {
		// Inside the builder the slides are stacked for editing, so leave them be.
		if (slider.hasAttribute('data-zb-id')) {
			return;
		}
		const track = slider.querySelector(':scope > .zola-el-slider__track');
		const slides = track ? Array.from(track.children).filter(function (child) {
			return child.classList.contains('zola-el-slide');
		}) : [];
		if (slides.length < 2) {
			return;
		}

		const dots = Array.from(slider.querySelectorAll(':scope > .zola-el-slider__controls .zola-el-slider__dot'));
		const prev = slider.querySelector(':scope > .zola-el-slider__arrow--prev');
		const next = slider.querySelector(':scope > .zola-el-slider__arrow--next');
		const pause = slider.querySelector(':scope > .zola-el-slider__controls .zola-el-slider__pause');
		const loop = slider.dataset.loop === '1';
		const wait = Math.min(30, Math.max(2, parseInt(slider.dataset.interval, 10) || 5)) * 1000;
		const auto = slider.classList.contains('zola-el-slider--autoplay') && !slow.matches;
		let current = 0;
		let timer = 0;
		let held = false;
		let onScreen = true;

		// Slides sit to the right of the first one, and to its left in a right-to-left language.
		function offset(index) {
			return slides[index].offsetLeft - slides[0].offsetLeft;
		}

		// The last slide that can still reach the start of the strip.
		function lastIndex() {
			const room = track.scrollWidth - track.clientWidth;
			let last = 0;
			for (let i = 0; i < slides.length; i++) {
				if (Math.abs(offset(i)) <= room + 1) {
					last = i;
				}
			}
			return last;
		}

		function setCurrent(index) {
			current = index;
			dots.forEach(function (dot, position) {
				dot.classList.toggle('is-active', position === index);
				if (position === index) {
					dot.setAttribute('aria-current', 'true');
				} else {
					dot.removeAttribute('aria-current');
				}
			});
			if (!loop) {
				const last = lastIndex();
				if (prev) {
					prev.disabled = index <= 0;
				}
				if (next) {
					next.disabled = index >= last;
				}
			}
		}

		// No behavior is passed, so the stylesheet decides whether it glides.
		function go(index) {
			const last = lastIndex();
			if (index > last) {
				index = loop ? 0 : last;
			} else if (index < 0) {
				index = loop ? last : 0;
			}
			track.scrollTo({ left: offset(index) });
		}

		function stop() {
			window.clearInterval(timer);
			timer = 0;
		}

		function start() {
			stop();
			if (!auto || held || !onScreen) {
				return;
			}
			timer = window.setInterval(function () {
				if (!loop && current >= lastIndex()) {
					stop();
					return;
				}
				go(current + 1);
			}, wait);
		}

		// Which slide is at the start, however the visitor got there.
		const shown = new Set();
		const watcher = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				const index = slides.indexOf(entry.target);
				if (index < 0) {
					return;
				}
				if (entry.isIntersecting) {
					shown.add(index);
				} else {
					shown.delete(index);
				}
			});
			if (shown.size) {
				setCurrent(Math.min.apply(null, Array.from(shown)));
			}
		}, { root: track, threshold: 0.6 });
		slides.forEach(function (slide) {
			watcher.observe(slide);
		});

		if (prev) {
			prev.addEventListener('click', function () {
				go(current - 1);
			});
		}
		if (next) {
			next.addEventListener('click', function () {
				go(current + 1);
			});
		}
		dots.forEach(function (dot, index) {
			dot.addEventListener('click', function () {
				go(index);
			});
		});

		if (pause) {
			pause.addEventListener('click', function () {
				held = !held;
				pause.setAttribute('aria-pressed', held ? 'true' : 'false');
				pause.setAttribute('aria-label', held ? pause.dataset.play : pause.dataset.pause);
				if (held) {
					stop();
				} else {
					start();
				}
			});
		}

		if (auto) {
			['pointerenter', 'focusin'].forEach(function (name) {
				slider.addEventListener(name, stop);
			});
			['pointerleave', 'focusout'].forEach(function (name) {
				slider.addEventListener(name, start);
			});
			// Nothing moves while the slider is off screen.
			new IntersectionObserver(function (entries) {
				onScreen = entries[0].isIntersecting;
				start();
			}, { threshold: 0 }).observe(slider);
		}

		setCurrent(0);
		slider.classList.add('is-ready');
	});
})();

/* Videos made with the Zola Builder. YouTube and Vimeo are not contacted until the visitor asks for the video; with no script the cover is a link to the video's own page. */
(function () {
	const slow = window.matchMedia('(prefers-reduced-motion: reduce)');
	const inBuilder = function (element) {
		return !! element.closest('[data-zb-id]');
	};

	document.querySelectorAll('.zola-el-video--embed > .zola-el-video__start:not([data-zola-lightbox])').forEach(function (start) {
		// Inside the builder a click picks the element, so leave the cover as it is.
		if (inBuilder(start) || ! start.dataset.embed) {
			return;
		}
		start.addEventListener('click', function (event) {
			// Let the visitor still open the video's own page in a tab of their own.
			if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button > 0) {
				return;
			}
			event.preventDefault();
			const frame = document.createElement('iframe');
			frame.className = 'zola-el-video__frame';
			frame.title = start.dataset.title || '';
			frame.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';
			frame.allowFullscreen = true;
			frame.src = start.dataset.embed;
			start.replaceWith(frame);
			frame.focus();
		});
	});

	document.querySelectorAll('.zola-el-video__media[data-autoplay]').forEach(function (video) {
		// Nothing starts on its own for anyone who asked for less movement.
		if (inBuilder(video) || slow.matches) {
			return;
		}
		video.muted = true;
		// It starts once it is on screen and stops again when it leaves, so nothing plays out of sight.
		new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (! entry.isIntersecting) {
					video.pause();
					return;
				}
				const playing = video.play();
				if (playing && playing.catch) {
					playing.catch(function () {});
				}
			});
		}, { threshold: 0.25 }).observe(video);
	});
})();

/* Posts: "Load more" asks the server for the next page of cards and adds them
   below. Without this script the same element is a plain link to that page. */
(function () {
	document.querySelectorAll('.zola-el-posts__more').forEach(function (link) {
		// In the builder a click selects the element instead.
		if (link.closest('[data-zb-id]')) {
			return;
		}
		link.addEventListener('click', function (event) {
			// Let the visitor open the next page in its own tab if they ask for that.
			if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button > 0) {
				return;
			}
			event.preventDefault();
			const list = link.closest('.zola-el-posts, .zola-el-products');
			const grid = list && list.querySelector('.post-grid, ul.products');
			if (!grid || link.getAttribute('aria-busy') === 'true') {
				return;
			}
			const next = Number(link.dataset.page) + 1;
			// Built this way so it also works where the REST address itself carries a query.
			const ask = new URL(link.dataset.url, window.location.href);
			ask.searchParams.set('index', link.dataset.index);
			ask.searchParams.set('page', String(next));
			link.setAttribute('aria-busy', 'true');
			fetch(ask.toString(), { credentials: 'same-origin' }).then(function (response) {
				return response.ok ? response.json() : Promise.reject(response.status);
			}).then(function (result) {
				// The markup is what the server would have printed for that page itself.
				const box = document.createElement('div');
				box.innerHTML = result.html || '';
				const cards = Array.prototype.slice.call(box.children);
				cards.forEach(function (card) {
					grid.appendChild(card);
				});
				link.dataset.page = String(next);
				link.removeAttribute('aria-busy');
				if (!cards.length || next >= Number(result.pages || link.dataset.pages)) {
					// Focus would be lost with the button, so it moves to the first new card.
					const first = cards.length ? cards[0].querySelector('a') : null;
					link.remove();
					if (first) {
						first.setAttribute('tabindex', '-1');
						first.focus();
					}
					return;
				}
				const address = new URL(link.href, window.location.href);
				address.searchParams.set(link.dataset.var, String(next + 1));
				link.href = address.toString();
			}).catch(function () {
				window.location.href = link.href;
			});
		});
	});
})();

/* The floating back-to-top button: hidden until the page has been scrolled a
   screen down. Without this script it simply stays in the corner. */
(function () {
	const button = document.querySelector('.zola-to-top');
	if (!button) {
		return;
	}
	document.documentElement.classList.add('js-to-top');
	let waiting = false;
	function update() {
		waiting = false;
		button.classList.toggle('is-shown', window.scrollY > window.innerHeight * 0.6);
	}
	window.addEventListener('scroll', function () {
		if (!waiting) {
			waiting = true;
			window.requestAnimationFrame(update);
		}
	}, { passive: true });
	update();
})();
