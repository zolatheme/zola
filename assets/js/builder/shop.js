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
