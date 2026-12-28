/* Zola Builder: countdowns, maps and hotspot images. Loaded only on pages that use them. */
(function () {
	'use strict';

	// Inside the builder a click picks an element, so nothing here takes over there.
	var inBuilder = function (element) {
		return !! element.closest('[data-zb-id]');
	};

	/* Countdowns keep ticking from the visitor's clock, so a cached page is still right. */
	var countdowns = Array.prototype.filter.call(document.querySelectorAll('.zola-el-countdown[data-end]'), function (box) {
		return ! inBuilder(box);
	});
	var pad = function (number) {
		return number < 10 ? '0' + number : String(number);
	};
	var tick = function () {
		var now = Date.now();
		countdowns = countdowns.filter(function (box) {
			var left = Math.max(0, Math.floor((Number(box.dataset.end) - now) / 1000));
			var values = {
				days: Math.floor(left / 86400),
				hours: Math.floor((left % 86400) / 3600),
				minutes: Math.floor((left % 3600) / 60),
				seconds: left % 60
			};
			box.querySelectorAll('[data-unit]').forEach(function (cell) {
				var value = values[cell.dataset.unit];
				var text = 'days' === cell.dataset.unit ? String(value) : pad(value);
				if (cell.textContent !== text) {
					cell.textContent = text;
				}
			});
			if (left > 0) {
				return true;
			}
			box.classList.add('is-done');
			box.querySelector('.zola-el-countdown__units').hidden = true;
			box.querySelector('.zola-el-countdown__done').hidden = false;
			return false;
		});
		if (countdowns.length) {
			window.setTimeout(tick, 1000 - (Date.now() % 1000));
		}
	};
	if (countdowns.length) {
		tick();
	}

	/* Maps: nothing is asked of the map service until the visitor wants the map. */
	document.querySelectorAll('.zola-el-map__start[data-embed]').forEach(function (start) {
		if (inBuilder(start)) {
			return;
		}
		start.addEventListener('click', function (event) {
			// The visitor can still open the map in a tab of their own.
			if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button > 0) {
				return;
			}
			event.preventDefault();
			var frame = document.createElement('iframe');
			frame.className = 'zola-el-map__frame';
			frame.title = start.dataset.title || '';
			frame.referrerPolicy = 'no-referrer-when-downgrade';
			frame.src = start.dataset.embed;
			start.replaceWith(frame);
			frame.focus();
		});
	});

	/* Forms are sent in place; with no script they post and come back to the page. */
	document.querySelectorAll('form.zola-el-form').forEach(function (form) {
		if (inBuilder(form) || ! window.fetch || ! window.FormData) {
			return;
		}
		var status = form.querySelector('.zola-el-form__status');
		var button = form.querySelector('button[type="submit"]');
		var show = function (text, sent) {
			status.textContent = text;
			status.classList.toggle('is-sent', sent);
			status.classList.toggle('is-error', ! sent);
		};

		/* Fields that wait for the answer to one before them, in the order they come. */
		var waiting = Array.prototype.slice.call(form.querySelectorAll('[data-when]'));
		var ask = function () {
			waiting.forEach(function (field) {
				var number = field.getAttribute('data-when');
				var wanted = field.getAttribute('data-is');
				var asked = Array.prototype.some.call(form.querySelectorAll('[name="field_' + number + '"], [name="field_' + number + '[]"]'), function (control) {
					var given = ! control.disabled && ( ! /^(radio|checkbox)$/.test(control.type) || control.checked) ? control.value.trim() : '';
					return wanted ? wanted === given : !! given;
				});
				field.hidden = ! asked;
				field.querySelectorAll('[name]').forEach(function (control) {
					control.disabled = ! asked;
					control.required = asked && control.hasAttribute('data-required');
				});
			});
		};
		if (waiting.length) {
			form.addEventListener('input', ask);
			ask();
		}

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			if ('true' === button.getAttribute('aria-busy')) {
				return;
			}
			button.setAttribute('aria-busy', 'true');
			fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Zola-Form': '1' }, credentials: 'same-origin' })
				.then(function (response) {
					return response.json();
				})
				.then(function (answer) {
					if (answer.goto) {
						window.location.assign(answer.goto);
						return;
					}
					show(answer.message || '', !! answer.ok);
					if (answer.ok) {
						form.reset();
						ask();
					}
				})
				.catch(function () {
					// The plain post still works when the request in place cannot be made.
					form.submit();
				})
				.finally(function () {
					button.removeAttribute('aria-busy');
				});
		});
	});

	/* Hotspots: one card open at a time, closed again with Escape or a click elsewhere. */
	var points = Array.prototype.filter.call(document.querySelectorAll('.zola-el-hotspot__point'), function (point) {
		return ! inBuilder(point);
	});
	if (! points.length) {
		return;
	}
	points.forEach(function (point) {
		point.addEventListener('toggle', function () {
			if (! point.open) {
				return;
			}
			point.parentElement.querySelectorAll(':scope > .zola-el-hotspot__point[open]').forEach(function (other) {
				if (other !== point) {
					other.open = false;
				}
			});
		});
	});
	document.addEventListener('keydown', function (event) {
		if ('Escape' !== event.key) {
			return;
		}
		points.forEach(function (point) {
			if (point.open) {
				point.open = false;
				if (point.contains(document.activeElement)) {
					point.querySelector('summary').focus();
				}
			}
		});
	});
	document.addEventListener('click', function (event) {
		points.forEach(function (point) {
			if (point.open && ! point.contains(event.target)) {
				point.open = false;
			}
		});
	});
})();
