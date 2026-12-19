/**
 * Zola Builder — the editor.
 *
 * Edits the node tree in window.ZolaBuilder (see inc/builder/content.php for
 * the node format). Every change re-renders the tree on the server and swaps the
 * result into the preview frame, so the page always shows the real front-end
 * markup. The frame is same-origin: this script works on its document directly.
 *
 * Plain JS, no build step.
 */
( function () {
	'use strict';

	var data = window.ZolaBuilder;
	if ( ! data ) {
		return;
	}

	var t = data.i18n;
	var SECTION = 'zola_section';
	var ROW = 'zola_row';
	var COLUMN = 'zola_col';
	// The points of a Hotspot Image are placed by dragging them on its picture.
	var POINT = 'zola_hotspot_point';
	var HISTORY_LIMIT = 100;
	var DEVICES = [
		{ name: 'desktop', suffix: '', icon: 'desktop' },
		{ name: 'tablet', suffix: '_t', icon: 'tablet' },
		{ name: 'mobile', suffix: '_m', icon: 'smartphone' },
	];
	var LENGTH = /^(0|\d{1,4}(\.\d{1,3})?(px|em|rem|%|vw|vh|svh))$/i;

	var defs = {};
	data.elements.forEach( function ( element ) {
		defs[ element.tag ] = element;
	} );

	var refs = {};
	var state = {
		tree: [],
		selected: null,
		device: DEVICES[ 0 ],
		template: data.template,
		savedTemplate: data.template,
		groupsOpen: {},
		collapsed: {},
		past: [],
		future: [],
		lastKey: null,
		savedTree: '',
		hash: data.hash,
		nonce: data.nonce,
		saving: false,
		message: '',
		isError: false,
	};
	var drag = null;
	var inline = null;
	// A Hotspot point being dragged on its picture.
	var pin = null;

	/* ---------- DOM helpers ---------- */

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			var value = attrs[ key ];
			if ( null === value || undefined === value || false === value ) {
				return;
			}
			if ( 'text' === key ) {
				node.textContent = value;
			} else if ( 'function' === typeof value ) {
				node.addEventListener( key, value );
			} else {
				node.setAttribute( key, true === value ? '' : value );
			}
		} );
		( children || [] ).forEach( function ( child ) {
			if ( child ) {
				node.appendChild( child );
			}
		} );
		return node;
	}

	function icon( name ) {
		return el( 'span', { class: 'dashicons dashicons-' + name, 'aria-hidden': 'true' } );
	}

	/** An icon from the theme's set as SVG markup, drawn as zola_icon() draws it. Its shapes come from the theme's own set, checked when it was built. */
	function iconSvg( name ) {
		var shapes = data.icons && data.icons.svg[ name ];
		if ( ! shapes ) {
			return '';
		}
		var look = /-filled$/.test( name ) ? 'fill="currentColor"' : 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
		return '<svg viewBox="0 0 24 24" width="24" height="24" ' + look + ' aria-hidden="true" focusable="false">' + shapes + '</svg>';
	}

	/** An element's icon: one from the theme's set when it names one, otherwise a Dashicon. */
	function elementIcon( def ) {
		if ( def && def.svg ) {
			var holder = el( 'span', { class: 'zb-element-icon', 'aria-hidden': 'true' } );
			holder.innerHTML = iconSvg( def.svg );
			return holder;
		}
		return icon( def ? def.icon : 'wordpress-alt' );
	}

	function iconButton( name, label, onClick, disabled ) {
		return el( 'button', { type: 'button', class: 'zb-icon-btn', title: label, 'aria-label': label, disabled: !! disabled, click: onClick }, [ icon( name ) ] );
	}

	/** Remove anything that could run from rich text before it enters this page. */
	function cleanHtml( html ) {
		var parsed = new DOMParser().parseFromString( String( html ), 'text/html' );
		parsed.querySelectorAll( 'script,style,iframe,object,embed,link,meta,base,form,svg,math,template' ).forEach( function ( node ) {
			node.remove();
		} );
		parsed.body.querySelectorAll( '*' ).forEach( function ( node ) {
			Array.prototype.slice.call( node.attributes ).forEach( function ( attribute ) {
				var isUrl = -1 !== [ 'href', 'src', 'action', 'formaction', 'xlink:href' ].indexOf( attribute.name );
				var scheme = attribute.value.replace( /[\u0000-\u0020]/g, '' ).toLowerCase();
				if ( 0 === attribute.name.indexOf( 'on' ) || ( isUrl && /^(javascript|vbscript|data):/.test( scheme ) ) ) {
					node.removeAttribute( attribute.name );
				}
			} );
		} );
		return parsed.body.innerHTML.trim();
	}

	/* ---------- tree helpers ---------- */

	function uid() {
		return 'n' + Math.random().toString( 36 ).slice( 2, 10 ) + Date.now().toString( 36 );
	}

	/** Make a complete node with a fresh id from stored, preset or copied data. */
	function makeNode( source ) {
		return {
			id: uid(),
			tag: source.tag || '',
			// PHP encodes an empty array as a list.
			atts: source.atts && ! Array.isArray( source.atts ) ? Object.assign( {}, source.atts ) : {},
			content: source.content || '',
			children: ( source.children || [] ).map( makeNode ),
		};
	}

	function newElement( tag ) {
		return makeNode( Object.assign( { tag: tag }, defs[ tag ].preset ) );
	}

	/** The tree without ids, for comparing two versions. */
	function signature( nodes ) {
		return JSON.stringify( nodes.map( function strip( node ) {
			var atts = {};
			Object.keys( node.atts ).sort().forEach( function ( key ) {
				atts[ key ] = node.atts[ key ];
			} );
			return [ node.tag, atts, node.content, node.children.map( strip ) ];
		} ) );
	}

	/** Locate a node: { node, parent, list, index }, or null. */
	function find( id, list, parent ) {
		list = list || state.tree;
		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].id === id ) {
				return { node: list[ i ], parent: parent || null, list: list, index: i };
			}
			var inside = find( id, list[ i ].children, list[ i ] );
			if ( inside ) {
				return inside;
			}
		}
		return null;
	}

	function contains( node, id ) {
		return node.id === id || node.children.some( function ( child ) {
			return contains( child, id );
		} );
	}

	/** May an element of this kind sit directly inside parent (null is the page)? */
	function accepts( parent, tag ) {
		if ( ! parent ) {
			return ! tag || SECTION === tag;
		}
		var def = defs[ parent.tag ];
		if ( ! tag || ! def || ! def.container ) {
			return false;
		}
		return ( ! def.children.length || -1 !== def.children.indexOf( tag ) ) &&
			( ! defs[ tag ].parents.length || -1 !== defs[ tag ].parents.indexOf( parent.tag ) );
	}

	/** Give an element the containers it needs to sit directly on the page. */
	function wrapForPage( node ) {
		while ( ! accepts( null, node.tag ) ) {
			node = makeNodeKeeping( defs[ node.tag ].parents[ 0 ] || SECTION, node );
		}
		return node;
	}

	function makeNodeKeeping( tag, child ) {
		var node = makeNode( { tag: tag } );
		node.children = [ child ];
		return node;
	}

	function titleOf( node ) {
		return defs[ node.tag ] ? defs[ node.tag ].title : t.existing;
	}

	function snippet( node ) {
		var words = node.content || node.atts.title || node.atts.heading || node.atts.name || '';
		var text = new DOMParser().parseFromString( words.replace( /<!--[\s\S]*?-->/g, '' ), 'text/html' ).body.textContent;
		return text.replace( /\s+/g, ' ' ).trim().slice( 0, 60 );
	}

	/* ---------- changes and history ---------- */

	function isDirty() {
		return state.template !== state.savedTemplate || signature( state.tree ) !== state.savedTree;
	}

	/**
	 * Apply a change to the tree as one undo step.
	 *
	 * @param {Function} change Mutates state.tree / state.selected.
	 * @param {string}   key    Consecutive changes with the same key share a step.
	 */
	function commit( change, key ) {
		if ( ! key || key !== state.lastKey ) {
			state.past.push( { tree: JSON.stringify( state.tree ), selected: state.selected } );
			state.past = state.past.slice( -HISTORY_LIMIT );
		}
		state.future = [];
		state.lastKey = key || null;
		change();
		state.message = '';
		refresh( !! key );
		queuePreview();
	}

	function timeTravel( from, to ) {
		finishInline();
		var step = from.pop();
		if ( ! step ) {
			return;
		}
		to.push( { tree: JSON.stringify( state.tree ), selected: state.selected } );
		state.tree = JSON.parse( step.tree );
		state.selected = find( step.selected ) ? step.selected : null;
		state.lastKey = null;
		state.message = '';
		refresh();
		queuePreview();
	}

	function undo() {
		timeTravel( state.past, state.future );
	}

	function redo() {
		timeTravel( state.future, state.past );
	}

	/** Redraw the interface. The inspector is left alone while typing in it. */
	function refresh( keepInspector ) {
		drawLayers();
		drawStatus();
		if ( ! keepInspector ) {
			drawInspector();
		}
		markSelected();
	}

	function select( id, options ) {
		options = options || {};
		if ( state.selected !== id ) {
			state.lastKey = null;
		}
		state.selected = id;
		refresh();
		if ( id && options.scroll ) {
			var target = previewElement( id );
			if ( target ) {
				target.scrollIntoView( { block: 'nearest' } );
			}
		}
	}

	/* ---------- actions ---------- */

	/** Insert a node at a drop target or beside the selection. */
	function insert( node, target ) {
		commit( function () {
			if ( ! target ) {
				target = targetFromSelection( node.tag );
			}
			var parent = target.parent ? find( target.parent ).node : null;
			var list = parent ? parent.children : state.tree;
			list.splice( target.index, 0, parent ? node : wrapForPage( node ) );
			if ( parent && COLUMN === node.tag ) {
				shareRow( list, node );
			}
			state.selected = node.id;
		} );
	}

	/** Where a clicked element goes: inside the selection, or after the nearest parent that fits. */
	function targetFromSelection( tag ) {
		var place = state.selected ? find( state.selected ) : null;
		if ( place && accepts( place.node, tag ) ) {
			return { parent: place.node.id, index: place.node.children.length };
		}
		while ( place ) {
			if ( accepts( place.parent, tag ) || ! place.parent ) {
				return { parent: place.parent ? place.parent.id : null, index: place.index + 1 };
			}
			place = find( place.parent.id );
		}
		return { parent: null, index: state.tree.length };
	}

	/** When a row's columns were all equal, keep them equal after adding one. */
	function shareRow( columns, added ) {
		var others = columns.filter( function ( column ) {
			return column !== added;
		} );
		var equal = others.length && others.every( function ( column ) {
			return Number( column.atts.span || 12 ) * others.length === 12;
		} );
		if ( equal && 0 === 12 % columns.length ) {
			columns.forEach( function ( column ) {
				column.atts.span = String( 12 / columns.length );
			} );
		}
	}

	function move( id, target ) {
		var from = find( id );
		var parent = target.parent ? find( target.parent ).node : null;
		var list = parent ? parent.children : state.tree;
		var index = target.index;
		if ( from.list === list && from.index < index ) {
			index--;
		}
		if ( from.list === list && from.index === index ) {
			return;
		}
		commit( function () {
			from.list.splice( from.index, 1 );
			list.splice( index, 0, parent ? from.node : wrapForPage( from.node ) );
			state.selected = id;
		} );
	}

	function moveBy( id, step ) {
		var place = find( id );
		var index = place.index + step;
		if ( index < 0 || index >= place.list.length ) {
			return;
		}
		commit( function () {
			place.list.splice( place.index, 1 );
			place.list.splice( index, 0, place.node );
		} );
	}

	function duplicate( id ) {
		var place = find( id );
		var copy = makeNode( place.node );
		commit( function () {
			place.list.splice( place.index + 1, 0, copy );
			state.selected = copy.id;
		} );
	}

	function remove( id ) {
		var place = find( id );
		if ( ! place ) {
			return;
		}
		commit( function () {
			place.list.splice( place.index, 1 );
			state.selected = place.parent ? place.parent.id : null;
		} );
	}

	function setOption( node, field, value ) {
		commit( function () {
			if ( value === String( field.default || '' ) ) {
				delete node.atts[ field.key ];
			} else {
				node.atts[ field.key ] = value;
			}
		}, 'option:' + node.id + ':' + field.key );
	}

	/** What an element's options are worth when nothing has been set. */
	function optionDefaults( node ) {
		var defaults = {};
		( defs[ node.tag ] ? defs[ node.tag ].options : [] ).forEach( function ( field ) {
			defaults[ field.key ] = String( field.default || '' );
		} );
		return defaults;
	}

	/** Apply a ready-made look: every option it names, as one undo step. */
	function applyPreset( node, preset ) {
		commit( function () {
			setAtts( node, preset.atts );
		} );
	}

	/** Whether the element already looks the way this look sets it. */
	function presetOn( node, preset ) {
		var defaults = optionDefaults( node );
		return Object.keys( preset.atts ).every( function ( key ) {
			var now = undefined === node.atts[ key ] ? ( defaults[ key ] || '' ) : String( node.atts[ key ] );
			return now === String( preset.atts[ key ] );
		} );
	}

	/** Set several options as one step, leaving out those back at their default. */
	function setAtts( node, values ) {
		var defaults = optionDefaults( node );
		Object.keys( values ).forEach( function ( key ) {
			var value = String( values[ key ] );
			if ( value === ( defaults[ key ] || '' ) ) {
				delete node.atts[ key ];
			} else {
				node.atts[ key ] = value;
			}
		} );
	}

	/** Where on a Hotspot picture the pointer is, in whole percents. */
	function spotOn( box, event ) {
		var rect = box.getBoundingClientRect();
		function percent( offset, size ) {
			return Math.round( Math.min( 100, Math.max( 0, offset / ( size || 1 ) * 100 ) ) );
		}
		return { x: percent( event.clientX - rect.left, rect.width ), y: percent( event.clientY - rect.top, rect.height ) };
	}

	/** Move a Hotspot point. Steps with the same key, like arrow presses, undo together. */
	function placePoint( id, spot, key ) {
		var place = find( id );
		if ( ! place ) {
			return;
		}
		commit( function () {
			setAtts( place.node, spot );
		}, key );
		var shown = previewElement( id );
		if ( shown ) {
			shown.style.setProperty( '--zb-x', spot.x + '%' );
			shown.style.setProperty( '--zb-y', spot.y + '%' );
		}
		if ( key ) {
			// A step with a key keeps the options panel as it is, but its sliders must follow.
			drawInspector();
		}
	}

	/** Add a point where the picture was double-clicked. */
	function addPoint( id, spot ) {
		var place = find( id );
		if ( ! place || ! defs[ POINT ] || ! accepts( place.node, POINT ) ) {
			return;
		}
		var point = newElement( POINT );
		setAtts( point, spot );
		insert( point, { parent: id, index: place.node.children.length } );
	}

	/** Arrow keys move a selected point: one percent, or five with Shift. */
	function nudge( id, event ) {
		var place = find( id );
		var move = { ArrowLeft: [ -1, 0 ], ArrowRight: [ 1, 0 ], ArrowUp: [ 0, -1 ], ArrowDown: [ 0, 1 ] }[ event.key ];
		if ( ! place || POINT !== place.node.tag || ! move || event.altKey || event.ctrlKey || event.metaKey ) {
			return false;
		}
		var step = event.shiftKey ? 5 : 1;
		var defaults = optionDefaults( place.node );
		function at( key, delta ) {
			var now = Number( undefined === place.node.atts[ key ] ? defaults[ key ] : place.node.atts[ key ] ) || 0;
			return Math.min( 100, Math.max( 0, now + delta * step ) );
		}
		placePoint( id, { x: at( 'x', move[ 0 ] ), y: at( 'y', move[ 1 ] ) }, 'nudge:' + id );
		return true;
	}

	function setContent( node, value ) {
		if ( value !== node.content ) {
			commit( function () {
				node.content = value;
			}, 'content:' + node.id );
		}
	}

	/* ---------- server ---------- */

	/** POST to a builder route, renewing an expired nonce once. */
	function post( route, body, signal, retried ) {
		return fetch( -1 === route.indexOf( '://' ) ? data.restUrl + '/' + route : route, {
			method: 'POST',
			credentials: 'same-origin',
			signal: signal,
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': state.nonce },
			body: JSON.stringify( body ),
		} ).then( function ( response ) {
			return response.json().catch( function () {
				return {};
			} ).then( function ( json ) {
				if ( response.ok ) {
					return json;
				}
				if ( 'rest_cookie_invalid_nonce' === json.code && ! retried ) {
					return fetch( data.nonceUrl, { credentials: 'same-origin', signal: signal } ).then( function ( renewed ) {
						return renewed.ok ? renewed.text() : '';
					} ).then( function ( nonce ) {
						state.nonce = nonce.trim();
						return post( route, body, signal, true );
					} );
				}
				var error = new Error( json.message || response.statusText );
				error.code = json.code;
				throw error;
			} );
		} );
	}

	function save( force ) {
		finishInline();
		if ( state.saving || ( ! force && ! isDirty() ) ) {
			return;
		}
		var sent = signature( state.tree );
		var template = state.template;
		state.saving = true;
		state.message = '';
		drawStatus();

		post( 'save', { tree: state.tree, hash: state.hash, force: true === force, template: template } ).then( function ( result ) {
			state.saving = false;
			state.hash = result.hash;
			state.savedTemplate = template;
			var stored = result.tree.map( makeNode );
			state.savedTree = signature( stored );
			// Adopt what was stored if the server cleaned something, unless editing went on meanwhile.
			if ( sent !== state.savedTree && sent === signature( state.tree ) ) {
				state.tree = stored;
				state.selected = null;
				state.lastKey = null;
				refresh();
				queuePreview();
			} else {
				if ( sent !== state.savedTree ) {
					state.savedTree = sent;
				}
				drawStatus();
			}
		} ).catch( function ( error ) {
			state.saving = false;
			if ( 'zola_builder_conflict' === error.code ) {
				drawStatus();
				if ( window.confirm( t.conflict ) ) {
					save( true );
				}
				return;
			}
			showError( t.saveError );
		} );
	}

	function showError( message ) {
		state.message = message;
		state.isError = true;
		drawStatus();
	}

	/* ---------- preview ---------- */

	var previewTimer = null;
	var previewRequest = null;
	// A node to bring into view once it has been rendered.
	var scrollTo = null;

	function previewDocument() {
		try {
			return refs.iframe.contentDocument;
		} catch ( error ) {
			return null;
		}
	}

	function previewElement( id ) {
		var doc = previewDocument();
		return doc && id ? doc.querySelector( '[data-zb-id="' + id + '"]' ) : null;
	}

	function queuePreview() {
		window.clearTimeout( previewTimer );
		previewTimer = window.setTimeout( renderPreview, 200 );
	}

	function renderPreview() {
		var doc = previewDocument();
		if ( inline || ! doc || ! doc.querySelector( 'template[data-zb-start]' ) ) {
			return;
		}
		if ( previewRequest ) {
			previewRequest.abort();
		}
		var request = new AbortController();
		previewRequest = request;
		refs.canvas.classList.add( 'is-loading' );

		post( 'preview', { tree: state.tree }, request.signal ).then( function ( result ) {
			if ( request !== previewRequest ) {
				return;
			}
			refs.canvas.classList.remove( 'is-loading' );
			// Typing on the page started meanwhile; finishInline() asks for a new render.
			if ( ! inline ) {
				fillPreview( result.html );
			}
		} ).catch( function ( error ) {
			if ( 'AbortError' !== error.name && request === previewRequest ) {
				refs.canvas.classList.remove( 'is-loading' );
				showError( t.previewError );
			}
		} );
	}

	/** Swap the rendered tree into the page, between the two markers. */
	function fillPreview( html ) {
		var doc = previewDocument();
		var start = doc.querySelector( 'template[data-zb-start]' );
		var end = doc.querySelector( 'template[data-zb-end]' );
		if ( ! start || ! end ) {
			return;
		}
		while ( start.nextSibling && start.nextSibling !== end ) {
			start.nextSibling.remove();
		}

		// Scripts inside a template's HTML never run when it is inserted.
		var holder = doc.createElement( 'template' );
		holder.innerHTML = html;
		end.parentNode.insertBefore( doc.importNode( holder.content, true ), end );

		// Existing content can be several elements; they all answer to one node.
		doc.querySelectorAll( 'template[data-zb-raw]' ).forEach( function ( marker ) {
			var next = marker.nextElementSibling;
			while ( next && ! next.hasAttribute( 'data-zb-raw-end' ) ) {
				next.setAttribute( 'data-zb-id', marker.getAttribute( 'data-zb-raw' ) );
				next = next.nextElementSibling;
			}
		} );

		if ( ! state.tree.length ) {
			var empty = doc.createElement( 'div' );
			empty.className = 'zb-page-empty alignfull';
			empty.textContent = t.canvasEmpty;
			end.parentNode.insertBefore( empty, end );
		}
		doc.querySelectorAll( '[data-zb-id]' ).forEach( function ( node ) {
			// A Hotspot point is dragged across its picture instead of to another place in the page.
			node.setAttribute( 'draggable', node.classList.contains( 'zola-el-hotspot__point' ) ? 'false' : 'true' );
		} );
		markSelected();
		checkHeadings( doc );
		var added = previewElement( scrollTo );
		scrollTo = null;
		if ( added ) {
			added.scrollIntoView( { block: 'nearest' } );
		}
	}

	/** Search engines read one main heading per page best: say so when there is none, or more than one. */
	function checkHeadings( doc ) {
		var count = doc.querySelectorAll( 'h1' ).length;
		var text = 0 === count ? t.noMainHeading : ( count > 1 ? t.manyMainHeadings.replace( '%d', count ) : '' );
		refs.headings.textContent = text;
		refs.headings.hidden = '' === text;
	}

	function markSelected() {
		var doc = previewDocument();
		if ( ! doc ) {
			return;
		}
		doc.querySelectorAll( '.zb-selected' ).forEach( function ( node ) {
			node.classList.remove( 'zb-selected' );
		} );
		if ( state.selected ) {
			doc.querySelectorAll( '[data-zb-id="' + state.selected + '"]' ).forEach( function ( node ) {
				node.classList.add( 'zb-selected' );
			} );
		}
	}

	function closestNode( target ) {
		var node = target && target.closest ? target.closest( '[data-zb-id]' ) : null;
		return node && find( node.getAttribute( 'data-zb-id' ) ) ? node : null;
	}

	/** Attach editing to the page each time the frame loads. */
	function bindPreview() {
		inline = null;
		var doc = previewDocument();
		if ( ! doc || ! doc.querySelector( 'template[data-zb-start]' ) ) {
			showError( t.noCanvas );
			return;
		}

		doc.addEventListener( 'click', function ( event ) {
			if ( inline && inline.element.contains( event.target ) ) {
				if ( event.target.closest( 'a' ) ) {
					event.preventDefault();
				}
				return;
			}
			finishInline();
			var node = closestNode( event.target );
			// Links and buttons must not act while editing, anywhere on the page.
			event.preventDefault();
			if ( node ) {
				event.stopPropagation();
			}
			select( node ? node.getAttribute( 'data-zb-id' ) : null );
		}, true );

		doc.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
		}, true );

		doc.addEventListener( 'dblclick', function ( event ) {
			var picture = event.target.closest && ! inline ? event.target.closest( '.zola-el-hotspot[data-zb-id]' ) : null;
			if ( picture && ! event.target.closest( '.zola-el-hotspot__point' ) ) {
				event.preventDefault();
				addPoint( picture.getAttribute( 'data-zb-id' ), spotOn( picture, event ) );
				return;
			}
			var node = event.target.closest ? event.target.closest( '[data-zb-inline]' ) : null;
			if ( node && ! inline ) {
				event.preventDefault();
				startInline( node );
			}
		} );

		doc.addEventListener( 'mouseover', function ( event ) {
			var node = closestNode( event.target );
			doc.querySelectorAll( '.zb-hover' ).forEach( function ( other ) {
				other.classList.remove( 'zb-hover' );
			} );
			if ( node && ! inline ) {
				node.classList.add( 'zb-hover' );
			}
		} );

		doc.addEventListener( 'keydown', onKeydown );

		doc.addEventListener( 'pointerdown', function ( event ) {
			var dot = 0 === event.button && ! inline && event.target.closest ? event.target.closest( '.zola-el-hotspot__dot' ) : null;
			var point = dot ? closestNode( dot ) : null;
			var box = point ? point.parentElement.closest( '.zola-el-hotspot' ) : null;
			if ( ! box || POINT !== find( point.getAttribute( 'data-zb-id' ) ).node.tag ) {
				return;
			}
			event.preventDefault();
			pin = { id: point.getAttribute( 'data-zb-id' ), point: point, box: box, x: event.clientX, y: event.clientY, spot: null };
			try {
				dot.setPointerCapture( event.pointerId );
			} catch ( error ) {}
		} );
		doc.addEventListener( 'pointermove', function ( event ) {
			if ( ! pin || ( ! pin.spot && Math.abs( event.clientX - pin.x ) + Math.abs( event.clientY - pin.y ) < 4 ) ) {
				return;
			}
			pin.spot = spotOn( pin.box, event );
			pin.point.style.setProperty( '--zb-x', pin.spot.x + '%' );
			pin.point.style.setProperty( '--zb-y', pin.spot.y + '%' );
		} );
		doc.addEventListener( 'pointerup', function () {
			var done = pin;
			pin = null;
			if ( done && done.spot ) {
				placePoint( done.id, done.spot );
			}
		} );
		doc.addEventListener( 'pointercancel', function () {
			if ( pin && pin.spot ) {
				// Put it back where the tree says it is.
				queuePreview();
			}
			pin = null;
		} );

		doc.addEventListener( 'dragstart', function ( event ) {
			if ( pin ) {
				event.preventDefault();
				return;
			}
			var node = closestNode( event.target.nodeType === 1 ? event.target : event.target.parentElement );
			if ( ! node || inline ) {
				return;
			}
			startDrag( event, { move: node.getAttribute( 'data-zb-id' ) } );
		} );
		doc.addEventListener( 'dragover', function ( event ) {
			if ( ! drag ) {
				return;
			}
			drag.target = targetOnPage( event );
			drawPageIndicator( drag.target );
			if ( drag.target ) {
				event.preventDefault();
			}
		} );
		doc.addEventListener( 'drop', onDrop );
		doc.addEventListener( 'dragend', endDrag );

		renderPreview();
	}

	/* ---------- editing text on the page ---------- */

	function startInline( element ) {
		var place = find( element.getAttribute( 'data-zb-id' ) );
		if ( ! place ) {
			return;
		}
		select( place.node.id );
		var plain = 'text' === element.getAttribute( 'data-zb-inline' );
		inline = { element: element, id: place.node.id, plain: plain, before: plain ? element.textContent : element.innerHTML };

		element.ownerDocument.querySelectorAll( '[draggable]' ).forEach( function ( node ) {
			node.setAttribute( 'draggable', 'false' );
		} );
		element.classList.remove( 'zb-hover' );
		element.contentEditable = 'true';
		element.focus();
		element.addEventListener( 'blur', finishInline );
		if ( plain ) {
			element.addEventListener( 'paste', pastePlain );
		}
	}

	function pastePlain( event ) {
		event.preventDefault();
		event.target.ownerDocument.execCommand( 'insertText', false, event.clipboardData.getData( 'text/plain' ).replace( /\s+/g, ' ' ) );
	}

	function finishInline() {
		if ( ! inline ) {
			return;
		}
		var edit = inline;
		inline = null;
		edit.element.removeEventListener( 'blur', finishInline );
		edit.element.removeAttribute( 'contenteditable' );

		var value = edit.plain ? edit.element.textContent : edit.element.innerHTML;
		var place = find( edit.id );
		if ( place && value !== edit.before ) {
			commit( function () {
				place.node.content = edit.plain ? value.replace( /\s+/g, ' ' ).trim() : cleanHtml( value );
			} );
		} else {
			queuePreview();
		}
	}

	/* ---------- drag and drop ---------- */

	function startDrag( event, payload ) {
		finishInline();
		event.stopPropagation();
		event.dataTransfer.effectAllowed = payload.move ? 'move' : 'copy';
		event.dataTransfer.setData( 'text/plain', '' );
		drag = { move: payload.move || null, tag: payload.move ? find( payload.move ).node.tag : payload.tag, tree: payload.tree || null, target: null };
		document.body.classList.add( 'zb-dragging' );
	}

	function endDrag() {
		drag = null;
		document.body.classList.remove( 'zb-dragging' );
		drawPageIndicator( null );
		clearLayerIndicator();
	}

	function onDrop( event ) {
		if ( ! drag ) {
			return;
		}
		event.preventDefault();
		var dropped = drag;
		endDrag();
		if ( ! dropped.target ) {
			return;
		}
		if ( dropped.move ) {
			move( dropped.move, dropped.target );
		} else {
			insert( dropped.tree ? makeNode( dropped.tree ) : newElement( dropped.tag ), dropped.target );
		}
	}

	/** Can the dragged element land in this parent? On the page itself, sections are added around it. */
	function canDrop( parent ) {
		if ( parent && drag.move && contains( find( drag.move ).node, parent.id ) ) {
			return false;
		}
		return ! parent || accepts( parent, drag.tag );
	}

	/** The position among a parent's children that is nearest to the pointer. */
	function indexAt( children, horizontal, event ) {
		for ( var i = 0; i < children.length; i++ ) {
			var element = previewElement( children[ i ].id );
			if ( ! element ) {
				continue;
			}
			var box = element.getBoundingClientRect();
			var before = horizontal
				? event.clientY < box.top || ( event.clientY <= box.bottom && isBefore( event.clientX, box, element ) )
				: event.clientY < box.top + box.height / 2;
			if ( before ) {
				return i;
			}
		}
		return children.length;
	}

	function isBefore( x, box, element ) {
		var rtl = 'rtl' === element.ownerDocument.defaultView.getComputedStyle( element ).direction;
		var middle = box.left + box.width / 2;
		return rtl ? x > middle : x < middle;
	}

	/** Find the innermost container under the pointer that accepts the dragged element. */
	function targetOnPage( event ) {
		var element = closestNode( event.target );
		var place = element ? find( element.getAttribute( 'data-zb-id' ) ) : null;
		while ( place ) {
			if ( canDrop( place.node ) && place.node.tag && defs[ place.node.tag ].container ) {
				return { parent: place.node.id, index: indexAt( place.node.children, ROW === place.node.tag, event ) };
			}
			place = place.parent ? find( place.parent.id ) : null;
		}
		return canDrop( null ) ? { parent: null, index: indexAt( state.tree, false, event ) } : null;
	}

	function drawPageIndicator( target ) {
		var doc = previewDocument();
		if ( ! doc ) {
			return;
		}
		var line = doc.querySelector( '.zb-drop-line' );
		if ( ! target ) {
			if ( line ) {
				line.remove();
			}
			return;
		}
		if ( ! line ) {
			line = doc.createElement( 'div' );
			line.className = 'zb-drop-line';
			doc.body.appendChild( line );
		}

		var parent = target.parent ? find( target.parent ).node : null;
		var siblings = parent ? parent.children : state.tree;
		var horizontal = !! parent && ROW === parent.tag;
		var after = target.index >= siblings.length;
		var sibling = siblings.length ? previewElement( siblings[ after ? siblings.length - 1 : target.index ].id ) : null;
		var anchor = sibling || ( parent ? previewElement( parent.id ) : doc.querySelector( '.zb-page-empty' ) );
		if ( ! anchor ) {
			line.remove();
			return;
		}

		var box = anchor.getBoundingClientRect();
		var view = doc.defaultView;
		var rtl = 'rtl' === view.getComputedStyle( anchor ).direction;
		var css = { left: box.left, top: box.top, width: box.width, height: box.height };
		line.classList.toggle( 'is-inside', ! sibling );
		if ( sibling && horizontal ) {
			css.left = ( after !== rtl ? box.right : box.left ) - 2;
			css.width = 4;
		} else if ( sibling ) {
			css.top = ( after ? box.bottom : box.top ) - 2;
			css.height = 4;
		}
		line.style.left = css.left + 'px';
		line.style.top = css.top + 'px';
		line.style.width = css.width + 'px';
		line.style.height = css.height + 'px';
	}

	/** The same, over a row of the Layers list. */
	function targetOnLayer( event, node, row ) {
		var box = row.getBoundingClientRect();
		var ratio = ( event.clientY - box.top ) / box.height;
		var place = find( node.id );
		if ( ratio > 0.25 && ratio < 0.75 && node.tag && defs[ node.tag ].container && canDrop( node ) ) {
			return { parent: node.id, index: node.children.length, mark: 'inside' };
		}
		if ( canDrop( place.parent ) && ! ( drag.move === node.id ) ) {
			return { parent: place.parent ? place.parent.id : null, index: place.index + ( ratio < 0.5 ? 0 : 1 ), mark: ratio < 0.5 ? 'before' : 'after' };
		}
		return null;
	}

	function clearLayerIndicator() {
		refs.layers.querySelectorAll( '[data-drop]' ).forEach( function ( row ) {
			row.removeAttribute( 'data-drop' );
		} );
	}

	/* ---------- elements tab ---------- */

	function buildElements() {
		return el( 'div', {}, [
			el( 'p', { class: 'zb-muted', text: t.elementsHint } ),
		].concat( data.groups.map( function ( group ) {
			var items = data.elements.filter( function ( element ) {
				return element.listed && element.group === group.name;
			} );
			// A heading with nothing under it yet is left out.
			return items.length ? el( 'section', {}, [
				el( 'h2', { class: 'zb-group', text: group.label } ),
				el( 'div', { class: 'zb-elements' }, items.map( paletteItem ) ),
			] ) : null;
		} ) ) );
	}

	function paletteItem( element ) {
		return el( 'div', {
			class: 'zb-element',
			'data-tag': element.tag,
			role: 'button',
			tabindex: '0',
			draggable: 'true',
			click: function () {
				finishInline();
				addFromPalette( element.tag );
			},
			keydown: function ( event ) {
				if ( 'Enter' === event.key || ' ' === event.key ) {
					event.preventDefault();
					addFromPalette( element.tag );
				}
			},
			dragstart: function ( event ) {
				startDrag( event, { tag: element.tag } );
			},
			dragend: endDrag,
		}, [ elementIcon( element ), el( 'span', { text: element.title } ) ] );
	}

	function addFromPalette( tag ) {
		insert( newElement( tag ) );
		scrollTo = state.selected;
	}

	/* ---------- templates tab ---------- */

	/** One entry that adds a copy of a stored tree. */
	function templateItem( item, iconName, extra ) {
		function add() {
			finishInline();
			insert( makeNode( item.tree ) );
			scrollTo = state.selected;
		}
		return el( 'div', { class: 'zb-template' }, [
			el( 'div', {
				class: 'zb-template__add',
				'data-template': item.name || item.id,
				role: 'button',
				tabindex: '0',
				draggable: 'true',
				click: add,
				keydown: function ( event ) {
					if ( 'Enter' === event.key || ' ' === event.key ) {
						event.preventDefault();
						add();
					}
				},
				dragstart: function ( event ) {
					startDrag( event, { tag: item.tree.tag, tree: item.tree } );
				},
				dragend: endDrag,
			}, [ icon( iconName ), el( 'span', { text: item.title } ) ] ),
			extra,
		] );
	}

	function drawTemplates() {
		refs.templates.textContent = '';
		[
			el( 'p', { class: 'zb-muted', text: t.readyHint } ),
			el( 'h2', { class: 'zb-group', text: t.ready } ),
			el( 'div', {}, data.ready.map( function ( item ) {
				return templateItem( item, item.icon );
			} ) ),
			el( 'h2', { class: 'zb-group', text: t.mine } ),
			data.saved.length ? null : el( 'p', { class: 'zb-muted', text: t.mineEmpty } ),
			el( 'div', {}, data.saved.filter( function ( item ) {
				return defs[ item.tree.tag ];
			} ).map( function ( item ) {
				return templateItem( item, defs[ item.tree.tag ].icon, item.canDelete ? iconButton( 'trash', t.remove, function () {
					deleteTemplate( item );
				} ) : null );
			} ) ),
		].forEach( function ( part ) {
			if ( part ) {
				refs.templates.appendChild( part );
			}
		} );
	}

	function saveTemplate( node ) {
		var name = ( window.prompt( t.namePrompt, titleOf( node ) ) || '' ).trim();
		if ( ! name ) {
			return;
		}
		post( data.saveUrl, { title: name, node: node } ).then( function ( item ) {
			data.saved.push( item );
			drawTemplates();
			state.message = t.templateSaved;
			state.isError = false;
			drawStatus();
		} ).catch( function () {
			showError( t.templateError );
		} );
	}

	function deleteTemplate( item ) {
		if ( ! window.confirm( t.deleteAsk.replace( '%s', item.title ) ) ) {
			return;
		}
		post( data.saveUrl + '/' + item.id + '/delete', {} ).then( function () {
			data.saved.splice( data.saved.indexOf( item ), 1 );
			drawTemplates();
		} ).catch( function () {
			showError( t.templateError );
		} );
	}

	/* ---------- layers tab ---------- */

	function drawLayers() {
		var focused = refs.layers.contains( document.activeElement ) ? state.selected : null;
		refs.layers.textContent = '';
		if ( ! state.tree.length ) {
			refs.layers.appendChild( el( 'p', { class: 'zb-muted', text: t.layersEmpty } ) );
			return;
		}
		state.tree.forEach( function ( node ) {
			refs.layers.appendChild( layer( node ) );
		} );
		if ( focused ) {
			var row = refs.layers.querySelector( '.is-active' );
			if ( row ) {
				row.focus();
			}
		}
	}

	function layer( node ) {
		var isOpen = ! state.collapsed[ node.id ];
		var row = el( 'div', {
			class: 'zb-layer__row' + ( node.id === state.selected ? ' is-active' : '' ),
			role: 'button',
			tabindex: '0',
			draggable: 'true',
			'aria-pressed': node.id === state.selected ? 'true' : 'false',
			click: function () {
				finishInline();
				select( node.id, { scroll: true } );
			},
			keydown: function ( event ) {
				if ( 'Enter' === event.key || ' ' === event.key ) {
					event.preventDefault();
					select( node.id, { scroll: true } );
				}
			},
			dragstart: function ( event ) {
				startDrag( event, { move: node.id } );
			},
			dragover: function ( event ) {
				if ( ! drag ) {
					return;
				}
				clearLayerIndicator();
				drag.target = targetOnLayer( event, node, row );
				if ( drag.target ) {
					event.preventDefault();
					row.setAttribute( 'data-drop', drag.target.mark );
				}
			},
			drop: onDrop,
			dragend: endDrag,
		}, [
			node.children.length ? el( 'span', {
				class: 'zb-layer__toggle dashicons dashicons-arrow-' + ( isOpen ? 'down' : 'right' ) + '-alt2',
				'aria-hidden': 'true',
				click: function ( event ) {
					event.stopPropagation();
					state.collapsed[ node.id ] = isOpen;
					drawLayers();
				},
			} ) : el( 'span', { class: 'zb-layer__toggle' } ),
			icon( node.tag ? defs[ node.tag ].icon : 'wordpress-alt' ),
			el( 'span', { class: 'zb-layer__title', text: titleOf( node ) } ),
			el( 'span', { class: 'zb-layer__text', text: snippet( node ) } ),
		] );

		return el( 'div', {}, [
			row,
			node.children.length && isOpen ? el( 'div', { class: 'zb-layer__children' }, node.children.map( layer ) ) : null,
		] );
	}

	/* ---------- options panel ---------- */

	function drawInspector() {
		var body = refs.inspector;
		var place = state.selected ? find( state.selected ) : null;
		body.textContent = '';
		if ( ! place ) {
			body.appendChild( el( 'p', { class: 'zb-muted', text: t.selectHint } ) );
			return;
		}

		var node = place.node;
		var def = defs[ node.tag ];
		body.appendChild( el( 'div', { class: 'zb-inspector__head' }, [
			elementIcon( def ),
			el( 'strong', { text: titleOf( node ) } ),
		] ) );
		body.appendChild( el( 'div', { class: 'zb-actions' }, [
			iconButton( 'editor-break', t.parent, function () {
				select( place.parent.id, { scroll: true } );
			}, ! place.parent ),
			iconButton( 'arrow-up-alt2', t.moveUp, function () {
				moveBy( node.id, -1 );
			}, 0 === place.index ),
			iconButton( 'arrow-down-alt2', t.moveDown, function () {
				moveBy( node.id, 1 );
			}, place.index === place.list.length - 1 ),
			iconButton( 'admin-page', t.duplicate, function () {
				duplicate( node.id );
			} ),
			iconButton( 'trash', t.remove, function () {
				remove( node.id );
			} ),
			def && data.canSave ? iconButton( 'star-empty', t.saveTemplate, function () {
				saveTemplate( node );
			} ) : null,
		] ) );

		if ( ! def ) {
			body.appendChild( el( 'p', { class: 'zb-muted', text: t.existingHint } ) );
			return;
		}
		if ( def.help ) {
			body.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: def.help } ) );
		}
		if ( def.presets && def.presets.length ) {
			body.appendChild( presetsField( node, def.presets ) );
		}
		if ( def.content ) {
			if ( 'html' === def.content.type ) {
				body.appendChild( codeField( node, def.content.label ) );
			} else {
				body.appendChild( 'rich' === def.content.type ? richField( node, def.content.label ) : plainField( node, def.content.label ) );
				body.appendChild( el( 'p', { class: 'zb-muted zb-small', text: t.inlineHint } ) );
			}
		}
		if ( 1 === def.children.length ) {
			body.appendChild( el( 'button', { type: 'button', class: 'zb-btn zb-btn--light zb-add-child', text: t.addChild.replace( '%s', defs[ def.children[ 0 ] ].title ), click: function () {
				insert( newElement( def.children[ 0 ] ), { parent: node.id, index: node.children.length } );
			} } ) );
		}

		var groups = {};
		( data.optionGroups || [] ).forEach( function ( heading ) {
			var box = el( 'details', { class: 'zb-advanced', open: !! state.groupsOpen[ heading.name ], toggle: function () {
				state.groupsOpen[ heading.name ] = box.open;
			} }, [ el( 'summary', { text: heading.label } ) ] );
			groups[ heading.name ] = box;
		} );
		def.options.forEach( function ( field ) {
			// The values for tablet and mobile are reached by switching device.
			if ( field.device ) {
				return;
			}
			var control = optionField( node, deviceField( node, field ) );
			control.setAttribute( 'data-field', field.key );
			if ( field.responsive ) {
				control.classList.add( 'zb-field--device' );
				control.appendChild( iconButton( state.device.icon, t.perDevice.replace( '%s', t[ state.device.name ] ), function ( event ) {
					event.preventDefault();
					setDevice( DEVICES[ ( DEVICES.indexOf( state.device ) + 1 ) % DEVICES.length ] );
				} ) );
			}
			( groups[ field.group ] || body ).appendChild( control );
		} );
		// A heading with nothing under it holds only its own summary, so it is left out.
		( data.optionGroups || [] ).forEach( function ( heading ) {
			if ( groups[ heading.name ].children.length > 1 ) {
				body.appendChild( groups[ heading.name ] );
			}
		} );
	}

	/** One tile per ready-made look, drawn from the options the look sets. */
	function presetsField( node, presets ) {
		var tiles = presets.map( function ( preset ) {
			return el( 'button', {
				type: 'button',
				class: 'zb-preset',
				title: preset.label,
				'aria-pressed': String( presetOn( node, preset ) ),
				click: function () {
					applyPreset( node, preset );
				},
			}, [
				el( 'span', { class: 'zb-preset__art' + ( preset.atts.bg ? '' : ' zb-preset__art--bare' ), style: preset.style }, [
					el( 'span', { class: 'zb-preset__line' } ),
					el( 'span', { class: 'zb-preset__line' } ),
				] ),
				el( 'span', { class: 'zb-preset__name', text: preset.label } ),
			] );
		} );
		return group( t.looks, [ el( 'div', { class: 'zb-presets' }, tiles ) ] );
	}

	/** The field that holds a per-device option on the device being edited. */
	function deviceField( node, field ) {
		if ( ! field.responsive || ! state.device.suffix ) {
			return field;
		}
		var isMobile = 'mobile' === state.device.name;
		return Object.assign( {}, field, {
			key: field.key + state.device.suffix,
			default: '',
			inherited: ( isMobile && ( field.mobile || node.atts[ field.key + '_t' ] ) ) || node.atts[ field.key ] || String( field.default || '' ),
		} );
	}

	function labelled( label, control, extra ) {
		return el( 'label', { class: 'zb-field' }, [ el( 'span', { class: 'zb-field__label', text: label } ), control, extra ] );
	}

	function group( label, children ) {
		return el( 'div', { class: 'zb-field', role: 'group', 'aria-label': label }, [ el( 'span', { class: 'zb-field__label', text: label } ) ].concat( children ) );
	}

	function plainField( node, label ) {
		var input = el( 'input', { type: 'text', input: function () {
			setContent( node, input.value );
		} } );
		input.value = node.content;
		return labelled( label, input );
	}

	/** Markup typed as it is: a wide box in a fixed-width font, with no spelling marks. */
	function codeField( node, label ) {
		var input = el( 'textarea', { class: 'zb-code', rows: '10', spellcheck: 'false', autocapitalize: 'off', input: function () {
			setContent( node, input.value );
		} } );
		input.value = node.content;
		return labelled( label, input );
	}

	function optionField( node, field ) {
		var value = undefined === node.atts[ field.key ] ? String( field.default || '' ) : String( node.atts[ field.key ] );
		var input;

		function update() {
			setOption( node, field, input.value.trim() );
		}

		switch ( field.type ) {
			case 'select':
				var choices = field.choices;
				if ( undefined !== field.inherited ) {
					choices = [ { value: '', label: t.inherit } ].concat( choices.filter( function ( choice ) {
						return '' !== choice.value;
					} ) );
				}
				if ( 'buttons' === field.control ) {
					return choicesField( node, field, value, choices );
				}
				input = el( 'select', { change: update }, choices.map( function ( choice ) {
					return el( 'option', { value: choice.value, text: choice.label } );
				} ) );
				input.value = value;
				return labelled( field.label, input );

			case 'toggle':
				input = el( 'input', { type: 'checkbox', change: function () {
					setOption( node, field, input.checked ? '1' : '' );
				} } );
				input.checked = '' !== value;
				return el( 'label', { class: 'zb-field zb-field--toggle' }, [ input, el( 'span', { text: field.label } ) ] );

			case 'number':
				if ( 'range' === field.control ) {
					return rangeField( node, field, value );
				}
				input = el( 'input', { type: 'number', min: field.min, max: field.max, placeholder: field.inherited, input: function () {
					if ( ( input.value || undefined !== field.inherited ) && input.checkValidity() ) {
						update();
					}
				} } );
				input.value = value;
				return labelled( field.label, input );

			case 'length':
				var hint = el( 'span', { class: 'zb-field__error', text: t.lengthHint, hidden: true } );
				input = el( 'input', { type: 'text', placeholder: field.inherited || field.default, input: function () {
					var entered = input.value.trim();
					var valid = ! entered || LENGTH.test( entered );
					hint.hidden = valid;
					input.setAttribute( 'aria-invalid', valid ? 'false' : 'true' );
					if ( valid ) {
						setOption( node, field, entered || String( field.default || '' ) );
					}
				} } );
				input.value = value;
				return labelled( field.label, input, hint );

			case 'sides':
				return sidesField( node, field, value );

			case 'color':
				return colorField( node, field, value );

			case 'image':
				return imageField( node, field, value );

			case 'images':
				return imagesField( node, field, value );

			case 'icon':
				return iconField( node, field, value );

			case 'textarea':
				input = el( 'textarea', { class: 'zb-field__textarea', rows: field.rows || 6, placeholder: field.placeholder || '', spellcheck: 'false', input: update } );
				input.value = value;
				return labelled( field.label, input );

			case 'datetime':
				input = el( 'input', { type: 'datetime-local', input: function () {
					if ( input.checkValidity() ) {
						update();
					}
				} } );
				input.value = value;
				return labelled( field.label, input );

			default:
				input = el( 'input', { type: { url: 'url', email: 'email' }[ field.type ] || 'text', input: update } );
				input.value = value;
				return labelled( field.label, input, field.library ? fileButton( node, field, input ) : null );
		}
	}

	/** A few choices as buttons in a row: quicker to read and to hit than a dropdown. */
	function choicesField( node, field, value, choices ) {
		var buttons = choices.map( function ( choice ) {
			return el( 'button', {
				type: 'button',
				class: 'zb-choice',
				text: choice.label,
				title: choice.label,
				'aria-pressed': String( choice.value === value ),
				click: function () {
					buttons.forEach( function ( other ) {
						other.setAttribute( 'aria-pressed', 'false' );
					} );
					buttons[ choices.indexOf( choice ) ].setAttribute( 'aria-pressed', 'true' );
					setOption( node, field, choice.value );
				},
			} );
		} );
		return group( field.label, [ el( 'div', { class: 'zb-choices' }, buttons ) ] );
	}

	/** A number with a small, fixed range: drag it and read the value beside it. */
	function rangeField( node, field, value ) {
		var readout = el( 'output', { class: 'zb-range__value', text: value } );
		var input = el( 'input', { type: 'range', class: 'zb-range', min: field.min, max: field.max, input: function () {
			readout.textContent = input.value;
			setOption( node, field, input.value );
		} } );
		input.value = value;
		return labelled( field.label, input, readout );
	}

	/** Up to four lengths in one value: top, right, bottom and left, as CSS writes them. */
	function sidesField( node, field, value ) {
		var names = [ t.top, t.right, t.bottom, t.left ];
		var parts = String( value || '' ).trim().split( /\s+/ ).filter( Boolean );
		var hint = el( 'span', { class: 'zb-field__error', text: t.lengthHint, hidden: true } );
		var boxes = names.map( function ( name, index ) {
			// One value is every side; two are top/bottom then left/right.
			var start = parts.length ? ( parts[ index ] || parts[ index - 2 ] || parts[ 0 ] ) : '';
			var box = el( 'input', { type: 'text', 'aria-label': field.label + ' — ' + name, placeholder: name, input: function () {
				var entered = boxes.map( function ( one ) {
					return one.value.trim();
				} );
				var bad = entered.some( function ( one ) {
					return one && ! LENGTH.test( one );
				} );
				hint.hidden = ! bad;
				box.setAttribute( 'aria-invalid', bad ? 'true' : 'false' );
				if ( ! bad ) {
					setOption( node, field, shortestSides( entered ) );
				}
			} } );
			box.value = start;
			return box;
		} );
		return group( field.label, [ el( 'div', { class: 'zb-sides' }, boxes ), hint ] );
	}

	/** The shortest way to write four sides: one value, two, or all four. */
	function shortestSides( values ) {
		if ( ! values.join( '' ) ) {
			return '';
		}
		var sides = values.map( function ( one ) {
			return one || '0px';
		} );
		if ( sides[ 0 ] === sides[ 2 ] && sides[ 1 ] === sides[ 3 ] ) {
			return sides[ 0 ] === sides[ 1 ] ? sides[ 0 ] : sides[ 0 ] + ' ' + sides[ 1 ];
		}
		return sides.join( ' ' );
	}

	/** Pick a file of any kind from the media library and put its address in the box. */
	function fileButton( node, field, input ) {
		var library = window.wp && window.wp.media;
		if ( ! library || ! data.canUpload ) {
			return null;
		}
		return el( 'button', { type: 'button', class: 'zb-btn zb-btn--light', text: t.chooseFile, click: function () {
			var frame = library( {
				title: t.chooseFile,
				library: 'any' === field.library ? {} : { type: field.library },
				multiple: false,
			} );
			frame.on( 'select', function () {
				var file = frame.state().get( 'selection' ).first().toJSON();
				input.value = file.url;
				setOption( node, field, file.url );
			} );
			frame.open();
		} } );
	}

	/** The theme color a stored value names, or null when it holds a plain color. */
	function themeColor( value ) {
		var name = 0 === String( value ).indexOf( 'global:' ) ? value.slice( 7 ) : '';
		return ( data.colors || [] ).filter( function ( color ) {
			return color.name === name;
		} )[ 0 ] || null;
	}

	function colorField( node, field, value ) {
		var isHex = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;
		function long( hex ) {
			return 4 === hex.length ? hex.replace( /[0-9a-f]/gi, '$&$&' ) : hex;
		}
		var picker = el( 'input', { type: 'color', 'aria-label': field.label, input: function () {
			put( picker.value );
		} } );
		var text = el( 'input', { type: 'text', 'aria-label': field.label, placeholder: '#', input: function () {
			var entered = text.value.trim();
			var valid = ! entered || isHex.test( entered );
			text.setAttribute( 'aria-invalid', valid ? 'false' : 'true' );
			if ( valid ) {
				put( entered, true );
			}
		} } );
		// One swatch per color set in the Customizer. Naming one keeps this element tied to
		// that setting, so changing the theme's color later moves every element that named it.
		var swatches = ( data.colors || [] ).map( function ( color ) {
			return el( 'button', {
				type: 'button',
				class: 'zb-swatch',
				style: 'background-color:' + color.value,
				title: color.label,
				'aria-label': t.themeColor.replace( '%s', color.label ),
				'aria-pressed': 'false',
				click: function () {
					// Clicking the color this field already uses puts it back to no color.
					put( 'global:' + color.name === value ? '' : 'global:' + color.name );
				},
			} );
		} );

		/**
		 * Show one value in all three controls at once.
		 *
		 * typed is set when the box itself holds the new value already, so that
		 * writing it back does not move the caret to the end of what is typed.
		 */
		function show( next, typed ) {
			var named = themeColor( next );
			value = next;
			// A theme color is shown by name, and the box is locked so the name cannot be half typed over.
			text.readOnly = !! named;
			if ( ! typed ) {
				text.value = named ? named.label : next;
			}
			text.setAttribute( 'aria-invalid', 'false' );
			picker.value = named || isHex.test( next ) ? long( named ? named.value : next ) : '#ffffff';
			swatches.forEach( function ( swatch, at ) {
				swatch.setAttribute( 'aria-pressed', named && data.colors[ at ].name === named.name ? 'true' : 'false' );
			} );
		}

		/** Store a value and show it. */
		function put( next, typed ) {
			show( next, typed );
			setOption( node, field, next );
		}

		show( value );

		var rows = [ el( 'div', { class: 'zb-inline' }, [
			picker,
			text,
			iconButton( 'no-alt', t.clear, function () {
				put( '' );
			} ),
		] ) ];
		if ( swatches.length ) {
			rows.push( el( 'div', { class: 'zb-swatches', role: 'group', 'aria-label': t.themeColors }, swatches ) );
		}
		return group( field.label, rows );
	}

	function imageField( node, field, value ) {
		var library = window.wp && window.wp.media;
		var thumb = el( 'img', { class: 'zb-thumb', alt: '', hidden: true } );

		function showThumb( url ) {
			thumb.src = url;
			thumb.hidden = false;
		}
		if ( value && library ) {
			var attachment = library.attachment( value );
			attachment.fetch().then( function () {
				showThumb( ( attachment.get( 'sizes' ) && attachment.get( 'sizes' ).medium || attachment.attributes ).url );
			} );
		}

		return group( field.label, [
			thumb,
			el( 'div', { class: 'zb-inline' }, [
				el( 'button', { type: 'button', class: 'zb-btn zb-btn--light', disabled: ! library || ! data.canUpload, text: value ? t.replaceImage : t.chooseImage, click: function () {
					var frame = library( { title: t.chooseImage, library: { type: 'image' }, multiple: false } );
					frame.on( 'select', function () {
						var image = frame.state().get( 'selection' ).first().toJSON();
						commit( function () {
							node.atts[ field.key ] = String( image.id );
							if ( ! node.atts.alt && image.alt ) {
								node.atts.alt = image.alt;
							}
						} );
					} );
					frame.open();
				} } ),
				value ? el( 'button', { type: 'button', class: 'zb-btn zb-btn--light', text: t.removeImage, click: function () {
					commit( function () {
						delete node.atts[ field.key ];
					} );
				} } ) : null,
			] ),
		] );
	}

	/**
	 * An icon from the theme's set: a button showing the one chosen opens a
	 * panel of every icon, grouped and searchable by name. The panel is only
	 * built the first time it opens.
	 */
	function iconField( node, field, value ) {
		var icons = data.icons || { groups: [], svg: {} };
		var panelId = 'zb-icons-' + node.id + '-' + field.key;
		var preview = el( 'span', { class: 'zb-icon-pick__svg', 'aria-hidden': 'true' } );
		var name = el( 'span', { class: 'zb-icon-pick__name' } );
		var toggle = el( 'button', { type: 'button', class: 'zb-icon-pick', 'aria-expanded': 'false', 'aria-controls': panelId, click: function () {
			show( panel.hidden );
		} }, [ preview, name ] );
		var clear = el( 'button', { type: 'button', class: 'zb-btn zb-btn--light', text: t.noIcon, click: function () {
			choose( '' );
		} } );
		var panel = el( 'div', { class: 'zb-icon-picker', id: panelId, hidden: true, keydown: function ( event ) {
			if ( 'Escape' === event.key ) {
				event.stopPropagation();
				show( false );
				toggle.focus();
			}
		} } );
		var search, empty, buttons = [];

		function label( icon ) {
			return icon ? icon.replace( /-/g, ' ' ) : t.noIcon;
		}
		function paint() {
			preview.innerHTML = iconSvg( value );
			name.textContent = label( value );
			toggle.setAttribute( 'aria-label', field.label + ': ' + label( value ) + '. ' + t.chooseIcon );
			clear.hidden = ! value;
			buttons.forEach( function ( button ) {
				button.setAttribute( 'aria-pressed', String( button.dataset.icon === value ) );
			} );
		}
		function choose( icon ) {
			value = icon;
			setOption( node, field, icon );
			// Each icon chosen is its own undo step, as a picture chosen is.
			state.lastKey = null;
			paint();
			show( false );
			toggle.focus();
		}
		function filter() {
			var words = search.value.trim().toLowerCase().split( /[\s-]+/ ).filter( Boolean );
			var found = 0;
			panel.querySelectorAll( '.zb-icon-picker__group' ).forEach( function ( part ) {
				var shown = 0;
				part.querySelectorAll( 'button' ).forEach( function ( button ) {
					var match = words.every( function ( word ) {
						return -1 !== button.dataset.icon.indexOf( word );
					} );
					button.hidden = ! match;
					shown += match ? 1 : 0;
				} );
				part.hidden = ! shown;
				found += shown;
			} );
			empty.hidden = !! found;
		}
		function build() {
			search = el( 'input', { type: 'search', class: 'zb-icon-picker__search', 'aria-label': t.searchIcons, placeholder: t.searchIcons, input: filter } );
			empty = el( 'p', { class: 'zb-icon-picker__empty', text: t.noIconsFound, hidden: true } );
			panel.appendChild( search );
			icons.groups.forEach( function ( part ) {
				var grid = el( 'div', { class: 'zb-icon-picker__grid' }, part.names.map( function ( icon ) {
					var button = el( 'button', { type: 'button', class: 'zb-icon-picker__icon', title: label( icon ), 'aria-label': label( icon ), 'data-icon': icon, click: function () {
						choose( icon );
					} } );
					button.innerHTML = iconSvg( icon );
					buttons.push( button );
					return button;
				} ) );
				panel.appendChild( el( 'div', { class: 'zb-icon-picker__group', role: 'group', 'aria-label': part.label }, [
					el( 'span', { class: 'zb-icon-picker__heading', text: part.label } ),
					grid,
				] ) );
			} );
			panel.appendChild( empty );
			paint();
		}
		function show( open ) {
			if ( open && ! search ) {
				build();
			}
			panel.hidden = ! open;
			toggle.setAttribute( 'aria-expanded', String( open ) );
			if ( open ) {
				search.focus();
			}
		}

		paint();
		return group( field.label, [ el( 'div', { class: 'zb-inline' }, [ toggle, clear ] ), panel ] );
	}

	/** A list of images in order. */
	function imagesField( node, field, value ) {
		var library = window.wp && window.wp.media;
		var ids = value ? value.split( ',' ) : [];

		function store( next ) {
			commit( function () {
				node.atts[ field.key ] = next.join( ',' );
			} );
		}
		function shift( index, step ) {
			var next = ids.slice();
			next.splice( index + step, 0, next.splice( index, 1 )[ 0 ] );
			store( next );
		}

		return group( field.label, [
			el( 'div', { class: 'zb-images' }, ids.map( function ( id, index ) {
				var thumb = el( 'img', { alt: '' } );
				if ( library ) {
					var attachment = library.attachment( id );
					attachment.fetch().then( function () {
						thumb.src = ( attachment.get( 'sizes' ) && attachment.get( 'sizes' ).thumbnail || attachment.attributes ).url;
						thumb.alt = attachment.get( 'alt' ) || attachment.get( 'title' ) || '';
					} );
				}
				return el( 'div', { class: 'zb-images__item' }, [
					thumb,
					el( 'div', { class: 'zb-images__tools' }, [
						iconButton( 'arrow-left-alt2', t.earlier, function () {
							shift( index, -1 );
						}, 0 === index ),
						iconButton( 'arrow-right-alt2', t.later, function () {
							shift( index, 1 );
						}, index === ids.length - 1 ),
						iconButton( 'no-alt', t.removeImage, function () {
							store( ids.filter( function ( other ) {
								return other !== id;
							} ) );
						} ),
					] ),
				] );
			} ) ),
			el( 'button', { type: 'button', class: 'zb-btn zb-btn--light', disabled: ! library || ! data.canUpload, text: t.chooseImages, click: function () {
				var frame = library( { title: t.chooseImages, library: { type: 'image' }, multiple: 'add' } );
				frame.on( 'open', function () {
					frame.state().get( 'selection' ).add( ids.map( function ( id ) {
						return library.attachment( id );
					} ) );
				} );
				frame.on( 'select', function () {
					var chosen = frame.state().get( 'selection' ).map( function ( image ) {
						return String( image.id );
					} );
					// Keep the order made here; add new images at the end.
					store( ids.filter( function ( id ) {
						return -1 !== chosen.indexOf( id );
					} ).concat( chosen.filter( function ( id ) {
						return -1 === ids.indexOf( id );
					} ) ) );
				} );
				frame.open();
			} } ),
		] );
	}

	/** A small formatted-text editor with an HTML view. */
	function richField( node, label ) {
		var visual = el( 'div', { class: 'zb-rich', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true', 'aria-label': label, input: function () {
			setContent( node, cleanHtml( visual.innerHTML ) );
		} } );
		var source = el( 'textarea', { class: 'zb-source', rows: '10', spellcheck: 'false', 'aria-label': t.html, hidden: true, input: function () {
			setContent( node, source.value );
		} } );
		visual.innerHTML = cleanHtml( node.content );

		function run( command, value ) {
			visual.focus();
			document.execCommand( command, false, value );
		}
		function tool( name, title, action ) {
			var button = iconButton( name, title, action );
			// Keep the text selection when the toolbar is clicked.
			button.addEventListener( 'mousedown', function ( event ) {
				event.preventDefault();
			} );
			return button;
		}
		var tools = [
			tool( 'editor-paragraph', t.paragraph, function () {
				run( 'formatBlock', 'p' );
			} ),
			tool( 'heading', t.heading, function () {
				run( 'formatBlock', 'h2' );
			} ),
			tool( 'editor-bold', t.bold, function () {
				run( 'bold' );
			} ),
			tool( 'editor-italic', t.italic, function () {
				run( 'italic' );
			} ),
			tool( 'editor-ul', t.bulletList, function () {
				run( 'insertUnorderedList' );
			} ),
			tool( 'editor-ol', t.numberList, function () {
				run( 'insertOrderedList' );
			} ),
			tool( 'admin-links', t.link, function () {
				var url = window.prompt( t.linkPrompt, 'https://' );
				if ( null !== url ) {
					run( url.trim() && 'https://' !== url ? 'createLink' : 'unlink', url.trim() );
				}
			} ),
		];
		var toggle = iconButton( 'editor-code', t.html, function () {
			var toSource = source.hidden;
			source.hidden = ! toSource;
			visual.hidden = toSource;
			toggle.setAttribute( 'aria-pressed', toSource ? 'true' : 'false' );
			tools.forEach( function ( button ) {
				button.disabled = toSource;
			} );
			if ( toSource ) {
				source.value = node.content;
			} else {
				visual.innerHTML = cleanHtml( node.content );
			}
		} );
		return group( label, [ el( 'div', { class: 'zb-toolbar' }, tools.concat( toggle ) ), visual, source ] );
	}

	/* ---------- top bar ---------- */

	function drawStatus() {
		var dirty = isDirty();
		refs.save.disabled = state.saving || ! dirty;
		refs.undo.disabled = ! state.past.length;
		refs.redo.disabled = ! state.future.length;
		var text = state.message || ( state.saving ? t.saving : dirty ? t.unsaved : t.saved );
		if ( refs.status.textContent !== text ) {
			refs.status.textContent = text;
		}
		refs.status.classList.toggle( 'is-error', !! state.message && state.isError );
	}

	function setDevice( device ) {
		state.device = device;
		refs.device.className = 'zb-device zb-device--' + device.name;
		refs.devices.forEach( function ( button, index ) {
			button.setAttribute( 'aria-pressed', DEVICES[ index ] === device ? 'true' : 'false' );
		} );
		drawInspector();
	}

	/** Choose the page template; the preview page is loaded again with it. */
	function templateSelect() {
		if ( ! data.templates.length ) {
			return null;
		}
		var select = el( 'select', { class: 'zb-page-template', 'aria-label': t.pageTemplate, title: t.pageTemplate, change: function () {
			finishInline();
			state.template = select.value;
			refs.iframe.src = data.previewUrl + '&zola_builder_template=' + encodeURIComponent( select.value );
			drawStatus();
		} }, data.templates.map( function ( choice ) {
			return el( 'option', { value: choice.value, text: choice.label } );
		} ) );
		select.value = state.template;
		return select;
	}

	function buildTopbar() {
		refs.status = el( 'span', { class: 'zb-status', role: 'status' } );
		refs.undo = iconButton( 'undo', t.undo, undo );
		refs.redo = iconButton( 'redo', t.redo, redo );
		refs.save = el( 'button', { type: 'button', class: 'zb-btn zb-btn--primary', text: t.save, click: function () {
			save();
		} } );

		refs.devices = DEVICES.map( function ( device ) {
			var button = iconButton( device.icon, t[ device.name ], function () {
				setDevice( device );
			} );
			button.setAttribute( 'aria-pressed', device === state.device ? 'true' : 'false' );
			return button;
		} );

		return el( 'header', { class: 'zb-topbar' }, [
			el( 'div', { class: 'zb-topbar__group zb-topbar__title' }, [
				icon( 'layout' ),
				el( 'strong', { text: 'Zola Builder' } ),
				el( 'span', { class: 'zb-doc-title', text: data.title } ),
			] ),
			el( 'div', { class: 'zb-topbar__group' }, refs.devices.concat( templateSelect() ) ),
			el( 'div', { class: 'zb-topbar__group zb-topbar__end' }, [
				refs.status,
				refs.undo,
				refs.redo,
				iconButton( 'update', t.reload, function () {
					finishInline();
					refs.iframe.contentWindow.location.reload();
				} ),
				data.viewUrl ? el( 'a', { class: 'zb-btn', href: data.viewUrl, target: '_blank', rel: 'noopener', text: t.view } ) : null,
				el( 'a', { class: 'zb-btn', href: data.editUrl, text: t.exit } ),
				refs.save,
			] ),
		] );
	}

	/* ---------- layout ---------- */

	function buildSidebar() {
		refs.layers = el( 'div', { class: 'zb-layers' } );
		refs.templates = el( 'div', {} );
		drawTemplates();
		var panes = { elements: buildElements(), templates: refs.templates, layers: refs.layers };
		var tabs = {};

		function show( key ) {
			Object.keys( panes ).forEach( function ( name ) {
				panes[ name ].hidden = name !== key;
				tabs[ name ].setAttribute( 'aria-selected', name === key ? 'true' : 'false' );
			} );
		}
		Object.keys( panes ).forEach( function ( name ) {
			panes[ name ].setAttribute( 'role', 'tabpanel' );
			tabs[ name ] = el( 'button', { type: 'button', class: 'zb-tab', role: 'tab', text: t[ name ], click: function () {
				show( name );
			} } );
		} );
		show( 'elements' );

		return el( 'aside', { class: 'zb-sidebar' }, [
			el( 'div', { class: 'zb-tabs', role: 'tablist' }, [ tabs.elements, tabs.templates, tabs.layers ] ),
			el( 'div', { class: 'zb-panes' }, [ panes.elements, panes.templates, panes.layers ] ),
		] );
	}

	function onKeydown( event ) {
		var key = event.key.toLowerCase();
		var modifier = event.ctrlKey || event.metaKey;
		var typing = event.target.closest && event.target.closest( 'input,textarea,select,[contenteditable="true"],.media-modal' );

		if ( modifier && 's' === key ) {
			event.preventDefault();
			save();
		} else if ( inline ) {
			if ( 'Escape' === event.key || ( inline.plain && 'Enter' === event.key ) ) {
				event.preventDefault();
				finishInline();
			}
		} else if ( typing ) {
			return;
		} else if ( modifier && 'z' === key ) {
			event.preventDefault();
			( event.shiftKey ? redo : undo )();
		} else if ( modifier && 'y' === key ) {
			event.preventDefault();
			redo();
		} else if ( state.selected && 0 === event.key.indexOf( 'Arrow' ) && nudge( state.selected, event ) ) {
			event.preventDefault();
		} else if ( state.selected && ( 'Delete' === event.key || 'Backspace' === event.key ) ) {
			event.preventDefault();
			remove( state.selected );
		} else if ( 'Escape' === event.key && state.selected ) {
			select( null );
		}
	}

	function mount() {
		state.tree = data.tree.map( makeNode );
		state.savedTree = signature( state.tree );

		// With src set from the start, the frame does not fire a load event for a blank page first.
		refs.iframe = el( 'iframe', { class: 'zb-preview', title: data.title, src: data.previewUrl, load: bindPreview } );
		refs.device = el( 'div', { class: 'zb-device zb-device--desktop' }, [ refs.iframe ] );
		refs.headings = el( 'p', { class: 'zb-headings', role: 'status' } );
		refs.headings.hidden = true;
		refs.canvas = el( 'main', { class: 'zb-canvas' }, [ refs.device, refs.headings ] );
		refs.inspector = el( 'div', { class: 'zb-inspector__body' } );

		document.body.appendChild( el( 'div', { class: 'zb-app' }, [
			buildTopbar(),
			el( 'div', { class: 'zb-body' }, [
				buildSidebar(),
				refs.canvas,
				el( 'aside', { class: 'zb-inspector' }, [ el( 'h2', { class: 'zb-inspector__title', text: t.inspector } ), refs.inspector ] ),
			] ),
		] ) );

		document.addEventListener( 'keydown', onKeydown );
		document.addEventListener( 'mousedown', finishInline );
		window.addEventListener( 'beforeunload', function ( event ) {
			finishInline();
			if ( isDirty() ) {
				event.preventDefault();
			}
		} );
		refresh();
	}

	mount();
} )();
