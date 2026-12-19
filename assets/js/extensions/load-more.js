/**
 * Load more and infinite scroll: a list marked data-zola-more (by
 * inc/extensions/load-more/load-more.php) swaps its page numbers for a link to
 * the next page. Following it fetches that page and adds its cards to the list;
 * with "scroll" it is followed on its own as the visitor nears it. The page
 * numbers stay in the page, hidden, so nothing is lost without a script.
 *
 * Once cards are added the list sends a "zola:more" event, so other scripts
 * (the wishlist) can mark them.
 */
( function () {
	'use strict';

	var config = window.zolaLoadMore;
	if ( ! config || ! window.fetch || ! window.DOMParser ) {
		return;
	}
	var NAV = '.navigation.pagination, nav.woocommerce-pagination';

	document.querySelectorAll( '[data-zola-more]' ).forEach( setUp );
	// The shop's filters swap the list for a new one (shop-filters.js).
	document.addEventListener( 'zola:shop-updated', function () {
		document.querySelectorAll( '[data-zola-more]' ).forEach( setUp );
	} );

	function setUp( list, index ) {
		if ( list.getAttribute( 'data-zola-more-ready' ) ) {
			return;
		}
		list.setAttribute( 'data-zola-more-ready', '1' );
		var nav = navAfter( list );
		var next = nav && nav.querySelector( 'a.next' );
		if ( ! next ) {
			return;
		}
		var kind = 'shop' === list.getAttribute( 'data-zola-more-kind' ) ? 'shop' : 'blog';
		var line = make( 'p', 'zola-more' );
		var link = make( 'a', 'button zola-more__button' );
		var status = make( 'p', 'screen-reader-text' );
		var busy = false;
		var watcher = null;

		link.href = next.href;
		link.textContent = config.text[ kind ];
		status.setAttribute( 'role', 'status' );
		line.appendChild( link );
		nav.parentNode.insertBefore( line, nav.nextSibling );
		nav.parentNode.insertBefore( status, line.nextSibling );
		nav.hidden = true;

		link.addEventListener( 'click', function ( event ) {
			// A new tab or window is left to the browser.
			if ( event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button ) {
				return;
			}
			event.preventDefault();
			load( true );
		} );

		if ( 'scroll' === list.getAttribute( 'data-zola-more' ) && 'IntersectionObserver' in window ) {
			watcher = new window.IntersectionObserver( function ( entries ) {
				if ( entries[ 0 ].isIntersecting ) {
					load( false );
				}
			}, { rootMargin: '0px 0px 600px 0px' } );
			watcher.observe( line );
		}

		function load( moveFocus ) {
			if ( busy ) {
				return;
			}
			busy = true;
			link.setAttribute( 'aria-busy', 'true' );
			link.textContent = config.text.loading;
			window.fetch( link.href, { credentials: 'same-origin', headers: { Accept: 'text/html' } } )
				.then( function ( response ) {
					if ( ! response.ok ) {
						throw new Error( String( response.status ) );
					}
					return response.text();
				} )
				.then( function ( html ) {
					var page = new window.DOMParser().parseFromString( html, 'text/html' );
					var fresh = page.querySelectorAll( '[data-zola-more]' )[ index ] || page.querySelector( '[data-zola-more]' );
					var added = fresh ? add( fresh ) : null;
					var more = fresh ? navAfter( fresh ) : null;
					var after = more ? more.querySelector( 'a.next' ) : null;
					status.textContent = config.text.loaded.replace( '%d', added ? added.count : 0 );
					busy = false;
					link.removeAttribute( 'aria-busy' );
					if ( after ) {
						link.href = after.href;
						link.textContent = config.text[ kind ];
					} else {
						finish();
					}
					if ( moveFocus && added && added.first ) {
						var target = added.first.querySelector( 'a[href]' );
						if ( target ) {
							target.focus();
						}
					}
					list.dispatchEvent( new window.CustomEvent( 'zola:more', { bubbles: true } ) );
					if ( watcher && after ) {
						// The link may still be in view on a short page: look again.
						watcher.unobserve( line );
						watcher.observe( line );
					}
				} )
				.catch( function () {
					// Something went wrong: go to the next page the ordinary way.
					window.location.href = link.href;
				} );
		}

		/** Move the cards of a fetched list to the end of this one. */
		function add( fresh ) {
			var first = null;
			var count = 0;
			Array.prototype.slice.call( fresh.children ).forEach( function ( card ) {
				// Cards past the first page are never the largest thing on screen: fetch their pictures late.
				card.querySelectorAll( 'img' ).forEach( function ( picture ) {
					picture.removeAttribute( 'fetchpriority' );
					picture.setAttribute( 'loading', 'lazy' );
				} );
				var node = document.importNode( card, true );
				list.appendChild( node );
				first = first || node;
				count++;
			} );
			return { first: first, count: count };
		}

		function finish() {
			if ( watcher ) {
				watcher.disconnect();
			}
			var end = make( 'p', 'zola-more zola-more--end' );
			end.textContent = config.text.end;
			line.parentNode.replaceChild( end, line );
		}
	}

	/** The page numbers that follow a list, or null. */
	function navAfter( list ) {
		var node = list.nextElementSibling;
		while ( node ) {
			if ( node.matches( NAV ) ) {
				return node;
			}
			node = node.nextElementSibling;
		}
		return null;
	}

	function make( tag, className ) {
		var node = document.createElement( tag );
		node.className = className;
		return node;
	}
}() );
