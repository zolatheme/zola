/**
 * The Customizer's panel: offers an option only when it has a say, takes the
 * preview to a page that shows the open section, and says why an option does
 * not show.
 *
 * The rules come from inc/admin/customizer/live.php; the other side is
 * customizer-preview.js, in the frame.
 *
 * @package Zola
 */
(function (wp) {
	'use strict';

	const api = wp && wp.customize;
	const config = window.zolaCustomizer;
	if (!api || !config) {
		return;
	}

	// What each of these sections is about, and which parts of the page the others set.
	const states = { zola_header_mobile: 'menu', zola_header_dropdown: 'dropdown', zola_header_sticky: 'sticky' };
	const everywhere = ['title_tagline', 'zola_header_search'];
	let page = null;
	let state = '';
	let deviceBefore = '';

	function isOn(value) {
		return Boolean(value) && '0' !== value && 'false' !== value;
	}

	/* ---------- options that wait for another one ---------- */

	function holds(way) {
		return Object.keys(way).every(function (id) {
			const setting = api(id);
			const want = way[id];
			if (!setting) {
				return true;
			}
			const value = setting.get();
			if ('boolean' === typeof want) {
				return isOn(value) === want;
			}
			if (want.not) {
				return !want.not.map(String).includes(String(null === value ? '' : value));
			}
			return String(value) === String(want);
		});
	}

	Object.keys(config.needs).forEach(function (id) {
		api.control(id, function (control) {
			const ways = config.needs[id];
			const check = function () {
				return ways.some(holds);
			};
			const update = function () {
				control.active.set(check());
			};
			// The page in the frame says that every option is active: this has the last word.
			control.active.validate = check;
			ways.forEach(function (way) {
				Object.keys(way).forEach(function (setting) {
					api(setting, function (item) {
						item.bind(update);
					});
				});
			});
			update();
		});
	});

	/* ---------- a font that is not on this site ---------- */

	function link(url, text) {
		return url ? ' <a href="' + url.replace(/"/g, '%22') + '" target="_blank" rel="noopener">' + escape(text) + '</a>' : '';
	}

	function escape(text) {
		const box = document.createElement('span');
		box.textContent = text;
		return box.innerHTML;
	}

	function note(holder, code, message) {
		holder.notifications.remove(code);
		if (message) {
			holder.notifications.add(new api.Notification(code, { type: 'info', message: message }));
		}
	}

	config.fonts.controls.forEach(function (id) {
		api.control(id, function (control) {
			api('zola_typography_google_fonts_cdn', function (cdn) {
				const update = function () {
					const missing = !isOn(cdn.get()) && config.fonts.missing.includes(control.setting.get());
					note(control, 'zola_font', missing ? escape(config.text.fontMissing) + link(config.fonts.url, config.text.fontInstall) : '');
				};
				cdn.bind(update);
				control.setting.bind(update);
				update();
			});
		});
	});

	/* ---------- the page in the frame ---------- */

	/** Take the preview to a page of this kind, unless it shows one. */
	function goTo(kind) {
		if (page && config.pages[kind] && !page.kinds.includes(kind)) {
			api.previewer.previewUrl.set(config.pages[kind]);
		}
	}

	/** The parts of the page a section sets, as inc/builder/site-templates.php names them. */
	function partsOf(section) {
		if ('zola_header_panel' === section.panel() && !everywhere.includes(section.id)) {
			return ['header'];
		}
		return { zola_footer: ['footer'], zola_blog: ['archive', 'search', 'single'] }[section.id] || [];
	}

	/** Say so where a Block made in the builder draws what a section sets. */
	function noteDrawn(section) {
		const drawn = page && partsOf(section).map(function (part) { return page.drawn[part]; }).find(Boolean);
		note(section, 'zola_drawn', drawn ? escape(config.text.drawn.replace('%s', drawn.title)) + link(drawn.url, config.text.edit) : '');
	}

	/** Show what the open section is about, on a phone for the mobile menu. */
	function setState(next) {
		if ('menu' === next) {
			deviceBefore = api.previewedDevice.get();
			api.previewedDevice.set('mobile');
		} else if ('menu' === state && 'mobile' === api.previewedDevice.get()) {
			api.previewedDevice.set(deviceBefore);
		}
		state = next;
		api.previewer.send('zola-show', state);
	}

	api.bind('ready', function () {
		api.previewer.bind('zola-page', function (sent) {
			const first = !page;
			page = sent;
			api.section.each(noteDrawn);
			api.previewer.send('zola-show', state);
			if (first) {
				api.section.each(function (section) {
					if (section.expanded.get()) {
						goTo(config.pageOf.sections[section.id]);
					}
				});
			}
		});

		Object.keys(config.pageOf.sections).forEach(function (id) {
			api.section(id, function (section) {
				section.expanded.bind(function (isOpen) {
					if (isOpen) {
						goTo(config.pageOf.sections[id]);
					}
				});
			});
		});
		Object.keys(config.pageOf.settings).forEach(function (id) {
			api(id, function (setting) {
				setting.bind(function () {
					goTo(config.pageOf.settings[id]);
				});
			});
		});

		Object.keys(states).forEach(function (id) {
			api.section(id, function (section) {
				const update = function (isOpen) {
					if (isOpen) {
						setState(states[id]);
					} else if (state === states[id]) {
						setState('');
					}
				};
				section.expanded.bind(update);
				if (section.expanded.get()) {
					update(true);
				}
			});
		});
	});
}(window.wp));
