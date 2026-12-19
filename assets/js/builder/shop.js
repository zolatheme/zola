/* Zola Builder shop elements: the Product Gallery's thumbnails and the picture of the choice made, and Buy Now's quantity. */
(function () {
	'use strict';

	document.querySelectorAll('[data-zola-gallery]').forEach(function (gallery) {
		const strip = gallery.querySelector('.zola-el-product-gallery__slides');
		const thumbs = Array.from(gallery.querySelectorAll('.zola-el-product-gallery__thumb'));
		if (!strip) {
			return;
		}
		const slides = Array.from(strip.children);
		const still = window.matchMedia('(prefers-reduced-motion: reduce)');

		function mark(index) {
			thumbs.forEach(function (thumb, position) {
				thumb.classList.toggle('is-active', position === index);
				if (position === index) {
					thumb.setAttribute('aria-current', 'true');
				} else {
					thumb.removeAttribute('aria-current');
				}
			});
		}

		// A thumbnail scrolls the strip, not the page.
		thumbs.forEach(function (thumb, index) {
			thumb.addEventListener('click', function (event) {
				event.preventDefault();
				strip.scrollTo({ left: slides[index].offsetLeft - strip.offsetLeft, behavior: still.matches ? 'auto' : 'smooth' });
				mark(index);
			});
		});

		if ('IntersectionObserver' in window && thumbs.length) {
			const seen = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						mark(slides.indexOf(entry.target));
					}
				});
			}, { root: strip, threshold: 0.6 });
			slides.forEach(function (slide) {
				seen.observe(slide);
			});
		}

		// A product with choices: the shop's script says which choice was made; show its picture first.
		const first = slides[0] && slides[0].querySelector('img');
		const jq = window.jQuery;
		if (!first || !jq) {
			return;
		}
		const original = { src: first.getAttribute('src'), srcset: first.getAttribute('srcset') || '', sizes: first.getAttribute('sizes') || '', alt: first.getAttribute('alt') || '' };
		const scope = gallery.closest('.product') || document;
		jq(scope).on('found_variation', 'form.variations_form', function (event, variation) {
			if (!variation || !variation.image || !variation.image.src) {
				return;
			}
			first.setAttribute('src', variation.image.src);
			first.setAttribute('srcset', variation.image.srcset || '');
			first.setAttribute('sizes', variation.image.sizes || original.sizes);
			first.setAttribute('alt', variation.image.alt || original.alt);
			strip.scrollTo({ left: 0 });
			mark(0);
		});
		jq(scope).on('reset_image', 'form.variations_form', function () {
			first.setAttribute('src', original.src);
			first.setAttribute('srcset', original.srcset);
			first.setAttribute('sizes', original.sizes);
			first.setAttribute('alt', original.alt);
		});
	});
})();

/* Buy Now on a product page sends the quantity chosen in the cart form beside it. */
(function () {
	'use strict';
	document.querySelectorAll('[data-zola-buy-now]').forEach(function (form) {
		form.addEventListener('submit', function () {
			const scope = form.closest('.product') || document;
			const chosen = scope.querySelector('form.cart input.qty');
			const quantity = form.querySelector('input[name="quantity"]');
			if (chosen && quantity && Number(chosen.value) > 0) {
				quantity.value = chosen.value;
			}
		});
	});
})();

