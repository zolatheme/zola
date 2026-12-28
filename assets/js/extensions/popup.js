/**
 * Popups (inc/extensions/popups/popups.php): each <dialog data-zola-popup>
 * opens when its settings say (after some seconds, after part of the page is
 * scrolled, when the pointer leaves the window, or only from a link to
 * #zola-popup-ID), at most as often as they say. What was seen is kept in the
 * visitor's own browser. A popup in the middle is modal (Escape and a click
 * beside it close it, focus returns); one in a corner or a bar leaves the page
 * usable.
 */
( function () {
	'use strict';

	var opened = false;

	function storageFor( settings ) {
		try {
			return 'session' === settings.frequency ? window.sessionStorage : window.localStorage;
		} catch ( error ) {
			return null;
		}
	}
	function seenRecently( popup, settings ) {
		if ( 'always' === settings.frequency ) {
			return false;
		}
		var store = storageFor( settings );
		var when = store ? Number( store.getItem( 'zola-popup-' + popup.id ) || 0 ) : 0;
		if ( ! when ) {
			return false;
		}
		return 'session' === settings.frequency || Date.now() - when < settings.days * 86400000;
	}
	function remember( popup, settings ) {
		var store = storageFor( settings );
		if ( store && 'always' !== settings.frequency ) {
			try {
				store.setItem( 'zola-popup-' + popup.id, String( Date.now() ) );
			} catch ( error ) {}
		}
	}

	function show( popup, settings, asked ) {
		if ( popup.open || ( ! asked && ( opened || seenRecently( popup, settings ) ) ) ) {
			return;
		}
		// The age gate comes first.
		var gate = document.querySelector( 'dialog.zola-el-age-gate[open]' );
		if ( gate ) {
			gate.addEventListener( 'close', function () {
				show( popup, settings, asked );
			}, { once: true } );
			return;
		}
		opened = true;
		popup.zolaReturn = document.activeElement;
		if ( settings.modal ) {
			popup.showModal();
		} else {
			popup.show();
		}
		remember( popup, settings );
	}

	document.querySelectorAll( 'dialog[data-zola-popup]' ).forEach( function ( popup ) {
		var settings;
		try {
			settings = JSON.parse( popup.getAttribute( 'data-zola-popup' ) );
		} catch ( error ) {
			return;
		}
		popup.querySelector( '.zola-popup__close' ).addEventListener( 'click', function () {
			popup.close();
		} );
		// A click on the dimmed page beside a popup in the middle closes it.
		popup.addEventListener( 'click', function ( event ) {
			if ( event.target === popup && settings.modal ) {
				var box = popup.getBoundingClientRect();
				if ( event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom ) {
					popup.close();
				}
			}
		} );
		popup.addEventListener( 'close', function () {
			var back = popup.zolaReturn;
			if ( back && back.focus && document.contains( back ) ) {
				back.focus( { preventScroll: true } );
			}
		} );

		// A link to #zola-popup-ID opens it, whatever else starts it.
		document.addEventListener( 'click', function ( event ) {
			var link = event.target.closest && event.target.closest( 'a[href$="#' + popup.id + '"], [data-zola-popup-open="' + popup.id + '"]' );
			if ( link && ! popup.contains( link ) ) {
				event.preventDefault();
				show( popup, settings, true );
			}
		} );
		if ( window.location.hash === '#' + popup.id ) {
			show( popup, settings, true );
		}

		if ( 'load' === settings.trigger ) {
			window.setTimeout( function () {
				show( popup, settings, false );
			}, settings.delay * 1000 );
		} else if ( 'scroll' === settings.trigger ) {
			var onScroll = function () {
				var room = document.documentElement.scrollHeight - window.innerHeight;
				if ( room <= 0 || window.scrollY / room * 100 >= settings.scroll ) {
					window.removeEventListener( 'scroll', onScroll );
					show( popup, settings, false );
				}
			};
			window.addEventListener( 'scroll', onScroll, { passive: true } );
		} else if ( 'exit' === settings.trigger ) {
			// Only with a pointer: the pointer leaving through the top of the window, towards the tabs or the address.
			document.documentElement.addEventListener( 'mouseleave', function onLeave( event ) {
				if ( event.clientY <= 0 ) {
					document.documentElement.removeEventListener( 'mouseleave', onLeave );
					show( popup, settings, false );
				}
			} );
		}
	} );
}() );
