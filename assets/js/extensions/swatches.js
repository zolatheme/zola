/* Swatches: buttons that stand in for the shop's choice lists on a product
   page, and colours under products in lists that show that choice's picture.
   The shop's own select stays in the form: a click chooses there and tells the
   shop's script, which still decides what can be bought. */
(function () {
	'use strict';

	function setup(group) {
		const form = group.closest('form') || document;
		const select = form.querySelector('select[id="' + CSS.escape(group.dataset.for) + '"]');
		if (!select) {
			return;
		}
		const buttons = Array.prototype.slice.call(group.querySelectorAll('.zola-swatch'));
		group.hidden = false;
		select.classList.add('zola-swatches__select');
		select.setAttribute('tabindex', '-1');
		select.setAttribute('aria-hidden', 'true');

		function sync() {
			const options = {};
			Array.prototype.forEach.call(select.options, function (option) {
				if (option.value) {
					options[option.value] = option;
				}
			});
			let focusable = null;
			buttons.forEach(function (button) {
				const option = options[button.dataset.value];
				const chosen = select.value === button.dataset.value;
				// The shop takes away choices no product has, and marks those that fit the others with "enabled".
				button.hidden = !option;
				button.classList.toggle('is-unavailable', !!option && (option.disabled || (option.className !== '' && !option.classList.contains('enabled'))));
				button.setAttribute('aria-checked', chosen ? 'true' : 'false');
				button.tabIndex = -1;
				if (chosen) {
					focusable = button;
				}
			});
			(focusable || buttons.find(function (button) { return !button.hidden; }) || buttons[0]).tabIndex = 0;
		}

		function choose(button) {
			select.value = select.value === button.dataset.value ? '' : button.dataset.value;
			select.dispatchEvent(new Event('change', { bubbles: true }));
			sync();
		}

		group.addEventListener('click', function (event) {
			const button = event.target.closest('.zola-swatch');
			if (button) {
				choose(button);
			}
		});
		// One stop in the tab order; the arrow keys move between the choices, as in a radio group.
		group.addEventListener('keydown', function (event) {
			const shown = buttons.filter(function (button) { return !button.hidden; });
			const index = shown.indexOf(document.activeElement);
			const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];
			if (index < 0 || !step) {
				return;
			}
			event.preventDefault();
			const next = shown[(index + step + shown.length) % shown.length];
			next.focus();
			choose(next);
		});
		select.addEventListener('change', sync);
		// The shop's script speaks through jQuery events when it changes what can be chosen.
		if (window.jQuery) {
			window.jQuery(select.form || form).on('woocommerce_update_variation_values reset_data', function () {
				window.setTimeout(sync, 0);
			});
		}
		sync();
	}

	function setupAll(root) {
		root.querySelectorAll('.zola-swatches[data-for]').forEach(function (group) {
			if (!group.dataset.ready) {
				group.dataset.ready = '1';
				setup(group);
			}
		});
	}

	// In lists: pointing at a colour shows that choice's picture on the card.
	function card(link) {
		const item = link.closest('li.product, .product');
		return item ? item.querySelector('img:not(.zola-swatch__img)') : null;
	}
	function show(link) {
		const image = card(link);
		if (!image || !link.dataset.image) {
			return;
		}
		if (!image.dataset.zolaSrc) {
			image.dataset.zolaSrc = image.getAttribute('src') || '';
			image.dataset.zolaSrcset = image.getAttribute('srcset') || '';
		}
		image.setAttribute('src', link.dataset.image);
		image.setAttribute('srcset', link.dataset.srcset || '');
	}
	function restore(link) {
		const image = card(link);
		if (image && image.dataset.zolaSrc !== undefined) {
			image.setAttribute('src', image.dataset.zolaSrc);
			image.setAttribute('srcset', image.dataset.zolaSrcset);
		}
	}
	['mouseover', 'focusin'].forEach(function (type) {
		document.addEventListener(type, function (event) {
			const link = event.target.closest && event.target.closest('.zola-swatches--list .zola-swatch');
			if (link) {
				show(link);
			}
		});
	});
	['mouseout', 'focusout'].forEach(function (type) {
		document.addEventListener(type, function (event) {
			const link = event.target.closest && event.target.closest('.zola-swatches--list .zola-swatch');
			if (link && !link.contains(event.relatedTarget)) {
				restore(link);
			}
		});
	});

	setupAll(document);
	// Products added by Load more or the filters, and the one in the quick view.
	['zola:more', 'zola:drawn'].forEach(function (type) {
		document.addEventListener(type, function () {
			setupAll(document);
		});
	});
})();
