/* The sticky Add to cart bar: shown once the product's own form has scrolled
   above the screen, hidden again when it comes back. "Choose options" takes the
   visitor to the product's choices. */
(function () {
	'use strict';
	const bar = document.querySelector('[data-zola-sticky-cart]');
	const form = document.querySelector('.summary form.cart, .zola-el-product-add-to-cart form.cart, form.cart:not(.zola-sticky-cart__form)');
	if (!bar || !form || !('IntersectionObserver' in window)) {
		return;
	}
	function toggle(shown) {
		bar.classList.toggle('is-shown', shown);
		document.body.classList.toggle('zola-sticky-cart-shown', shown);
	}
	new IntersectionObserver(function (entries) {
		const entry = entries[0];
		// Only once the form is above the screen, not before the visitor has reached it.
		toggle(!entry.isIntersecting && entry.boundingClientRect.top < 0);
	}).observe(form);

	const choose = bar.querySelector('.zola-sticky-cart__choose');
	if (choose) {
		choose.addEventListener('click', function (event) {
			event.preventDefault();
			form.scrollIntoView({ block: 'center', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
			const first = form.querySelector('.zola-swatch[tabindex="0"]:not([hidden]), select:not([aria-hidden="true"]), input:not([type="hidden"]), button');
			if (first) {
				first.focus({ preventScroll: true });
			}
		});
	}
})();
