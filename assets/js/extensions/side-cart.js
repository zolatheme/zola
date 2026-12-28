/* The side cart: opens from the cart in the header and when something is
   added, and changes how many of each line there are. */
( function () {
	'use strict';

	var cart = document.getElementById( 'zola-side-cart' );
	var jq = window.jQuery;
	if ( ! cart || ! jq || 'function' !== typeof cart.showModal ) {
		return; // The cart in the header is a link to the cart page.
	}
	var error = cart.querySelector( '.zola-side-cart__error' );

	function open() {
		if ( ! cart.open ) {
			error.textContent = '';
			cart.showModal();
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest && event.target.closest( '[data-zola-side-cart]' );
		if ( link && ! event.metaKey && ! event.ctrlKey && ! event.shiftKey ) {
			event.preventDefault();
			open();
		}
	} );
	cart.addEventListener( 'click', function ( event ) {
		if ( event.target === cart || event.target.closest( '.zola-side-cart__close' ) ) {
			cart.close();
		}
	} );
	if ( cart.hasAttribute( 'data-opens' ) ) {
		jq( document.body ).on( 'added_to_cart', open );
	}
	if ( cart.hasAttribute( 'data-open' ) ) {
		open();
	}

	/* ---------- how many ---------- */

	var waiting = 0;
	var sent = 0;

	// The control that had the focus has it again in the new list.
	function refocus( key, step ) {
		var line = cart.querySelector( '.zola-cart-quantity[data-key="' + key + '"]' );
		var control = line && ( step ? line.querySelector( '[data-step="' + step + '"]' ) : line.querySelector( 'input' ) );
		if ( control && control.disabled ) {
			control = line.querySelector( 'input' );
		}
		( control || cart.querySelector( '.zola-side-cart__close' ) ).focus();
	}

	function send( line, step ) {
		var key = line.dataset.key;
		var number = ++sent;
		var data = new FormData();
		data.append( 'key', key );
		data.append( 'quantity', line.querySelector( 'input' ).value );
		cart.setAttribute( 'aria-busy', 'true' );
		fetch( cart.dataset.url, { method: 'POST', body: data, credentials: 'same-origin' } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( response.statusText );
			}
			return response.json();
		} ).then( function ( answer ) {
			if ( number !== sent ) {
				return; // A later change is on its way.
			}
			Object.keys( answer.fragments ).forEach( function ( part ) {
				jq( part ).replaceWith( answer.fragments[ part ] );
			} );
			error.textContent = answer.errors.join( ' ' );
			jq( document.body ).trigger( 'wc_fragments_loaded' );
			if ( cart.open ) {
				refocus( key, step );
			}
		} ).catch( function () {
			window.location.reload();
		} ).finally( function () {
			if ( number === sent ) {
				cart.removeAttribute( 'aria-busy' );
			}
		} );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest && event.target.closest( '.zola-cart-quantity button' );
		if ( ! button ) {
			return;
		}
		var line = button.parentNode;
		var input = line.querySelector( 'input' );
		var by = ( Number( input.step ) || 1 ) * Number( button.dataset.step );
		input.value = Math.max( 0, Number( input.value ) + by );
		// Several quick presses are one change.
		window.clearTimeout( waiting );
		waiting = window.setTimeout( send, 350, line, button.dataset.step );
	} );
	document.addEventListener( 'change', function ( event ) {
		if ( event.target.matches && event.target.matches( '.zola-cart-quantity input' ) ) {
			window.clearTimeout( waiting );
			send( event.target.parentNode, '' );
		}
	} );
}() );
