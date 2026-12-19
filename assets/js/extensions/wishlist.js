/* The wishlist: kept in the visitor's browser. Add to Wishlist buttons, the count in the header and the list in its panel. */
(function () {
	'use strict';
	const text = window.zolaWishlist || {};
	const key = 'zola-wishlist';
	let live = null;

	function read() {
		try {
			const list = JSON.parse(window.localStorage.getItem(key) || '[]');
			return Array.isArray(list) ? list.map(Number).filter(function (id) {
				return id > 0;
			}).slice(0, 50) : [];
		} catch (error) {
			return [];
		}
	}

	function write(list) {
		try {
			window.localStorage.setItem(key, JSON.stringify(list));
		} catch (error) {
			// Private browsing may refuse; the page still works for this visit.
		}
		update(list);
	}

	function say(message) {
		if (!live) {
			live = document.createElement('div');
			live.className = 'screen-reader-text';
			live.setAttribute('role', 'status');
			document.body.appendChild(live);
		}
		live.textContent = message;
	}

	function update(list) {
		document.querySelectorAll('[data-zola-wishlist]').forEach(function (button) {
			const on = list.includes(Number(button.dataset.zolaWishlist));
			button.classList.toggle('is-saved', on);
			const label = button.querySelector('.zola-el-wishlist__label');
			if (label) {
				label.textContent = on ? (button.dataset.textRemove || text.remove) : (button.dataset.textAdd || text.add);
			}
		});
		document.querySelectorAll('.zola-wishlist-count').forEach(function (count) {
			count.textContent = String(list.length);
			count.hidden = list.length === 0;
		});
		document.querySelectorAll('[data-zola-wishlist-list]').forEach(function (box) {
			if (box.dataset.loaded) {
				box.querySelectorAll('.zola-wishlist__item').forEach(function (item) {
					if (!list.includes(Number(item.dataset.id))) {
						item.remove();
					}
				});
				showEmpty(box, list);
			}
		});
	}

	function showEmpty(box, list) {
		const empty = box.querySelector('.zola-wishlist__empty');
		if (empty) {
			empty.hidden = list.length > 0;
		}
	}

	function toggle(id) {
		const list = read();
		const at = list.indexOf(id);
		if (at === -1) {
			list.unshift(id);
			say(text.added);
		} else {
			list.splice(at, 1);
			say(text.removed);
		}
		write(list.slice(0, 50));
	}

	// The list in a panel is drawn by the server when the panel first opens.
	function load(box) {
		const list = read();
		box.dataset.loaded = '1';
		const items = box.querySelector('.zola-wishlist__items');
		showEmpty(box, list);
		if (!list.length || !items || !text.route) {
			return;
		}
		box.setAttribute('aria-busy', 'true');
		window.fetch(text.route + (text.route.includes('?') ? '&' : '?') + 'ids=' + list.join(','), { credentials: 'same-origin' })
			.then(function (response) {
				return response.ok ? response.json() : Promise.reject(new Error(String(response.status)));
			})
			.then(function (data) {
				items.innerHTML = (data.items || []).map(function (item) {
					return item.html;
				}).join('');
				showEmpty(box, (data.items || []).map(function (item) {
					return item.id;
				}));
			})
			.catch(function () {
				items.innerHTML = '<li class="zola-wishlist__failed">' + (text.failed || '') + '</li>';
			})
			.finally(function () {
				box.removeAttribute('aria-busy');
			});
	}

	document.addEventListener('click', function (event) {
		const button = event.target.closest('[data-zola-wishlist]');
		if (button) {
			event.preventDefault();
			toggle(Number(button.dataset.zolaWishlist));
			return;
		}
		const remove = event.target.closest('[data-zola-wishlist-remove]');
		if (remove) {
			const list = read();
			const at = list.indexOf(Number(remove.dataset.zolaWishlistRemove));
			if (at !== -1) {
				list.splice(at, 1);
				say(text.removed);
				write(list);
			}
		}
	});

	document.querySelectorAll('[data-zola-wishlist-list]').forEach(function (box) {
		const panel = box.closest('[popover]');
		if (panel) {
			panel.addEventListener('toggle', function (event) {
				if (event.newState === 'open' && !box.dataset.loaded) {
					load(box);
				}
			});
		} else {
			load(box);
		}
	});

	// More products arrived on the page (Load more, infinite scroll): mark the saved ones.
	document.addEventListener('zola:more', function () {
		update(read());
	});

	// Another tab changed the list.
	window.addEventListener('storage', function (event) {
		if (event.key === key) {
			update(read());
		}
	});
	update(read());
})();
