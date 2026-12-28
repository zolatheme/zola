/* Adding to the cart from a form without leaving the page: the forms in the
   quick view, and with the side cart those of the product page too. The form is
   sent as it is to an address that answers with the cart; when that fails it is
   sent the usual way. */
( function () {
	'use strict';

	var settings = window.zolaCartForms;
	var jq = window.jQuery;
	if ( ! settings || ! jq || ! window.fetch ) {
		return;
	}

	function say( form, errors ) {
		var old = form.parentNode.querySelector( '.zola-cart-forms__error' );
		if ( old ) {
			old.remove();
		}
		if ( ! errors.length ) {
			return;
		}
		var box = document.createElement( 'div' );
		box.className = 'woocommerce-error zola-cart-forms__error';
		box.setAttribute( 'role', 'alert' );
		box.textContent = errors.join( ' ' );
		form.after( box );
	}

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		var inside = form.closest( '.zola-quick-view' );
		var button = event.submitter;
		if ( event.defaultPrevented || ! form.matches( 'form.cart, .zola-sticky-cart__form' ) || ! ( inside || settings.page ) || 'post' !== form.method ) {
			return;
		}
		if ( button && button.classList.contains( 'disabled' ) ) {
			return; // The shop's script says what still has to be chosen.
		}
		event.preventDefault();
		if ( form.dataset.busy ) {
			return;
		}
		form.dataset.busy = '1';
		if ( button ) {
			button.classList.add( 'loading' );
		}
		var data = new FormData( form );
		if ( button && button.name ) {
			data.append( button.name, button.value );
		}
		fetch( settings.url, { method: 'POST', body: data, credentials: 'same-origin' } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( response.statusText );
			}
			return response.json();
		} ).then( function ( answer ) {
			say( form, answer.errors );
			if ( answer.errors.length ) {
				return;
			}
			Object.keys( answer.fragments ).forEach( function ( part ) {
				jq( part ).replaceWith( answer.fragments[ part ] );
			} );
			if ( inside && settings.page ) {
				inside.close();
			}
			// The shop's own word for it: its script then marks the button, and the side cart opens.
			jq( document.body ).trigger( 'added_to_cart', settings.page || ! button ? [ answer.fragments, answer.cart_hash ] : [ answer.fragments, answer.cart_hash, jq( button ) ] );
		} ).catch( function () {
			say( form, [ settings.error ] );
		} ).finally( function () {
			delete form.dataset.busy;
			if ( button ) {
				button.classList.remove( 'loading' );
			}
		} );
	} );
}() );
