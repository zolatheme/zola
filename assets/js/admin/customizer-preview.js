/**
 * The page in the Customizer's frame: redraws the parts a change touches, shows
 * a color or a slider at once, puts pencils on what can be changed, and keeps
 * open what the open section is about (the mobile menu, a dropdown, the header
 * after scrolling).
 *
 * What to redraw and where the pencils go comes from inc/admin/customizer/live.php.
 *
 * @package Zola
 */
(function (api) {
	'use strict';

	const config = window.zolaCustomizerPreview;
	if (!api || !api.selectiveRefresh || !config) {
		return;
	}

	const refresh = api.selectiveRefresh;
	const root = document.documentElement;
	const nothing = function () {};
	const variables = new Set();
	let shown = '';
	let openItem = null;

	// A part is redrawn and has no pencil of its own; a pencil opens an option and redraws nothing.
	const Part = refresh.Partial.extend({ ready: nothing, createEditShortcutForPlacement: nothing });
	const Pencil = refresh.Partial.extend({ isRelatedSetting: function () { return false; } });
	refresh.partialConstructor.zola_part = Part;
	refresh.partialConstructor.zola_pencil = Pencil;

	/* ---------- at once ---------- */

	Object.keys(config.vars).forEach(function (id) {
		api(id, function (setting) {
			setting.bind(function (value) {
				config.vars[id].forEach(function (entry) {
					const parts = entry.split(' ');
					if ('' === value || null === value || false === value) {
						root.style.removeProperty(parts[0]);
						return;
					}
					root.style.setProperty(parts[0], value + (parts[1] || ''));
					variables.add(parts[0]);
				});
			});
		});
	});

	Object.keys(config.classes).forEach(function (id) {
		api(id, function (setting) {
			setting.bind(function (value, before) {
				const name = config.classes[id];
				if (!name.endsWith('--')) {
					document.body.classList.toggle(name, Boolean(value));
					return;
				}
				document.body.classList.remove(name + before);
				document.body.classList.add(name + value);
			});
		});
	});

	/* ---------- parts drawn again ---------- */

	/** The header was replaced, and what theme.js did to the old one with it. */
	function headerChanged() {
		const header = document.querySelector('.site-header--builder');
		if (header) {
			document.body.classList.toggle('zola-nonsticky-header', header.classList.contains('site-header--flow'));
		}
		document.dispatchEvent(new CustomEvent('zola:header-changed', { detail: { menu: 'menu' === shown } }));
		show(false);
	}

	refresh.bind('partial-content-rendered', function (placement) {
		const part = placement.partial;
		const container = placement.container && placement.container[0];
		if ('zola_css' === part.id) {
			// The stylesheet says it now.
			variables.forEach(function (name) {
				root.style.removeProperty(name);
			});
			variables.clear();
			return;
		}
		if ('zola_cookie' === part.id && container) {
			container.hidden = false;
		}
		if (part.extended(Part) && container) {
			refresh.partial.each(function (pencil) {
				if (pencil.extended(Pencil)) {
					pencil.placements().forEach(function (place) {
						if (container.contains(place.container[0])) {
							pencil.createEditShortcutForPlacement(place);
						}
					});
				}
			});
		}
		if ('zola_header' === part.id || 0 === part.id.indexOf('nav_menu_instance')) {
			headerChanged();
		}
	});

	/* ---------- what the open section is about ---------- */

	/**
	 * Show it, or put the page back.
	 *
	 * @param {boolean} scroll Whether the page may be scrolled: not while an option is being changed.
	 */
	function show(scroll) {
		if (openItem) {
			openItem.classList.remove('is-submenu-open');
			openItem = null;
		}
		if ('dropdown' === shown) {
			openItem = document.querySelector('.site-header-builder__device--desktop .site-nav > .menu > .menu-item-has-children');
			if (openItem) {
				openItem.classList.add('is-submenu-open');
			}
		}
		if (scroll) {
			window.scrollTo(0, 'sticky' === shown ? 320 : 0);
		}
	}

	api.bind('preview-ready', function () {
		api.preview.bind('active', function () {
			api.preview.send('zola-page', config.page);
		});
		api.preview.bind('zola-show', function (what) {
			const before = shown;
			shown = what;
			if (before !== what) {
				document.dispatchEvent(new CustomEvent('zola:header-changed', { detail: { menu: 'menu' === shown } }));
				show('sticky' === before || 'sticky' === what);
			}
		});
	});

	// The frame gets its width a moment after the section opens.
	window.addEventListener('resize', function () {
		if ('menu' === shown && !document.body.classList.contains('zola-mobile-menu-is-open')) {
			headerChanged();
		}
	});
}(window.wp && window.wp.customize));
