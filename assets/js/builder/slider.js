/*
 * Zola Builder: sliders (inc/builder/slides.php). Swiping and scrolling need no
 * script; this adds the arrows, the dots, fading, dragging with the mouse and
 * moving on its own.
 *
 * In the builder it runs too, so the slider looks as it will on the page, but
 * nothing moves on its own there. The editor sends "zola:drawn" when it has put
 * new elements in the page, and "zola:show" from the element it is on.
 */
(function () {
	'use strict';

	const slow = window.matchMedia('(prefers-reduced-motion: reduce)');

	function setUp(slider) {
		const track = slider.querySelector(':scope > .zola-el-slider__track');
		const slides = track ? Array.from(track.children) : [];
		if (slides.length < 2 || slider.classList.contains('is-ready')) {
			return;
		}

		const editing = !! slider.closest('[data-zb-id]');
		const fade = slider.classList.contains('zola-el-slider--fade');
		const upright = slider.classList.contains('zola-el-slider--vertical');
		const dots = Array.from(slider.querySelectorAll(':scope > .zola-el-slider__controls .zola-el-slider__dot'));
		const now = slider.querySelector(':scope > .zola-el-slider__controls .zola-el-slider__now');
		const prev = slider.querySelector(':scope > .zola-el-slider__arrow--prev');
		const next = slider.querySelector(':scope > .zola-el-slider__arrow--next');
		const pause = slider.querySelector(':scope > .zola-el-slider__controls .zola-el-slider__pause');
		const loop = slider.dataset.loop === '1';
		const wait = Math.min(30, Math.max(2, parseInt(slider.dataset.interval, 10) || 5)) * 1000;
		const auto = slider.classList.contains('zola-el-slider--autoplay') && !slow.matches && !editing;
		let current = 0;
		let timer = 0;
		let held = false;
		let onScreen = true;

		// Slides sit to the right of the first one, to its left in a right-to-left language, or below it.
		function offset(index) {
			return upright ? slides[index].offsetTop - slides[0].offsetTop : slides[index].offsetLeft - slides[0].offsetLeft;
		}

		// The last slide that can still reach the start of the strip.
		function lastIndex() {
			if (fade) {
				return slides.length - 1;
			}
			const room = upright ? track.scrollHeight - track.clientHeight : track.scrollWidth - track.clientWidth;
			let last = 0;
			for (let i = 0; i < slides.length; i++) {
				if (Math.abs(offset(i)) <= room + 1) {
					last = i;
				}
			}
			return last;
		}

		function setCurrent(index) {
			const last = lastIndex();
			current = index;
			slides.forEach(function (slide, position) {
				slide.classList.toggle('is-current', position === index);
			});
			dots.forEach(function (dot, position) {
				// With several slides at a time the last ones never come to the start, so they need no dot.
				dot.hidden = position > last;
				dot.classList.toggle('is-active', position === index);
				if (position === index) {
					dot.setAttribute('aria-current', 'true');
				} else {
					dot.removeAttribute('aria-current');
				}
			});
			if (now) {
				now.textContent = String(index + 1);
			}
			if (!loop) {
				if (prev) {
					prev.disabled = index <= 0;
				}
				if (next) {
					next.disabled = index >= last;
				}
			}
		}

		// Unless told to jump, the stylesheet decides whether it glides.
		function go(index, jump) {
			const last = lastIndex();
			if (index > last) {
				index = loop && !jump ? 0 : last;
			} else if (index < 0) {
				index = loop ? last : 0;
			}
			if (fade) {
				setCurrent(index);
			} else {
				track.scrollTo({ [upright ? 'top' : 'left']: offset(index), behavior: jump ? 'instant' : 'auto' });
			}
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
		if (!fade) {
			const shown = new Set();
			const watcher = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					const index = slides.indexOf(entry.target);
					entry.target.classList.toggle('is-shown', entry.isIntersecting);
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
			// How many fit changes with the width.
			new ResizeObserver(function () {
				setCurrent(Math.min(current, lastIndex()));
			}).observe(track);
		}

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

		// Where nothing scrolls, the arrow keys and a swipe still move it.
		if (fade || upright) {
			track.addEventListener('keydown', function (event) {
				const back = upright ? 'ArrowUp' : 'ArrowLeft';
				const ahead = upright ? 'ArrowDown' : 'ArrowRight';
				if (event.target === track && (event.key === back || event.key === ahead)) {
					event.preventDefault();
					go(current + ((event.key === ahead) !== (!upright && getComputedStyle(track).direction === 'rtl') ? 1 : -1));
				}
			});
		}
		if (fade && !editing) {
			let from = null;
			track.addEventListener('pointerdown', function (event) {
				from = 'touch' === event.pointerType || slider.dataset.drag ? event.clientX : null;
			});
			track.addEventListener('pointerup', function (event) {
				const moved = null === from ? 0 : event.clientX - from;
				from = null;
				if (Math.abs(moved) > 40) {
					go(current + ((moved < 0) !== (getComputedStyle(track).direction === 'rtl') ? 1 : -1));
				}
			});
		}

		// The mouse drags the strip as a finger does.
		if (slider.dataset.drag && !fade && !editing) {
			let from = null;
			let moved = 0;
			track.addEventListener('pointerdown', function (event) {
				if ('mouse' !== event.pointerType || event.button !== 0 || event.target.closest('input, textarea, select')) {
					return;
				}
				from = { at: upright ? event.clientY : event.clientX, scroll: upright ? track.scrollTop : track.scrollLeft, index: current };
				moved = 0;
			});
			window.addEventListener('pointermove', function (event) {
				if (!from) {
					return;
				}
				moved = (upright ? event.clientY : event.clientX) - from.at;
				if (Math.abs(moved) > 5) {
					slider.classList.add('is-dragging');
					track[upright ? 'scrollTop' : 'scrollLeft'] = from.scroll - moved;
				}
			});
			window.addEventListener('pointerup', function () {
				if (!from) {
					return;
				}
				const began = from.index;
				from = null;
				if (!slider.classList.contains('is-dragging')) {
					return;
				}
				slider.classList.remove('is-dragging');
				if (!slider.classList.contains('zola-el-slider--free')) {
					// To the nearest slide, or at least one on from where it was.
					const at = Math.abs(upright ? track.scrollTop : track.scrollLeft);
					let nearest = 0;
					for (let i = 0; i <= lastIndex(); i++) {
						if (Math.abs(Math.abs(offset(i)) - at) < Math.abs(Math.abs(offset(nearest)) - at)) {
							nearest = i;
						}
					}
					const ahead = (moved < 0) !== (!upright && getComputedStyle(track).direction === 'rtl');
					go(nearest === began && Math.abs(moved) > 40 ? Math.max(0, Math.min(lastIndex(), began + (ahead ? 1 : -1))) : nearest);
				}
			});
			// Letting go over a link is the end of the drag, not a click on it.
			track.addEventListener('click', function (event) {
				if (Math.abs(moved) > 5) {
					event.preventDefault();
					event.stopPropagation();
				}
				moved = 0;
			}, true);
			track.addEventListener('dragstart', function (event) {
				event.preventDefault();
			});
		}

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

		// The editor is on something inside: go to its slide.
		slider.addEventListener('zola:show', function (event) {
			const index = slides.findIndex(function (slide) {
				return slide.contains(event.target);
			});
			if (index >= 0 && !slides[index].classList.contains('is-shown')) {
				go(index, true);
			}
		});

		setCurrent(0);
		slider.classList.add('is-ready');
	}

	function setUpAll() {
		document.querySelectorAll('.zola-el-slider').forEach(setUp);
	}

	setUpAll();
	document.addEventListener('zola:drawn', setUpAll);
})();