/* Estimated Delivery: the dates, worked out here from the site's days and cut-off time, so a cached page is never out of date. */
(function () {
	'use strict';
	document.querySelectorAll('[data-zola-delivery]').forEach(function (box) {
		const min = Number(box.dataset.min) || 0;
		const max = Math.max(min, Number(box.dataset.max) || 0);
		const cutoff = Number(box.dataset.cutoff) || 0;
		const weekdays = box.dataset.weekends === '1';
		const offset = Number(box.dataset.offset) || 0;
		const dates = box.querySelector('.zola-el-delivery__dates');
		const timer = box.querySelector('.zola-el-delivery__timer');
		let format;
		try {
			format = new Intl.DateTimeFormat(box.dataset.lang || undefined, { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' });
		} catch (error) {
			format = new Intl.DateTimeFormat(undefined, { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' });
		}

		// Dates are kept as UTC values holding the site's local time.
		function working(day) {
			return !weekdays || (day.getUTCDay() !== 0 && day.getUTCDay() !== 6);
		}
		function after(start, days) {
			const day = new Date(start.getTime());
			let counted = 0;
			while (counted < days) {
				day.setUTCDate(day.getUTCDate() + 1);
				if (working(day)) {
					counted++;
				}
			}
			return day;
		}
		function draw() {
			const now = new Date(Date.now() + offset * 60000);
			const today = new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate()));
			const late = now.getUTCHours() >= cutoff;
			const ship = new Date(today.getTime());
			if (late || !working(ship)) {
				do {
					ship.setUTCDate(ship.getUTCDate() + 1);
				} while (!working(ship));
			}
			const from = after(ship, min);
			const to = after(ship, max);
			if (dates) {
				dates.textContent = min === max ? format.format(from) : (format.formatRange ? format.formatRange(from, to) : format.format(from) + ' – ' + format.format(to));
			}
			if (timer && box.dataset.timer) {
				if (!late && working(today)) {
					const minutes = Math.max(0, Math.round((today.getTime() + cutoff * 3600000 - now.getTime()) / 60000));
					timer.textContent = box.dataset.timer.replace('{time}', box.dataset.hours.replace('{h}', String(Math.floor(minutes / 60))).replace('{m}', String(minutes % 60)));
				} else {
					timer.textContent = '';
				}
			}
		}
		draw();
		box.classList.add('is-ready');
		window.setInterval(draw, 60000);
	});
})();

/* Free Shipping: the bars follow the cart's total, which the shop's cart fragments bring after an item is added. */
(function () {
	'use strict';
	const boxes = document.querySelectorAll('[data-zola-free-shipping]');
	if (!boxes.length) {
		return;
	}
	function money(amount, state) {
		const decimals = Number(state.dataset.decimals) || 0;
		const parts = amount.toFixed(decimals).split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, state.dataset.th || '');
		return (state.dataset.format || '{n}').replace('{n}', parts.join(state.dataset.dec || '.'));
	}
	function update() {
		const state = document.querySelector('.zola-cart-state');
		if (!state) {
			return;
		}
		const total = parseFloat(state.dataset.total) || 0;
		boxes.forEach(function (box) {
			const min = parseFloat(box.dataset.min) || 0;
			const inner = box.querySelector('.zola-el-free-shipping__inner');
			const words = box.querySelector('.zola-el-free-shipping__text span');
			const bar = box.querySelector('.zola-el-free-shipping__bar');
			if (!inner || !words || min <= 0) {
				return;
			}
			const reached = total >= min;
			const percent = Math.min(100, Math.round(total / min * 100));
			inner.classList.toggle('is-reached', reached);
			inner.classList.toggle('is-empty', total <= 0);
			words.textContent = '';
			if (reached) {
				words.textContent = box.dataset.done || '';
			} else {
				const pieces = (box.dataset.left || '').split('{amount}');
				words.appendChild(document.createTextNode(pieces[0] || ''));
				const strong = document.createElement('strong');
				strong.textContent = money(min - total, state);
				words.appendChild(strong);
				words.appendChild(document.createTextNode(pieces.slice(1).join('{amount}')));
			}
			if (bar) {
				bar.setAttribute('aria-valuenow', String(percent));
				bar.firstElementChild.style.width = percent + '%';
			}
		});
	}
	if (window.jQuery) {
		window.jQuery(document.body).on('wc_fragments_refreshed wc_fragments_loaded added_to_cart removed_from_cart', update);
	}
	update();
})();
