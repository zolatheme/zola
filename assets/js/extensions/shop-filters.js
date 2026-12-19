/**
 * Shop filters without reloading: on the shop's own lists, a filter link or
 * form, the sort order and the page numbers fetch the next address and swap
 * the parts of the page marked data-zola-shop-region ("results", "filters")
 * for the new ones. The address follows (Back and Forward work), the number
 * of products is read out, and scripts that mark products hear "zola:more".
 * Anything this script does not handle is left to the browser.
 */
( function () {
	'use strict';

	var config = window.zolaShopFilters;
	var results = document.querySelector( '[data-zola-shop-region="results"]' );
	if ( ! config || ! results || ! window.fetch || ! window.DOMParser || ! window.history.pushState ) {
		return;
	}
	var status = document.createElement( 'p' );
	status.className = 'screen-reader-text zola-shop-status';
	status.setAttribute( 'role', 'status' );
	results.parentNode.insertBefore( status, results );
	var asking = null;

	// Where a click or a form leads, if it is a list of this shop this script should fetch.
	function handles( url ) {
		return url.origin === window.location.origin && ! /\/(cart|checkout|my-account)\b/.test( url.pathname ) && ! url.searchParams.has( 'add-to-cart' );
	}
	function inFilters( node ) {
		return !! node.closest( '[data-zola-shop-region="filters"], .woocommerce-pagination, .woocommerce-ordering' );
	}

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest && event.target.closest( 'a[href]' );
		if ( ! link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target || ! inFilters( link ) ) {
			return;
		}
		var url = new URL( link.href, window.location.href );
		if ( ! handles( url ) ) {
			return;
		}
		event.preventDefault();
		go( url, true );
	} );

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		if ( event.defaultPrevented || ! inFilters( form ) || 'get' !== ( form.getAttribute( 'method' ) || 'get' ).toLowerCase() ) {
			return;
		}
		var url = new URL( form.getAttribute( 'action' ) || window.location.href, window.location.href );
		if ( ! handles( url ) ) {
			return;
		}
		event.preventDefault();
		url.search = new URLSearchParams( new FormData( form ) ).toString();
		go( url, true );
	} );

	// The sort order: the shop submits it from a jQuery handler, which no submit event follows. Run first, then stop it.
	document.addEventListener( 'change', function ( event ) {
		var select = event.target;
		if ( ! select.matches || ! select.matches( '.woocommerce-ordering select.orderby' ) ) {
			return;
		}
		event.stopPropagation();
		var form = select.form;
		var url = new URL( form.getAttribute( 'action' ) || window.location.href, window.location.href );
		url.search = new URLSearchParams( new FormData( form ) ).toString();
		go( url, true );
	}, true );

	window.addEventListener( 'popstate', function () {
		go( new URL( window.location.href ), false );
	} );

	function go( url, push ) {
		if ( asking ) {
			asking.abort();
		}
		asking = new window.AbortController();
		results.setAttribute( 'aria-busy', 'true' );
		results.classList.add( 'is-loading' );
		var focus = focusKey();
		window.fetch( url.toString(), { credentials: 'same-origin', signal: asking.signal, headers: { Accept: 'text/html' } } ).then( function ( response ) {
			if ( ! response.ok && 404 !== response.status ) {
				throw new Error( String( response.status ) );
			}
			return response.text();
		} ).then( function ( html ) {
			var page = new window.DOMParser().parseFromString( html, 'text/html' );
			var fresh = page.querySelector( '[data-zola-shop-region="results"]' );
			if ( ! fresh ) {
				throw new Error( 'no list' );
			}
			if ( push ) {
				window.history.pushState( {}, '', url.toString() );
			}
			document.title = page.title;
			results.innerHTML = fresh.innerHTML;
			document.querySelectorAll( '[data-zola-shop-region="filters"]' ).forEach( function ( region, index ) {
				var match = page.querySelectorAll( '[data-zola-shop-region="filters"]' )[ index ];
				if ( match ) {
					region.innerHTML = match.innerHTML;
				}
			} );
			done();
			restoreFocus( focus );
			var count = results.querySelectorAll( 'ul.products > li.product' ).length;
			var total = results.querySelector( '.woocommerce-result-count' );
			status.textContent = total ? total.textContent.trim() : ( 0 === count ? config.none : ( 1 === count ? config.one : config.found.replace( '%d', count ) ) );
			// The price slider, Load more and the wishlist and swatches set up what is new.
			if ( window.jQuery ) {
				window.jQuery( document.body ).trigger( 'init_price_filter' );
			}
			var list = results.querySelector( 'ul.products' ) || results;
			list.dispatchEvent( new window.CustomEvent( 'zola:more', { bubbles: true } ) );
			document.dispatchEvent( new window.CustomEvent( 'zola:shop-updated' ) );
			// Reached from far down the page: bring the top of the list into view.
			if ( results.getBoundingClientRect().top < 0 ) {
				results.scrollIntoView( { block: 'start' } );
			}
		} ).catch( function ( error ) {
			if ( 'AbortError' === error.name ) {
				return;
			}
			done();
			status.textContent = config.failed;
			window.location.href = url.toString();
		} );
	}

	function done() {
		results.removeAttribute( 'aria-busy' );
		results.classList.remove( 'is-loading' );
	}

	// The control that had the focus, found again in the new filters by its place among their links and fields.
	function focusKey() {
		var active = document.activeElement;
		var region = active && active.closest && active.closest( '[data-zola-shop-region]' );
		if ( ! region ) {
			return null;
		}
		return { region: region, index: focusables( region ).indexOf( active ) };
	}
	function restoreFocus( key ) {
		if ( ! key ) {
			return;
		}
		var target = key.index >= 0 ? focusables( key.region )[ key.index ] : null;
		if ( target ) {
			target.focus( { preventScroll: true } );
		} else {
			results.setAttribute( 'tabindex', '-1' );
			results.focus( { preventScroll: true } );
		}
	}
	function focusables( region ) {
		return Array.prototype.slice.call( region.querySelectorAll( 'a[href], button, input:not([type="hidden"]), select' ) );
	}
}() );
