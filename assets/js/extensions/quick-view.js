/**
 * Quick view: shows a product's summary in a dialog without leaving the list.
 *
 * Plain JS, no build step.
 */
( function () {
	'use strict';

	var settings = window.zolaQuickView;
	if ( ! settings || 'function' !== typeof HTMLDialogElement ) {
		return;
	}
	var dialog = null;
	var body = null;
	var opener = null;
	var request = null;

	function build() {
		dialog = document.createElement( 'dialog' );
		dialog.className = 'zola-quick-view';
		var close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'zola-quick-view__close';
		close.setAttribute( 'aria-label', settings.close );
		close.textContent = '×';
		close.addEventListener( 'click', function () {
			dialog.close();
		} );
		body = document.createElement( 'div' );
		body.className = 'zola-quick-view__body';
		dialog.append( close, body );
		// A click on the backdrop closes it.
		dialog.addEventListener( 'click', function ( event ) {
			if ( event.target === dialog ) {
				dialog.close();
			}
		} );
		dialog.addEventListener( 'close', function () {
			if ( request ) {
				request.abort();
			}
			if ( opener ) {
				opener.focus();
			}
		} );
		document.body.appendChild( dialog );
	}

	function show( id ) {
		if ( ! dialog ) {
			build();
		}
		if ( request ) {
			request.abort();
		}
		request = new AbortController();
		body.className = 'zola-quick-view__body is-loading';
		body.textContent = settings.loading;
		dialog.removeAttribute( 'aria-label' );
		dialog.showModal();

		fetch( settings.url + id, { signal: request.signal, headers: { Accept: 'application/json' } } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( response.statusText );
			}
			return response.json();
		} ).then( function ( product ) {
			body.className = 'zola-quick-view__body';
			// The server builds this markup from the product with WordPress' escaping.
			body.innerHTML = product.html;
			dialog.setAttribute( 'aria-label', product.title );
			var heading = body.querySelector( '.product_title' );
			if ( heading ) {
				heading.setAttribute( 'tabindex', '-1' );
				heading.focus();
			}
		} ).catch( function ( error ) {
			if ( 'AbortError' !== error.name ) {
				body.textContent = settings.error;
			}
		} );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest && event.target.closest( '.zola-quick-view-button' );
		if ( button ) {
			event.preventDefault();
			opener = button;
			show( button.getAttribute( 'data-product' ) );
		}
	} );
}() );
