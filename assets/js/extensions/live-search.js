/**
 * Live search: results under every search box marked data-zola-live-search,
 * while the visitor types. The words come from window.zolaLiveSearch, printed
 * by inc/extensions/live-search/live-search.php.
 *
 * The box is a combobox: arrows move through the results, Enter opens the one
 * chosen (or, with none chosen, submits the form as before), Escape closes
 * the list. Without this script the form simply opens the search page.
 */
( function () {
	'use strict';

	var config = window.zolaLiveSearch;
	if ( ! config || ! window.fetch || ! window.URL ) {
		return;
	}
	var count = 0;
	// The list goes in the browser's top layer where it can, so a form that clips what it holds,
	// or sits in a panel, never cuts it off.
	var layer = 'function' === typeof HTMLElement.prototype.showPopover;

	function setUpAll() {
		document.querySelectorAll( 'form[data-zola-live-search]:not(.has-live-search)' ).forEach( setUp );
	}
	setUpAll();
	// The Customizer draws the header anew while it is being changed.
	document.addEventListener( 'zola:header-changed', setUpAll );

	function setUp( form ) {
		var input = form.querySelector( 'input[name="s"]' );
		if ( ! input ) {
			return;
		}
		var id = 'zola-live-search-' + ( ++count );
		var box = make( 'div', 'zola-live-search' );
		var list = make( 'div', 'zola-live-search__list' );
		var note = make( 'p', 'zola-live-search__none' );
		var status = make( 'p', 'screen-reader-text' );
		var timer = 0;
		var controller = null;
		var active = -1;
		var last = '';

		if ( layer ) {
			box.setAttribute( 'popover', 'manual' );
		} else {
			box.hidden = true;
		}
		list.id = id;
		list.setAttribute( 'role', 'listbox' );
		list.setAttribute( 'aria-label', config.text.results );
		note.hidden = true;
		status.setAttribute( 'role', 'status' );
		box.appendChild( list );
		box.appendChild( note );
		form.appendChild( box );
		form.appendChild( status );
		form.classList.add( 'has-live-search' );

		input.setAttribute( 'role', 'combobox' );
		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-expanded', 'false' );
		input.setAttribute( 'aria-controls', id );

		input.addEventListener( 'input', function () {
			clearTimeout( timer );
			timer = setTimeout( search, 250 );
		} );
		input.addEventListener( 'focus', function () {
			if ( last && input.value.trim() === last ) {
				show( true );
			}
		} );
		input.addEventListener( 'keydown', function ( event ) {
			var options = list.querySelectorAll( '[role="option"]' );
			if ( 'ArrowDown' === event.key || 'ArrowUp' === event.key ) {
				if ( ! options.length ) {
					return;
				}
				event.preventDefault();
				show( true );
				var step = 'ArrowDown' === event.key ? 1 : -1;
				// Positions run from -1 (the box itself) to the last result, and wrap.
				choose( options, ( active + 1 + step + options.length + 1 ) % ( options.length + 1 ) - 1 );
			} else if ( 'Enter' === event.key && isOpen() && active >= 0 && options[ active ] ) {
				event.preventDefault();
				window.location.href = options[ active ].href;
			} else if ( 'Escape' === event.key && isOpen() ) {
				// Close the list only, not a panel the form sits in.
				event.preventDefault();
				event.stopPropagation();
				show( false );
			}
		} );
		form.addEventListener( 'focusout', function ( event ) {
			if ( ! event.relatedTarget || ! form.contains( event.relatedTarget ) ) {
				show( false );
			}
		} );
		document.addEventListener( 'pointerdown', function ( event ) {
			if ( ! form.contains( event.target ) ) {
				show( false );
			}
		} );
		window.addEventListener( 'resize', place );
		window.addEventListener( 'scroll', place, { capture: true, passive: true } );

		function search() {
			var words = input.value.trim();
			if ( words.length < 2 ) {
				last = '';
				clear();
				show( false );
				return;
			}
			if ( words === last ) {
				show( true );
				return;
			}
			last = words;
			if ( controller ) {
				controller.abort();
			}
			controller = 'AbortController' in window ? new AbortController() : null;
			var url = new URL( config.url, window.location.href );
			url.searchParams.set( 's', words );
			url.searchParams.set( 'type', form.getAttribute( 'data-zola-live-search' ) || 'any' );
			if ( config.lang ) {
				url.searchParams.set( 'lang', config.lang );
			}
			form.classList.add( 'is-searching' );
			window.fetch( url.toString(), { signal: controller ? controller.signal : undefined, headers: { Accept: 'application/json' } } )
				.then( function ( response ) {
					return response.ok ? response.json() : { items: [], total: 0 };
				} )
				.then( function ( data ) {
					if ( words === last ) {
						draw( words, data );
					}
				} )
				.catch( function ( error ) {
					if ( ! error || 'AbortError' !== error.name ) {
						draw( words, { items: [], total: 0 } );
					}
				} )
				.then( function () {
					form.classList.remove( 'is-searching' );
				} );
		}

		function clear() {
			list.textContent = '';
			note.hidden = true;
			active = -1;
			input.removeAttribute( 'aria-activedescendant' );
			var all = box.querySelector( '.zola-live-search__all' );
			if ( all ) {
				all.remove();
			}
		}

		function draw( words, data ) {
			var items = Array.isArray( data.items ) ? data.items : [];
			clear();
			items.forEach( function ( item, index ) {
				var link = make( 'a', 'zola-live-search__item' );
				link.href = item.url;
				link.id = id + '-' + index;
				link.tabIndex = -1;
				link.setAttribute( 'role', 'option' );
				link.setAttribute( 'aria-selected', 'false' );
				if ( item.image ) {
					var picture = make( 'img', 'zola-live-search__image' );
					picture.src = item.image;
					picture.alt = '';
					picture.width = 44;
					picture.height = 44;
					picture.decoding = 'async';
					link.appendChild( picture );
				} else {
					link.appendChild( make( 'span', 'zola-live-search__image' ) );
				}
				var text = make( 'span', 'zola-live-search__text' );
				var title = make( 'span', 'zola-live-search__title' );
				mark( title, String( item.title || '' ), words );
				var meta = make( 'span', 'zola-live-search__meta' );
				meta.textContent = item.price || item.kind || '';
				text.appendChild( title );
				text.appendChild( meta );
				link.appendChild( text );
				list.appendChild( link );
			} );
			if ( ! items.length ) {
				note.textContent = config.text.none.replace( '%s', words );
				note.hidden = false;
			} else if ( data.total > items.length && data.all ) {
				var all = make( 'a', 'zola-live-search__all' );
				all.href = data.all;
				all.textContent = config.text.all.replace( '%d', data.total );
				box.appendChild( all );
			}
			status.textContent = items.length ? config.text.found.replace( '%d', data.total ) : note.textContent;
			show( document.activeElement === input );
		}

		function choose( options, index ) {
			active = index;
			options.forEach( function ( option, at ) {
				var on = at === index;
				option.classList.toggle( 'is-active', on );
				option.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				if ( on ) {
					input.setAttribute( 'aria-activedescendant', option.id );
					option.scrollIntoView( { block: 'nearest' } );
				}
			} );
			if ( index < 0 ) {
				input.removeAttribute( 'aria-activedescendant' );
			}
		}

		function isOpen() {
			return layer ? box.matches( ':popover-open' ) : ! box.hidden;
		}

		function show( open ) {
			var visible = open && ( !! list.firstChild || ! note.hidden );
			if ( ! layer ) {
				box.hidden = ! visible;
			} else if ( visible !== isOpen() ) {
				box[ visible ? 'showPopover' : 'hidePopover' ]();
			}
			place();
			input.setAttribute( 'aria-expanded', visible ? 'true' : 'false' );
		}

		/** Under the form, as wide as it (at least 320px), kept on the screen. */
		function place() {
			if ( ! layer || ! isOpen() ) {
				return;
			}
			var rect = form.getBoundingClientRect();
			var room = document.documentElement.clientWidth;
			var width = Math.min( Math.max( rect.width, 320 ), room - 16 );
			box.style.width = width + 'px';
			box.style.left = Math.max( 8, Math.min( rect.left, room - width - 8 ) ) + 'px';
			box.style.top = ( rect.bottom + 6 ) + 'px';
		}
	}

	function make( tag, className ) {
		var node = document.createElement( tag );
		node.className = className;
		return node;
	}

	/** Put the title in a node as text, with the words typed in <mark>. */
	function mark( node, title, words ) {
		var at = title.toLowerCase().indexOf( words.toLowerCase() );
		if ( at < 0 ) {
			node.textContent = title;
			return;
		}
		var found = document.createElement( 'mark' );
		found.textContent = title.slice( at, at + words.length );
		node.appendChild( document.createTextNode( title.slice( 0, at ) ) );
		node.appendChild( found );
		node.appendChild( document.createTextNode( title.slice( at + words.length ) ) );
	}
}() );
