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
		header: data.header ? data.header.style + '|' + data.header.text : '',
		savedHeader: data.header ? data.header.style + '|' + data.header.text : '',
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
		// Containers opened or closed by hand in the layers list; the others follow the selection.
		expanded: {},
		// The layers list shows even with an element selected, after "Back to the layers".
		browse: false,
		// Where the Add panel puts new elements: { parent: id or null } from "Add block" / "Add to …", else beside the selection.
		addTarget: null,
		inserter: false,
		panelHidden: false,
		sample: data.samples ? data.samples.chosen : 0,
	};
	var CLIPBOARD = 'zola-builder-clipboard';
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

	// The interface's icons, drawn with the theme's own set; a name outside it is a Dashicon.
	var UI_ICONS = {
		'editor-break': 'corner-left-up',
		'arrow-up-alt2': 'arrow-up',
		'arrow-down-alt2': 'arrow-down',
		'arrow-left-alt2': 'chevron-left',
		'arrow-right-alt2': 'chevron-right',
		'admin-page': 'copy',
		'star-empty': 'star',
		'editor-code': 'code',
		'no-alt': 'x',
		undo: 'arrow-back-up',
		redo: 'arrow-forward-up',
		update: 'refresh',
		desktop: 'device-desktop',
		tablet: 'device-tablet',
		smartphone: 'device-mobile',
	};

	function icon( name ) {
		var svg = iconSvg( UI_ICONS[ name ] || name );
		if ( svg ) {
			var holder = el( 'span', { class: 'zb-ui-icon', 'aria-hidden': 'true' } );
			holder.innerHTML = svg;
			return holder;
		}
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

	/** The name shown in the layers list and on the page: the one given, or the element's. */
	function nameOf( node ) {
		return ( node.atts && node.atts.layer ) || titleOf( node );
	}

	function snippet( node ) {
		var words = node.content || node.atts.title || node.atts.heading || node.atts.name || '';
		var text = new DOMParser().parseFromString( words.replace( /<!--[\s\S]*?-->/g, '' ), 'text/html' ).body.textContent;
		return text.replace( /\s+/g, ' ' ).trim().slice( 0, 60 );
	}

	/* ---------- changes and history ---------- */

	function isDirty() {
		return state.template !== state.savedTemplate || state.header !== state.savedHeader || signature( state.tree ) !== state.savedTree;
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
		var before = state.selected;
		change();
		if ( state.selected !== before ) {
			state.browse = false;
		}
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
		drawView();
		drawDeviceMarks();
		drawAdding();
		markSelected();
	}

	function select( id, options ) {
		options = options || {};
		if ( state.selected !== id ) {
			state.lastKey = null;
		}
		state.selected = id;
		state.browse = false;
		if ( id ) {
			state.view = '';
		}
		// Choosing an element by hand ends "Add to …": new ones go beside it again.
		state.addTarget = null;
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
		return targetNear( state.selected, tag );
	}

	/** Inside an element when it takes the new one, else after the nearest parent that fits. */
	function targetNear( id, tag ) {
		var place = id ? find( id ) : null;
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
		var header = state.header;
		state.saving = true;
		state.message = '';
		drawStatus();

		var body = { tree: state.tree, hash: state.hash, force: true === force, template: template };
		if ( data.header ) {
			body.header_style = header.split( '|' )[ 0 ];
			body.header_text = header.split( '|' )[ 1 ];
		}
		post( 'save', body ).then( function ( result ) {
			state.saving = false;
			state.hash = result.hash;
			state.savedTemplate = template;
			state.savedHeader = header;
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

		post( 'preview', { tree: state.tree, sample: state.sample || 0 }, request.signal ).then( function ( result ) {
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
		applyStyles();
		var added = previewElement( scrollTo );
		scrollTo = null;
		if ( added ) {
			added.scrollIntoView( { block: 'nearest' } );
		}
	}

	/** Search engines read one main heading per page best: say so when there is none, or more than one. */
	function checkHeadings( doc ) {
		var count = doc.querySelectorAll( 'h1' ).length;
		var text = 0 === count ? ( data.unindexed ? '' : t.noMainHeading ) : ( count > 1 ? t.manyMainHeadings.replace( '%d', count ) : '' );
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
		placeTag( 'selected', inline ? null : previewElement( state.selected ) );
	}

	/* ---------- name tags on the page ---------- */

	/**
	 * A small tag with the element's name over its top edge: one for the element
	 * the pointer is on, one for the selected element. They sit outside the
	 * rendered content, so a new render leaves them alone.
	 */
	function placeTag( kind, element ) {
		var doc = previewDocument();
		if ( ! doc || ! doc.body ) {
			return;
		}
		var tag = doc.querySelector( '.zb-tag--' + kind );
		var place = element ? find( element.getAttribute( 'data-zb-id' ) ) : null;
		if ( ! place || ( 'hover' === kind && element.classList.contains( 'zb-selected' ) ) ) {
			if ( tag ) {
				tag.hidden = true;
			}
			return;
		}
		if ( ! tag ) {
			tag = doc.createElement( 'div' );
			tag.className = 'zb-tag zb-tag--' + kind;
			tag.setAttribute( 'aria-hidden', 'true' );
			doc.body.appendChild( tag );
		}
		var def = defs[ place.node.tag ];
		tag.innerHTML = 'selected' === kind && def && def.svg ? iconSvg( def.svg ) : '';
		tag.appendChild( doc.createTextNode( nameOf( place.node ) ) );
		tag.hidden = false;
		var box = element.getBoundingClientRect();
		var view = doc.defaultView;
		var height = tag.offsetHeight || 20;
		var top = box.top + view.scrollY;
		// Above the element, or just inside its top when there is no room above.
		var inside = top < height;
		tag.classList.toggle( 'is-inside', inside );
		tag.style.top = ( inside ? Math.max( top, 0 ) : top - height ) + 'px';
		tag.style.left = Math.max( box.left + view.scrollX, 0 ) + 'px';
	}

	var tagFrame = 0;

	/** Put the tags back over their elements once the page has moved under them. */
	function queueTags() {
		window.cancelAnimationFrame( tagFrame );
		tagFrame = window.requestAnimationFrame( function () {
			markSelected();
			var doc = previewDocument();
			var hovered = doc ? doc.querySelector( '.zb-hover' ) : null;
			placeTag( 'hover', hovered );
		} );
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
			closeMenus();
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
			placeTag( 'hover', node && ! inline ? node : null );
		} );
		doc.documentElement.addEventListener( 'mouseleave', function () {
			placeTag( 'hover', null );
		} );
		doc.defaultView.addEventListener( 'resize', queueTags );
		if ( window.ResizeObserver ) {
			// Pictures that load, and fonts, move the elements after they are drawn.
			new window.ResizeObserver( queueTags ).observe( doc.body );
		}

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
		placeTag( 'hover', null );
		placeTag( 'selected', null );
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
		drag = { move: payload.move || null, tag: payload.move ? find( payload.move ).node.tag : payload.tag, tree: payload.tree || null, name: payload.name || '', target: null };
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
			insert( dropped.tree ? namedCopy( dropped.tree, dropped.name ) : newElement( dropped.tag ), dropped.target );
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

	/* ---------- the Add panel ---------- */

	function buildElements() {
		refs.noElements = el( 'p', { class: 'zb-muted', text: t.noElements, hidden: true } );
		return el( 'div', {}, [
			el( 'p', { class: 'zb-muted', text: t.elementsHint } ),
		].concat( data.groups.map( function ( group ) {
			var items = data.elements.filter( function ( element ) {
				return ( element.listed || locked( element ) ) && element.group === group.name;
			} );
			var notes = [];
			items.forEach( function ( element ) {
				var note = locked( element );
				if ( note && -1 === notes.indexOf( note ) ) {
					notes.push( note );
				}
			} );
			// A heading with nothing under it yet is left out.
			return items.length ? el( 'section', { class: 'zb-element-group' }, [
				el( 'h2', { class: 'zb-group', text: group.label } ),
			].concat( notes.map( function ( note ) {
				return el( 'p', { class: 'zb-muted zb-small zb-locked-note', text: note } );
			} ) ).concat( [
				el( 'div', { class: 'zb-elements' }, items.map( paletteItem ) ),
			] ) ) : null;
		} ) ).concat( [ refs.noElements ] ) );
	}

	/** Show only the elements whose name holds the words typed. */
	function filterElements( words ) {
		var query = words.trim().toLowerCase();
		var shown = 0;
		refs.elements.querySelectorAll( '.zb-element-group' ).forEach( function ( part ) {
			var inGroup = 0;
			part.querySelectorAll( '.zb-element' ).forEach( function ( item ) {
				var match = ! query || -1 !== item.textContent.toLowerCase().indexOf( query );
				item.hidden = ! match;
				inGroup += match ? 1 : 0;
			} );
			part.hidden = ! inGroup;
			shown += inGroup;
		} );
		refs.noElements.hidden = shown > 0;
	}

	/** What to turn on before an element can be used, or '' when nothing is missing. */
	function locked( element ) {
		var need = element.needs && data.needs ? data.needs[ element.needs ] : null;
		return ! element.listed && need && ! need.ready ? need.note : '';
	}

	function paletteItem( element ) {
		var note = locked( element );
		if ( note ) {
			// Shown so the owner knows it exists, but it cannot be added until what it needs is turned on.
			return el( 'div', {
				class: 'zb-element is-locked',
				'data-tag': element.tag,
				role: 'button',
				tabindex: '0',
				'aria-disabled': 'true',
				title: note,
			}, [ elementIcon( element ), el( 'span', { text: element.title } ), el( 'span', { class: 'screen-reader-text', text: note } ) ] );
		}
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
		insert( newElement( tag ), addTargetFor( tag ) );
		scrollTo = state.selected;
	}

	/**
	 * Where the Add panel puts an element: at the end of the place chosen with
	 * "Add block" or "Add to …", else (undefined) beside the selection.
	 */
	function addTargetFor( tag ) {
		var goal = state.addTarget;
		if ( ! goal ) {
			return undefined;
		}
		if ( ! goal.parent ) {
			return { parent: null, index: state.tree.length };
		}
		var place = find( goal.parent );
		if ( ! place ) {
			state.addTarget = null;
			return undefined;
		}
		return accepts( place.node, tag ) ? { parent: place.node.id, index: place.node.children.length } : targetNear( place.node.id, tag );
	}

	/** A ready-made section or saved item keeps its name in the layers list. */
	function namedCopy( tree, name ) {
		var copy = makeNode( tree );
		if ( name && defs[ copy.tag ] && ! copy.atts.layer ) {
			copy.atts.layer = name;
		}
		return copy;
	}

	/** One entry that adds a copy of a stored tree. */
	function templateItem( item, iconName, extra ) {
		function add() {
			finishInline();
			insert( namedCopy( item.tree, item.title ), addTargetFor( item.tree.tag ) );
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
					startDrag( event, { tag: item.tree.tag, tree: item.tree, name: item.title } );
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
			el( 'div', {}, data.ready.filter( function ( item ) {
				return ! item.group;
			} ).map( function ( item ) {
				return templateItem( item, item.icon );
			} ) ),
		].concat( readyGroup( 'shop', t.readyShop ), readyGroup( 'cart', t.readyCart ), readyGroup( 'checkout', t.readyCheckout ), readyGroup( 'account', t.readyAccount ) ).concat( [
			el( 'h2', { class: 'zb-group', text: t.mine } ),
			data.saved.length ? null : el( 'p', { class: 'zb-muted', text: t.mineEmpty } ),
			el( 'div', {}, data.saved.filter( function ( item ) {
				return defs[ item.tree.tag ];
			} ).map( function ( item ) {
				return templateItem( item, defs[ item.tree.tag ].svg || defs[ item.tree.tag ].icon, item.canDelete ? iconButton( 'trash', t.remove, function () {
					deleteTemplate( item );
				} ) : null );
			} ) ),
		] ).forEach( function ( part ) {
			if ( part ) {
				refs.templates.appendChild( part );
			}
		} );
	}

	/** The ready-made sections of one group under their own heading, or nothing when there are none. */
	function readyGroup( name, heading ) {
		var items = data.ready.filter( function ( item ) {
			return name === item.group;
		} );
		return items.length ? [
			el( 'h2', { class: 'zb-group', text: heading } ),
			el( 'div', { 'data-ready-group': name }, items.map( function ( item ) {
				return templateItem( item, item.icon );
			} ) ),
		] : [];
	}

	function saveTemplate( node ) {
		var name = ( window.prompt( t.namePrompt, nameOf( node ) ) || '' ).trim();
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

	/** The Add panel, beside the side panel: elements, with a search, and sections. */
	function buildInserter() {
		refs.templates = el( 'div', {} );
		drawTemplates();
		refs.elements = buildElements();
		var panes = { elements: refs.elements, sections: refs.templates };
		var tabs = {};

		function show( key ) {
			Object.keys( panes ).forEach( function ( name ) {
				panes[ name ].hidden = name !== key;
				tabs[ name ].setAttribute( 'aria-selected', name === key ? 'true' : 'false' );
			} );
		}
		Object.keys( panes ).forEach( function ( name ) {
			panes[ name ].id = 'zb-pane-' + name;
			panes[ name ].setAttribute( 'role', 'tabpanel' );
			panes[ name ].setAttribute( 'aria-labelledby', 'zb-tab-' + name );
			tabs[ name ] = el( 'button', { type: 'button', class: 'zb-tab', role: 'tab', id: 'zb-tab-' + name, 'aria-controls': 'zb-pane-' + name, text: t[ name ], click: function () {
				show( name );
			} } );
		} );
		show( 'elements' );

		refs.search = el( 'input', {
			type: 'search',
			class: 'zb-search',
			placeholder: t.searchElements,
			'aria-label': t.searchElements,
			input: function () {
				show( 'elements' );
				filterElements( refs.search.value );
			},
			keydown: function ( event ) {
				if ( 'Escape' === event.key ) {
					event.preventDefault();
					setInserter( false );
				}
			},
		} );
		refs.adding = el( 'div', { class: 'zb-adding', hidden: true } );
		refs.inserter = el( 'section', { class: 'zb-inserter', id: 'zb-inserter', 'aria-label': t.add, hidden: true }, [
			el( 'div', { class: 'zb-panel-head' }, [
				el( 'h2', { class: 'zb-panel-title', text: t.add } ),
				iconButton( 'no-alt', t.close, function () {
					setInserter( false );
					refs.addToggle.focus();
				} ),
			] ),
			refs.adding,
			el( 'div', { class: 'zb-inserter__search' }, [ icon( 'search' ), refs.search ] ),
			el( 'div', { class: 'zb-tabs', role: 'tablist' }, [ tabs.elements, tabs.sections ] ),
			el( 'div', { class: 'zb-panes' }, [ panes.elements, panes.sections ] ),
		] );
		return refs.inserter;
	}

	function setInserter( open ) {
		state.inserter = open;
		refs.inserter.hidden = ! open;
		refs.addToggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( ! open ) {
			state.addTarget = null;
		}
		drawAdding();
	}

	/** Open the Add panel for the end of a container, or of the page (null). */
	function openAdd( parentId ) {
		finishInline();
		state.addTarget = { parent: parentId || null };
		setInserter( true );
		refs.search.focus();
	}

	/** Say which container the Add panel puts new elements in. The end of the page needs no note. */
	function drawAdding() {
		var goal = state.addTarget;
		var place = goal && goal.parent ? find( goal.parent ) : null;
		refs.adding.textContent = '';
		refs.adding.hidden = ! place;
		if ( ! place ) {
			return;
		}
		refs.adding.appendChild( el( 'span', { text: t.addingTo.replace( '%s', nameOf( place.node ) ) } ) );
		refs.adding.appendChild( iconButton( 'no-alt', t.addAnywhere, function () {
			state.addTarget = null;
			drawAdding();
			refs.search.focus();
		} ) );
	}

	/* ---------- layers ---------- */

	function drawLayers() {
		var focused = refs.layers.contains( document.activeElement ) && ! document.activeElement.matches( 'input' ) ? state.selected : null;
		refs.layers.textContent = '';
		if ( ! state.tree.length ) {
			refs.layers.appendChild( el( 'p', { class: 'zb-muted', text: t.layersEmpty } ) );
		}
		state.tree.forEach( function ( node ) {
			refs.layers.appendChild( layer( node ) );
		} );
		refs.layers.appendChild( addRow( null, t.addBlock ) );
		if ( focused ) {
			var row = refs.layers.querySelector( '.is-active' );
			if ( row ) {
				row.focus();
			}
		}
	}

	/** "Add block" under the list, or "Add to …" at the end of an open container. */
	function addRow( parent, label ) {
		return el( 'button', { type: 'button', class: 'zb-layer__add' + ( parent ? '' : ' zb-add-block' ), click: function () {
			openAdd( parent ? parent.id : null );
		} }, [ icon( 'plus' ), el( 'span', { text: label } ) ] );
	}

	/** Open by hand, or because the selection is inside it. */
	function isOpen( node ) {
		if ( undefined !== state.expanded[ node.id ] ) {
			return state.expanded[ node.id ];
		}
		return !! state.selected && node.id !== state.selected && contains( node, state.selected );
	}

	/** The words for "hidden on the screen size being previewed", or ''. */
	function hiddenHere( node ) {
		var name = state.device.name;
		if ( '1' !== String( node.atts[ 'hide_' + name ] || '' ) ) {
			return '';
		}
		return t[ 'hidden' + name.charAt( 0 ).toUpperCase() + name.slice( 1 ) ];
	}

	/** Whether the element has display conditions of its own. */
	function conditional( node ) {
		return ( data.conditionKeys || [] ).some( function ( key ) {
			return '' !== String( node.atts[ key ] || '' );
		} );
	}

	function layer( node ) {
		var def = defs[ node.tag ];
		var open = isOpen( node );
		var holds = !! ( def && def.container );
		var name = nameOf( node );
		var hidden = hiddenHere( node );
		var row = el( 'div', {
			class: 'zb-layer__row' + ( node.id === state.selected ? ' is-active' : '' ) + ( hidden ? ' is-hidden' : '' ),
			role: 'button',
			tabindex: '0',
			draggable: 'true',
			'aria-pressed': node.id === state.selected ? 'true' : 'false',
			title: name !== titleOf( node ) ? titleOf( node ) : null,
			click: function () {
				finishInline();
				select( node.id, { scroll: true } );
			},
			keydown: function ( event ) {
				if ( event.target !== row ) {
					return;
				}
				if ( 'Enter' === event.key || ' ' === event.key ) {
					event.preventDefault();
					select( node.id, { scroll: true } );
				} else if ( 'F2' === event.key ) {
					event.preventDefault();
					rename( node, row );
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
			def ? elementIcon( def ) : icon( 'file-text' ),
			el( 'span', { class: 'zb-layer__title', text: name } ),
			el( 'span', { class: 'zb-layer__text', text: node.atts.layer ? '' : snippet( node ) } ),
			conditional( node ) ? el( 'span', { class: 'zb-layer__hidden zb-layer__conditional', title: t.conditional }, [ icon( 'filter' ), el( 'span', { class: 'screen-reader-text', text: t.conditional } ) ] ) : null,
			hidden ? el( 'span', { class: 'zb-layer__hidden', title: hidden }, [ icon( 'eye-off' ), el( 'span', { class: 'screen-reader-text', text: hidden } ) ] ) : null,
		] );
		var toggle = holds || node.children.length ? el( 'button', {
			type: 'button',
			class: 'zb-layer__toggle',
			'aria-expanded': open ? 'true' : 'false',
			'aria-label': name,
			click: function () {
				state.expanded[ node.id ] = ! open;
				drawLayers();
			},
		}, [ icon( 'chevron-right' ) ] ) : el( 'span', { class: 'zb-layer__toggle' } );

		return el( 'div', { class: 'zb-layer' }, [
			el( 'div', { class: 'zb-layer__line' }, [ toggle, row ] ),
			open ? el( 'div', { class: 'zb-layer__children' }, node.children.map( layer ).concat( holds ? [ addRow( node, t.addTo.replace( '%s', name ) ) ] : [] ) ) : null,
		] );
	}

	/** Type a name for an element in the layers list; an empty one gives it back its own. */
	function rename( node, row ) {
		var title = row.querySelector( '.zb-layer__title' );
		if ( ! defs[ node.tag ] || ! title ) {
			return;
		}
		var input = el( 'input', { type: 'text', class: 'zb-layer__rename', 'aria-label': t.layerName, placeholder: titleOf( node ) } );
		input.value = node.atts.layer || '';
		var done = false;
		function finish( keep ) {
			if ( done ) {
				return;
			}
			done = true;
			var value = input.value.replace( /\s+/g, ' ' ).trim();
			if ( keep && value !== ( node.atts.layer || '' ) ) {
				setOption( node, { key: 'layer', default: '' }, value );
				drawInspector();
			} else {
				drawLayers();
			}
		}
		[ 'click', 'dblclick', 'mousedown' ].forEach( function ( type ) {
			input.addEventListener( type, function ( event ) {
				event.stopPropagation();
			} );
		} );
		input.addEventListener( 'keydown', function ( event ) {
			event.stopPropagation();
			if ( 'Enter' === event.key || 'Escape' === event.key ) {
				event.preventDefault();
				finish( 'Enter' === event.key );
			}
		} );
		input.addEventListener( 'blur', function () {
			finish( true );
		} );
		row.draggable = false;
		title.replaceWith( input );
		input.focus();
		input.select();
	}

	/** The side panel shows the site styles, the selected element's options, or the layers list. */
	function drawView() {
		var styling = 'styles' === state.view;
		var options = ! styling && !! state.selected && ! state.browse && !! find( state.selected );
		refs.layersView.hidden = options || styling;
		refs.optionsView.hidden = ! options;
		refs.stylesView.hidden = ! styling;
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
		body.appendChild( el( 'button', { type: 'button', class: 'zb-back', click: function () {
			state.browse = true;
			drawView();
			var row = refs.layers.querySelector( '.is-active' );
			if ( row ) {
				row.focus();
			}
		} }, [ icon( 'arrow-left' ), el( 'span', { text: t.layers } ) ] ) );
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
			def ? iconButton( 'pencil', t.rename, function () {
				// Back to the layers list, with the name ready to type.
				state.browse = true;
				drawView();
				var row = refs.layers.querySelector( '.zb-layer__row.is-active' );
				if ( row ) {
					rename( node, row );
				}
			} ) : null,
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
			if ( heading.note ) {
				box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: heading.note } ) );
			}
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
			if ( groups[ heading.name ].querySelector( '[data-field]' ) ) {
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
		refs.devices.forEach( function ( button ) {
			button.setAttribute( 'aria-pressed', button.getAttribute( 'data-device' ) === device.name ? 'true' : 'false' );
		} );
		drawInspector();
		drawLayers();
		drawDeviceMarks();
		queueTags();
	}

	/** A dot on a screen size where the selected element has values of its own. */
	function drawDeviceMarks() {
		var place = state.selected ? find( state.selected ) : null;
		var fields = place && defs[ place.node.tag ] ? defs[ place.node.tag ].options : [];
		refs.devices.forEach( function ( button ) {
			var device = DEVICES[ Number( button.getAttribute( 'data-index' ) ) ];
			var own = !! device.suffix && fields.some( function ( field ) {
				return field.responsive && '' !== String( place.node.atts[ field.key + device.suffix ] || '' );
			} );
			button.classList.toggle( 'has-values', own );
			button.title = own ? t.ownValues.replace( '%s', t[ device.name ] ) : t[ device.name ];
		} );
	}

	/** Choose the page template; the preview page is loaded again with it. */
	function templateSelect() {
		if ( ! data.templates.length ) {
			return null;
		}
		var select = el( 'select', { class: 'zb-page-template', 'aria-label': t.pageTemplate, change: function () {
			finishInline();
			state.template = select.value;
			reloadPreview();
			drawStatus();
		} }, data.templates.map( function ( choice ) {
			return el( 'option', { value: choice.value, text: choice.label } );
		} ) );
		select.value = state.template;
		return select;
	}

	/** Load the preview page again with the page settings not saved yet (template, header). */
	function reloadPreview() {
		var url = data.previewUrl + '&zola_builder_template=' + encodeURIComponent( state.template );
		if ( data.header ) {
			var parts = state.header.split( '|' );
			url += '&zola_builder_header_style=' + encodeURIComponent( parts[ 0 ] ) + '&zola_builder_header_text=' + encodeURIComponent( parts[ 1 ] );
		}
		refs.iframe.src = url;
	}

	/** The header of this page: transparent or solid, and its text while transparent; the preview shows it at once. */
	function headerFields() {
		if ( ! data.header ) {
			return [];
		}
		return [ 'style', 'text' ].map( function ( key, index ) {
			var select = el( 'select', { class: 'zb-page-header', 'data-key': key, 'aria-label': t[ 'header_' + key ], change: function () {
				finishInline();
				var parts = state.header.split( '|' );
				parts[ index ] = select.value;
				state.header = parts.join( '|' );
				reloadPreview();
				drawStatus();
			} }, Object.keys( data.headerChoices[ key ] ).map( function ( value ) {
				return el( 'option', { value: value, text: data.headerChoices[ key ][ value ] } );
			} ) );
			select.value = state.header.split( '|' )[ index ];
			return el( 'div', { class: 'zb-menu__field' }, [ el( 'span', { class: 'zb-menu__heading', text: t[ 'header_' + key ] } ), select ] );
		} );
	}

	/** A menu under its button: the browser's popover, so it closes with Escape or a click elsewhere. */
	function menu( id, button, children ) {
		var panel = el( 'div', { class: 'zb-menu', id: id, popover: 'auto' }, children );
		button.setAttribute( 'popovertarget', id );
		panel.addEventListener( 'beforetoggle', function ( event ) {
			if ( 'open' === event.newState ) {
				var box = button.getBoundingClientRect();
				panel.style.top = ( box.bottom + 6 ) + 'px';
				panel.style.left = Math.max( 8, Math.min( box.left, window.innerWidth - 340 ) ) + 'px';
			}
		} );
		return panel;
	}

	/** Clicks inside the preview frame do not reach this page, so they close open menus here. */
	function closeMenus() {
		document.querySelectorAll( '.zb-menu' ).forEach( function ( panel ) {
			try {
				if ( panel.matches( ':popover-open' ) ) {
					panel.hidePopover();
				}
			} catch ( error ) {}
		} );
	}

	function menuItem( iconName, label, attrs, extra ) {
		return el( attrs.href ? 'a' : 'button', Object.assign( attrs.href ? {} : { type: 'button' }, attrs, { class: 'zb-menu__item ' + ( attrs.class || '' ) } ), [
			iconName ? icon( iconName ) : null,
			el( 'span', { class: 'zb-menu__label', text: label } ),
		].concat( extra || [] ) );
	}

	/** The document menu: pages, posts, saved Blocks and template parts, each a list of its own. */
	function buildDocuments( button ) {
		var home = el( 'div', { class: 'zb-menu__home' } );
		var list = el( 'div', { class: 'zb-menu__sub', hidden: true } );

		function back() {
			list.hidden = true;
			home.hidden = false;
			var first = home.querySelector( 'button' );
			if ( first ) {
				first.focus();
			}
		}

		function open( part ) {
			list.textContent = '';
			list.appendChild( el( 'div', { class: 'zb-menu__bar' }, [
				iconButton( 'arrow-left-alt2', t.back, back ),
				el( 'strong', { text: part.label } ),
			] ) );
			list.appendChild( el( 'div', { class: 'zb-menu__list' }, part.items.map( function ( item ) {
				var note = item.part || ( item.draft ? t.draft : '' );
				return menuItem( null, item.title, { href: item.url, class: 'zb-menu__link' + ( item.empty ? ' is-empty' : '' ), 'aria-current': item.current ? 'page' : null }, [
					note ? el( 'span', { class: 'zb-menu__note', text: note } ) : null,
					item.current ? icon( 'check' ) : null,
				] );
			} ) ) );
			home.hidden = true;
			list.hidden = false;
			var first = list.querySelector( 'a' );
			if ( first ) {
				first.focus();
			}
		}

		data.documents.forEach( function ( part ) {
			if ( part.heading ) {
				home.appendChild( el( 'p', { class: 'zb-menu__heading', text: part.heading } ) );
			}
			home.appendChild( menuItem( part.icon, part.label, { click: function () {
				open( part );
			} }, [ icon( 'chevron-right' ) ] ) );
		} );
		if ( data.styles && data.styles.fields ) {
			home.appendChild( el( 'p', { class: 'zb-menu__heading', text: t.siteStyles } ) );
			home.appendChild( menuItem( 'palette', t.siteStyles, { class: 'zb-styles-open', click: function () {
				closeMenus();
				openStyles();
			} } ) );
		}
		var panel = menu( 'zb-docs', button, [ home, list ] );
		panel.classList.add( 'zb-menu--docs' );
		panel.addEventListener( 'toggle', function ( event ) {
			if ( 'closed' === event.newState ) {
				list.hidden = true;
				home.hidden = false;
			}
		} );
		return panel;
	}

	/* ---------- site styles ---------- */

	/**
	 * The site styles: as saved, as the page in the frame was loaded with, and as changed
	 * in the panel. The page shows the changed ones through the CSS variables they stand for.
	 */
	var styles = ( function () {
		var saved = {};
		( ( data.styles && data.styles.fields ) || [] ).forEach( function ( field ) {
			saved[ field.key ] = field.value;
		} );
		return { saved: saved, loaded: Object.assign( {}, saved ), draft: Object.assign( {}, saved ), saving: false };
	}() );

	function stylesDirty() {
		return Object.keys( styles.draft ).some( function ( key ) {
			return styles.draft[ key ] !== styles.saved[ key ];
		} );
	}

	/** Set the CSS variables of every style that differs from what the page was loaded with. */
	function applyStyles() {
		var doc = previewDocument();
		if ( ! doc || ! doc.documentElement || ! data.styles || ! data.styles.fields ) {
			return;
		}
		data.styles.fields.forEach( function ( field ) {
			var changed = styles.draft[ field.key ] !== styles.loaded[ field.key ];
			( field.vars || [] ).forEach( function ( name ) {
				if ( changed ) {
					doc.documentElement.style.setProperty( name, styles.draft[ field.key ] + ( field.unit || '' ) );
				} else {
					doc.documentElement.style.removeProperty( name );
				}
			} );
		} );
	}

	function openStyles() {
		finishInline();
		state.view = 'styles';
		drawStyles();
		drawView();
		refs.stylesView.querySelector( '.zb-back' ).focus();
	}

	function drawStyles() {
		var box = refs.stylesView;
		box.textContent = '';
		box.appendChild( el( 'button', { type: 'button', class: 'zb-back', click: function () {
			state.view = '';
			state.browse = true;
			drawView();
		} }, [ icon( 'arrow-left' ), el( 'span', { text: t.layers } ) ] ) );
		box.appendChild( el( 'div', { class: 'zb-inspector__head' }, [ icon( 'palette' ), el( 'strong', { text: t.siteStyles } ) ] ) );
		box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: t.stylesHint } ) );
		Object.keys( data.styles.groups ).forEach( function ( name ) {
			var fields = data.styles.fields.filter( function ( field ) {
				return name === field.group;
			} );
			if ( fields.length ) {
				box.appendChild( el( 'details', { class: 'zb-advanced', open: true }, [ el( 'summary', { text: data.styles.groups[ name ] } ) ].concat( fields.map( styleField ) ) ) );
			}
		} );
		refs.stylesSave = el( 'button', { type: 'button', class: 'zb-btn zb-btn--primary', text: t.stylesSave, click: saveStyles } );
		refs.stylesReset = el( 'button', { type: 'button', class: 'zb-btn zb-btn--light', text: t.stylesReset, click: function () {
			styles.draft = Object.assign( {}, styles.saved );
			applyStyles();
			drawStyles();
		} } );
		box.appendChild( el( 'div', { class: 'zb-styles__actions' }, [ refs.stylesSave, refs.stylesReset ] ) );
		box.appendChild( el( 'a', { class: 'zb-styles__more', href: data.styles.customizer, target: '_blank', rel: 'noopener', text: t.stylesMore } ) );
		markStyles();
	}

	function markStyles() {
		var dirty = stylesDirty();
		refs.stylesSave.disabled = ! dirty || styles.saving;
		refs.stylesReset.disabled = ! dirty || styles.saving;
	}

	/** One setting: a color (picker and hex), a font (a list) or a number. */
	function styleField( field ) {
		var value = styles.draft[ field.key ];
		var input;
		function put( next ) {
			styles.draft[ field.key ] = String( next );
			applyStyles();
			markStyles();
		}
		function long( hex ) {
			return 4 === hex.length ? hex.replace( /[0-9a-f]/gi, '$&$&' ) : hex;
		}
		var note = field.reload ? el( 'span', { class: 'zb-muted zb-small', text: t.stylesReload } ) : null;
		if ( 'color' === field.type ) {
			var picker = el( 'input', { type: 'color', 'aria-label': field.label, value: long( value ), input: function () {
				text.value = picker.value;
				text.setAttribute( 'aria-invalid', 'false' );
				put( picker.value );
			} } );
			var text = el( 'input', { type: 'text', 'aria-label': field.label, value: value, spellcheck: 'false', input: function () {
				var entered = text.value.trim();
				var valid = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test( entered );
				text.setAttribute( 'aria-invalid', valid ? 'false' : 'true' );
				if ( valid ) {
					picker.value = long( entered );
					put( entered );
				}
			} } );
			return el( 'div', { class: 'zb-field zb-style-color', role: 'group', 'aria-label': field.label, 'data-style': field.key }, [
				el( 'span', { class: 'zb-field__label', text: field.label } ),
				el( 'span', { class: 'zb-style-color__row' }, [ picker, text ] ),
			] );
		}
		if ( 'select' === field.type ) {
			input = el( 'select', { change: function () {
				put( input.value );
			} }, field.choices.map( function ( choice ) {
				return el( 'option', { value: choice.value, text: choice.label } );
			} ) );
			input.value = value;
		} else {
			input = el( 'input', { type: 'number', min: field.min, max: field.max, step: field.step, value: value, input: function () {
				if ( '' !== input.value && input.checkValidity() ) {
					put( input.value );
				}
			} } );
		}
		var wrap = labelled( field.label, input, note );
		wrap.setAttribute( 'data-style', field.key );
		return wrap;
	}

	function saveStyles() {
		var values = {};
		var reload = false;
		data.styles.fields.forEach( function ( field ) {
			if ( styles.draft[ field.key ] !== styles.saved[ field.key ] ) {
				values[ field.key ] = styles.draft[ field.key ];
				reload = reload || field.reload;
			}
		} );
		styles.saving = true;
		markStyles();
		post( data.stylesUrl, { values: values } ).then( function ( result ) {
			styles.saving = false;
			Object.keys( result.values || {} ).forEach( function ( key ) {
				styles.saved[ key ] = String( result.values[ key ] );
				styles.draft[ key ] = styles.saved[ key ];
			} );
			// The theme colors offered by every color option follow.
			data.styles.fields.forEach( function ( field ) {
				( data.colors || [] ).forEach( function ( color ) {
					if ( field.color && color.name === field.color ) {
						color.value = styles.saved[ field.key ];
					}
				} );
			} );
			state.message = t.stylesSaved;
			state.isError = false;
			drawStatus();
			drawStyles();
			if ( reload ) {
				refs.iframe.contentWindow.location.reload();
			} else {
				applyStyles();
			}
		} ).catch( function () {
			styles.saving = false;
			markStyles();
			showError( t.stylesError );
		} );
	}

	/** Page settings: the page template, reloading the preview, the live page and the way back. */
	function buildSettings( button ) {
		var select = templateSelect();
		return menu( 'zb-settings', button, [
			select ? el( 'div', { class: 'zb-menu__field' }, [ el( 'span', { class: 'zb-menu__heading', text: t.pageTemplate } ), select ] ) : null,
		].concat( headerFields(), [
			menuItem( 'update', t.reload, { click: function () {
				finishInline();
				refs.iframe.contentWindow.location.reload();
			} } ),
			data.viewUrl ? menuItem( 'external-link', t.view, { href: data.viewUrl, target: '_blank', rel: 'noopener' } ) : null,
			menuItem( 'logout', t.exit, { href: data.editUrl } ),
		] ) );
	}

	/** What is being edited, as an icon: a page, a post, a saved Block or a part of the site. */
	function kindIcon() {
		var isPart = ( data.documents || [] ).some( function ( part ) {
			return 'parts' === part.name && part.items.some( function ( item ) {
				return item.current;
			} );
		} );
		return isPart ? 'template' : { page: 'file-text', post: 'news', block: 'components', popup: 'app-window' }[ data.kind ] || 'file-text';
	}

	var LOGO = '<svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true" focusable="false"><rect width="32" height="32" rx="9" fill="currentColor"/><path d="M10.5 10.5h11l-11 11h11" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	function buildTopbar() {
		refs.status = el( 'span', { class: 'zb-status', role: 'status' } );
		refs.undo = iconButton( 'undo', t.undo, undo );
		refs.redo = iconButton( 'redo', t.redo, redo );
		refs.save = el( 'button', { type: 'button', class: 'zb-btn zb-btn--primary', text: data.published ? t.update : t.save, click: function () {
			save();
		} } );

		// Small to large, left to right.
		refs.devices = DEVICES.slice().reverse().map( function ( device ) {
			return el( 'button', {
				type: 'button',
				class: 'zb-device-btn',
				'data-device': device.name,
				'data-index': String( DEVICES.indexOf( device ) ),
				'aria-label': t[ device.name ],
				title: t[ device.name ],
				'aria-pressed': device === state.device ? 'true' : 'false',
				click: function () {
					setDevice( device );
				},
			}, [ icon( device.icon ) ] );
		} );

		refs.panelToggle = el( 'button', { type: 'button', class: 'zb-icon-btn zb-panel-toggle', 'aria-label': t.panel, title: t.panel, 'aria-expanded': 'true', 'aria-controls': 'zb-sidebar', click: function () {
			setPanel( state.panelHidden );
		} }, [ icon( 'layout-sidebar-left-collapse' ) ] );
		refs.addToggle = el( 'button', { type: 'button', class: 'zb-add-toggle', 'aria-expanded': 'false', 'aria-controls': 'zb-inserter', click: function () {
			if ( state.inserter ) {
				setInserter( false );
			} else {
				state.addTarget = null;
				setInserter( true );
			}
		} }, [ icon( 'plus' ), el( 'span', { text: t.add } ) ] );

		var logo = el( 'a', { class: 'zb-logo', href: data.editUrl, title: t.exit, 'aria-label': t.exit } );
		logo.innerHTML = LOGO;
		var hasDocuments = data.documents && data.documents.length;
		var docButton = el( 'button', { type: 'button', class: 'zb-doc', title: t.documents, disabled: ! hasDocuments }, [
			icon( kindIcon() ),
			el( 'span', { class: 'zb-doc__title', text: data.title } ),
			hasDocuments ? icon( 'chevron-down' ) : null,
		] );
		var settings = el( 'button', { type: 'button', class: 'zb-icon-btn zb-settings-toggle', 'aria-label': t.settings, title: t.settings }, [ icon( 'settings' ) ] );

		return el( 'header', { class: 'zb-topbar' }, [
			el( 'div', { class: 'zb-topbar__start' }, [
				logo,
				docButton,
				settings,
				hasDocuments ? buildDocuments( docButton ) : null,
				buildSettings( settings ),
			] ),
			el( 'div', { class: 'zb-topbar__main' }, [
				el( 'div', { class: 'zb-topbar__group' }, [ refs.panelToggle, refs.addToggle ] ),
				el( 'div', { class: 'zb-devices', role: 'group', 'aria-label': t.screenSize }, refs.devices ),
				el( 'div', { class: 'zb-topbar__group zb-topbar__end' }, [
					refs.status,
					refs.undo,
					refs.redo,
					refs.save,
					data.viewUrl ? el( 'a', { class: 'zb-icon-btn zb-preview-link', href: data.viewUrl, target: '_blank', rel: 'noopener', 'aria-label': t.preview, title: t.preview }, [ icon( 'player-play' ) ] ) : null,
				] ),
			] ),
		] );
	}

	function setPanel( show ) {
		state.panelHidden = ! show;
		refs.app.classList.toggle( 'is-panel-hidden', ! show );
		refs.panelToggle.setAttribute( 'aria-expanded', show ? 'true' : 'false' );
		queueTags();
	}

	/* ---------- layout ---------- */

	/** A single post or product template shows one of them: this picks which. */
	function sampleChooser() {
		var samples = data.samples && data.samples.items;
		if ( ! samples || ! samples.length ) {
			return null;
		}
		var select = el( 'select', { class: 'zb-sample__select', 'aria-label': t.previewPick, change: function () {
			state.sample = Number( select.value );
			renderPreview();
		} }, samples.map( function ( item ) {
			return el( 'option', { value: String( item.id ), text: t.previewWith.replace( '%s', item.title ) } );
		} ) );
		select.value = String( state.sample );
		return el( 'div', { class: 'zb-sample' }, [ icon( 'eye' ), select, icon( 'chevron-down' ) ] );
	}

	/** The side panel: the layers list, or the options of the selected element. */
	function buildSidebar() {
		refs.layers = el( 'div', { class: 'zb-layers' } );
		refs.inspector = el( 'div', { class: 'zb-inspector__body' } );
		refs.optionsView = el( 'div', { class: 'zb-inspector', hidden: true }, [ refs.inspector ] );
		refs.layersView = el( 'div', { class: 'zb-layers-view' }, [
			sampleChooser(),
			el( 'h2', { class: 'screen-reader-text', text: t.layers } ),
			refs.layers,
		] );
		refs.stylesView = el( 'div', { class: 'zb-inspector zb-styles', hidden: true } );
		return el( 'aside', { class: 'zb-sidebar', id: 'zb-sidebar', 'aria-label': t.layers }, [ refs.layersView, refs.optionsView, refs.stylesView ] );
	}

	/** Copy the selected element, to paste here or on another page. */
	function copyNode( id ) {
		var place = find( id );
		if ( ! place || ! defs[ place.node.tag ] ) {
			return;
		}
		try {
			window.localStorage.setItem( CLIPBOARD, JSON.stringify( place.node ) );
		} catch ( error ) {
			return;
		}
		state.message = t.copied;
		state.isError = false;
		drawStatus();
	}

	/** Paste what was copied beside the selection. False when there is nothing to paste. */
	function pasteNode() {
		var stored = null;
		try {
			stored = JSON.parse( window.localStorage.getItem( CLIPBOARD ) || 'null' );
		} catch ( error ) {
			stored = null;
		}
		if ( ! stored || 'object' !== typeof stored || ! defs[ stored.tag ] || ! Array.isArray( stored.children ) ) {
			return false;
		}
		finishInline();
		insert( makeNode( stored ) );
		scrollTo = state.selected;
		return true;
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
		} else if ( modifier && 'c' === key && state.selected ) {
			var chosen = ( event.target.ownerDocument || document ).getSelection();
			// Text picked on the page is copied as text.
			if ( chosen && ! chosen.isCollapsed ) {
				return;
			}
			event.preventDefault();
			copyNode( state.selected );
		} else if ( modifier && 'v' === key ) {
			if ( pasteNode() ) {
				event.preventDefault();
			}
		} else if ( modifier && 'd' === key && state.selected ) {
			event.preventDefault();
			duplicate( state.selected );
		} else if ( state.selected && 0 === event.key.indexOf( 'Arrow' ) && nudge( state.selected, event ) ) {
			event.preventDefault();
		} else if ( state.selected && ( 'Delete' === event.key || 'Backspace' === event.key ) ) {
			event.preventDefault();
			remove( state.selected );
		} else if ( 'Escape' === event.key && state.selected ) {
			select( null );
		} else if ( 'Escape' === event.key && state.inserter ) {
			setInserter( false );
			refs.addToggle.focus();
		}
	}

	function mount() {
		state.tree = data.tree.map( makeNode );
		state.savedTree = signature( state.tree );

		// With src set from the start, the frame does not fire a load event for a blank page first.
		refs.iframe = el( 'iframe', { class: 'zb-preview', title: data.title, src: data.previewUrl, load: bindPreview } );
		refs.iframe.addEventListener( 'load', function () {
			// A page loaded now has the saved styles in its own CSS.
			styles.loaded = Object.assign( {}, styles.saved );
		} );
		refs.device = el( 'div', { class: 'zb-device zb-device--desktop' }, [ refs.iframe ] );
		refs.headings = el( 'p', { class: 'zb-headings', role: 'status' } );
		refs.headings.hidden = true;
		refs.canvas = el( 'main', { class: 'zb-canvas' }, [ refs.device, refs.headings ] );

		refs.app = el( 'div', { class: 'zb-app' }, [
			buildTopbar(),
			el( 'div', { class: 'zb-body' }, [
				buildSidebar(),
				buildInserter(),
				refs.canvas,
			] ),
		] );
		document.body.appendChild( refs.app );

		document.addEventListener( 'keydown', onKeydown );
		document.addEventListener( 'mousedown', finishInline );
		window.addEventListener( 'beforeunload', function ( event ) {
			finishInline();
			if ( isDirty() || stylesDirty() ) {
				event.preventDefault();
			}
		} );
		refresh();
	}

	mount();
} )();
