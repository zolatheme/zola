/* Lightbox: pictures and videos from Zola Builder elements, shown larger over the page. Loaded only on pages that use it. */
(function () {
	'use strict';

	var dialog = document.querySelector('dialog.zola-lightbox');
	// Without a window to open, the links simply lead to the picture or the video's own page.
	if (! dialog || 'function' !== typeof dialog.showModal) {
		return;
	}

	var stage = dialog.querySelector('.zola-lightbox__stage');
	var caption = dialog.querySelector('.zola-lightbox__caption');
	var count = dialog.querySelector('.zola-lightbox__count');
	var prev = dialog.querySelector('.zola-lightbox__prev');
	var next = dialog.querySelector('.zola-lightbox__next');
	var close = dialog.querySelector('.zola-lightbox__close');
	var rtl = 'rtl' === document.documentElement.dir;
	var items = [];
	var index = 0;
	var opener = null;
	var swipeFrom = null;
	var swiped = false;

	// Inside the builder a click picks an element, so nothing here takes over there.
	var inBuilder = function (element) {
		return !! element.closest('[data-zb-id]');
	};

	// The links shown one after another: those of the same gallery, or the link alone.
	var setOf = function (link) {
		var group = link.closest('[data-zola-lightbox-group]');
		return group ? Array.prototype.slice.call(group.querySelectorAll('a[data-zola-lightbox]')) : [link];
	};

	var picture = function (link, image) {
		image.decoding = 'async';
		if (link.getAttribute('data-srcset')) {
			image.sizes = '100vw';
			image.srcset = link.getAttribute('data-srcset');
		}
		image.src = link.href;
		return image;
	};

	var video = function (link) {
		var frame = document.createElement('iframe');
		var shape = /^(\d{1,2})\/(\d{1,2})$/.exec(link.getAttribute('data-ratio') || '') || [ '', '16', '9' ];
		frame.className = 'zola-lightbox__frame';
		frame.title = link.getAttribute('data-title') || '';
		frame.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
		frame.allowFullscreen = true;
		frame.style.aspectRatio = shape[1] + ' / ' + shape[2];
		// As wide as fits, but never taller than the window.
		frame.style.width = 'min(100%, 1280px, calc((100vh - 9rem) * ' + shape[1] + ' / ' + shape[2] + '))';
		frame.src = link.getAttribute('data-embed');
		return frame;
	};

	var show = function (at) {
		index = (at + items.length) % items.length;
		var link = items[index];
		var several = items.length > 1;
		var text = link.getAttribute('data-caption') || '';

		stage.textContent = '';
		if ('video' === link.getAttribute('data-zola-lightbox')) {
			stage.appendChild(video(link));
		} else {
			var image = picture(link, document.createElement('img'));
			image.className = 'zola-lightbox__image';
			image.alt = link.getAttribute('data-alt') || '';
			stage.appendChild(image);
		}

		caption.textContent = text;
		caption.hidden = ! text;
		prev.hidden = ! several;
		next.hidden = ! several;
		count.hidden = ! several;
		if (several) {
			count.textContent = (dialog.getAttribute('data-count') || '%1$d / %2$d').replace('%1$d', index + 1).replace('%2$d', items.length);
			// Fetch the next picture now, so it is ready when the visitor moves on.
			var after = items[(index + 1) % items.length];
			if ('image' === after.getAttribute('data-zola-lightbox')) {
				picture(after, new Image());
			}
		}
	};

	var open = function (link) {
		items = setOf(link);
		opener = link;
		show(Math.max(0, items.indexOf(link)));
		document.documentElement.classList.add('zola-lightbox-open');
		dialog.showModal();
		close.focus();
	};

	// Runs at once when the window is closed here, and again (doing nothing) on the close event
	// the browser sends a moment later, which is also how Escape arrives.
	var tidy = function () {
		// Emptying the window also stops a video that is playing.
		stage.textContent = '';
		document.documentElement.classList.remove('zola-lightbox-open');
		if (opener) {
			opener.focus();
			opener = null;
		}
	};
	var shut = function () {
		dialog.close();
		tidy();
	};
	dialog.addEventListener('close', tidy);

	close.addEventListener('click', shut);
	prev.addEventListener('click', function () {
		show(index - 1);
	});
	next.addEventListener('click', function () {
		show(index + 1);
	});

	// A click on the dark space around the picture closes the window.
	dialog.addEventListener('click', function (event) {
		if (swiped) {
			swiped = false;
			return;
		}
		if (event.target === dialog || event.target === stage) {
			shut();
		}
	});

	dialog.addEventListener('keydown', function (event) {
		if (items.length > 1 && ('ArrowRight' === event.key || 'ArrowLeft' === event.key)) {
			event.preventDefault();
			show(index + (('ArrowRight' === event.key) !== rtl ? 1 : -1));
		}
	});

	// A swipe sideways moves to the next or previous picture.
	stage.addEventListener('pointerdown', function (event) {
		swipeFrom = event.clientX;
	});
	stage.addEventListener('pointerup', function (event) {
		if (null === swipeFrom || items.length < 2) {
			swipeFrom = null;
			return;
		}
		var moved = event.clientX - swipeFrom;
		swipeFrom = null;
		if (Math.abs(moved) > 50) {
			swiped = true;
			show(index + ((moved < 0) !== rtl ? 1 : -1));
		}
	});

	// One listener for the whole page, so links added later (Load more) open here too.
	document.addEventListener('click', function (event) {
		var link = event.target.closest && event.target.closest('a[data-zola-lightbox]');
		if (! link || inBuilder(link) || event.defaultPrevented || 0 !== event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}
		event.preventDefault();
		open(link);
	});

	document.querySelectorAll('a[data-zola-lightbox]').forEach(function (link) {
		if (! inBuilder(link)) {
			link.setAttribute('aria-haspopup', 'dialog');
		}
	});
})();
