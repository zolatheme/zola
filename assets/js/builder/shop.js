/* Zola Builder shop elements: the Product Gallery's thumbnails and the picture of the choice made, the lines of
   Product Deal Tiers, Estimated Delivery, Buy Now's quantity and Free Shipping. What is drawn after the page has
   loaded (the editor, the quick view) says so with "zola:drawn". */
(function () {
	'use strict';

	function setUpGallery(gallery) {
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
	}

	// Estimated Delivery: the dates, worked out here from the days and cut-off time, so a cached page is never out of date.
	function setUpDelivery(box) {
		const min = Number(box.dataset.min) || 0;
		const max = Math.max(min, Number(box.dataset.max) || 0);
		const clock = (box.dataset.cutoff || '').split(':').map(Number);
		const cutoff = clock.length === 2 ? clock[0] * 60 + clock[1] : 1440; // In minutes; without one an order leaves the same day.
		const off = (box.dataset.off || '').split(',').filter(Boolean).map(Number);
		const holidays = (box.dataset.holidays || '').split(',');
		const offset = Number(box.dataset.offset) || 0;
		const dates = box.querySelector('.zola-el-delivery__dates');
		const timer = box.querySelector('.zola-el-delivery__timer');
		let format;
		try {
			format = new Intl.DateTimeFormat(box.dataset.lang || undefined, { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' });
		} catch (error) {
			format = new Intl.DateTimeFormat(undefined, { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' });
		}

		// Dates are kept as UTC values holding the site's local time. A holiday is a date, or a month and day of every year.
		function working(day) {
			const date = day.toISOString().slice(0, 10);
			return !off.includes(day.getUTCDay()) && !holidays.includes(date) && !holidays.includes(date.slice(5));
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
			const minute = now.getUTCHours() * 60 + now.getUTCMinutes();
			const leaves = minute < cutoff && working(today);
			const ship = leaves ? today : after(today, 1);
			const from = after(ship, min);
			const to = after(ship, max);
			if (dates) {
				dates.textContent = min === max ? format.format(from) : (format.formatRange ? format.formatRange(from, to) : format.format(from) + ' – ' + format.format(to));
			}
			if (timer && box.dataset.timer) {
				const left = cutoff - minute;
				timer.textContent = leaves ? box.dataset.timer.replace('{time}', box.dataset.hours.replace('{h}', String(Math.floor(left / 60))).replace('{m}', String(left % 60))) : '';
			}
		}
		draw();
		box.classList.add('is-ready');
		window.setInterval(draw, 60000);
	}

	function setUpAll() {
		[['[data-zola-gallery]', setUpGallery], ['[data-zola-delivery]', setUpDelivery]].forEach(function (part) {
			document.querySelectorAll(part[0] + ':not([data-zola-set])').forEach(function (element) {
				element.dataset.zolaSet = '';
				part[1](element);
			});
		});
	}
	setUpAll();
	document.addEventListener('zola:drawn', setUpAll);

	// The quantity in the cart form beside an element.
	function quantity(element) {
		return (element.closest('.product') || document).querySelector('form.cart input.qty');
	}

	// Buy Now sends the quantity chosen in the cart form.
	document.addEventListener('submit', function (event) {
		if (event.target.matches('[data-zola-buy-now]')) {
			const chosen = quantity(event.target);
			if (chosen && Number(chosen.value) > 0) {
				event.target.querySelector('input[name="quantity"]').value = chosen.value;
			}
		}
	});

	// A line of Product Deal Tiers chooses its quantity there, and the line the quantity is in is marked.
	document.addEventListener('click', function (event) {
		const pick = event.target.closest && event.target.closest('[data-zola-pick]');
		const field = pick && quantity(pick);
		if (field) {
			field.value = field.max && Number(field.max) < Number(pick.dataset.zolaPick) ? field.max : pick.dataset.zolaPick;
			field.dispatchEvent(new Event('change', { bubbles: true }));
		}
	});
	document.addEventListener('change', function (event) {
		if (!event.target.matches || !event.target.matches('form.cart input.qty')) {
			return;
		}
		(event.target.closest('.product') || document).querySelectorAll('.zola-el-deal-tiers').forEach(function (table) {
			let reached = null;
			table.querySelectorAll('[data-zola-pick]').forEach(function (pick) {
				pick.removeAttribute('aria-pressed');
				reached = Number(pick.dataset.zolaPick) <= Number(event.target.value) ? pick : reached;
			});
			if (reached) {
				reached.setAttribute('aria-pressed', 'true');
			}
		});
	});
})();

/* Free Shipping: the bars follow the cart's total, which the shop's cart fragments bring after an item is added. */
(function () {
	'use strict';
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
		document.querySelectorAll('[data-zola-free-shipping]').forEach(function (box) {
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
	document.addEventListener('zola:drawn', update);
})();
