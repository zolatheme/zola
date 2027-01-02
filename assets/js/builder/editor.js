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
	var SYNCED = 'zola_synced';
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
	var OFFSET = /^(0|-?\d{1,4}(\.\d{1,3})?(px|em|rem|%|vw|vh|svh))$/i;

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
		// The layers list shows even with an element selected: it stays until options are asked for (openOptions(), a click on the page).
		browse: true,
		// Where the Add panel puts new elements: { parent: id or null } from "Add block" / "Add to …",
		// { ref: id, side: 'before' | 'after' } from a + on the page, else beside the selection.
		addTarget: null,
		inserter: false,
		panelHidden: false,
		sample: data.samples ? data.samples.chosen : 0,
		// Whether visitors can see it, whether the user may publish it, and where it is seen.
		status: data.status,
	};
	var CLIPBOARD = 'zola-builder-clipboard';
	// What this browser remembers about the Add panel: the elements used last, and the headings opened or closed.
	var RECENT = 'zola-builder-recent';
	var HEADINGS = 'zola-builder-groups';
	var drag = null;
	var inline = null;
	// The place of the + between the layers: { ref, side }, as in state.addTarget.
	var layerGoal = null;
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
		'admin-page': 'copy-plus',
		'editor-paragraph': 'pilcrow',
		'editor-bold': 'bold',
		'editor-italic': 'italic',
		'editor-ul': 'list',
		'editor-ol': 'list-numbers',
		'admin-links': 'link',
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

	/** An icon as markup, drawn as zola_icon() draws it: from the theme's set and library, checked when they were built, one of the site's own, read into plain shapes by the server, or a picture. */
	function iconSvg( name ) {
		var icons = data.icons;
		var own = icons && icons.own[ name ];
		var shapes = icons && icons.svg[ name ];
		if ( icons && icons.pictures[ name ] ) {
			return el( 'img', { src: icons.pictures[ name ], alt: '' } ).outerHTML;
		}
		if ( own ) {
			return '<svg viewBox="' + own.box + '" width="24" height="24" fill="currentColor" aria-hidden="true" focusable="false">' + own.inside + '</svg>';
		}
		if ( ! shapes ) {
			return '';
		}
		var look = /-filled$/.test( name ) ? 'fill="currentColor"' : 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
		return '<svg viewBox="0 0 24 24" width="24" height="24" ' + look + ' aria-hidden="true" focusable="false">' + shapes + '</svg>';
	}

	/** What an icon is called: its name, or the words given to one of the site's own. */
	function iconLabel( name ) {
		if ( ! name ) {
			return t.noIcon;
		}
		return data.icons.own[ name ] ? data.icons.own[ name ].label : ( /^media-/.test( name ) ? t.ownPicture : name.replace( /-/g, ' ' ) );
	}

	/** Ask the routes of the icons; the method goes in the address. */
	function askIcons( method, name, body ) {
		var url = data.icons.url + ( name ? '/' + name : '' );
		return post( url + ( -1 === url.indexOf( '?' ) ? '?' : '&' ) + '_method=' + method, body || {} );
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

	/** Something this browser was asked to remember, or the fallback when there is nothing of its kind. */
	function remembered( key, fallback ) {
		try {
			var stored = JSON.parse( window.localStorage.getItem( key ) );
			return stored && 'object' === typeof stored && Array.isArray( stored ) === Array.isArray( fallback ) ? stored : fallback;
		} catch ( error ) {
			return fallback;
		}
	}

	function remember( key, value ) {
		try {
			window.localStorage.setItem( key, JSON.stringify( value ) );
		} catch ( error ) {}
	}

	/** Put names into a translated sentence: %s, or %1$s and %2$s. */
	function fill( sentence, names ) {
		return sentence.replace( /%(?:(\d)\$)?s/g, function ( mark, number ) {
			return names[ number ? number - 1 : 0 ];
		} );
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
		// The browser puts a list inside the paragraph it was made of; read back, that leaves an empty one on each side.
		parsed.body.querySelectorAll( 'p:empty' ).forEach( function ( node ) {
			if ( ! node.attributes.length ) {
				node.remove();
			}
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

	/** Whether there is an element of this kind anywhere in a list. */
	function holds( list, tag ) {
		return list.some( function ( node ) {
			return tag === node.tag || holds( node.children, tag );
		} );
	}

	/** May an element of this kind sit directly inside parent (null is the page)? */
	function accepts( parent, tag ) {
		if ( ! parent ) {
			return ! tag || SECTION === tag || SYNCED === tag;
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
		var block = blockOf( node );
		// A Block with sections of its own has the width of the page already.
		while ( ! accepts( null, node.tag ) || ( SYNCED === node.tag && ! ( block && block.wide ) ) ) {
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

	/** The Block a Synced Block shows, as the site lists it, or null. */
	function blockOf( node ) {
		return ( SYNCED === node.tag && data.blocks.find( function ( block ) {
			return String( block.id ) === String( node.atts.block );
		} ) ) || null;
	}

	/** The name shown in the layers list and on the page: the one given, the Block's, or the element's. */
	function nameOf( node ) {
		return ( node.atts && node.atts.layer ) || ( blockOf( node ) || {} ).title || titleOf( node );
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
		if ( ! state.selected ) {
			state.browse = true;
		}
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

	/** Choose an element. Its options show, unless options.browse keeps the layers list. */
	function select( id, options ) {
		options = options || {};
		if ( state.selected !== id ) {
			state.lastKey = null;
		}
		state.selected = id;
		state.browse = !! options.browse;
		if ( id ) {
			state.view = '';
			if ( state.inserter ) {
				// Its options take the Add panel's place.
				setInserter( false );
			}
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

	/** From the layers list to the options of one of its elements. Dragging a layer never comes here. */
	function openOptions( id ) {
		finishInline();
		select( id, { scroll: true } );
		refs.inspector.querySelector( '.zb-back' ).focus();
	}

	/* ---------- actions ---------- */

	/** Insert a node at a drop target or beside the selection. Its options take the Add panel's place. */
	function insert( node, target ) {
		if ( state.inserter ) {
			setInserter( false );
			state.view = '';
			state.browse = false;
		}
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
		if ( node.put ) {
			// Not an element: the same fields set the site's styles and the values elements start from.
			node.put( field, value === String( field.default || '' ) ? undefined : value );
			showApplying();
			return;
		}
		commit( function () {
			if ( value === String( field.default || '' ) ) {
				delete node.atts[ field.key ];
			} else {
				node.atts[ field.key ] = value;
			}
		}, 'option:' + node.id + ':' + field.key );
		showApplying();
	}

	/** What an element's options are worth when nothing has been set. */
	function optionDefaults( node ) {
		if ( node.defaults ) {
			return node.defaults;
		}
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

	/** Show it there before the page is drawn again. */
	function showOver( element, from, across, down ) {
		element.style.setProperty( '--zb-over-x', from.x + across * from.acrossWay + 'px' );
		element.style.setProperty( '--zb-over-y', from.y + down * from.downWay + 'px' );
	}

	/** Whether an element is laid over its container, and so is moved by its distance from there. */
	function liesOver( id ) {
		var place = find( id );
		return !! place && 'over' === place.node.atts.place;
	}

	/** How far an element laid over its container lies from the edge it goes by, in pixels, and which way that grows. */
	function overFrom( element ) {
		var look = element.ownerDocument.defaultView.getComputedStyle( element );
		var end = element.classList.contains( 'zola-over--right' );
		var bottom = element.classList.contains( 'zola-over--bottom' );
		return {
			x: parseFloat( look[ end ? 'insetInlineEnd' : 'insetInlineStart' ] ) || 0,
			y: parseFloat( look[ bottom ? 'bottom' : 'top' ] ) || 0,
			acrossWay: ( end ? -1 : 1 ) * ( 'rtl' === look.direction ? -1 : 1 ),
			downWay: bottom ? -1 : 1,
		};
	}

	/** Keep where it was moved to, for the screen size being edited. */
	function placeOver( id, from, across, down, key ) {
		var end = state.device.suffix;
		var spot = {};
		spot[ 'place_x' + end ] = Math.round( from.x + across * from.acrossWay ) + 'px';
		spot[ 'place_y' + end ] = Math.round( from.y + down * from.downWay ) + 'px';
		commit( function () {
			setAtts( find( id ).node, spot );
		}, key );
		drawInspector();
	}

	/** Arrow keys move a selected point by one percent, or five with Shift, and what lies over its container by one pixel, or eight. */
	function nudge( id, event ) {
		var place = find( id );
		var move = { ArrowLeft: [ -1, 0 ], ArrowRight: [ 1, 0 ], ArrowUp: [ 0, -1 ], ArrowDown: [ 0, 1 ] }[ event.key ];
		if ( ! place || ! move || event.altKey || event.ctrlKey || event.metaKey ) {
			return false;
		}
		if ( liesOver( id ) && previewElement( id ) ) {
			var far = event.shiftKey ? 8 : 1;
			var element = previewElement( id );
			var from = overFrom( element );
			placeOver( id, from, move[ 0 ] * far, move[ 1 ] * far, 'nudge:' + id );
			showOver( element, from, move[ 0 ] * far, move[ 1 ] * far );
			return true;
		}
		if ( POINT !== place.node.tag ) {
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

	/**
	 * Store the page.
	 *
	 * @param {boolean} force   Over a version saved somewhere else meanwhile.
	 * @param {boolean} publish Show it to visitors too.
	 */
	function save( force, publish ) {
		finishInline();
		if ( state.saving || ( ! force && ! publish && ! isDirty() ) ) {
			return;
		}
		var sent = signature( state.tree );
		var template = state.template;
		var header = state.header;
		state.saving = true;
		state.message = '';
		drawStatus();

		var body = { tree: state.tree, hash: state.hash, force: true === force, publish: true === publish, template: template };
		if ( data.header ) {
			body.header_style = header.split( '|' )[ 0 ];
			body.header_text = header.split( '|' )[ 1 ];
		}
		post( 'save', body ).then( function ( result ) {
			state.saving = false;
			state.status = { published: result.published, canPublish: result.canPublish, viewUrl: result.viewUrl };
			state.isError = false;
			state.message = publish ? t.published : '';
			drawSaveButtons();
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
					save( true, publish );
				}
				return;
			}
			showError( 'zola_builder_publish' === error.code ? error.message : t.saveError );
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

		post( 'preview', { tree: state.tree, sample: state.sample || 0, styles: changedStyles() || undefined }, request.signal ).then( function ( result ) {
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
			empty.appendChild( plusButton( doc, '' ) );
			empty.appendChild( doc.createElement( 'p' ) ).textContent = t.canvasEmpty;
			[ [ 'elements', t.startElement ], [ 'designs', t.startDesign ] ].forEach( function ( way ) {
				var start = empty.appendChild( doc.createElement( 'button' ) );
				start.type = 'button';
				start.className = 'zb-page-empty__btn';
				start.setAttribute( 'data-zb-open', way[ 0 ] );
				start.textContent = way[ 1 ];
			} );
			end.parentNode.insertBefore( empty, end );
		}
		doc.querySelectorAll( '[data-zb-empty]' ).forEach( function ( box ) {
			var owner = closestNode( box );
			if ( owner ) {
				box.appendChild( plusButton( doc, owner.getAttribute( 'data-zb-id' ) ) );
			}
		} );
		doc.querySelectorAll( '[data-zb-id]' ).forEach( function ( node ) {
			// A Hotspot point, and what lies over its container, is dragged across it instead of to another place in the page.
			node.setAttribute( 'draggable', node.matches( '.zola-el-hotspot__point, .zola-over' ) ? 'false' : 'true' );
		} );
		tell( doc, 'zola:drawn' );
		markSelected();
		drawPlaces();
		checkHeadings( doc );
		writeStyles();
		var added = previewElement( scrollTo );
		scrollTo = null;
		if ( added ) {
			added.scrollIntoView( { block: 'nearest' } );
		}
	}

	/** Search engines read one main heading per page best: say so when a page or post has none, or anything more than one. */
	function checkHeadings( doc ) {
		var count = doc.querySelectorAll( 'h1' ).length;
		var whole = 'page' === data.kind || 'post' === data.kind;
		var text = 0 === count ? ( data.unindexed || ! whole ? '' : t.noMainHeading ) : ( count > 1 ? t.manyMainHeadings.replace( '%d', count ) : '' );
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
		var chosen = previewElement( state.selected );
		if ( chosen ) {
			tell( chosen, 'zola:show' );
		}
		placeTag( 'selected', inline ? null : chosen );
		placeTools();
	}

	/** Tell the scripts of the page: new elements were put in it, or one is chosen and has to be in sight (a slide, a tab). */
	function tell( target, what ) {
		var view = ( target.ownerDocument || target ).defaultView;
		target.dispatchEvent( new view.CustomEvent( what, { bubbles: true } ) );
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
		var left = Math.max( box.left + view.scrollX, 0 );
		var chosen = 'hover' === kind ? doc.querySelector( '.zb-tag--selected:not([hidden])' ) : null;
		// Next to the selected element's tag when both elements start in the same corner.
		if ( chosen && Math.abs( parseFloat( chosen.style.top ) - parseFloat( tag.style.top ) ) < 20 && left < parseFloat( chosen.style.left ) + chosen.offsetWidth && left + tag.offsetWidth > parseFloat( chosen.style.left ) ) {
			left = parseFloat( chosen.style.left ) + chosen.offsetWidth + 2;
		}
		tag.style.left = left + 'px';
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
			drawPlaces();
		} );
	}

	/** Mark one element on the page as the one pointed at, on the page or in the layers list. Null for none. */
	function hover( element ) {
		var doc = previewDocument();
		if ( ! doc ) {
			return;
		}
		doc.querySelectorAll( '.zb-hover' ).forEach( function ( other ) {
			other.classList.remove( 'zb-hover' );
		} );
		var shown = element && ! inline ? element : null;
		if ( shown ) {
			shown.classList.add( 'zb-hover' );
		}
		placeTag( 'hover', shown );
	}

	/* ---------- adding on the page ---------- */

	// The place between elements the pointer is close to: { ref, side }, as in state.addTarget.
	var near = null;

	/** The box around everything drawn for one node; existing content can be several elements. Null when nothing shows. */
	function nodeBox( id ) {
		var doc = previewDocument();
		var box = null;
		( doc ? doc.querySelectorAll( '[data-zb-id="' + id + '"]' ) : [] ).forEach( function ( node ) {
			var one = node.getBoundingClientRect();
			if ( ! one.width && ! one.height ) {
				return;
			}
			box = {
				left: box ? Math.min( box.left, one.left ) : one.left,
				top: box ? Math.min( box.top, one.top ) : one.top,
				right: box ? Math.max( box.right, one.right ) : one.right,
				bottom: box ? Math.max( box.bottom, one.bottom ) : one.bottom,
			};
		} );
		return box;
	}

	/** Whether two boxes sit side by side, not one above the other. */
	function areBeside( a, b ) {
		return Math.min( a.bottom, b.bottom ) - Math.max( a.top, b.top ) > 1 && ( a.right <= b.left + 1 || b.right <= a.left + 1 );
	}

	/** Whether the elements of a list run across the page around one of them. A column on its own still sits in a row. */
	function runsAcross( parent, list, index ) {
		var box = nodeBox( list[ index ].id );
		var others = [ list[ index - 1 ], list[ index + 1 ] ].map( function ( node ) {
			return node ? nodeBox( node.id ) : null;
		} ).filter( Boolean );
		if ( ! box || ! others.length ) {
			return !! parent && ROW === parent.tag;
		}
		return others.some( function ( other ) {
			return areBeside( box, other );
		} );
	}

	/** A place beside an element as a drop target: { parent, index }. Null when that element is gone. */
	function targetBeside( goal ) {
		var place = find( goal.ref );
		return place ? { parent: place.parent ? place.parent.id : null, index: place.index + ( 'after' === goal.side ? 1 : 0 ) } : null;
	}

	/** The line that stands for a place beside an element: half way to its neighbour on that side, or along its edge. */
	function lineAt( goal ) {
		var place = find( goal.ref );
		var box = place ? nodeBox( goal.ref ) : null;
		if ( ! box ) {
			return null;
		}
		var after = 'after' === goal.side;
		var other = place.list[ place.index + ( after ? 1 : -1 ) ];
		var next = other ? nodeBox( other.id ) : null;
		if ( runsAcross( place.parent, place.list, place.index ) ) {
			var element = previewElement( goal.ref );
			var toRight = after !== ( 'rtl' === element.ownerDocument.defaultView.getComputedStyle( element ).direction );
			var x = toRight ? box.right : box.left;
			return { across: true, at: next && areBeside( box, next ) ? ( x + ( toRight ? next.left : next.right ) ) / 2 : x, from: box.top, to: box.bottom };
		}
		var y = after ? box.bottom : box.top;
		return { across: false, at: next && ! areBeside( box, next ) ? ( y + ( after ? next.top : next.bottom ) ) / 2 : y, from: box.left, to: box.right };
	}

	/** How far a point is from a line; Infinity when it is past one of its ends. */
	function distanceTo( line, x, y ) {
		var along = line.across ? y : x;
		return along < line.from - 12 || along > line.to + 12 ? Infinity : Math.abs( ( line.across ? x : y ) - line.at );
	}

	/** The place beside one of these elements that a point is at, or null. inside: just within its edge, else just outside. */
	function placeBeside( parent, list, index, x, y, inside ) {
		var node = list[ index ];
		var box = nodeBox( node.id );
		// The points of a Hotspot Image go where they are dropped on the picture, not in a line.
		if ( ! box || POINT === node.tag || x < box.left - 40 || x > box.right + 40 || y < box.top - 40 || y > box.bottom + 40 ) {
			return null;
		}
		var across = runsAcross( parent, list, index );
		var size = across ? box.right - box.left : box.bottom - box.top;
		var best = null;
		[ 'before', 'after' ].forEach( function ( side ) {
			var goal = { ref: node.id, side: side };
			var line = lineAt( goal );
			var neighbour = list[ index + ( 'after' === side ? 1 : -1 ) ];
			var edge = distanceTo( Object.assign( {}, line, { at: across
				? ( Math.abs( box.left - line.at ) < Math.abs( box.right - line.at ) ? box.left : box.right )
				: ( 'after' === side ? box.bottom : box.top ) } ), x, y );
			var reach = inside ? Math.min( 8, size / 4 ) : ( neighbour ? 40 : 16 );
			if ( edge <= reach && ( ! best || edge < best.edge ) ) {
				best = { edge: edge, goal: goal };
			}
		} );
		return best;
	}

	/** The place between elements a point on the page is at: between the ones in what is under it, or at the edge of one it is in. */
	function placeNear( target, x, y ) {
		var element = closestNode( target );
		var place = element ? find( element.getAttribute( 'data-zb-id' ) ) : null;
		var parent = place ? place.node : null;
		var list = parent ? parent.children : state.tree;
		var best = null;
		list.forEach( function ( node, index ) {
			var found = placeBeside( parent, list, index, x, y, false );
			if ( found && ( ! best || found.edge < best.edge ) ) {
				best = found;
			}
		} );
		while ( ! best && place ) {
			best = placeBeside( place.parent, place.list, place.index, x, y, true );
			place = place.parent ? find( place.parent.id ) : null;
		}
		return best ? best.goal : null;
	}

	/** Follow the pointer: the + shows close to an edge, and stays while the pointer is on its way to it. */
	function trackPlace( event ) {
		// Not while the right-click menu is open: the last move before the click arrives after it.
		if ( refs.layerMenu.matches( ':popover-open' ) ) {
			return;
		}
		if ( inline || drag || pin || onTools( event.target ) ) {
			near = null;
		} else if ( ! ( event.target.closest && event.target.closest( '.zb-insert__btn' ) ) ) {
			var found = placeNear( event.target, event.clientX, event.clientY );
			var line = ! found && near ? lineAt( near ) : null;
			if ( found || ! line || distanceTo( line, event.clientX, event.clientY ) > 24 ) {
				near = found;
			}
		}
		drawPlaces();
	}

	/** A + to click on the page. It stands for a container when it is given one ('' is the page itself), else for the line it is on. */
	function plusButton( doc, into ) {
		var button = doc.createElement( 'button' );
		button.type = 'button';
		button.className = 'zb-insert__btn';
		// For the pointer only: the layers list has "Add block" and "Add to …" for the keyboard.
		button.tabIndex = -1;
		button.title = t.addHere;
		button.setAttribute( 'aria-label', t.addHere );
		if ( undefined !== into ) {
			button.setAttribute( 'data-zb-into', into );
		}
		button.innerHTML = iconSvg( 'plus' );
		return button;
	}

	/** Draw one of the two lines: "near" with its + under the pointer, "here" while the Add panel is open for that place. */
	function drawPlace( kind, goal ) {
		var doc = previewDocument();
		if ( ! doc || ! doc.body ) {
			return;
		}
		var mark = doc.querySelector( '.zb-insert--' + kind );
		var line = goal ? lineAt( goal ) : null;
		if ( ! line ) {
			if ( mark ) {
				mark.hidden = true;
			}
			return;
		}
		if ( ! mark ) {
			mark = doc.createElement( 'div' );
			mark.className = 'zb-insert zb-insert--' + kind;
			mark.appendChild( plusButton( doc ) );
			doc.body.appendChild( mark );
		}
		var view = doc.defaultView;
		var page = doc.documentElement;
		// Room for the whole + at the edges of the page.
		var most = ( line.across ? page.clientWidth : Math.max( page.scrollHeight - view.scrollY, 40 ) ) - 13;
		var least = 13 - ( line.across ? 0 : view.scrollY );
		var at = Math.max( least, Math.min( line.at, most ) );
		// The + sits in the middle of the part that can be seen.
		var seen = [ Math.max( line.from, 0 ), Math.min( line.to, line.across ? view.innerHeight : page.clientWidth ) ];
		var middle = seen[ 1 ] > seen[ 0 ] ? ( seen[ 0 ] + seen[ 1 ] ) / 2 - line.from : ( line.to - line.from ) / 2;
		mark.hidden = false;
		mark.classList.toggle( 'is-across', line.across );
		mark.style.left = ( line.across ? at : line.from ) + view.scrollX + 'px';
		mark.style.top = ( line.across ? line.from : at ) + view.scrollY + 'px';
		mark.style.width = line.across ? '' : line.to - line.from + 'px';
		mark.style.height = line.across ? line.to - line.from + 'px' : '';
		mark.firstChild.style.left = line.across ? '' : middle + 'px';
		mark.firstChild.style.top = line.across ? middle + 'px' : '';
	}

	/** The line at the place the Add panel is open for, and the one the pointer is close to. */
	function drawPlaces() {
		var goal = state.inserter ? state.addTarget : null;
		var here = goal && goal.ref ? goal : null;
		if ( goal && ! goal.ref ) {
			var parent = goal.parent ? find( goal.parent ) : null;
			var list = goal.parent ? ( parent ? parent.node.children : [] ) : state.tree;
			here = list.length ? { ref: list[ list.length - 1 ].id, side: 'after' } : null;
		}
		if ( near && ! find( near.ref ) ) {
			near = null;
		}
		drawPlace( 'here', here );
		drawPlace( 'near', near && ! ( here && JSON.stringify( targetBeside( here ) ) === JSON.stringify( targetBeside( near ) ) ) ? near : null );
	}

	/** The + was clicked: a container that takes one kind of element gets it at once, anywhere else opens the Add panel. */
	function addAt( goal ) {
		var beside = goal.ref ? find( goal.ref ) : null;
		var parent = beside ? beside.parent : ( goal.parent ? find( goal.parent ).node : null );
		var kinds = parent && defs[ parent.tag ] ? defs[ parent.tag ].children : [];
		near = null;
		if ( 1 === kinds.length ) {
			finishInline();
			insert( newElement( kinds[ 0 ] ), beside ? targetBeside( goal ) : { parent: parent.id, index: parent.children.length } );
			scrollTo = state.selected;
			return;
		}
		openAdd( goal );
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
			if ( onTools( event.target ) ) {
				return;
			}
			if ( inline && inline.element.contains( event.target ) ) {
				if ( event.target.closest( 'a' ) ) {
					event.preventDefault();
				}
				return;
			}
			finishInline();
			var start = event.target.closest ? event.target.closest( '.zb-page-empty__btn' ) : null;
			if ( start ) {
				event.preventDefault();
				event.stopPropagation();
				if ( 'designs' === start.getAttribute( 'data-zb-open' ) ) {
					openLibrary();
				} else {
					openAdd( null, 'elements' );
				}
				return;
			}
			var plus = event.target.closest ? event.target.closest( '.zb-insert__btn' ) : null;
			if ( plus ) {
				event.preventDefault();
				event.stopPropagation();
				if ( plus.hasAttribute( 'data-zb-into' ) ) {
					addAt( { parent: plus.getAttribute( 'data-zb-into' ) || null } );
				} else if ( near ) {
					addAt( near );
				}
				return;
			}
			var node = closestNode( event.target );
			var id = node ? node.getAttribute( 'data-zb-id' ) : null;
			if ( node && event.target.closest( '.zola-el-slider__arrow, .zola-el-slider__dot' ) ) {
				// These only bring another slide in sight.
				select( id );
				return;
			}
			var tab = node && event.target.closest( '.zola-el-tabs__button' );
			if ( tab && find( id ).node.children.length ) {
				// Its title stands for the tab itself.
				id = find( id ).node.children[ Array.from( tab.parentNode.children ).indexOf( tab ) ].id;
			}
			// Links and buttons must not act while editing, anywhere on the page.
			event.preventDefault();
			if ( node ) {
				event.stopPropagation();
			}
			select( id );
		}, true );

		// The same menu as in the layers list. While text is typed, and on the site's own header and footer, the browser's.
		doc.addEventListener( 'contextmenu', function ( event ) {
			var node = inline && inline.element.contains( event.target ) ? null : closestNode( event.target );
			if ( node ) {
				event.preventDefault();
				var frame = refs.iframe.getBoundingClientRect();
				openLayerMenu( node.getAttribute( 'data-zb-id' ), event.clientX + frame.left, event.clientY + frame.top, { onPage: true } );
			}
		} );
		doc.addEventListener( 'wheel', leaveLayerMenu, { passive: true } );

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
				selectWord( event.clientX, event.clientY );
			}
		} );

		doc.addEventListener( 'mouseover', function ( event ) {
			hover( onTools( event.target ) ? previewElement( formatted ) : closestNode( event.target ) );
			pointAtText( event.target, event.clientX );
		} );
		doc.addEventListener( 'scroll', placeTools, { passive: true } );
		var moved = null;
		doc.addEventListener( 'mousemove', function ( event ) {
			if ( ! moved ) {
				window.requestAnimationFrame( function () {
					var last = moved;
					moved = null;
					trackPlace( last );
				} );
			}
			moved = event;
		} );
		doc.documentElement.addEventListener( 'mouseleave', function () {
			hover( null );
			pointAtText( null );
			near = null;
			drawPlaces();
		} );
		doc.defaultView.addEventListener( 'resize', queueTags );
		if ( window.ResizeObserver ) {
			// Pictures that load, and fonts, move the elements after they are drawn.
			new window.ResizeObserver( queueTags ).observe( doc.body );
		}

		doc.addEventListener( 'keydown', onKeydown );

		doc.addEventListener( 'pointerdown', function ( event ) {
			var held = 0 === event.button && ! inline ? closestNode( event.target ) : null;
			if ( held && liesOver( held.getAttribute( 'data-zb-id' ) ) ) {
				pin = { id: held.getAttribute( 'data-zb-id' ), over: held, from: overFrom( held ), x: event.clientX, y: event.clientY, spot: null };
				return;
			}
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
			if ( pin.over ) {
				// Eight pixels at a time, or freely with Shift.
				var step = event.shiftKey ? 1 : 8;
				pin.spot = [ Math.round( ( event.clientX - pin.x ) / step ) * step, Math.round( ( event.clientY - pin.y ) / step ) * step ];
				showOver( pin.over, pin.from, pin.spot[ 0 ], pin.spot[ 1 ] );
				queueTags();
				return;
			}
			pin.spot = spotOn( pin.box, event );
			pin.point.style.setProperty( '--zb-x', pin.spot.x + '%' );
			pin.point.style.setProperty( '--zb-y', pin.spot.y + '%' );
		} );
		doc.addEventListener( 'pointerup', function () {
			var done = pin;
			pin = null;
			if ( done && done.spot && done.over ) {
				placeOver( done.id, done.from, done.spot[ 0 ], done.spot[ 1 ] );
			} else if ( done && done.spot ) {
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
			clearLayerIndicator();
			drawPageIndicator( drag.target );
			drawDragLabel( event );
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
		// The text can be a part of its element, such as the one in an Icon Box.
		var owner = closestNode( element );
		if ( ! owner ) {
			return;
		}
		var place = find( owner.getAttribute( 'data-zb-id' ) );
		select( place.node.id );
		var plain = 'text' === element.getAttribute( 'data-zb-inline' );
		inline = { element: element, id: place.node.id, plain: plain, before: plain ? element.textContent : element.innerHTML };

		element.ownerDocument.querySelectorAll( '[draggable]' ).forEach( function ( node ) {
			node.setAttribute( 'draggable', 'false' );
		} );
		hover( null );
		near = null;
		drawPlaces();
		placeTag( 'selected', null );
		element.contentEditable = 'true';
		element.focus();
		element.addEventListener( 'blur', blurInline );
		if ( plain ) {
			element.addEventListener( 'paste', pastePlain );
		}
		placeTools();
	}

	/** Select the word at a point of the text being typed in. A double click does that by itself, but not in what can be dragged. */
	function selectWord( x, y ) {
		if ( ! inline ) {
			return;
		}
		var doc = inline.element.ownerDocument;
		var spot = doc.caretPositionFromPoint ? doc.caretPositionFromPoint( x, y ) : null;
		var older = ! spot && doc.caretRangeFromPoint ? doc.caretRangeFromPoint( x, y ) : null;
		var node = spot ? spot.offsetNode : ( older ? older.startContainer : null );
		var offset = spot ? spot.offset : ( older ? older.startOffset : 0 );
		if ( ! node || ! inline.element.contains( node ) ) {
			return;
		}
		// Thai has no spaces between its words: the browser knows where they end.
		var word = 3 === node.nodeType && window.Intl.Segmenter ? new window.Intl.Segmenter( undefined, { granularity: 'word' } ).segment( node.data ).containing( offset ) : null;
		var inWord = !! word && word.isWordLike;
		doc.getSelection().setBaseAndExtent( node, inWord ? word.index : offset, node, inWord ? word.index + word.segment.length : offset );
	}

	// The browser's question for a link takes the focus for a moment; the typing goes on after it.
	var asking = false;

	function blurInline( event ) {
		if ( ! asking || event.target.ownerDocument.activeElement !== event.target ) {
			finishInline();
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
		edit.element.removeEventListener( 'blur', blurInline );
		edit.element.removeAttribute( 'contenteditable' );
		placeTools();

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

	/* ---------- formatting text on the page ---------- */

	var RICH = '[data-zb-inline="rich"]';
	// The element whose rich text has the buttons over it, where the pointer came to it, and the wait before that changes.
	var formatted = null;
	var cameAt = 0;
	var letGo = 0;

	/** The rich text of an element on the page, or null. */
	function richText( id ) {
		var element = previewElement( id );
		return element && ! element.matches( RICH ) ? element.querySelector( RICH ) : element;
	}

	/** The pointer went to another part of the page: over rich text the buttons come up, and stay while it is on its way to them. */
	function pointAtText( target, x ) {
		var text = target && target.closest ? target.closest( RICH ) : null;
		var node = text ? closestNode( text ) : null;
		var id = node ? node.getAttribute( 'data-zb-id' ) : null;
		window.clearTimeout( letGo );
		if ( id === formatted || onTools( target ) || refs.layerMenu.matches( ':popover-open' ) ) {
			return;
		}
		letGo = window.setTimeout( formatOver, formatted ? 300 : 120, id, x );
	}

	function formatOver( id, x ) {
		window.clearTimeout( letGo );
		formatted = id;
		cameAt = x || 0;
		placeTools();
	}

	function onTools( target ) {
		return !! ( target && target.closest && target.closest( '.zb-tools' ) );
	}

	/** A button over the text: what is selected in it changes, or all of it when it was not being typed in yet. */
	function formatText( command, value ) {
		if ( ! inline ) {
			var text = richText( formatted );
			if ( ! text ) {
				return;
			}
			startInline( text );
			text.ownerDocument.getSelection().selectAllChildren( text );
		}
		inline.element.focus();
		inline.element.ownerDocument.execCommand( command, false, value );
	}

	/** Put the buttons over the rich text being typed in, else over the one the pointer is on. */
	function placeTools() {
		var doc = previewDocument();
		if ( ! doc || ! doc.body ) {
			return;
		}
		var bar = doc.querySelector( '.zb-tools' );
		var text = inline ? ( inline.plain ? null : inline.element ) : richText( formatted );
		if ( ! text ) {
			if ( bar ) {
				bar.hidden = true;
			}
			return;
		}
		if ( ! bar ) {
			bar = el( 'div', { class: 'zb-tools', role: 'toolbar', 'aria-label': t.textTools }, textTools( formatText ) );
			bar.querySelectorAll( 'button' ).forEach( function ( button ) {
				// For the pointer only: the options panel has the same buttons for the keyboard.
				button.tabIndex = -1;
			} );
			doc.body.appendChild( bar );
		}
		bar.hidden = false;
		var view = doc.defaultView;
		var box = text.getBoundingClientRect();
		var width = bar.offsetWidth;
		var height = bar.offsetHeight;
		var gap = 6;
		var from = box.left;
		var to = box.right;
		if ( text.hasAttribute( 'data-zb-id' ) ) {
			// A name tag and, in the middle, a + are at its top edge: between or after them, or above both when it is narrow.
			var middle = ( from + to ) / 2;
			if ( box.width < 2 * ( width + 120 ) ) {
				gap = 28;
			} else if ( cameAt < middle ) {
				from += 100;
				to = middle - 20;
			} else {
				from = middle + 20;
			}
		}
		// Near the pointer.
		var left = to - from < width ? ( from + to - width ) / 2 : Math.max( from, Math.min( cameAt - width / 2, to - width ) );
		var top = box.top - height - gap;
		if ( top < 4 ) {
			// No room above: under the text, or at the top of the window while a long one is scrolled.
			top = box.bottom + gap;
			if ( top + height > view.innerHeight || ( box.top < 0 && box.bottom > 3 * height ) ) {
				top = 4;
			}
		}
		bar.style.top = top + view.scrollY + 'px';
		bar.style.left = Math.max( 4, Math.min( left, doc.documentElement.clientWidth - width - 4 ) ) + view.scrollX + 'px';
	}

	/* ---------- drag and drop ---------- */

	function startDrag( event, payload ) {
		finishInline();
		formatOver( null );
		event.stopPropagation();
		event.dataTransfer.effectAllowed = payload.move ? 'move' : 'copy';
		event.dataTransfer.setData( 'text/plain', '' );
		// The label by the pointer stands in for the browser's own picture of what is dragged.
		event.dataTransfer.setDragImage( noPicture, 0, 0 );
		var moving = payload.move ? find( payload.move ).node : null;
		drag = { move: payload.move || null, tag: moving ? moving.tag : payload.tag, tree: payload.tree || null, name: payload.name || '', target: null };
		drag.title = moving ? nameOf( moving ) : payload.name || ( defs[ payload.tag ] ? defs[ payload.tag ].title : '' );
		near = null;
		drawPlaces();
		dropLayerPlace();
		document.body.classList.add( 'zb-dragging' );
		if ( moving ) {
			dimmed( moving.id ).forEach( function ( node ) {
				node.classList.add( 'zb-moving' );
			} );
		}
	}

	function endDrag() {
		if ( drag && drag.move ) {
			dimmed( drag.move ).forEach( function ( node ) {
				node.classList.remove( 'zb-moving' );
			} );
		}
		drag = null;
		document.body.classList.remove( 'zb-dragging' );
		refs.dragLabel.hidden = true;
		drawPageIndicator( null );
		clearLayerIndicator();
	}

	// One see-through pixel.
	var noPicture = new window.Image();
	noPicture.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

	/** What stands for an element being moved: its row in the layers list and itself on the page. */
	function dimmed( id ) {
		var doc = previewDocument();
		var found = Array.prototype.slice.call( refs.layers.querySelectorAll( '[data-node="' + id + '"]' ) );
		return found.concat( Array.prototype.slice.call( doc ? doc.querySelectorAll( '[data-zb-id="' + id + '"]' ) : [] ) );
	}

	/** By the pointer: what is dragged and, where it can land, what it would go into. */
	function drawDragLabel( event ) {
		var label = refs.dragLabel;
		var offset = event.view === window ? { left: 0, top: 0 } : refs.iframe.getBoundingClientRect();
		var place = drag.target && drag.target.parent ? find( drag.target.parent ) : null;
		label.textContent = drag.target ? fill( drag.move ? t.dragMove : t.dragAdd, [ drag.title, place ? nameOf( place.node ) : t.thePage ] ) : drag.title;
		label.classList.toggle( 'is-nowhere', ! drag.target );
		label.hidden = false;
		var x = event.clientX + offset.left + 14;
		label.style.left = Math.max( 4, Math.min( x, window.innerWidth - label.offsetWidth - 8 ) ) + 'px';
		label.style.top = Math.min( event.clientY + offset.top + 16, window.innerHeight - 40 ) + 'px';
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
			if ( ! dropped.tree ) {
				usedLately( dropped.tag );
			}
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

	/** Whether a container's elements run across the page: the columns of a row, or what a Flex or Grid lays side by side. */
	function liesAcross( parent ) {
		return !! parent && ( parent.children.length > 1 ? runsAcross( parent, parent.children, 0 ) : ROW === parent.tag );
	}

	/** Find the innermost container under the pointer that accepts the dragged element. */
	function targetOnPage( event ) {
		var element = closestNode( event.target );
		var place = element ? find( element.getAttribute( 'data-zb-id' ) ) : null;
		while ( place ) {
			if ( canDrop( place.node ) && place.node.tag && defs[ place.node.tag ].container ) {
				return { parent: place.node.id, index: indexAt( place.node.children, liesAcross( place.node ), event ) };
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
		var horizontal = liesAcross( parent );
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
		refs.recent = el( 'div', {} );
		// The two most used headings start open; the others show their name until they are opened.
		var open = Object.assign( { recent: true, layout: true, content: true }, remembered( HEADINGS, {} ) );
		refs.headingsOpen = open;
		return el( 'div', {}, [
			el( 'p', { class: 'zb-muted', text: t.elementsHint } ),
			refs.recent,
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
			return items.length ? elementGroup( group.name, group.label, notes.map( function ( note ) {
				return el( 'p', { class: 'zb-muted zb-small zb-locked-note', text: note } );
			} ).concat( [
				el( 'div', { class: 'zb-elements' }, items.map( function ( element ) {
					return paletteItem( element );
				} ) ),
			] ) ) : null;
		} ) ).concat( [ refs.noElements ] ) );
	}

	/** One heading of the Add panel with its elements under it. Opened or closed by hand, it stays that way. */
	function elementGroup( name, label, children ) {
		var box = el( 'details', { class: 'zb-element-group', 'data-group': name, open: !! refs.headingsOpen[ name ], toggle: function () {
			// A search opens the headings that have a match; that is not a choice to keep.
			if ( ! refs.search.value.trim() && box.open !== !! refs.headingsOpen[ name ] ) {
				refs.headingsOpen[ name ] = box.open;
				remember( HEADINGS, refs.headingsOpen );
			}
		} }, [ el( 'summary', {}, [ el( 'h2', { class: 'zb-group', text: label } ) ] ) ].concat( children ) );
		return box;
	}

	/** Remember an element as used last; the list itself is drawn when the panel opens, so nothing moves under the pointer. */
	function usedLately( tag ) {
		remember( RECENT, [ tag ].concat( remembered( RECENT, [] ).filter( function ( other ) {
			return other !== tag;
		} ) ).slice( 0, 6 ) );
	}

	function drawRecent() {
		var items = remembered( RECENT, [] ).map( function ( tag ) {
			return defs[ tag ];
		} ).filter( function ( element ) {
			return element && element.listed && ! locked( element );
		} );
		refs.recent.textContent = '';
		if ( items.length ) {
			refs.recent.appendChild( elementGroup( 'recent', t.recent, [ el( 'div', { class: 'zb-elements' }, items.map( function ( element ) {
				return paletteItem( element, true );
			} ) ) ] ) );
		}
	}

	/** Show only the elements whose name holds the words typed. */
	function filterElements( words ) {
		var query = words.trim().toLowerCase();
		var shown = 0;
		refs.recent.hidden = !! query;
		refs.elements.querySelectorAll( '.zb-element-group' ).forEach( function ( part ) {
			var inGroup = 0;
			part.querySelectorAll( '.zb-element' ).forEach( function ( item ) {
				var match = ! query || -1 !== item.textContent.toLowerCase().indexOf( query );
				item.hidden = ! match;
				inGroup += match ? 1 : 0;
			} );
			part.hidden = ! inGroup;
			part.open = !! query || !! refs.headingsOpen[ part.getAttribute( 'data-group' ) ];
			shown += inGroup;
		} );
		refs.noElements.hidden = shown > 0;
	}

	/** What to turn on before an element can be used, or '' when nothing is missing. */
	function locked( element ) {
		var need = element.needs && data.needs ? data.needs[ element.needs ] : null;
		return ! element.listed && need && ! need.ready ? need.note : '';
	}

	/** An element to click or drag. One in "Used lately" is a second copy of the one under its own heading. */
	function paletteItem( element, recent ) {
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
			'data-tag': recent ? null : element.tag,
			'data-recent': recent ? element.tag : null,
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
		addFromPanel( newElement( tag ) );
		usedLately( tag );
	}

	/** Add what was clicked in the Add panel. It is then the one selected, so the next goes into it or beside it. */
	function addFromPanel( node ) {
		state.view = '';
		state.browse = false;
		insert( node, addTargetFor( node.tag ) );
		scrollTo = state.selected;
		// What was clicked is no longer on the screen: the keyboard goes on from the options.
		refs.inspector.querySelector( '.zb-back' ).focus();
	}

	/**
	 * Where the Add panel puts an element: at the place chosen with a + on the
	 * page, at the end of the one chosen with "Add block" or "Add to …", else
	 * (undefined) beside the selection.
	 */
	function addTargetFor( tag ) {
		var goal = state.addTarget;
		if ( ! goal ) {
			return undefined;
		}
		if ( goal.ref ) {
			var spot = targetBeside( goal );
			var around = spot && spot.parent ? find( spot.parent ).node : null;
			if ( ! spot ) {
				state.addTarget = null;
				return undefined;
			}
			return ! around || accepts( around, tag ) ? spot : targetNear( around.id, tag );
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

	/** A design or saved item keeps its name in the layers list. */
	function namedCopy( tree, name ) {
		var copy = makeNode( tree );
		if ( name && defs[ copy.tag ] && SYNCED !== copy.tag && ! copy.atts.layer ) {
			copy.atts.layer = name;
		}
		return copy;
	}

	/**
	 * One entry that adds a copy of stored elements, or, for a design of a whole
	 * header, footer or page, puts them in place of everything there is.
	 *
	 * @param {Object} item name or id, title, nodes, and whole for such a design.
	 */
	function templateItem( item, iconName, extra ) {
		return el( 'div', { class: 'zb-template' }, [
			el( 'div', {
				class: 'zb-template__add' + ( item.whole ? ' is-whole' : '' ),
				'data-template': item.name || item.id,
				role: 'button',
				tabindex: '0',
				draggable: item.whole ? null : 'true',
				click: function () {
					useDesign( item );
				},
				keydown: function ( event ) {
					if ( 'Enter' === event.key || ' ' === event.key ) {
						event.preventDefault();
						useDesign( item );
					}
				},
				dragstart: function ( event ) {
					startDrag( event, { tag: item.nodes[ 0 ].tag, tree: item.nodes[ 0 ], name: item.title } );
				},
				dragend: endDrag,
			}, [ icon( iconName ), el( 'span', { text: item.title } ) ] ),
			extra,
		] );
	}

	/** Add a section, or take a whole design. */
	function useDesign( item ) {
		finishInline();
		if ( ! item.whole ) {
			item.nodes.forEach( function ( node ) {
				addFromPanel( namedCopy( node, item.title ) );
			} );
			return;
		}
		setInserter( false );
		commit( function () {
			state.tree = item.nodes.map( makeNode );
			state.selected = state.tree[ 0 ].id;
		} );
		sayDone( t.designUsed );
	}

	/** The designs of a group, as useDesign() takes them. */
	function designsOf( group ) {
		return group.items.map( function ( item ) {
			return { name: item.name, title: item.title, nodes: item.nodes, whole: !! group.part };
		} );
	}

	/** The Sections tab: the designs by group, the saved items and the Synced Blocks. */
	function drawTemplates() {
		var synced = data.blocks.filter( function ( block ) {
			return ! block.draft;
		} );
		refs.templates.textContent = '';
		[
			el( 'button', { type: 'button', class: 'zb-btn zb-browse', click: function () {
				openLibrary();
			} }, [ icon( 'layout-grid' ), el( 'span', { text: t.designsBrowse } ) ] ),
			el( 'p', { class: 'zb-muted', text: t.designsHint } ),
			el( 'div', {}, data.designs.map( function ( group, index ) {
				return el( 'details', { class: 'zb-element-group', 'data-designs': group.name, open: 0 === index }, [
					el( 'summary', {}, [ el( 'h2', { class: 'zb-group', text: group.label } ) ] ),
					el( 'div', {}, designsOf( group ).map( function ( item ) {
						return templateItem( item, group.icon );
					} ) ),
				] );
			} ) ),
			el( 'h2', { class: 'zb-group', text: t.mine } ),
			data.saved.length ? null : el( 'p', { class: 'zb-muted', text: t.mineEmpty } ),
			el( 'div', {}, data.saved.filter( function ( item ) {
				return defs[ item.tree.tag ];
			} ).map( function ( item ) {
				return templateItem( { id: item.id, title: item.title, nodes: [ item.tree ] }, defs[ item.tree.tag ].svg || defs[ item.tree.tag ].icon, item.canDelete ? iconButton( 'trash', t.remove, function () {
					deleteTemplate( item );
				} ) : null );
			} ) ),
			synced.length ? el( 'h2', { class: 'zb-group', text: t.synced } ) : null,
			synced.length ? el( 'p', { class: 'zb-muted', text: t.syncedHint } ) : null,
			el( 'div', { 'data-synced': true }, synced.map( function ( block ) {
				return templateItem( { id: 'block-' + block.id, title: block.title, nodes: [ syncedNode( block ) ] }, defs[ SYNCED ].svg );
			} ) ),
		].forEach( function ( part ) {
			if ( part ) {
				refs.templates.appendChild( part );
			}
		} );
	}

	/* ---------- the designs library ---------- */

	// The width the designs are drawn at: that of a desktop, whatever the size of the window they are looked at in.
	var LIBRARY_WIDTH = 1400;

	/** Every design as it looks on this site, by group. The server draws them on a page of their own, shown small. */
	function openLibrary() {
		var frame = el( 'iframe', { title: t.designs, load: function () {
			var doc = frame.contentDocument;
			// Around the designs is the ground of this window.
			doc.body.style.background = window.getComputedStyle( view ).backgroundColor;
			view.classList.remove( 'is-loading' );
			doc.addEventListener( 'click', function ( event ) {
				var button = event.target.closest( '[data-design]' );
				if ( button ) {
					dialog.close();
					useDesign( designsOf( shown ).filter( function ( item ) {
						return item.name === button.getAttribute( 'data-design' );
					} )[ 0 ] );
				}
			} );
			doc.addEventListener( 'keydown', function ( event ) {
				if ( 'Escape' === event.key ) {
					dialog.close();
				}
			} );
		} } );
		var view = el( 'div', { class: 'zb-library__view' }, [ frame ] );
		var note = el( 'p', { class: 'zb-library__note' } );
		var shown;
		var buttons = data.designs.map( function ( group ) {
			return el( 'button', { type: 'button', class: 'zb-library__group', 'data-group': group.name, click: function () {
				show( group );
			} }, [ icon( group.icon ), el( 'span', { text: group.label } ), el( 'small', { text: String( group.items.length ) } ) ] );
		} );
		var resize = new window.ResizeObserver( function () {
			var scale = view.clientWidth / LIBRARY_WIDTH;
			frame.style.width = LIBRARY_WIDTH + 'px';
			frame.style.height = view.clientHeight / scale + 'px';
			frame.style.transform = 'scale(' + scale + ')';
		} );
		var dialog = el( 'dialog', { class: 'zb-library', 'aria-labelledby': 'zb-library-title', close: function () {
			resize.disconnect();
			dialog.remove();
		} }, [
			el( 'div', { class: 'zb-library__head' }, [
				el( 'h2', { id: 'zb-library-title', text: t.designs } ),
				note,
				iconButton( 'no-alt', t.close, function () {
					dialog.close();
				} ),
			] ),
			el( 'div', { class: 'zb-library__body' }, [ buttons.length > 1 ? el( 'nav', { class: 'zb-library__groups', 'aria-label': t.designs }, buttons ) : null, view ] ),
		] );

		function show( group ) {
			var url = new URL( data.libraryUrl );
			shown = group;
			url.searchParams.set( 'zola_builder_library', group.name );
			view.classList.add( 'is-loading' );
			frame.src = url.href;
			note.textContent = group.part ? ( state.tree.length ? t.designsReplace : '' ) : t.designsAdd;
			buttons.forEach( function ( button ) {
				button.setAttribute( 'aria-current', button.getAttribute( 'data-group' ) === group.name ? 'true' : 'false' );
			} );
		}

		closeMenus();
		refs.app.appendChild( dialog );
		show( data.designs[ 0 ] );
		dialog.showModal();
		resize.observe( view );
	}

	/** A Synced Block that shows this one, as stored data for makeNode(). */
	function syncedNode( block ) {
		return { tag: SYNCED, atts: { block: String( block.id ) } };
	}

	function sayDone( message ) {
		state.message = message;
		state.isError = false;
		drawStatus();
	}

	/** Whether an element can become a Block. What only means something inside its own container, such as a column, cannot. */
	function canBeSynced( place ) {
		var tag = place.node.tag;
		return data.canSync && SYNCED !== tag && ! defs[ tag ].parents[ 0 ] && accepts( place.parent, place.parent ? SYNCED : tag );
	}

	/**
	 * Keep an element to use again: a copy each time, or one Block that every page shows.
	 *
	 * @param {boolean} synced Whether the second way is chosen at first.
	 */
	function saveTemplate( node, synced ) {
		var place = find( node.id );
		var canSync = canBeSynced( place );
		var note = el( 'p', { class: 'zb-dialog__note', role: 'alert' } );
		var input = el( 'input', { type: 'text', id: 'zb-keep-name', maxlength: '200', required: true, autocomplete: 'off' } );
		var make = el( 'button', { type: 'submit', class: 'zb-btn zb-btn--primary', text: t.keepSave } );
		input.value = nameOf( node );

		function way( value, label, hint ) {
			return el( 'label', { class: 'zb-dialog__way' }, [
				el( 'input', { type: 'radio', name: 'zb-keep', value: value, checked: ( synced ? 'sync' : 'copy' ) === value } ),
				el( 'span', {}, [ el( 'strong', { text: label } ), el( 'small', { text: hint } ) ] ),
			] );
		}

		var dialog = openDialog( t.saveTemplate, [
			el( 'label', { for: 'zb-keep-name', text: t.keepName } ),
			input,
			canSync ? el( 'fieldset', {}, [ el( 'legend', { text: t.keepHow } ), way( 'copy', t.keepCopy, t.keepCopyHint ), way( 'sync', t.keepSync, t.keepSyncHint ) ] ) : null,
			note,
		], make, function () {
			var sync = canSync && dialog.querySelector( '[value="sync"]' ).checked;
			var body = { title: input.value, node: node, post: data.post };
			make.disabled = true;
			note.textContent = '';
			post( sync ? data.siteUrl + 'blocks' : data.saveUrl, body ).then( function ( item ) {
				dialog.close();
				if ( sync ) {
					data.blocks.push( item );
					putInPlace( node.id, [ syncedNode( item ) ] );
				} else {
					data.saved.push( item );
				}
				drawTemplates();
				sayDone( sync ? t.blockMade : t.templateSaved );
			} ).catch( function ( error ) {
				make.disabled = false;
				note.textContent = error.message || t.templateError;
			} );
		} );
		input.select();
	}

	/** Swap an element for others, as one step that can be undone. */
	function putInPlace( id, sources ) {
		var place = find( id );
		if ( ! place ) {
			return;
		}
		commit( function () {
			var nodes = sources.map( function ( source ) {
				var node = makeNode( source );
				return place.parent ? node : wrapForPage( node );
			} );
			place.list.splice.apply( place.list, [ place.index, 1 ].concat( nodes ) );
			state.selected = nodes.length ? nodes[ 0 ].id : null;
		} );
	}

	/** Put the elements of a Block on the page in place of the Synced Block, so they can be changed here alone. */
	function detach( node ) {
		post( data.siteUrl + 'blocks/' + node.atts.block + '/tree', {} ).then( function ( result ) {
			putInPlace( node.id, result.tree );
		} ).catch( function () {
			showError( t.blockError );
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

	/** The Add panel, shown in the side panel so the page keeps its width: elements, with a search, and sections. */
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
		refs.showPane = show;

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
		// With the side panel hidden it lies over the page for as long as it is open.
		refs.app.classList.toggle( 'is-adding', open );
		refs.addToggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) {
			drawRecent();
			// All of them again, whatever was looked for last time.
			refs.search.value = '';
			filterElements( '' );
		} else {
			state.addTarget = null;
		}
		drawView();
		if ( open ) {
			refs.elements.parentNode.scrollTop = 0;
		}
		drawAdding();
	}

	/**
	 * Open the Add panel for a place: the end of a container or of the page, or beside an element (see state.addTarget).
	 *
	 * @param {?Object} goal The place.
	 * @param {string}  pane "elements" or "sections"; without it the one shown last.
	 */
	function openAdd( goal, pane ) {
		finishInline();
		state.addTarget = goal;
		setInserter( true );
		if ( pane ) {
			refs.showPane( pane );
		}
		refs.search.focus();
	}

	/** Say where the Add panel puts new elements, here and on the page. The end of the page needs no note. */
	function drawAdding() {
		var goal = state.addTarget;
		var place = goal && ( goal.ref || goal.parent ) ? find( goal.ref || goal.parent ) : null;
		if ( goal && ( goal.ref || goal.parent ) && ! place ) {
			// The element the place was chosen by is gone.
			state.addTarget = null;
		}
		drawPlaces();
		refs.adding.textContent = '';
		refs.adding.hidden = ! place;
		if ( ! place ) {
			return;
		}
		refs.adding.appendChild( el( 'span', { text: fill( goal.ref ? ( 'after' === goal.side ? t.addingAfter : t.addingBefore ) : t.addingTo, [ nameOf( place.node ) ] ) } ) );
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

	/** "Add block" under the list, or at the end of an open container: "Add to …", and "Add Column" where only one kind fits. */
	function addRow( parent, label ) {
		return el( 'button', { type: 'button', class: 'zb-layer__add' + ( parent ? '' : ' zb-add-block' ), click: function () {
			addAt( { parent: parent ? parent.id : null } );
		} }, [ icon( 'plus' ), el( 'span', { text: label } ) ] );
	}

	/**
	 * The line with a + between the layers, above or below the one the pointer is on.
	 * Under an open element it is the place before the first one inside. The page itself has
	 * it between its layers only: not above the first, below the last or under an open one.
	 */
	function trackLayer( event ) {
		if ( drag || event.target.closest( '.zb-layer__insert' ) ) {
			return;
		}
		var row = event.target.closest( '.zb-layer__line' );
		row = row && ! event.target.closest( '.zb-layer__toggle, .zb-layer__rename' ) ? row.querySelector( '.zb-layer__row' ) : null;
		var place = row ? find( row.getAttribute( 'data-node' ) ) : null;
		if ( ! place ) {
			// Between two layers and beside them the line stays where it is, so the pointer can reach its +.
			if ( ! event.target.closest( '.zb-layer' ) || event.target.closest( 'button' ) ) {
				dropLayerPlace();
			}
			return;
		}
		var box = row.getBoundingClientRect();
		var inside = isOpen( place.node ) && place.node.children.length;
		var goal = { ref: place.node.id, side: event.clientY < box.top + box.height / 2 ? 'before' : 'after' };
		var edge = 'before' === goal.side ? 0 === place.index : inside || place.index === state.tree.length - 1;
		// The gap under an open one is on the way to the + above the first one inside.
		if ( ! place.parent && edge && ! ( inside && event.clientY > box.bottom ) ) {
			dropLayerPlace();
			return;
		}
		if ( 'after' === goal.side && inside ) {
			goal = { ref: place.node.children[ 0 ].id, side: 'before' };
			row = refs.layers.querySelector( '[data-node="' + goal.ref + '"]' );
		}
		layerGoal = goal;
		refs.layerInsert.classList.toggle( 'is-after', 'after' === goal.side );
		if ( refs.layerInsert.parentNode !== row.parentNode ) {
			row.parentNode.appendChild( refs.layerInsert );
		}
	}

	function dropLayerPlace() {
		layerGoal = null;
		refs.layerInsert.remove();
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

	/** Display conditions as the groups of checks their sentence says (inc/builder/conditions.php): one group has to be met as a whole. */
	function readConditions( sentence ) {
		return sentence ? sentence.split( ' or ' ).map( function ( group ) {
			return group.split( ' and ' ).map( function ( check ) {
				var words = check.split( ' ' );
				return { kind: words[ 0 ], way: words[ 1 ], value: words[ 2 ] || '' };
			} );
		} ) : [];
	}

	function conditionKind( name ) {
		return data.conditions.filter( function ( kind ) {
			return name === kind.name;
		} )[ 0 ];
	}

	/** When an element with display conditions shows, in words, or ''. */
	function shownWhen( node ) {
		function label( list, value ) {
			var one = list.filter( function ( choice ) {
				return value === choice.value;
			} )[ 0 ];
			return one ? one.label : value;
		}
		var words = readConditions( node.atts.show_if ).map( function ( group ) {
			return group.map( function ( check ) {
				var kind = conditionKind( check.kind ) || { label: check.kind, ways: [], values: [] };
				return [ kind.label, label( kind.ways, check.way ), label( kind.values, check.value ).replace( 'T', 'datetime' === kind.type ? ' ' : 'T' ) ].join( ' ' ).trim();
			} ).join( ' ' + t.and + ' ' );
		} ).join( ' ' + t.or + ' ' );
		return words ? fill( t.shownWhen, [ words ] ) : '';
	}

	function layer( node ) {
		var def = defs[ node.tag ];
		var when = shownWhen( node );
		var open = isOpen( node );
		var holds = !! ( def && def.container );
		var name = nameOf( node );
		var hidden = hiddenHere( node );
		var pressed = null;
		var row = el( 'div', {
			class: 'zb-layer__row' + ( node.id === state.selected ? ' is-active' : '' ) + ( hidden ? ' is-hidden' : '' ),
			'data-node': node.id,
			role: 'button',
			tabindex: '0',
			draggable: 'true',
			'aria-pressed': node.id === state.selected ? 'true' : 'false',
			title: name !== titleOf( node ) ? titleOf( node ) : null,
			mousedown: function ( event ) {
				pressed = event;
			},
			click: function ( event ) {
				// A press that slid a little was the start of a drag too short for the browser: the list stays.
				if ( pressed && Math.abs( event.clientX - pressed.clientX ) + Math.abs( event.clientY - pressed.clientY ) > 2 ) {
					finishInline();
					select( node.id, { scroll: true, browse: true } );
				} else {
					openOptions( node.id );
				}
				pressed = null;
			},
			keydown: function ( event ) {
				if ( event.target !== row ) {
					return;
				}
				if ( 'Enter' === event.key || ' ' === event.key ) {
					event.preventDefault();
					openOptions( node.id );
				} else if ( 'F2' === event.key ) {
					event.preventDefault();
					rename( node, row );
				} else if ( 'ContextMenu' === event.key || ( event.shiftKey && 'F10' === event.key ) ) {
					event.preventDefault();
					var box = row.getBoundingClientRect();
					openLayerMenu( node.id, box.left + 24, box.bottom + 4, { byKey: true } );
				}
			},
			dragstart: function ( event ) {
				hover( null );
				startDrag( event, { move: node.id } );
			},
			dragover: function ( event ) {
				if ( ! drag ) {
					return;
				}
				clearLayerIndicator();
				drag.target = targetOnLayer( event, node, row );
				drawPageIndicator( drag.target );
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
			when ? el( 'span', { class: 'zb-layer__hidden zb-layer__conditional', title: when }, [ icon( 'filter' ), el( 'span', { class: 'screen-reader-text', text: when } ) ] ) : null,
			hidden ? el( 'span', { class: 'zb-layer__hidden', title: hidden }, [ icon( 'eye-off' ), el( 'span', { class: 'screen-reader-text', text: hidden } ) ] ) : null,
			el( 'span', { class: 'zb-layer__grip', 'aria-hidden': 'true' }, [ icon( 'grip-vertical' ) ] ),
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

		var only = holds && 1 === def.children.length ? defs[ def.children[ 0 ] ] : null;

		return el( 'div', { class: 'zb-layer' }, [
			el( 'div', { class: 'zb-layer__line', mouseenter: function () {
				hover( previewElement( node.id ) );
			}, mouseleave: function () {
				hover( null );
			} }, [ toggle, row ] ),
			open ? el( 'div', { class: 'zb-layer__children' }, node.children.map( layer ).concat( holds ? [ addRow( node, only ? fill( t.addOne, [ only.title ] ) : fill( t.addTo, [ name ] ) ) ] : [] ) ) : null,
		] );
	}

	/* ---------- the menu of an element, on a right click in the layers list or on the page ---------- */

	/** A shortcut as this keyboard names it. */
	function shortcut( letter ) {
		return /mac|iphone|ipad/i.test( window.navigator.platform || '' ) ? '⌘' + letter : 'Ctrl+' + letter;
	}

	function layerRow( id ) {
		return refs.layers.querySelector( '.zb-layer__row[data-node="' + id + '"]' );
	}

	/** Leave the open layers open, so choosing another one does not move the list under the pointer. */
	function keepOpen( nodes ) {
		nodes.forEach( function ( node ) {
			if ( isOpen( node ) ) {
				state.expanded[ node.id ] = true;
			}
			keepOpen( node.children );
		} );
	}

	/** Show an element in the layers list, wherever it is, with its name ready to type. */
	function renameInList( id ) {
		if ( state.panelHidden ) {
			setPanel( true );
		}
		for ( var place = find( id ); place.parent; place = find( place.parent.id ) ) {
			state.expanded[ place.parent.id ] = true;
		}
		state.view = '';
		state.browse = true;
		drawLayers();
		drawView();
		rename( find( id ).node, layerRow( id ) );
	}

	/**
	 * What can be done with an element, in a menu at the pointer. The element is chosen and the side panel
	 * stays as it is: the layers list, or the options when it is opened from the page beside them.
	 *
	 * @param {string} id      The element.
	 * @param {number} x       Where the pointer is on this screen, or the row.
	 * @param {number} y
	 * @param {Object} options byKey: the first command is ready to press. onPage: opened from the page.
	 */
	function openLayerMenu( id, x, y, options ) {
		var opened = options || {};
		finishInline();
		closeMenus();
		if ( opened.onPage ) {
			select( id, { browse: state.browse } );
			// The + at an edge would sit under the menu, and so would the buttons over a text.
			hover( null );
			formatOver( null );
			near = null;
			drawPlaces();
		} else {
			keepOpen( state.tree );
			select( id, { scroll: true, browse: true } );
		}
		dropLayerPlace();
		var place = find( id );
		var node = place.node;
		var def = defs[ node.tag ];
		var hideKey = 'hide_' + state.device.name;
		var hide = def ? def.options.find( function ( option ) {
			return hideKey === option.key;
		} ) : null;
		var hidden = !! hide && '1' === String( node.atts[ hideKey ] || '' );

		function command( iconName, label, run, options ) {
			options = options || {};
			return menuItem( iconName, label, {
				class: options.class,
				role: undefined === options.on ? 'menuitem' : 'menuitemcheckbox',
				'aria-checked': undefined === options.on ? null : String( options.on ),
				tabindex: '-1',
				disabled: !! options.off,
				click: function () {
					closeMenus();
					focusLayer();
					run();
				},
			}, [ options.on ? icon( 'check' ) : null, options.key ? el( 'kbd', { class: 'zb-menu__key', text: options.key } ) : null ] );
		}
		function line() {
			return el( 'div', { class: 'zb-menu__line', role: 'separator' } );
		}

		var panel = refs.layerMenu;
		panel.setAttribute( 'aria-label', nameOf( node ) );
		panel.replaceChildren.apply( panel, [
			def ? command( 'pencil', t.rename, function () {
				renameInList( id );
			}, { key: opened.onPage ? '' : 'F2' } ) : null,
			def ? command( 'copy', t.copy, function () {
				copyNode( id );
			}, { key: shortcut( 'C' ) } ) : null,
			command( 'clipboard', t.paste, pasteNode, { key: shortcut( 'V' ), off: ! copied() } ),
			command( 'copy-plus', t.duplicate, function () {
				duplicate( id );
			}, { key: shortcut( 'D' ) } ),
			line(),
			command( 'arrow-up', t.moveUp, function () {
				moveBy( id, -1 );
			}, { off: 0 === place.index } ),
			command( 'arrow-down', t.moveDown, function () {
				moveBy( id, 1 );
			}, { off: place.index === place.list.length - 1 } ),
			line(),
			hide ? command( 'eye-off', hide.label, function () {
				commit( function () {
					if ( hidden ) {
						delete node.atts[ hideKey ];
					} else {
						node.atts[ hideKey ] = '1';
					}
				} );
			}, { on: hidden } ) : null,
			def && data.canSave ? command( 'star', t.saveTemplate, function () {
				saveTemplate( node );
			} ) : null,
			hide || ( def && data.canSave ) ? line() : null,
			command( 'trash', t.remove, function () {
				remove( id );
			}, { key: 'Del', class: 'is-danger' } ),
		].filter( Boolean ) );

		panel.showPopover();
		panel.style.left = Math.max( 8, Math.min( x, window.innerWidth - panel.offsetWidth - 8 ) ) + 'px';
		panel.style.top = Math.max( 8, Math.min( y, window.innerHeight - panel.offsetHeight - 8 ) ) + 'px';
		( opened.byKey ? panel.querySelector( 'button:not(:disabled)' ) : panel ).focus();
	}

	/** Back to the chosen row, so the keyboard goes on from there. */
	function focusLayer() {
		( refs.layers.querySelector( '.zb-layer__row.is-active' ) || refs.layers.querySelector( '.zb-add-block' ) ).focus();
	}

	/** The arrows go through the commands; Escape and Tab leave the menu; a shortcut closes it and does its work. */
	function onLayerMenuKey( event ) {
		if ( 'Escape' === event.key || 'Tab' === event.key ) {
			event.preventDefault();
			event.stopPropagation();
			closeMenus();
			focusLayer();
			return;
		}
		if ( event.ctrlKey || event.metaKey ) {
			if ( 1 === event.key.length ) {
				closeMenus();
				focusLayer();
			}
			return;
		}
		var items = Array.from( refs.layerMenu.querySelectorAll( 'button:not(:disabled)' ) );
		var at = items.indexOf( document.activeElement );
		var next = { ArrowDown: at + 1, ArrowUp: at < 0 ? -1 : at - 1, Home: 0, End: -1 }[ event.key ];
		if ( undefined !== next ) {
			event.preventDefault();
			items.at( next % items.length ).focus();
		}
	}

	function buildLayerMenu() {
		// "manual": the browser would take letting go of the right button for a click elsewhere, and close it at once.
		refs.layerMenu = el( 'div', { class: 'zb-menu zb-menu--layer', popover: 'manual', role: 'menu', tabindex: '-1', keydown: onLayerMenuKey, contextmenu: function ( event ) {
			event.preventDefault();
		} } );
		document.addEventListener( 'pointerdown', leaveLayerMenu, true );
		document.addEventListener( 'wheel', leaveLayerMenu, { capture: true, passive: true } );
		window.addEventListener( 'resize', leaveLayerMenu );
		// The page in the middle is a document of its own: a click there takes the focus from this one.
		window.addEventListener( 'blur', leaveLayerMenu );
		return refs.layerMenu;
	}

	/** Close the menu for something done outside it. */
	function leaveLayerMenu( event ) {
		if ( refs.layerMenu.matches( ':popover-open' ) && ! ( event.target instanceof Node && refs.layerMenu.contains( event.target ) ) ) {
			closeMenus();
		}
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

	/** The side panel shows the Add panel, the site styles, the selected element's options, or the layers list. */
	function drawView() {
		var adding = state.inserter;
		var styling = ! adding && 'styles' === state.view;
		var options = ! adding && ! styling && !! state.selected && ! state.browse && !! find( state.selected );
		refs.inserter.hidden = ! adding;
		refs.layersView.hidden = adding || options || styling;
		refs.optionsView.hidden = ! options;
		refs.stylesView.hidden = ! styling;
		if ( refs.stylesToggle ) {
			refs.stylesToggle.setAttribute( 'aria-pressed', styling ? 'true' : 'false' );
		}
	}

	/* ---------- options panel ---------- */

	function drawInspector() {
		closePicker();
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
				renameInList( node.id );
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
		var starts = startsField( node, def.starts || [] );
		if ( starts ) {
			body.appendChild( starts );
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
			body.appendChild( el( 'button', { type: 'button', class: 'zb-btn zb-add-child', text: t.addChild.replace( '%s', defs[ def.children[ 0 ] ].title ), click: function () {
				insert( newElement( def.children[ 0 ] ), { parent: node.id, index: node.children.length } );
			} } ) );
		}

		if ( def.reuse && canBeSynced( place ) ) {
			body.appendChild( el( 'button', { type: 'button', class: 'zb-more', click: function () {
				saveTemplate( node, true );
			} }, [ icon( 'copy' ), el( 'span', { text: fill( t.reuseOpen, [ def.title ] ) } ) ] ) );
		}

		drawOptions( body, node, def.options );
		if ( takesStyles() && ! node.put ) {
			body.appendChild( el( 'button', { type: 'button', class: 'zb-more', click: function () {
				openStyles( 'elements', node.tag );
			} }, [ icon( 'adjustments' ), el( 'span', { text: fill( t.defaultsOpen, [ def.title ] ) } ) ] ) );
		}
	}

	/** Whether an option means something as the others are set: each one it needs has one of the values it names. */
	function applies( node, field ) {
		var defaults = optionDefaults( node );
		return Object.keys( field.needs || {} ).every( function ( key ) {
			return -1 !== field.needs[ key ].indexOf( undefined === node.atts[ key ] ? defaults[ key ] || '' : String( node.atts[ key ] ) );
		} );
	}

	// The options shown now that need others to be set, with their fields.
	var needing = [];

	/** Show the options that mean something now. */
	function showApplying() {
		needing.forEach( function ( one ) {
			one.control.hidden = ! applies( one.node, one.field );
		} );
	}

	/** Options as their fields, those with a heading under it. */
	function drawOptions( body, node, options ) {
		needing = [];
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
		options.forEach( function ( field ) {
			// The values for tablet and mobile are reached by switching device.
			if ( ! field.device ) {
				var control = deviceControl( node, field );
				( groups[ field.group ] || body ).appendChild( control );
				if ( field.needs ) {
					needing.push( { node: node, field: field, control: control } );
				}
			}
		} );
		showApplying();
		// A heading with nothing under it holds only its own summary, so it is left out.
		( data.optionGroups || [] ).forEach( function ( heading ) {
			if ( groups[ heading.name ].querySelector( '[data-field]' ) ) {
				body.appendChild( groups[ heading.name ] );
			}
		} );
	}

	/** One option for the screen size being edited, with the button that goes on to the next size. */
	function deviceControl( node, field ) {
		var control = optionField( node, deviceField( node, field ) );
		control.setAttribute( 'data-field', field.key );
		if ( field.responsive ) {
			control.classList.add( 'zb-field--device' );
			control.appendChild( iconButton( state.device.icon, t.perDevice.replace( '%s', t[ state.device.name ] ), function ( event ) {
				event.preventDefault();
				setDevice( DEVICES[ ( DEVICES.indexOf( state.device ) + 1 ) % DEVICES.length ] );
			} ) );
		}
		return control;
	}

	/** What a new element can start as, one tile each, until something in it is changed. */
	function startsField( node, starts ) {
		var now = signature( [ node ] );
		var at = starts.findIndex( function ( start ) {
			return now === signature( [ makeNode( start.node ) ] );
		} );
		if ( -1 === at ) {
			return null;
		}
		return group( t.startWith, [ el( 'div', { class: 'zb-starts' }, starts.map( function ( start, index ) {
			return el( 'button', { type: 'button', class: 'zb-start', 'aria-pressed': String( index === at ), click: function () {
				commit( function () {
					var fresh = makeNode( start.node );
					node.atts = fresh.atts;
					node.content = fresh.content;
					node.children = fresh.children;
				} );
			} }, [ icon( start.icon ), el( 'span', { text: start.label } ) ] );
		} ) ) ] );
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
			default: optionDefaults( node )[ field.key + state.device.suffix ] || '',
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

		if ( 'when' === field.control ) {
			return askField( node, field, value );
		}

		switch ( field.type ) {
			case 'select':
				var choices = field.choices;
				if ( undefined !== field.inherited ) {
					choices = [ { value: '', label: t.inherit } ].concat( choices.filter( function ( choice ) {
						return '' !== choice.value;
					} ) );
				}
				if ( 'buttons' === field.control || 'spots' === field.control ) {
					return choicesField( node, field, value, choices );
				}
				var isMenu = 'menu' === field.control && ! node.put;
				input = el( 'select', { change: function () {
					update();
					if ( isMenu ) {
						drawInspector();
					}
				} }, choices.map( function ( choice ) {
					return el( 'option', { value: choice.value, text: choice.label } );
				} ) );
				input.value = value;
				return isMenu ? el( 'div', {}, [ labelled( field.label, input ), menuItems( value ) ] ) : labelled( field.label, input );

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
				input = el( 'input', { type: 'number', min: field.min, max: field.max, step: field.step, placeholder: field.inherited || field.placeholder, input: function () {
					// Emptied, it is what it starts from again; a box with a value of its own to start from waits for a number.
					if ( ( input.value || undefined !== field.inherited || ! field.default ) && input.checkValidity() ) {
						update();
					}
				} } );
				input.value = value;
				return labelled( field.label, input );

			case 'length':
			case 'offset':
				var allowed = 'offset' === field.type ? OFFSET : LENGTH;
				var hint = el( 'span', { class: 'zb-field__error', text: t.lengthHint, hidden: true } );
				input = el( 'input', { type: 'text', placeholder: field.inherited || field.placeholder || field.default || '', input: function () {
					var entered = input.value.trim();
					var valid = ! entered || allowed.test( entered );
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

			case 'conditions':
				return conditionsField( node, field, value );

			case 'color':
				return colorField( node, field, value );

			case 'image':
				return imageField( node, field, value );

			case 'images':
				return imagesField( node, field, value );

			case 'block':
				return blockField( node, field, value );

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

	/**
	 * When a field of a form is asked: always, or after an answer to a field
	 * before it. Kept as "its label" or "its label = the answer", as
	 * zola_form_field_when() reads it.
	 */
	function askField( node, field, value ) {
		var place = find( node.id );
		var before = place.list.slice( 0, place.index ).filter( function ( one ) {
			return one.tag === node.tag && one.atts.label;
		} ).map( function ( one ) {
			return one.atts;
		} );
		var at = before.findIndex( function ( one ) {
			return value === one.label || 0 === value.indexOf( one.label + ' = ' );
		} );
		var source = before[ at ];
		var choices = source && source.choices && -1 !== [ 'select', 'radio', 'checkboxes' ].indexOf( source.type ) ? source.choices.split( ',' ).map( function ( choice ) {
			return choice.trim();
		} ).filter( Boolean ) : [];

		function put( next ) {
			setOption( node, field, next );
			drawInspector();
		}

		var which = el( 'select', { change: function () {
			put( '' === which.value ? '' : before[ which.value ].label );
		} }, [ el( 'option', { value: '', text: t.askAlways } ) ].concat( before.map( function ( one, index ) {
			return el( 'option', { value: String( index ), text: fill( t.askAfter, [ one.label ] ) } );
		} ) ) );
		which.value = source ? String( at ) : '';
		var answer = choices.length ? el( 'select', { class: 'zb-second', 'aria-label': t.askAnswer, change: function () {
			put( source.label + ( answer.value ? ' = ' + answer.value : '' ) );
		} }, [ el( 'option', { value: '', text: t.askAny } ) ].concat( choices.map( function ( choice ) {
			return el( 'option', { value: choice, text: choice } );
		} ) ) ) : null;
		if ( answer ) {
			answer.value = value.slice( source.label.length + 3 );
		}
		var note = value && ! source ? fill( t.askGone, [ value ] ) : ( before.length ? '' : t.askHint );
		return el( 'div', {}, [
			labelled( field.label, which, answer ),
			note ? el( 'p', { class: 'zb-muted zb-small', text: note } ) : null,
		] );
	}

	// The menus shown in the options, as the server last gave them, by the value of the option; and the item opened there.
	var menus = {};
	var openItem = 0;

	/**
	 * Under the choice of a menu: its items, each with its tag, icon and mega
	 * menu. They belong to the menu and not to the page, so a change is kept at
	 * once and cannot be undone here.
	 */
	function menuItems( menu ) {
		if ( ! data.manage || ( menu && ! /^\d+$/.test( menu ) ) ) {
			return null;
		}
		var box = el( 'div', { class: 'zb-menu-items' } );

		/** Ask for the menu, after a change to one of its items when one is named. */
		function ask( item, extras ) {
			return post( data.siteUrl + 'menu', { menu: Number( menu ), item: item || 0, extras: extras || {} } ).then( function ( answer ) {
				menus[ menu ] = answer;
				return answer;
			} );
		}

		function tagOf( item ) {
			return item.extras.tag ? el( 'span', { class: 'zb-menu-items__tag', text: item.extras.tag } ) : null;
		}

		function card( item, fields ) {
			var waiting;
			var line = el( 'summary', { style: item.depth ? 'padding-inline-start:' + ( 10 + 14 * item.depth ) + 'px' : null } );
			var node = { id: 'menu-' + item.id, atts: item.extras, put: function ( field, value ) {
				var change = {};
				var redraw = 'select' === field.type || ! value !== ! item.extras[ field.key ];
				item.extras[ field.key ] = change[ field.key ] = value || '';
				drawLine();
				window.clearTimeout( waiting );
				waiting = window.setTimeout( function () {
					ask( item.id, change ).then( function () {
						if ( redraw && box.isConnected ) {
							draw( field.key );
						}
						queuePreview();
					} ).catch( function ( error ) {
						showError( error.message );
					} );
				}, 'text' === field.type ? 500 : 0 );
			} };

			function drawLine() {
				line.textContent = '';
				[ el( 'span', { text: item.title } ), tagOf( item ), item.extras.mega ? icon( 'layout-board' ) : null ].forEach( function ( part ) {
					if ( part ) {
						line.appendChild( part );
					}
				} );
			}
			drawLine();
			return el( 'details', { open: item.id === openItem, toggle: function ( event ) {
				if ( event.target.open ) {
					openItem = item.id;
				} else if ( item.id === openItem ) {
					openItem = 0;
				}
			} }, [ line ].concat( fields.filter( function ( field ) {
				return ( ! field.top || ! item.depth ) && ( field.needs || [] ).every( function ( key ) {
					return item.extras[ key ];
				} );
			} ).map( function ( field ) {
				var control = optionField( node, field );
				control.setAttribute( 'data-item-field', field.key );
				return control;
			} ), [
				item.url ? el( 'a', { class: 'zb-btn', href: item.url, target: '_blank' }, [ icon( 'external-link' ), el( 'span', { text: t.menuMega } ) ] ) : null,
				item.draft ? el( 'p', { class: 'zb-muted zb-small', text: t.menuDraft } ) : null,
			] ) );
		}

		/** Draw the items, with the keyboard back at the field that was changed. */
		function draw( changed ) {
			var known = menus[ menu ];
			box.textContent = '';
			box.appendChild( el( 'span', { class: 'zb-field__label', text: known.items.length ? t.menuItems : t.menuNone } ) );
			known.items.forEach( function ( item ) {
				box.appendChild( card( item, known.fields ) );
			} );
			box.appendChild( el( 'p', { class: 'zb-muted zb-small', text: t.menuKept } ) );
			box.appendChild( el( 'a', { class: 'zb-btn', href: known.url, target: '_blank' }, [ icon( 'external-link' ), el( 'span', { text: t.menuEdit } ) ] ) );
			var back = changed ? box.querySelector( 'details[open] [data-item-field="' + changed + '"] :is(input, select, button)' ) : null;
			if ( back ) {
				back.focus();
			}
		}

		if ( menus[ menu ] ) {
			draw();
		} else {
			ask().then( function () {
				draw();
			} ).catch( function ( error ) {
				showError( error.message );
			} );
		}
		return box;
	}

	/** Which Block is shown, with a way to the Block itself and one to go on without it. */
	function blockField( node, field, value ) {
		var block = blockOf( node );
		var input = el( 'select', { change: function () {
			setOption( node, field, input.value );
			drawInspector();
		} }, [ el( 'option', { value: '', text: t.blockChoose } ) ].concat( data.blocks.map( function ( item ) {
			return el( 'option', { value: item.id, text: item.draft ? fill( t.blockDraft, [ item.title ] ) : item.title } );
		} ), value && ! block ? el( 'option', { value: value, text: fill( t.blockGone, [ value ] ) } ) : null ) );
		input.value = value;
		return group( field.label, [
			input,
			value ? el( 'div', { class: 'zb-inline zb-field__tools' }, [
				block && block.url ? el( 'a', { class: 'zb-btn', href: block.url, target: '_blank' }, [ icon( 'external-link' ), el( 'span', { text: t.blockEdit } ) ] ) : null,
				el( 'button', { type: 'button', class: 'zb-btn', click: function () {
					detach( node );
				} }, [ icon( 'scissors' ), el( 'span', { text: t.blockDetach } ) ] ),
			] ) : null,
			value ? el( 'p', { class: 'zb-muted zb-small', text: t.blockHint } ) : null,
		] );
	}

	// Each choice has an icon before its label: the options of these names, which several elements have, get theirs here; the others name their own in choice_icons.
	var CHOICE_ICONS = {
		align: { left: 'align-left', center: 'align-center', right: 'align-right', 'flex-start': 'align-left', 'flex-end': 'align-right' },
		valign: { top: 'layout-align-top', center: 'layout-align-middle', bottom: 'layout-align-bottom' },
		side: { left: 'layout-sidebar', right: 'layout-sidebar-right' },
		shadow: { '': 'x', soft: 'antenna-bars-2', medium: 'antenna-bars-3', strong: 'antenna-bars-5' },
	};

	/** A few choices as buttons in a row: quicker to read and to hit than a dropdown. */
	function choicesField( node, field, value, choices ) {
		// The value for a tablet or a phone is an option of its own, such as align_t.
		var shared = CHOICE_ICONS[ field.key.replace( /_[tm]$/, '' ) ];
		// '' is the default, or the same as on larger screens.
		var icons = shared || field.choice_icons ? Object.assign( { '': 'circle-dashed' }, shared, field.choice_icons ) : {};
		var buttons = choices.map( function ( choice ) {
			return el( 'button', {
				type: 'button',
				// An icon that is the label itself, such as H1, stands alone; the label is for the pointer and screen readers.
				class: 'zb-choice' + ( /^h-\d$/.test( icons[ choice.value ] ) ? ' zb-choice--sign' : '' ),
				title: choice.label,
				'aria-pressed': String( choice.value === value ),
				click: function () {
					buttons.forEach( function ( other ) {
						other.setAttribute( 'aria-pressed', 'false' );
					} );
					buttons[ choices.indexOf( choice ) ].setAttribute( 'aria-pressed', 'true' );
					setOption( node, field, choice.value );
				},
			}, [ icons[ choice.value ] ? icon( icons[ choice.value ] ) : null, el( 'span', { text: choice.label } ) ] );
		} );
		// Spots are nine places on a small picture of the container; their names are for the pointer and screen readers.
		return group( field.label, [ el( 'div', { class: 'zb-choices' + ( 'spots' === field.control ? ' zb-choices--spots' : '' ) }, buttons ) ] );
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

	/**
	 * When an element is shown: boxes of checks that all have to be met, of
	 * which one box is enough. A check is kept once it is whole.
	 */
	function conditionsField( node, field, value ) {
		var box = el( 'div', { class: 'zb-when' } );
		var groups = readConditions( value );

		function write( redraw ) {
			setOption( node, field, groups.map( function ( checks ) {
				return checks.filter( function ( check ) {
					var kind = conditionKind( check.kind );
					return ! kind || ! kind.type || check.value;
				} ).map( function ( check ) {
					return ( check.kind + ' ' + check.way + ' ' + check.value ).trim();
				} ).join( ' and ' );
			} ).filter( Boolean ).join( ' or ' ) );
			if ( redraw ) {
				draw();
			}
		}
		/** A check as it starts: the first way, and the first value when there is a list. */
		function begin( kind ) {
			return { kind: kind.name, way: kind.ways[ 0 ].value, value: kind.values.length ? kind.values[ 0 ].value : '' };
		}
		function pick( label, list, now, put ) {
			var known = list.some( function ( one ) {
				return now === one.value;
			} );
			var input = el( 'select', { 'aria-label': label, change: function () {
				put( input.value );
			} }, ( known ? list : [ { value: now, label: now } ].concat( list ) ).map( function ( one ) {
				return el( 'option', { value: one.value, text: one.label } );
			} ) );
			input.value = now;
			return input;
		}
		function valueInput( check, kind ) {
			if ( kind.values.length ) {
				return pick( t.whenValue, kind.values, check.value, function ( next ) {
					check.value = next;
					write();
				} );
			}
			var input = el( 'input', { type: 'datetime' === kind.type ? 'datetime-local' : 'number', min: 0, step: 'any', 'aria-label': t.whenValue, input: function () {
				if ( input.checkValidity() ) {
					check.value = input.value;
					write();
				}
			} } );
			input.value = check.value;
			return input;
		}
		function row( check, checks ) {
			// A check this site does not know now, such as one about products while the shop is off, stays as it was written.
			var kind = conditionKind( check.kind ) || { label: check.kind, ways: [ { value: check.way, label: check.way } ], values: check.value ? [ { value: check.value, label: check.value } ] : [], type: check.value ? 'select' : '' };
			return el( 'div', { class: 'zb-when__check' }, [
				pick( t.whenWhat, data.conditions.map( function ( one ) {
					return { value: one.name, label: one.label };
				} ), check.kind, function ( next ) {
					Object.assign( check, begin( conditionKind( next ) ) );
					write( true );
				} ),
				iconButton( 'trash', t.whenRemove, function () {
					checks.splice( checks.indexOf( check ), 1 );
					if ( ! checks.length ) {
						groups.splice( groups.indexOf( checks ), 1 );
					}
					write( true );
				} ),
				pick( t.whenHow, kind.ways, check.way, function ( next ) {
					check.way = next;
					write();
				} ),
				kind.type ? valueInput( check, kind ) : null,
			] );
		}
		function addButton( label, add ) {
			return el( 'button', { type: 'button', class: 'zb-btn', click: function () {
				add();
				write( true );
				var last = box.querySelectorAll( '.zb-when__check' );
				last[ last.length - 1 ].querySelector( 'select' ).focus();
			} }, [ icon( 'plus' ), el( 'span', { text: label } ) ] );
		}
		function draw() {
			box.textContent = '';
			groups.forEach( function ( checks, index ) {
				if ( index ) {
					box.appendChild( el( 'span', { class: 'zb-when__or', text: t.or } ) );
				}
				box.appendChild( el( 'div', { class: 'zb-when__group' }, checks.map( function ( check ) {
					return row( check, checks );
				} ).concat( [ addButton( t.whenAnd, function () {
					checks.push( begin( data.conditions[ 0 ] ) );
				} ) ] ) ) );
			} );
			box.appendChild( addButton( groups.length ? t.whenOr : t.whenAdd, function () {
				groups.push( [ begin( data.conditions[ 0 ] ) ] );
			} ) );
		}
		draw();
		var shown = previewElement( node.id );
		return group( field.label, [
			shown && shown.hasAttribute( 'data-zb-unmet' ) ? el( 'p', { class: 'zb-muted zb-small zb-help', text: t.whenUnmet } ) : null,
			box,
		] );
	}

	/** Up to four lengths in one value: top, right, bottom and left, as CSS writes them. */
	function sidesField( node, field, value ) {
		var block = 'block' === field.sides;
		var names = block ? [ t.top, t.bottom ] : [ t.top, t.right, t.bottom, t.left ];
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
					setOption( node, field, block ? shortestPair( entered ) : shortestSides( entered ) );
				}
			} } );
			box.value = start;
			return box;
		} );
		return group( field.label, [ el( 'div', { class: 'zb-sides' + ( block ? ' zb-sides--two' : '' ) }, boxes ), hint ] );
	}

	/** Above and below: one value when they are the same, or when only one is given. */
	function shortestPair( values ) {
		var top = values[ 0 ] || values[ 1 ];
		var bottom = values[ 1 ] || values[ 0 ];
		return top === bottom ? top : top + ' ' + bottom;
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
		return el( 'button', { type: 'button', class: 'zb-btn', click: function () {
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
		} }, [ icon( 'video' === field.library ? 'video' : 'upload' ), el( 'span', { text: t.chooseFile } ) ] );
	}

	/* ---------- colors ---------- */

	var HEX = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;

	/** A stored color in its two parts: a hex or a theme color by name, and how opaque it is in percent ("#112233/40"). */
	function colorParts( value ) {
		var parts = /^([^/]+)\/(\d{1,3})$/.exec( String( value || '' ) );
		return parts ? { color: parts[ 1 ], opacity: Math.min( 100, Number( parts[ 2 ] ) ) } : { color: String( value || '' ), opacity: 100 };
	}

	/** The theme color a stored value names, or null when it holds a plain color. */
	function themeColor( value ) {
		var color = colorParts( value ).color;
		var name = 0 === color.indexOf( 'global:' ) ? color.slice( 7 ) : '';
		return ( data.colors || [] ).filter( function ( one ) {
			return one.name === name;
		} )[ 0 ] || null;
	}

	/** The hex behind a stored color, with six digits, or '' when there is none. */
	function colorHex( value ) {
		var named = themeColor( value );
		var hex = named ? named.value : colorParts( value ).color;
		return HEX.test( hex ) ? ( 4 === hex.length ? hex.replace( /[0-9a-f]/gi, '$&$&' ) : hex ).toLowerCase() : '';
	}

	function toHsv( hex ) {
		var number = parseInt( hex.slice( 1 ), 16 );
		var red = ( number >> 16 ) / 255;
		var green = ( ( number >> 8 ) & 255 ) / 255;
		var blue = ( number & 255 ) / 255;
		var most = Math.max( red, green, blue );
		var range = most - Math.min( red, green, blue );
		var hue = 0;
		if ( range ) {
			hue = most === red ? ( green - blue ) / range : ( most === green ? 2 + ( blue - red ) / range : 4 + ( red - green ) / range );
		}
		return { h: ( hue * 60 + 360 ) % 360, s: most ? range / most * 100 : 0, v: most * 100 };
	}

	function toHex( hsv ) {
		return '#' + [ 5, 3, 1 ].map( function ( offset ) {
			var turn = ( offset + hsv.h / 60 ) % 6;
			var channel = hsv.v / 100 * ( 1 - hsv.s / 100 * Math.max( 0, Math.min( turn, 4 - turn, 1 ) ) );
			return ( '0' + Math.round( channel * 255 ).toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}

	/** The site's gradient a stored value names, or null. */
	function siteGradient( value ) {
		return ( data.gradients || [] ).filter( function ( one ) {
			return 'gradient:' + one.slug === value;
		} )[ 0 ] || null;
	}

	/** A stored gradient in its parts: linear or radial, its angle, and its colors with the place of each in percent. Null when the value is none. */
	function gradientParts( value ) {
		var named = siteGradient( value );
		var found = /^(linear|radial)-gradient\(\s*(?:(\d+)deg\s*,)?(.+)\)$/.exec( named ? named.value : String( value || '' ) );
		return found ? {
			type: found[ 1 ],
			angle: found[ 2 ] ? Number( found[ 2 ] ) : 180,
			stops: found[ 3 ].split( ',' ).map( function ( stop, index, all ) {
				var part = stop.trim().split( /\s+/ );
				return { color: part[ 0 ], at: part[ 1 ] ? parseInt( part[ 1 ], 10 ) : Math.round( index * 100 / ( all.length - 1 ) ) };
			} ),
		} : null;
	}

	/** A gradient written out, as it is stored, or with its colors as hexes for a sample. */
	function gradientText( parts, write ) {
		return parts.type + '-gradient(' + ( 'linear' === parts.type ? parts.angle + 'deg, ' : '' ) + parts.stops.map( function ( stop ) {
			return ( write ? write( stop.color ) : stop.color ) + ' ' + stop.at + '%';
		} ).join( ', ' ) + ')';
	}

	/** The hex of a stored color with its opacity in it, '' for none. */
	function colorCss( value ) {
		var hex = colorHex( value );
		return hex && hex + ( '0' + Math.round( colorParts( value ).opacity * 2.55 ).toString( 16 ) ).slice( -2 );
	}

	/** Paint the sample of a color or a gradient, see-through ones over a checkered ground. */
	function paintChip( chip, value ) {
		var parts = gradientParts( value );
		var css = parts ? gradientText( parts, colorCss ) : colorCss( value );
		chip.classList.toggle( 'is-empty', ! css );
		chip.style.setProperty( '--zb-chip', ! css || parts ? css || 'none' : 'linear-gradient(' + css + ' 0 0)' );
	}

	/**
	 * A color as one button that says its name and opens the picker.
	 *
	 * @param {Object}   settings
	 * @param {string}   settings.label   What the color is for.
	 * @param {string}   settings.value   The stored color.
	 * @param {string}   settings.empty   The words for no color. Without them the color cannot be cleared.
	 * @param {boolean}  settings.theme   Offer the site's colors, and its gradients, by name.
	 * @param {boolean}  settings.opacity Offer opacity.
	 * @param {boolean|string} settings.gradient It may be a gradient, or is "only" one.
	 * @param {Function} settings.auto    Gives the color it has while none is chosen.
	 * @param {string}   settings.sample  Letters to show on the button instead of the color's name: it is their color. settings.ground gives the one behind them.
	 * @param {Function} settings.put     Gets each new value.
	 */
	function colorControl( settings ) {
		var value = settings.value;
		var chip = el( 'span', { class: 'zb-chip', 'aria-hidden': 'true' } );
		var name = el( 'span', { class: 'zb-color__name' } );
		var amount = el( 'span', { class: 'zb-color__opacity' } );
		var wasOpen = false;
		var button = el( 'button', {
			type: 'button',
			class: settings.sample ? 'zb-letters' : 'zb-color',
			'aria-haspopup': 'dialog',
			'aria-expanded': 'false',
			// Pressing it while the picker is open closes the picker by itself, before the click arrives.
			pointerdown: function () {
				wasOpen = !! picker && picker.button === button;
			},
			click: function () {
				if ( wasOpen || ( picker && picker.button === button ) ) {
					wasOpen = false;
					closePicker();
					return;
				}
				openPicker( button, settings, value, put );
			},
		}, settings.sample ? [ el( 'span', { text: settings.sample, 'aria-hidden': 'true' } ) ] : [ chip, name, amount ] );
		var clear = settings.empty ? iconButton( 'no-alt', t.clear, function () {
			closePicker();
			put( '' );
			state.lastKey = null;
			button.focus();
		} ) : null;

		function show() {
			var gradient = gradientParts( value );
			var named = themeColor( value ) || siteGradient( value );
			var parts = colorParts( value );
			var auto = settings.auto ? settings.auto() : '';
			paintChip( chip, value || auto );
			name.textContent = named ? named.label : gradient ? t.gradient : parts.color || settings.empty || '';
			if ( settings.sample ) {
				button.style.color = colorHex( value || auto );
				button.style.background = settings.ground();
				button.title = settings.label + ': ' + name.textContent;
			}
			amount.textContent = parts.opacity < 100 ? parts.opacity + '%' : '';
			button.setAttribute( 'aria-label', settings.label + ': ' + name.textContent + ( amount.textContent ? ' ' + amount.textContent : '' ) );
			if ( clear ) {
				clear.hidden = ! value;
			}
		}
		function put( next ) {
			value = next;
			show();
			settings.put( next );
		}
		show();
		// What it shows while no color is chosen can change with the others.
		button.repaint = show;
		return settings.sample ? button : el( 'div', { class: 'zb-inline' }, [ button, clear ] );
	}

	// The picker that is open: { panel, button }, or null.
	var picker = null;

	function closePicker() {
		var panel = picker && picker.panel;
		if ( panel ) {
			panel.hidePopover();
			panel.remove();
		}
	}

	/** A site color or gradient by its name, as a button in the picker. */
	function swatchButton( label, words, value, name, choose ) {
		var chip = el( 'span', { class: 'zb-chip', 'aria-hidden': 'true' } );
		paintChip( chip, value );
		return el( 'button', { type: 'button', class: 'zb-swatch', 'data-color': name, title: label, 'aria-label': fill( words, [ label ] ), click: choose }, [ chip, el( 'span', { text: label } ) ] );
	}

	/** The picker itself: color or gradient, the site's own ones by name, then any color, then how opaque it is. */
	function openPicker( button, settings, value, put ) {
		closePicker();
		// The colors of a gradient are changed one at a time: the controls work on the chosen stop.
		var gradient = settings.gradient ? gradientParts( value ) : null;
		var stop = 0;
		var color = gradient ? gradient.stops[ 0 ].color : value;
		var hsv, opacity;
		function take( next ) {
			color = next;
			hsv = toHsv( colorHex( color || ( settings.auto && settings.auto() ) ) || '#ffffff' );
			opacity = colorParts( color ).opacity;
		}
		take( color );
		var swatches = settings.theme ? ( data.colors || [] ).map( function ( one ) {
			return swatchButton( one.label, t.themeColor, one.value, one.name, function () {
				// Naming a site color keeps this element tied to it: changing it there moves every element that named it.
				hsv = toHsv( colorHex( one.value ) || '#ffffff' );
				store( 'global:' + one.name );
				settle();
			} );
		} ) : [];

		var dot = el( 'span', { class: 'zb-shade__dot' } );
		var shade = el( 'div', {
			class: 'zb-shade',
			role: 'slider',
			tabindex: '0',
			'aria-label': t.colorShade,
			'aria-valuemin': '0',
			'aria-valuemax': '100',
			pointerdown: function ( event ) {
				if ( 0 === event.button ) {
					event.preventDefault();
					shade.focus();
					shade.setPointerCapture( event.pointerId );
					follow( event );
				}
			},
			pointermove: function ( event ) {
				if ( shade.hasPointerCapture( event.pointerId ) ) {
					follow( event );
				}
			},
			pointerup: settle,
			keydown: function ( event ) {
				var step = { ArrowLeft: [ -1, 0 ], ArrowRight: [ 1, 0 ], ArrowUp: [ 0, 1 ], ArrowDown: [ 0, -1 ] }[ event.key ];
				if ( step ) {
					event.preventDefault();
					event.stopPropagation();
					var size = event.shiftKey ? 10 : 1;
					hsv.s = Math.max( 0, Math.min( 100, hsv.s + step[ 0 ] * size ) );
					hsv.v = Math.max( 0, Math.min( 100, hsv.v + step[ 1 ] * size ) );
					store( toHex( hsv ) );
				}
			},
		}, [ dot ] );
		var hue = el( 'input', { type: 'range', class: 'zb-hue', min: '0', max: '360', 'aria-label': t.colorHue, input: function () {
			hsv.h = Number( hue.value );
			if ( ! colorParts( color ).color ) {
				// From no color at all, the hue alone would still be white.
				hsv.s = 70;
				hsv.v = 90;
			}
			store( toHex( hsv ) );
		}, change: settle } );
		var hex = el( 'input', { type: 'text', class: 'zb-hex', 'aria-label': settings.label, placeholder: '#', spellcheck: 'false', autocomplete: 'off', maxlength: '7', input: function () {
			var entered = hex.value.trim();
			var valid = HEX.test( entered );
			// An empty box is not a color yet; clearing one is the button's work.
			hex.setAttribute( 'aria-invalid', valid || ! entered ? 'false' : 'true' );
			if ( valid ) {
				hsv = toHsv( colorHex( entered ) );
				store( entered.toLowerCase(), hex );
			}
		}, change: settle } );
		var dropper = window.EyeDropper ? iconButton( 'droplet', t.colorPick, function () {
			new window.EyeDropper().open().then( function ( result ) {
				if ( HEX.test( result.sRGBHex ) ) {
					hsv = toHsv( colorHex( result.sRGBHex ) );
					store( colorHex( result.sRGBHex ) );
					settle();
				}
			} ).catch( function () {} );
		} ) : null;
		var fade = settings.opacity ? el( 'input', { type: 'range', class: 'zb-fade', min: '0', max: '100', 'aria-label': t.colorOpacity, input: function () {
			opacity = Number( fade.value );
			store( colorParts( color ).color, fade );
		}, change: settle } ) : null;
		var percent = settings.opacity ? el( 'input', { type: 'number', class: 'zb-percent', min: '0', max: '100', 'aria-label': t.colorOpacity, input: function () {
			if ( '' !== percent.value && percent.checkValidity() ) {
				opacity = Number( percent.value );
				store( colorParts( color ).color, percent );
			}
		}, change: settle } ) : null;

		/** The next change is an undo step of its own. */
		function settle() {
			state.lastKey = null;
		}
		function follow( event ) {
			var box = shade.getBoundingClientRect();
			hsv.s = Math.max( 0, Math.min( 100, ( event.clientX - box.left ) / box.width * 100 ) );
			hsv.v = 100 - Math.max( 0, Math.min( 100, ( event.clientY - box.top ) / box.height * 100 ) );
			store( toHex( hsv ) );
		}
		/** Keep a new color. typed is the box it was typed in, left as it is so the caret does not move. */
		function store( next, typed ) {
			color = next && opacity < 100 ? next + '/' + opacity : next;
			if ( gradient ) {
				gradient.stops[ stop ].color = color;
			}
			value = gradient ? gradientText( gradient ) : color;
			put( value );
			paint( typed );
		}
		function paint( typed ) {
			var named = themeColor( color );
			var solid = colorHex( color );
			panel.style.setProperty( '--zb-hue', Math.round( hsv.h ) );
			panel.style.setProperty( '--zb-solid', solid || '#ffffff' );
			dot.style.left = hsv.s + '%';
			dot.style.top = 100 - hsv.v + '%';
			dot.hidden = ! solid;
			shade.setAttribute( 'aria-valuenow', String( Math.round( hsv.s ) ) );
			shade.setAttribute( 'aria-valuetext', solid || settings.empty || '' );
			hue.value = String( Math.round( hsv.h ) );
			if ( typed !== hex ) {
				hex.value = solid;
				hex.setAttribute( 'aria-invalid', 'false' );
			}
			if ( fade ) {
				fade.disabled = percent.disabled = ! solid;
				fade.value = String( opacity );
				if ( typed !== percent ) {
					percent.value = String( opacity );
				}
			}
			swatches.forEach( function ( swatch ) {
				swatch.setAttribute( 'aria-pressed', named && named.name === swatch.getAttribute( 'data-color' ) ? 'true' : 'false' );
			} );
			if ( gradient ) {
				paintStops();
			}
		}

		/** Go on with another value: a color instead of a gradient, or one of the site's gradients. */
		function restart( next ) {
			put( next );
			settle();
			openPicker( button, settings, next, put );
		}
		// The site's own gradients, unless this is one of them.
		var named = gradient && 'only' !== settings.gradient ? ( data.gradients || [] ).map( function ( one ) {
			return swatchButton( one.label, t.siteGradient, one.value, one.slug, function () {
				restart( 'gradient:' + one.slug );
			} );
		} ) : [];
		var bar = el( 'span', { class: 'zb-gradient__bar', 'aria-hidden': 'true' } );
		var stops = el( 'div', { class: 'zb-gradient__stops', role: 'group', 'aria-label': t.gradientColors } );
		function paintStops() {
			paintChip( bar, gradientText( { type: 'linear', angle: 90, stops: gradient.stops } ) );
			stops.querySelectorAll( '.zb-chip' ).forEach( function ( chip, index ) {
				paintChip( chip, gradient.stops[ index ].color );
			} );
			named.forEach( function ( swatch ) {
				swatch.setAttribute( 'aria-pressed', String( 'gradient:' + swatch.getAttribute( 'data-color' ) === value ) );
			} );
		}
		function moved() {
			value = gradientText( gradient );
			put( value );
			paintStops();
		}
		/** The colors of the gradient, each with its place; the one chosen is the one the controls below change. */
		function drawStops() {
			stops.textContent = '';
			gradient.stops.forEach( function ( one, index ) {
				var words = fill( t.gradientStop, [ index + 1 ] );
				var place = el( 'input', { type: 'number', min: 0, max: 100, class: 'zb-percent', 'aria-label': words + ', ' + t.gradientPlace, input: function () {
					if ( '' !== place.value && place.checkValidity() ) {
						one.at = Number( place.value );
						moved();
					}
				}, change: settle } );
				place.value = String( one.at );
				stops.appendChild( el( 'div', { class: 'zb-gradient__stop' }, [
					el( 'button', { type: 'button', class: 'zb-gradient__pick', 'aria-label': words, title: words, 'aria-pressed': String( index === stop ), click: function () {
						stop = index;
						take( one.color );
						drawStops();
						paint();
						stops.querySelectorAll( '.zb-gradient__pick' )[ index ].focus();
					} }, [ el( 'span', { class: 'zb-chip', 'aria-hidden': 'true' } ) ] ),
					place,
					iconButton( 'trash', t.remove, function () {
						gradient.stops.splice( index, 1 );
						stop = 0;
						take( gradient.stops[ 0 ].color );
						drawStops();
						moved();
						paint();
						settle();
					}, gradient.stops.length < 3 ),
				] ) );
			} );
			stops.appendChild( el( 'button', { type: 'button', class: 'zb-btn', disabled: gradient.stops.length > 5, click: function () {
				var last = gradient.stops[ gradient.stops.length - 1 ];
				gradient.stops.push( { color: last.color, at: 100 } );
				last.at = Math.round( ( gradient.stops[ gradient.stops.length - 3 ].at + 100 ) / 2 );
				stop = gradient.stops.length - 1;
				take( last.color );
				drawStops();
				moved();
				paint();
				settle();
			} }, [ icon( 'plus' ), el( 'span', { text: t.colorAdd } ) ] ) );
		}
		/** The site's own gradients to choose from, and the shape of this one. */
		function gradientFields() {
			var turn = el( 'output', { class: 'zb-range__value', text: gradient.angle + '°' } );
			var angle = el( 'input', { type: 'range', class: 'zb-range', min: 0, max: 360, step: 5, input: function () {
				gradient.angle = Number( angle.value );
				turn.textContent = gradient.angle + '°';
				moved();
			}, change: settle } );
			angle.value = String( gradient.angle );
			var types = el( 'div', { class: 'zb-choices' }, [ [ 'linear', t.gradientLinear, 'arrow-right' ], [ 'radial', t.gradientRadial, 'circle-dot' ] ].map( function ( type ) {
				return el( 'button', { type: 'button', class: 'zb-choice', 'aria-pressed': String( gradient.type === type[ 0 ] ), click: function () {
					gradient.type = type[ 0 ];
					restart( gradientText( gradient ) );
				} }, [ icon( type[ 2 ] ), el( 'span', { text: type[ 1 ] } ) ] );
			} ) );
			drawStops();
			return [
				named.length ? el( 'span', { class: 'zb-picker__heading', text: t.siteGradients } ) : null,
				named.length ? el( 'div', { class: 'zb-swatches', role: 'group', 'aria-label': t.siteGradients }, named ) : null,
				bar,
				types,
				'linear' === gradient.type ? labelled( t.gradientAngle, angle, turn ) : null,
				stops,
			];
		}
		/** Inside the side panel, so the whole page can be seen changing: under the button, over it, or as low as it goes. */
		function place() {
			var side = button.closest( '.zb-sidebar' ).getBoundingClientRect();
			var box = button.getBoundingClientRect();
			var height = panel.offsetHeight;
			var lowest = window.innerHeight - height - 8;
			var above = box.top - 6 - height;
			var top = box.bottom + 6 <= lowest || above < 8 ? Math.min( box.bottom + 6, lowest ) : above;
			panel.style.top = Math.max( 8, top ) + 'px';
			panel.style.left = Math.max( 8, side.left + ( side.width - panel.offsetWidth ) / 2 ) + 'px';
		}

		var panel = el( 'div', { class: 'zb-picker', popover: 'auto', role: 'dialog', 'aria-label': settings.label }, [
			el( 'strong', { class: 'zb-picker__title', text: settings.label } ),
			true === settings.gradient ? el( 'div', { class: 'zb-choices zb-picker__kind' }, [
				el( 'button', { type: 'button', class: 'zb-choice', 'aria-pressed': String( ! gradient ), click: function () {
					if ( gradient ) {
						restart( gradient.stops[ 0 ].color );
					}
				} }, [ icon( 'droplet' ), el( 'span', { text: t.colorPlain } ) ] ),
				el( 'button', { type: 'button', class: 'zb-choice', 'aria-pressed': String( !! gradient ), click: function () {
					if ( ! gradient ) {
						restart( gradientText( { type: 'linear', angle: 135, stops: [ { color: color || 'global:accent', at: 0 }, { color: 'global:secondary', at: 100 } ] } ) );
					}
				} }, [ icon( 'square-half' ), el( 'span', { text: t.gradient } ) ] ),
			] ) : null,
		].concat( gradient ? gradientFields() : [], [
			swatches.length ? el( 'span', { class: 'zb-picker__heading', text: t.siteColors } ) : null,
			swatches.length ? el( 'div', { class: 'zb-swatches', role: 'group', 'aria-label': t.siteColors }, swatches ) : null,
			swatches.length && takesStyles() && 'styles' !== state.view ? el( 'button', { type: 'button', class: 'zb-more', click: function () {
				closePicker();
				openStyles( 'colors' );
			} }, [ icon( 'palette' ), el( 'span', { text: t.colorsEdit } ) ] ) : null,
			swatches.length ? el( 'span', { class: 'zb-picker__heading', text: t.customColor } ) : null,
			shade,
			hue,
			el( 'div', { class: 'zb-picker__row' }, [ hex, dropper ] ),
			fade ? el( 'span', { class: 'zb-picker__heading', text: t.colorOpacity } ) : null,
			fade ? el( 'div', { class: 'zb-picker__row' }, [ fade, percent ] ) : null,
		] ) );
		panel.addEventListener( 'beforetoggle', function ( event ) {
			if ( 'closed' === event.newState ) {
				settle();
				button.setAttribute( 'aria-expanded', 'false' );
				document.removeEventListener( 'scroll', place, true );
				picker = null;
			}
		} );
		panel.addEventListener( 'toggle', function ( event ) {
			if ( 'closed' === event.newState ) {
				panel.remove();
			}
		} );
		refs.app.appendChild( panel );
		paint();
		panel.showPopover();
		place();
		picker = { panel: panel, button: button };
		button.setAttribute( 'aria-expanded', 'true' );
		document.addEventListener( 'scroll', place, true );
		( panel.querySelector( '.zb-swatch[aria-pressed="true"]' ) || swatches[ 0 ] || shade ).focus();
	}

	function colorField( node, field, value ) {
		return group( field.label, [ colorControl( {
			label: field.label,
			value: value,
			empty: field.empty || ( field.plain ? '' : ( undefined === field.inherited ? t.noColor : t.inherit ) ),
			theme: ! field.plain,
			opacity: ! field.plain && false !== field.alpha,
			gradient: !! field.gradient,
			put: function ( next ) {
				setOption( node, field, next );
			},
		} ) ] );
	}

	/** Whether a picture option holds one of the theme's sample pictures ("art:hills") and not one of the media library. */
	function isSample( value ) {
		return 0 === value.indexOf( 'art:' );
	}

	/** Show the picture an option holds, in the size asked for. */
	function showPicture( img, value, size ) {
		var library = window.wp && window.wp.media;
		if ( isSample( value ) ) {
			img.src = data.samplesUrl + value.slice( 4 ) + '.svg';
			img.hidden = false;
		} else if ( library ) {
			var attachment = library.attachment( value );
			attachment.fetch().then( function () {
				img.src = ( attachment.get( 'sizes' ) && attachment.get( 'sizes' )[ size ] || attachment.attributes ).url;
				img.alt = attachment.get( 'alt' ) || attachment.get( 'title' ) || '';
				img.hidden = false;
			} );
		}
	}

	function imageField( node, field, value ) {
		var library = window.wp && window.wp.media;
		var thumb = el( 'img', { class: 'zb-thumb', alt: '', hidden: true } );
		if ( value ) {
			showPicture( thumb, value, 'medium' );
		}

		return group( field.label, [
			thumb,
			el( 'div', { class: 'zb-inline' }, [
				el( 'button', { type: 'button', class: 'zb-btn', disabled: ! library || ! data.canUpload, click: function () {
					var frame = library( { title: t.chooseImage, library: { type: 'image' }, multiple: false } );
					frame.on( 'select', function () {
						var image = frame.state().get( 'selection' ).first().toJSON();
						if ( node.put ) {
							node.put( field, String( image.id ) );
							return;
						}
						commit( function () {
							node.atts[ field.key ] = String( image.id );
							if ( ! node.atts.alt && image.alt ) {
								node.atts.alt = image.alt;
							}
						} );
					} );
					frame.open();
				} }, [ icon( 'photo' ), el( 'span', { text: value ? t.replaceImage : t.chooseImage } ) ] ),
				value ? el( 'button', { type: 'button', class: 'zb-btn', click: function () {
					if ( node.put ) {
						node.put( field );
						return;
					}
					commit( function () {
						delete node.atts[ field.key ];
					} );
				} }, [ icon( 'trash' ), el( 'span', { text: t.removeImage } ) ] ) : null,
			] ),
		] );
	}

	/**
	 * An icon: a button showing the one chosen opens a panel of the site's own
	 * icons and the theme's set, grouped and searchable by name. The larger
	 * library joins them when it is asked for or searched. The panel is only
	 * built the first time it opens.
	 */
	function iconField( node, field, value ) {
		var icons = data.icons;
		var panelId = 'zb-icons-' + node.id + '-' + field.key;
		var preview = el( 'span', { class: 'zb-icon-pick__svg', 'aria-hidden': 'true' } );
		var name = el( 'span', { class: 'zb-icon-pick__name' } );
		var toggle = el( 'button', { type: 'button', class: 'zb-icon-pick', 'aria-expanded': 'false', 'aria-controls': panelId, click: function () {
			show( panel.hidden );
		} }, [ preview, name ] );
		var clear = el( 'button', { type: 'button', class: 'zb-btn', text: t.noIcon, click: function () {
			choose( '' );
		} } );
		var panel = el( 'div', { class: 'zb-icon-picker', id: panelId, hidden: true, keydown: function ( event ) {
			if ( 'Escape' === event.key ) {
				event.stopPropagation();
				show( false );
				toggle.focus();
			}
		} } );
		var search, empty, list, more, said, remove, drawn;

		/** What there is to choose from: another icon option may have added to it. */
		function stock() {
			return [ Object.keys( icons.own ), Object.keys( icons.pictures ), !! icons.whole ].join( '|' );
		}

		function paint() {
			preview.innerHTML = iconSvg( value );
			name.textContent = iconLabel( value );
			toggle.setAttribute( 'aria-label', field.label + ': ' + iconLabel( value ) + '. ' + t.chooseIcon );
			clear.hidden = ! value;
			panel.querySelectorAll( '[data-icon]' ).forEach( function ( button ) {
				button.setAttribute( 'aria-pressed', String( button.dataset.icon === value ) );
			} );
			if ( remove ) {
				remove.hidden = ! icons.manage || ! icons.own[ value ];
				remove.textContent = t.removeIcon;
				remove.dataset.sure = '';
			}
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
				part.querySelectorAll( '[data-icon]' ).forEach( function ( button ) {
					var match = words.every( function ( word ) {
						return -1 !== button.dataset.icon.indexOf( word ) || -1 !== button.title.toLowerCase().indexOf( word );
					} );
					button.hidden = ! match;
					shown += match ? 1 : 0;
				} );
				part.hidden = ! shown;
				found += shown;
			} );
			empty.hidden = !! found || ! more.hidden;
			if ( search.value.trim().length > 1 ) {
				openLibrary();
			}
		}
		/** Fetch the library once, and put its icons after the set's in every group. */
		function openLibrary() {
			if ( icons.whole || more.disabled ) {
				return;
			}
			more.disabled = true;
			said.textContent = t.loadingIcons;
			askIcons( 'GET' ).then( function ( library ) {
				Object.assign( icons.svg, library.svg );
				icons.groups.forEach( function ( part ) {
					part.names = part.names.concat( library.groups[ part.key ] || [] );
				} );
				icons.whole = true;
				said.textContent = '';
				draw();
			} ).catch( function ( error ) {
				more.disabled = false;
				said.textContent = error.message;
			} );
		}
		/** Read an SVG file and keep it as an icon of the site. */
		function upload( event ) {
			var file = event.target.files[ 0 ];
			if ( ! file ) {
				return;
			}
			said.textContent = '';
			file.text().then( function ( svg ) {
				return askIcons( 'POST', '', { label: file.name.replace( /\.svg$/i, '' ), svg: svg } );
			} ).then( function ( made ) {
				icons.own[ made.name ] = made.icon;
				draw();
				choose( made.name );
			} ).catch( function ( error ) {
				said.textContent = error.message;
			} );
			event.target.value = '';
		}
		function choosePicture() {
			var frame = window.wp.media( { title: t.chooseIcon, library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () {
				var image = frame.state().get( 'selection' ).first().toJSON();
				icons.pictures[ 'media-' + image.id ] = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
				draw();
				choose( 'media-' + image.id );
			} );
			frame.open();
		}
		function drawGroup( label, names ) {
			return el( 'div', { class: 'zb-icon-picker__group', role: 'group', 'aria-label': label }, [
				el( 'span', { class: 'zb-icon-picker__heading', text: label } ),
				el( 'div', { class: 'zb-icon-picker__grid' }, names.map( function ( icon ) {
					var button = el( 'button', { type: 'button', class: 'zb-icon-picker__icon', title: iconLabel( icon ), 'aria-label': iconLabel( icon ), 'data-icon': icon, click: function () {
						choose( icon );
					} } );
					button.innerHTML = iconSvg( icon );
					return button;
				} ) ),
			] );
		}
		function draw() {
			var own = Object.keys( icons.own ).concat( Object.keys( icons.pictures ) );
			list.textContent = '';
			if ( own.length ) {
				list.appendChild( drawGroup( t.ownIcons, own ) );
			}
			icons.groups.forEach( function ( part ) {
				list.appendChild( drawGroup( part.label, part.names ) );
			} );
			drawn = stock();
			more.hidden = !! icons.whole;
			filter();
			paint();
		}
		function build() {
			var file = el( 'input', { type: 'file', accept: '.svg,image/svg+xml', hidden: true, change: upload } );
			search = el( 'input', { type: 'search', class: 'zb-icon-picker__search', 'aria-label': t.searchIcons, placeholder: t.searchIcons, input: filter } );
			empty = el( 'p', { class: 'zb-icon-picker__empty', text: t.noIconsFound, hidden: true } );
			more = el( 'button', { type: 'button', class: 'zb-btn zb-icon-picker__more', text: t.moreIcons, click: openLibrary } );
			said = el( 'p', { class: 'zb-icon-picker__said', role: 'status' } );
			list = el( 'div' );
			remove = el( 'button', { type: 'button', class: 'zb-btn', click: function () {
				if ( ! remove.dataset.sure ) {
					remove.dataset.sure = '1';
					remove.textContent = t.removeIconSure;
					return;
				}
				var gone = value;
				askIcons( 'DELETE', gone ).then( function () {
					delete icons.own[ gone ];
					choose( '' );
					draw();
				} ).catch( function ( error ) {
					said.textContent = error.message;
				} );
			} } );
			[ search, el( 'div', { class: 'zb-inline zb-icon-picker__own' }, [
				icons.manage ? el( 'button', { type: 'button', class: 'zb-btn', click: function () {
					file.click();
				} }, [ icon( 'upload' ), el( 'span', { text: t.uploadIcon } ) ] ) : null,
				window.wp && window.wp.media ? el( 'button', { type: 'button', class: 'zb-btn', click: choosePicture }, [ icon( 'photo' ), el( 'span', { text: t.pictureIcon } ) ] ) : null,
				remove,
				icons.manage ? file : null,
			] ), said, list, empty, more ].forEach( function ( part ) {
				panel.appendChild( part );
			} );
			draw();
		}
		function show( open ) {
			if ( open && ! search ) {
				build();
			} else if ( open && drawn !== stock() ) {
				draw();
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
				showPicture( thumb, id, 'thumbnail' );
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
			el( 'button', { type: 'button', class: 'zb-btn', disabled: ! library || ! data.canUpload, click: function () {
				var frame = library( { title: t.chooseImages, library: { type: 'image' }, multiple: 'add' } );
				frame.on( 'open', function () {
					frame.state().get( 'selection' ).add( ids.filter( function ( id ) {
						return ! isSample( id );
					} ).map( function ( id ) {
						return library.attachment( id );
					} ) );
				} );
				frame.on( 'select', function () {
					var chosen = frame.state().get( 'selection' ).map( function ( image ) {
						return String( image.id );
					} );
					// Keep the order made here, and the sample pictures; add new images at the end.
					store( ids.filter( function ( id ) {
						return isSample( id ) || -1 !== chosen.indexOf( id );
					} ).concat( chosen.filter( function ( id ) {
						return -1 === ids.indexOf( id );
					} ) ) );
				} );
				frame.open();
			} }, [ icon( 'library-photo' ), el( 'span', { text: t.chooseImages } ) ] ),
		] );
	}

	/** A small formatted-text editor with an HTML view. */
	/** The buttons that format rich text, for the options panel and for the page. run() gets the command and its value. */
	function textTools( run ) {
		return [
			[ 'editor-paragraph', t.paragraph, 'formatBlock', 'p' ],
			[ 'heading', t.heading, 'formatBlock', 'h2' ],
			[ 'editor-bold', t.bold, 'bold' ],
			[ 'editor-italic', t.italic, 'italic' ],
			[ 'editor-ul', t.bulletList, 'insertUnorderedList' ],
			[ 'editor-ol', t.numberList, 'insertOrderedList' ],
			[ 'admin-links', t.link, 'createLink' ],
		].map( function ( tool ) {
			var button = iconButton( tool[ 0 ], tool[ 1 ], function () {
				if ( 'createLink' !== tool[ 2 ] ) {
					run( tool[ 2 ], tool[ 3 ] );
					return;
				}
				var url = askLink();
				if ( null !== url ) {
					run( url && 'https://' !== url ? 'createLink' : 'unlink', url );
				}
			} );
			// Keep the text selection when the toolbar is clicked.
			button.addEventListener( 'mousedown', function ( event ) {
				event.preventDefault();
			} );
			return button;
		} );
	}

	/** The address for a link, '' for none, null when the question was cancelled. */
	function askLink() {
		asking = true;
		var url = window.prompt( t.linkPrompt, 'https://' );
		window.setTimeout( function () {
			asking = false;
		}, 500 );
		return null === url ? null : url.trim();
	}

	function richField( node, label ) {
		var visual = el( 'div', { class: 'zb-rich', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true', 'aria-label': label, input: function () {
			setContent( node, cleanHtml( visual.innerHTML ) );
		} } );
		var source = el( 'textarea', { class: 'zb-source', rows: '10', spellcheck: 'false', 'aria-label': t.html, hidden: true, input: function () {
			setContent( node, source.value );
		} } );
		visual.innerHTML = cleanHtml( node.content );

		var tools = textTools( function ( command, value ) {
			visual.focus();
			document.execCommand( command, false, value );
		} );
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
		refs.publish.disabled = state.saving;
		refs.undo.disabled = ! state.past.length;
		refs.redo.disabled = ! state.future.length;
		var text = state.message || ( state.saving ? t.saving : dirty ? t.unsaved : t.saved );
		if ( refs.status.textContent !== text ) {
			refs.status.textContent = text;
		}
		refs.status.classList.toggle( 'is-error', !! state.message && state.isError );
	}

	/** Save draft and Publish until visitors can see it, then Update; and where it can be seen. */
	function drawSaveButtons() {
		var status = state.status;
		refs.save.textContent = status.published ? t.update : t.save;
		refs.save.classList.toggle( 'zb-btn--primary', ! status.canPublish );
		refs.publish.hidden = ! status.canPublish;
		refs.views.forEach( function ( link ) {
			link.setAttribute( 'href', status.viewUrl );
		} );
	}

	function setDevice( device ) {
		state.device = device;
		refs.device.className = 'zb-device zb-device--' + device.name;
		refs.devices.forEach( function ( button ) {
			button.setAttribute( 'aria-pressed', button.getAttribute( 'data-device' ) === device.name ? 'true' : 'false' );
		} );
		drawInspector();
		if ( 'styles' === state.view ) {
			drawStyles();
		}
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
		closePicker();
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

	/**
	 * A search box for a menu. What it finds comes from the server, by title.
	 *
	 * @param {string}   what  "documents", "samples" or "targets".
	 * @param {Function} draw  Gets the items found, or null once the box is empty again.
	 * @param {string}   slot  For "targets": the part of the site.
	 * @param {string}   label What the box says it looks for.
	 */
	function finder( what, draw, slot, label ) {
		var timer = 0;
		var request = null;
		var note = el( 'p', { class: 'zb-menu__none', role: 'status', hidden: true } );
		var input = el( 'input', { type: 'search', class: 'zb-search', placeholder: label || t.search, 'aria-label': label || t.search, maxlength: '100', autocomplete: 'off', input: function () {
			stop();
			var words = input.value.trim();
			if ( ! words ) {
				say( '' );
				draw( null );
				return;
			}
			say( t.searching );
			timer = window.setTimeout( function () {
				var mine = request = new AbortController();
				post( 'find', { what: what, search: words, slot: slot || '' }, mine.signal ).then( function ( result ) {
					if ( mine === request ) {
						say( result.items.length ? '' : t.nothingFound );
						draw( result.items );
					}
				} ).catch( function ( error ) {
					if ( 'AbortError' !== error.name && mine === request ) {
						say( t.searchError );
						draw( [] );
					}
				} );
			}, 250 );
		} } );
		function stop() {
			window.clearTimeout( timer );
			if ( request ) {
				request.abort();
				request = null;
			}
		}
		function say( words ) {
			note.textContent = words;
			note.hidden = ! words;
		}
		return {
			box: el( 'div', { class: 'zb-menu__search' }, [ icon( 'search' ), input ] ),
			note: note,
			input: input,
			reset: function () {
				stop();
				input.value = '';
				say( '' );
				draw( null );
			},
		};
	}

	/** The document menu: pages, posts, saved Blocks and template parts, each a list of its own, and a search over them all. */
	function buildDocuments( button ) {
		var home = el( 'div', { class: 'zb-menu__home' } );
		var list = el( 'div', { class: 'zb-menu__sub', hidden: true } );
		var found = el( 'div', { class: 'zb-menu__found', hidden: true } );
		var search = finder( 'documents', function ( groups ) {
			found.textContent = '';
			found.hidden = ! groups;
			home.hidden = !! groups;
			list.hidden = true;
			( groups || [] ).forEach( function ( part ) {
				found.appendChild( el( 'p', { class: 'zb-menu__heading', text: part.label } ) );
				part.items.forEach( function ( item ) {
					found.appendChild( documentItem( item ) );
				} );
			} );
		} );

		function documentItem( item ) {
			// A part of the site without a template, and the blog page, which the theme draws from one.
			if ( item.slot && ! item.url ) {
				return menuItem( null, item.title, { class: 'zb-menu__link is-empty', click: function () {
					openPart( item.slot );
				} }, [ item.part ? el( 'span', { class: 'zb-menu__note', text: item.part } ) : null, icon( 'chevron-right' ) ] );
			}
			var note = item.part || ( item.draft ? t.draft : '' );
			var link = menuItem( null, item.title, { href: item.url, class: 'zb-menu__link', 'aria-current': item.current ? 'page' : null }, [
				note ? el( 'span', { class: 'zb-menu__note', text: note } ) : null,
				item.current ? icon( 'check' ) : null,
			] );
			return item.slot && data.manage ? el( 'div', { class: 'zb-menu__row' }, [ link, iconButton( 'settings', fill( t.partOptions, [ item.title ] ), function () {
				openPart( item.slot );
			} ) ] ) : link;
		}

		function back() {
			list.hidden = true;
			home.hidden = false;
			var first = home.querySelector( 'button' );
			if ( first ) {
				first.focus();
			}
		}

		/** Show one list, or one part of the site, in place of the others. */
		function show( title, goBack, action, children ) {
			list.textContent = '';
			list.appendChild( el( 'div', { class: 'zb-menu__bar' }, [
				iconButton( 'arrow-left-alt2', t.back, goBack ),
				el( 'strong', { text: title } ),
				action,
			] ) );
			children.forEach( function ( child ) {
				if ( child ) {
					list.appendChild( child );
				}
			} );
			search.reset();
			home.hidden = true;
			list.hidden = false;
			var first = list.querySelector( '.zb-menu__item' );
			if ( first ) {
				first.focus();
			}
		}

		function open( part ) {
			show( part.label, back, part.new ? iconButton( 'plus', t[ 'new_' + part.new ], function () {
				closeMenus();
				askNew( part.new );
			} ) : null, [ el( 'div', { class: 'zb-menu__list' }, part.items.map( documentItem ) ) ] );
		}

		/** The lists of the menu by name. */
		function group( name ) {
			return data.documents.filter( function ( part ) {
				return name === part.name;
			} )[ 0 ];
		}

		/** Make a template, use a Block as one or stop using it; the menu follows. */
		function change( body, slot ) {
			return post( data.siteUrl + 'templates', Object.assign( { from: data.post, slot: slot }, body ) ).then( function ( result ) {
				if ( result.url ) {
					window.location.href = result.url;
					return;
				}
				group( 'parts' ).items = result.parts;
				openPart( slot );
			} ).catch( function ( error ) {
				closeMenus();
				showError( error.message || t.partError );
			} );
		}

		/** The template of a part, or of one category or item in it, with what can be done about it. */
		function templateRow( slot, target, item, label ) {
			if ( item ) {
				return el( 'div', { class: 'zb-menu__row' }, [
					documentItem( { title: label || item.title, url: item.url, current: item.current, draft: item.draft } ),
					iconButton( 'trash', fill( t.partStop, [ label || item.title ] ), function () {
						if ( item.draft || window.confirm( fill( t.partStopAsk, [ item.title ] ) ) ) {
							change( { do: 'stop', target: target }, slot );
						}
					} ),
				] );
			}
			return el( 'div', {}, [
				menuItem( 'plus', t.partMake, { class: 'zb-part-make', click: function () {
					change( { do: 'make', target: target }, slot );
				} } ),
				menuItem( 'components', t.partChoose, { class: 'zb-part-choose', click: function () {
					chooseBlock( slot );
				} }, [ icon( 'chevron-right' ) ] ),
			] );
		}

		/** Pick a Block the site has for a part. */
		function chooseBlock( slot ) {
			var part = partOf( slot );
			var blocks = ( group( 'blocks' ) || { items: [] } ).items;
			show( part.title, function () {
				openPart( slot );
			}, null, [
				el( 'p', { class: 'zb-menu__none', text: blocks.length ? t.partChoose : t.partNoBlocks } ),
				el( 'div', { class: 'zb-menu__list' }, blocks.map( function ( block ) {
					return menuItem( null, block.title, { click: function () {
						if ( block.draft || window.confirm( fill( t.partUseAsk, [ block.title, part.title ] ) ) ) {
							change( { do: 'use', block: block.id }, slot );
						}
					} }, [ block.draft ? el( 'span', { class: 'zb-menu__note', text: t.draft } ) : null ] );
				} ) ),
			] );
		}

		function partOf( slot ) {
			return group( 'parts' ).items.filter( function ( part ) {
				return slot === part.slot;
			} )[ 0 ];
		}

		/** One part of the site: its template, and the ones for a category or an item only. */
		function openPart( slot ) {
			var part = partOf( slot );
			var children = [
				el( 'p', { class: 'zb-menu__none', text: part.where } ),
				templateRow( slot, '', part.own ),
			];
			if ( part.targets ) {
				var results = el( 'div', { class: 'zb-menu__list' } );
				var taken = part.rules.map( function ( rule ) {
					return rule.target;
				} );
				var targets = finder( 'targets', function ( items ) {
					results.textContent = '';
					( items || [] ).forEach( function ( item ) {
						results.appendChild( menuItem( 'plus', item.title, { disabled: -1 !== taken.indexOf( item.target ), click: function () {
							change( { do: 'make', target: item.target }, slot );
						} }, [ el( 'span', { class: 'zb-menu__note', text: item.kind } ) ] ) );
					} );
				}, slot, t.partFind );
				children.push( el( 'p', { class: 'zb-menu__heading', text: t.partOnly } ) );
				part.rules.forEach( function ( rule ) {
					children.push( templateRow( slot, rule.target, rule, rule.for ) );
				} );
				children.push( targets.box, targets.note, results );
			}
			show( part.title, function () {
				open( group( 'parts' ) );
			}, null, children );
		}

		data.documents.forEach( function ( part ) {
			if ( part.heading ) {
				home.appendChild( el( 'p', { class: 'zb-menu__heading', text: part.heading } ) );
			}
			home.appendChild( menuItem( part.icon, part.label, { click: function () {
				open( part );
			} }, [ icon( 'chevron-right' ) ] ) );
		} );
		if ( takesStyles() ) {
			home.appendChild( el( 'p', { class: 'zb-menu__heading', text: t.siteStyles } ) );
			home.appendChild( menuItem( 'palette', t.siteStyles, { class: 'zb-styles-open', click: function () {
				closeMenus();
				openStyles();
			} } ) );
		}
		var panel = menu( 'zb-docs', button, [ search.box, search.note, home, list, found ] );
		panel.classList.add( 'zb-menu--docs' );
		panel.addEventListener( 'toggle', function ( event ) {
			if ( 'closed' === event.newState ) {
				search.reset();
			}
		} );
		return panel;
	}

	/** Ask for the title of a new page, post or Block, then open it as a draft. */
	function askNew( type ) {
		var note = el( 'p', { class: 'zb-dialog__note', role: 'alert' } );
		var input = el( 'input', { type: 'text', id: 'zb-new-title', maxlength: '200', required: true, autocomplete: 'off' } );
		var make = el( 'button', { type: 'submit', class: 'zb-btn zb-btn--primary', text: t.newMake } );
		openDialog( t[ 'new_' + type ], [ el( 'label', { for: 'zb-new-title', text: t.newTitle } ), input, note ], make, function () {
			make.disabled = true;
			note.textContent = '';
			post( data.siteUrl + 'new', { type: type, title: input.value, from: data.post } ).then( function ( result ) {
				window.location.href = result.url;
			} ).catch( function ( error ) {
				make.disabled = false;
				note.textContent = error.message || t.newError;
			} );
		} );
	}

	/** A small window with a question: its fields, Cancel and the button that answers it. */
	function openDialog( title, fields, answer, onAnswer ) {
		var dialog = el( 'dialog', { class: 'zb-dialog', 'aria-labelledby': 'zb-dialog-title', close: function () {
			dialog.remove();
		} }, [
			el( 'form', { submit: function ( event ) {
				event.preventDefault();
				onAnswer();
			} }, [ el( 'h2', { id: 'zb-dialog-title', text: title } ) ].concat( fields, [
				el( 'div', { class: 'zb-dialog__actions' }, [
					el( 'button', { type: 'button', class: 'zb-btn', text: t.cancel, click: function () {
						dialog.close();
					} } ),
					answer,
				] ),
			] ) ),
		] );
		refs.app.appendChild( dialog );
		dialog.showModal();
		return dialog;
	}

	/* ---------- site styles ---------- */

	/**
	 * The site styles: as saved and as changed in the panel, each with its values, palette,
	 * css and defaults; what the server made of the changed ones; and where the panel is.
	 */
	var styles = { saved: null, draft: null, made: null, dark: false, screen: '', tag: '' };

	function copy( value ) {
		return JSON.parse( JSON.stringify( value ) );
	}

	/** Whether this person may change the site styles. */
	function takesStyles() {
		return !! ( data.styles && data.styles.fields );
	}

	/** Start from the styles as the server has them. */
	function takeSaved() {
		var css = {};
		data.styles.css.forEach( function ( part ) {
			css[ part.key ] = part.value;
		} );
		styles.saved = copy( { values: data.styles.values, palette: data.styles.palette, css: css, defaults: data.styles.defaults } );
		styles.draft = copy( styles.saved );
		data.colors = data.styles.colors;
		data.gradients = styles.saved.palette.gradients;
	}

	/** What differs from the saved styles, as the server takes it, or null when nothing does. */
	function changedStyles() {
		var changed = {};
		if ( ! takesStyles() ) {
			return null;
		}
		[ 'values', 'css' ].forEach( function ( part ) {
			var was = styles.saved[ part ];
			var now = styles.draft[ part ];
			Object.keys( Object.assign( {}, was, now ) ).forEach( function ( key ) {
				if ( was[ key ] !== now[ key ] ) {
					changed[ part ] = changed[ part ] || {};
					changed[ part ][ key ] = now[ key ] || '';
				}
			} );
		} );
		[ 'palette', 'defaults' ].forEach( function ( part ) {
			if ( JSON.stringify( styles.saved[ part ] ) !== JSON.stringify( styles.draft[ part ] ) ) {
				changed[ part ] = styles.draft[ part ];
			}
		} );
		return Object.keys( changed ).length ? changed : null;
	}

	/** How the site chooses between light and dark, as changed. */
	function siteScheme() {
		return styles.draft.values.zola_color_scheme || 'light';
	}

	/** Whether the page is being looked at dark. */
	function lookingDark() {
		return 'dark' === siteScheme() || ( styles.dark && 'light' !== siteScheme() );
	}

	/** Put the styles as changed into the page: the server's CSS, the site's own as it is typed, and light or dark. */
	function writeStyles() {
		var doc = previewDocument();
		if ( ! takesStyles() || ! doc || ! doc.body ) {
			return;
		}
		function write( id, css ) {
			var tag = doc.getElementById( id );
			if ( tag && tag.textContent !== css ) {
				tag.textContent = css;
			}
		}
		if ( styles.made ) {
			Object.keys( styles.made.css ).forEach( function ( id ) {
				write( id, styles.made.css[ id ] );
			} );
			doc.body.classList.toggle( 'zola-boxed', styles.made.boxed );
		}
		if ( data.styles.css.length ) {
			write( 'zola-custom-css', data.styles.css.map( function ( part ) {
				var css = styles.draft.css[ part.key ];
				return css && part.media ? '@media ' + part.media + '{' + css + '}' : css;
			} ).join( '' ) );
		}
		if ( lookingDark() ) {
			doc.documentElement.setAttribute( 'data-zola-scheme', 'dark' );
		} else {
			doc.documentElement.removeAttribute( 'data-zola-scheme' );
		}
	}

	var stylesTimer = null;
	var stylesRequest = null;
	// CSS variables set on the page itself until the server's CSS has them.
	var liveVars = [];

	/** After a change: ask the server for the CSS and the colors it makes, and show them. */
	function stylesChanged() {
		markStyles();
		writeStyles();
		window.clearTimeout( stylesTimer );
		stylesTimer = window.setTimeout( function () {
			if ( stylesRequest ) {
				stylesRequest.abort();
			}
			var request = new AbortController();
			stylesRequest = request;
			post( data.stylesUrl, { styles: changedStyles() || {} }, request.signal ).then( function ( made ) {
				if ( request === stylesRequest ) {
					showMade( made );
				}
			} ).catch( function ( error ) {
				if ( 'AbortError' !== error.name && request === stylesRequest ) {
					showError( error.message );
				}
			} );
		}, 90 );
	}

	/** Show what the server made of the styles. */
	function showMade( made ) {
		var doc = previewDocument();
		styles.made = made;
		writeStyles();
		liveVars.splice( 0 ).forEach( function ( name ) {
			if ( doc && doc.documentElement ) {
				doc.documentElement.style.removeProperty( name );
			}
		} );
		refs.stylesView.querySelectorAll( '.zb-color, .zb-letters' ).forEach( function ( button ) {
			button.repaint();
		} );
	}

	/** Set one of the style fields; without a value it is back at its default. */
	function putStyle( field, value ) {
		var doc = previewDocument();
		if ( undefined === value ) {
			delete styles.draft.values[ field.key ];
		} else {
			styles.draft.values[ field.key ] = value;
		}
		// Seen before the server answers, when it is one plain value in a variable of the page.
		if ( doc && doc.documentElement && value && ! lookingDark() && /^(#[\da-f]+|[\d.]+)$/i.test( value ) ) {
			( field.live || [] ).forEach( function ( name ) {
				doc.documentElement.style.setProperty( name, value + ( field.unit || '' ) );
				liveVars.push( name );
			} );
		}
		stylesChanged();
		var asked = data.styles.fields.some( function ( other ) {
			return field.key in other.needs;
		} );
		if ( asked || 'image' === field.type ) {
			drawStyles();
		}
	}

	function openStyles( screen, tag ) {
		finishInline();
		setInserter( false );
		if ( state.panelHidden ) {
			setPanel( true );
		}
		state.view = 'styles';
		styles.screen = screen || '';
		styles.tag = tag || '';
		drawStyles();
		drawView();
		refs.stylesView.querySelector( '.zb-back' ).focus();
	}

	/** Back from the site styles to the layers list. What was changed waits there; the page is light again. */
	function closeStyles() {
		state.view = '';
		state.browse = true;
		styles.dark = false;
		writeStyles();
		drawView();
	}

	/** Go to a screen of the panel, to one element, or back to the list of screens. */
	function goStyles( screen, tag ) {
		styles.screen = screen;
		styles.tag = tag || '';
		drawStyles();
		refs.stylesView.scrollTop = 0;
		refs.stylesView.querySelector( '.zb-back' ).focus();
	}

	/** A way further into the panel. */
	function stylesRow( picture, label, open, mark ) {
		return el( 'button', { type: 'button', class: 'zb-row', click: open }, [ picture, el( 'span', { class: 'zb-row__label', text: label } ), mark ? el( 'span', { class: 'zb-row__mark', text: mark } ) : null, icon( 'chevron-right' ) ] );
	}

	function stylesHeading( text ) {
		return el( 'h3', { class: 'zb-styles__heading', text: text } );
	}

	function drawStyles() {
		var box = refs.stylesView;
		// Drawn again after a change, the field that was changed keeps the focus.
		var at = document.activeElement && box.contains( document.activeElement ) ? document.activeElement.closest( '[data-field]' ) : null;
		var screen = data.styles.screens.filter( function ( one ) {
			return one.name === styles.screen;
		} )[ 0 ];
		var tag = screen && defs[ styles.tag ];
		closePicker();
		box.textContent = '';
		box.appendChild( el( 'button', { type: 'button', class: 'zb-back', click: function () {
			if ( screen ) {
				goStyles( tag ? 'elements' : '' );
			} else {
				closeStyles();
			}
		} }, [ icon( 'arrow-left' ), el( 'span', { text: tag ? screen.label : screen ? t.siteStyles : t.layers } ) ] ) );
		box.appendChild( el( 'div', { class: 'zb-inspector__head' }, [ tag ? elementIcon( tag ) : icon( screen ? screen.icon : 'palette' ), el( 'strong', { text: tag ? tag.title : screen ? screen.label : t.siteStyles } ) ] ) );
		if ( ! screen ) {
			box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: t.stylesHint } ) );
			box.appendChild( el( 'div', { class: 'zb-rows' }, data.styles.screens.map( function ( one ) {
				return stylesRow( icon( one.icon ), one.label, function () {
					goStyles( one.name );
				} );
			} ) ) );
		} else if ( tag ) {
			drawDefaults( box, tag );
		} else if ( 'elements' === screen.name ) {
			drawElements( box );
		} else if ( 'css' === screen.name ) {
			drawCss( box );
		} else {
			drawStyleFields( box, screen.name );
			if ( 'colors' === screen.name ) {
				drawColors( box );
			}
		}

		refs.stylesSave = el( 'button', { type: 'button', class: 'zb-btn zb-btn--primary', text: t.stylesSave, click: saveStyles } );
		refs.stylesReset = el( 'button', { type: 'button', class: 'zb-btn', text: t.stylesReset, title: t.stylesResetHint, click: function () {
			styles.draft = copy( styles.saved );
			stylesChanged();
			queuePreview();
			drawStyles();
		} } );
		box.appendChild( el( 'div', { class: 'zb-styles__actions' }, [ refs.stylesSave, refs.stylesReset ] ) );
		if ( ! screen ) {
			box.appendChild( el( 'a', { class: 'zb-styles__more', href: data.styles.customizer, target: '_blank', rel: 'noopener', text: t.stylesMore } ) );
		}
		markStyles();
		at = at && box.querySelector( '[data-field="' + at.getAttribute( 'data-field' ) + '"] :is(input, select, button)' );
		if ( at ) {
			at.focus();
		}
	}

	function markStyles() {
		var changed = !! changedStyles();
		refs.stylesToggle.classList.toggle( 'has-changes', changed );
		if ( refs.stylesSave ) {
			refs.stylesSave.disabled = refs.stylesReset.disabled = ! changed;
		}
	}

	/** The settings of one screen, those that apply to the site as it is set. */
	function drawStyleFields( box, name ) {
		var node = { id: 'site', atts: styles.draft.values, defaults: {}, put: putStyle };
		data.styles.fields.forEach( function ( field ) {
			var fits = Object.keys( field.needs ).every( function ( key ) {
				return styles.draft.values[ key ] === field.needs[ key ];
			} );
			// The colors of the palette have a list of their own.
			if ( name !== field.screen || field.color || ! fits ) {
				return;
			}
			if ( field.heading ) {
				box.appendChild( stylesHeading( field.heading ) );
			}
			box.appendChild( deviceControl( node, field ) );
			if ( field.help ) {
				box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: field.help } ) );
			}
		} );
		if ( 'text' === name && data.styles.fonts ) {
			box.appendChild( el( 'a', { class: 'zb-styles__more', href: data.styles.fonts, target: '_blank', rel: 'noopener', text: t.fontsInstall } ) );
			box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: t.fontsHint } ) );
		}
	}

	/** A color of the site as the server worked it out: its dark value and the letters on it. */
	function workedOut( name ) {
		return ( styles.made ? styles.made.colors : data.colors ).filter( function ( one ) {
			return one.name === name;
		} )[ 0 ] || {};
	}

	/** One color of the palette: the color itself, or its dark value while the page is dark, and the letters on it. */
	function paletteRow( name, label, light, putLight, dark, putDark ) {
		var palette = styles.draft.palette;
		var isDark = lookingDark();
		return el( 'div', { class: 'zb-palette__row' }, [
			colorControl( isDark ? {
				label: label + ', ' + t.darkPage,
				value: dark,
				empty: t.automatic,
				auto: function () {
					return workedOut( name ).dark || '';
				},
				put: putDark,
			} : { label: label, value: light, put: putLight } ),
			colorControl( {
				label: fill( t.lettersOn, [ label ] ),
				sample: t.lettersSample,
				value: palette.on[ name ] || '',
				empty: t.automatic,
				auto: function () {
					return workedOut( name )[ isDark ? 'dark_on' : 'on' ] || '';
				},
				ground: function () {
					return workedOut( name )[ isDark ? 'dark' : 'value' ] || '';
				},
				put: function ( next ) {
					setOrDrop( palette.on, name, next );
					stylesChanged();
				},
			} ),
		] );
	}

	function setOrDrop( list, key, value ) {
		if ( value ) {
			list[ key ] = value;
		} else {
			delete list[ key ];
		}
	}

	/** The theme's colors, then the owner's own colors and gradients. */
	function drawColors( box ) {
		var palette = styles.draft.palette;
		if ( -1 !== [ 'auto', 'switch' ].indexOf( siteScheme() ) ) {
			box.appendChild( group( t.lookAt, [ el( 'div', { class: 'zb-choices' }, [ false, true ].map( function ( dark ) {
				return el( 'button', { type: 'button', class: 'zb-choice', 'aria-pressed': String( dark === styles.dark ), click: function () {
					styles.dark = dark;
					writeStyles();
					drawStyles();
					refs.stylesView.querySelector( '.zb-choice[aria-pressed="true"]' ).focus();
				} }, [ icon( dark ? 'moon' : 'sun' ), el( 'span', { text: dark ? t.darkPage : t.lightPage } ) ] );
			} ) ) ] ) );
		}
		box.appendChild( stylesHeading( t.themeColors ) );
		box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: t.lettersHint } ) );
		data.styles.fields.forEach( function ( field ) {
			if ( ! field.color ) {
				return;
			}
			var row = group( field.label, [ paletteRow( field.color, field.label, styles.draft.values[ field.key ] || field.default, function ( next ) {
				putStyle( field, next === field.default ? undefined : next );
			}, palette.dark[ field.color ] || '', function ( next ) {
				setOrDrop( palette.dark, field.color, next );
				stylesChanged();
			} ) ] );
			row.setAttribute( 'data-field', field.key );
			box.appendChild( row );
		} );

		box.appendChild( stylesHeading( t.ownColors ) );
		palette.custom.forEach( function ( color ) {
			box.appendChild( ownItem( palette.custom, color, paletteRow( color.slug, color.label, color.value, function ( next ) {
				color.value = next;
				stylesChanged();
			}, color.dark, function ( next ) {
				color.dark = next;
				stylesChanged();
			} ) ) );
		} );
		box.appendChild( addOwn( palette.custom, t.colorAdd, function ( slug, number ) {
			return { slug: 'custom-' + slug, label: fill( t.colorNew, [ number ] ), value: '#3858e9', dark: '' };
		} ) );

		box.appendChild( stylesHeading( t.siteGradients ) );
		palette.gradients.forEach( function ( gradient ) {
			box.appendChild( ownItem( palette.gradients, gradient, colorControl( {
				label: gradient.label,
				value: gradient.value,
				theme: true,
				opacity: true,
				gradient: 'only',
				put: function ( next ) {
					gradient.value = next;
					stylesChanged();
				},
			} ) ) );
		} );
		box.appendChild( addOwn( palette.gradients, t.gradientNewAdd, function ( slug, number ) {
			return { slug: slug, label: fill( t.gradientNew, [ number ] ), value: 'linear-gradient(135deg, global:accent 0%, global:secondary 100%)' };
		} ) );
		box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: t.ownHint } ) );
	}

	/** A color or gradient of the owner's: its name, itself and a way to take it out. */
	function ownItem( list, item, control ) {
		var name = el( 'input', { type: 'text', maxlength: 60, 'aria-label': t.colorName, input: function () {
			if ( name.value.trim() ) {
				item.label = name.value.trim();
				stylesChanged();
			}
		}, blur: function () {
			// It cannot go without a name.
			name.value = item.label;
		} } );
		name.value = item.label;
		return el( 'div', { class: 'zb-field zb-own', 'data-slug': item.slug }, [
			el( 'div', { class: 'zb-inline' }, [ name, iconButton( 'trash', fill( t.colorRemove, [ item.label ] ), function () {
				list.splice( list.indexOf( item ), 1 );
				delete styles.draft.palette.on[ item.slug ];
				stylesChanged();
				drawStyles();
				refs.stylesView.querySelector( '.zb-back' ).focus();
			} ) ] ),
			control,
		] );
	}

	/** The button that adds a color or gradient of the owner's, at most the 24 the server keeps. */
	function addOwn( list, label, make ) {
		return el( 'button', { type: 'button', class: 'zb-btn zb-own__add', disabled: list.length > 23, click: function () {
			// Letters only: WordPress writes a number in a color's name with dashes around it.
			var slug = Array.from( { length: 8 }, function () {
				return String.fromCharCode( 97 + Math.floor( Math.random() * 26 ) );
			} ).join( '' );
			var item = make( slug, list.length + 1 );
			list.push( item );
			stylesChanged();
			drawStyles();
			var name = refs.stylesView.querySelector( '[data-slug="' + item.slug + '"] input' );
			name.focus();
			name.select();
		} }, [ icon( 'plus' ), el( 'span', { text: label } ) ] );
	}

	/** The site's own CSS, for every screen and for smaller ones, shown on the page as it is typed. */
	function drawCss( box ) {
		box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: t.cssHint } ) );
		data.styles.css.forEach( function ( part, index ) {
			var wrong = el( 'span', { class: 'zb-field__error', role: 'status', hidden: true } );
			var input = el( 'textarea', { class: 'zb-code', rows: index ? 8 : 16, spellcheck: 'false', autocapitalize: 'off', input: function () {
				styles.draft.css[ part.key ] = input.value;
				check();
				writeStyles();
				markStyles();
			} } );
			function check() {
				wrong.textContent = cssMistake( input.value );
				wrong.hidden = ! wrong.textContent;
				input.setAttribute( 'aria-invalid', String( ! wrong.hidden ) );
			}
			input.value = styles.draft.css[ part.key ];
			check();
			var field = labelled( part.label, input, wrong );
			field.setAttribute( 'data-field', part.key );
			box.appendChild( field );
		} );
	}

	/** What would make the CSS after it stop working: a bracket, a quote or a comment that is left open, or a bracket too many. */
	function cssMistake( css ) {
		var open = [];
		var line = 1;
		var at = 0;
		while ( at < css.length ) {
			var mark = css[ at ];
			var from = line;
			if ( '\n' === mark ) {
				line++;
			} else if ( '\\' === mark ) {
				at++;
			} else if ( '/*' === css.substr( at, 2 ) || '"' === mark || "'" === mark ) {
				var comment = '/' === mark;
				var end = at + ( comment ? 2 : 1 );
				while ( end < css.length && ( comment ? '*/' !== css.substr( end, 2 ) : mark !== css[ end ] && '\n' !== css[ end ] ) ) {
					line += '\n' === css[ end ] ? 1 : 0;
					end += ! comment && '\\' === css[ end ] ? 2 : 1;
				}
				if ( end >= css.length || ( ! comment && '\n' === css[ end ] ) ) {
					return fill( t.cssOpen, [ comment ? '/*' : mark, from ] );
				}
				at = end + ( comment ? 1 : 0 );
			} else if ( '{' === mark ) {
				open.push( line );
			} else if ( '}' === mark && undefined === open.pop() ) {
				return fill( t.cssExtra, [ '}', line ] );
			}
			at++;
		}
		return open.length ? fill( t.cssOpen, [ '{', open.pop() ] ) : '';
	}

	/** Whether the site can set the value an option starts from, as zola_builder_takes_default() says. */
	function takesDefault( field ) {
		return -1 !== [ 'color', 'length', 'sides', 'select', 'number', 'toggle', 'icon' ].indexOf( field.type ) && -1 === [ 'conditions', 'place' ].indexOf( field.group ) && 0 !== field.key.indexOf( 'hide_' );
	}

	/** Every element, to choose one and set what it starts from. */
	function drawElements( box ) {
		box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: t.defaultsHint } ) );
		var search = el( 'input', { type: 'search', class: 'zb-search', placeholder: t.search, 'aria-label': t.search, input: function () {
			var words = search.value.trim().toLowerCase();
			lists.forEach( function ( list ) {
				var shown = 0;
				list.querySelectorAll( '.zb-row' ).forEach( function ( row ) {
					row.hidden = -1 === row.textContent.toLowerCase().indexOf( words );
					shown += row.hidden ? 0 : 1;
				} );
				list.hidden = ! shown;
			} );
		} } );
		box.appendChild( search );
		var lists = data.groups.map( function ( part ) {
			var rows = data.elements.filter( function ( def ) {
				return def.listed && def.group === part.name && def.options.some( takesDefault );
			} ).map( function ( def ) {
				var set = Object.keys( styles.draft.defaults[ def.tag ] || {} ).length;
				return stylesRow( elementIcon( def ), def.title, function () {
					goStyles( 'elements', def.tag );
				}, set ? String( set ) : '' );
			} );
			return rows.length ? el( 'div', { class: 'zb-rows' }, [ stylesHeading( part.label ) ].concat( rows ) ) : null;
		} ).filter( Boolean );
		lists.forEach( function ( list ) {
			box.appendChild( list );
		} );
	}

	/** What one element starts from, in the fields of its own options. */
	function drawDefaults( box, def ) {
		var all = styles.draft.defaults;
		var originals = {};
		var fields = def.options.filter( takesDefault ).map( function ( field ) {
			originals[ field.key ] = String( ( undefined === field.original ? field.default : field.original ) || '' );
			return Object.assign( {}, field, { default: originals[ field.key ] } );
		} );
		function changed() {
			stylesChanged();
			queuePreview();
		}
		box.appendChild( el( 'p', { class: 'zb-muted zb-small zb-help', text: fill( t.defaultsNote, [ def.title ] ) } ) );
		drawOptions( box, { id: 'site', tag: def.tag, atts: all[ def.tag ] || {}, defaults: originals, put: function ( field, value ) {
			all[ def.tag ] = all[ def.tag ] || {};
			this.atts = all[ def.tag ];
			if ( undefined === value ) {
				delete all[ def.tag ][ field.key ];
			} else {
				all[ def.tag ][ field.key ] = value;
			}
			if ( ! Object.keys( all[ def.tag ] ).length ) {
				delete all[ def.tag ];
			}
			changed();
		} }, fields );
		box.appendChild( el( 'button', { type: 'button', class: 'zb-btn', disabled: ! all[ def.tag ], text: t.defaultsClear, click: function () {
			delete all[ def.tag ];
			changed();
			drawStyles();
			refs.stylesView.querySelector( '.zb-back' ).focus();
		} } ) );
	}

	function saveStyles() {
		window.clearTimeout( stylesTimer );
		refs.stylesView.inert = true;
		post( data.stylesUrl, { styles: changedStyles() || {}, save: true } ).then( function ( made ) {
			refs.stylesView.inert = false;
			data.styles = made.styles;
			takeSaved();
			// The options of the elements start from the values just saved.
			data.elements.forEach( function ( def ) {
				var set = styles.saved.defaults[ def.tag ] || {};
				def.options.forEach( function ( field ) {
					var own = undefined === field.original ? field.default : field.original;
					field.default = field.key in set ? set[ field.key ] : own;
					field.original = own;
				} );
			} );
			state.message = t.stylesSaved;
			state.isError = false;
			drawStatus();
			drawStyles();
			showMade( made );
			queuePreview();
		} ).catch( function ( error ) {
			refs.stylesView.inert = false;
			showError( 'zola_style_invalid' === error.code ? error.message : t.stylesError );
		} );
	}

	/** Use this page as the homepage, or say that it is. Only for someone who may change the site's settings. */
	function frontItem() {
		if ( ! data.front ) {
			return null;
		}
		var item = menuItem( 'home', '', { class: 'zb-front', click: function () {
			closeMenus();
			if ( ! state.status.published ) {
				showError( t.frontPublish );
			} else if ( ! data.front.now || window.confirm( fill( t.frontAsk, [ data.front.now ] ) ) ) {
				post( 'front', {} ).then( function ( result ) {
					data.front = result.front;
					state.message = t.frontDone;
					state.isError = false;
					draw();
					drawStatus();
				} ).catch( function ( error ) {
					showError( error.message );
				} );
			}
		} } );
		function draw() {
			item.querySelector( '.zb-menu__label' ).textContent = data.front.is ? t.frontIs : t.frontSet;
			item.disabled = data.front.is;
		}
		draw();
		return item;
	}

	/** A link to where visitors see the page, or its preview while it is not published. */
	function viewLink( link ) {
		refs.views.push( link );
		return link;
	}

	/** Page settings: the page template, the homepage, reloading the preview, the live page and the way back. */
	/** How this screen looks for the person using it, kept with their account. The page being edited keeps its own colors. */
	function schemeField() {
		var html = document.documentElement;
		var buttons = [ [ 'light', 'sun' ], [ 'dark', 'moon' ], [ 'auto', 'device-desktop' ] ].map( function ( scheme ) {
			return el( 'button', { type: 'button', class: 'zb-choice', 'data-scheme': scheme[ 0 ], 'aria-pressed': String( scheme[ 0 ] === html.dataset.zbScheme ), click: function () {
				html.dataset.zbScheme = scheme[ 0 ];
				buttons.forEach( function ( button ) {
					button.setAttribute( 'aria-pressed', String( button.dataset.scheme === scheme[ 0 ] ) );
				} );
				post( 'scheme', { scheme: scheme[ 0 ] } ).catch( function ( error ) {
					showError( error.message );
				} );
			} }, [ icon( scheme[ 1 ] ), el( 'span', { text: t[ 'scheme_' + scheme[ 0 ] ] } ) ] );
		} );
		return el( 'div', { class: 'zb-menu__field' }, [
			el( 'span', { class: 'zb-menu__heading', text: t.scheme } ),
			el( 'div', { class: 'zb-choices', role: 'group', 'aria-label': t.scheme }, buttons ),
		] );
	}

	function buildSettings( button ) {
		var select = templateSelect();
		return menu( 'zb-settings', button, [
			select ? el( 'div', { class: 'zb-menu__field' }, [ el( 'span', { class: 'zb-menu__heading', text: t.pageTemplate } ), select ] ) : null,
		].concat( headerFields(), [
			schemeField(),
			frontItem(),
			menuItem( 'update', t.reload, { click: function () {
				finishInline();
				refs.iframe.contentWindow.location.reload();
			} } ),
			state.status.viewUrl ? viewLink( menuItem( 'external-link', t.view, { href: state.status.viewUrl, target: '_blank', rel: 'noopener' } ) ) : null,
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

	var LOGO = '<svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true" focusable="false"><rect width="32" height="32" rx="9" fill="currentColor"/><path d="M10.5 10.5h11l-11 11h11" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	function buildTopbar() {
		refs.status = el( 'span', { class: 'zb-status', role: 'status' } );
		refs.undo = iconButton( 'undo', t.undo, undo );
		refs.redo = iconButton( 'redo', t.redo, redo );
		refs.views = [];
		refs.save = el( 'button', { type: 'button', class: 'zb-btn zb-save', click: function () {
			save();
		} } );
		refs.publish = el( 'button', { type: 'button', class: 'zb-btn zb-btn--primary zb-publish', text: t.publish, click: function () {
			save( false, true );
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

		var designs = el( 'button', { type: 'button', class: 'zb-icon-btn zb-designs', 'aria-label': t.designs, title: t.designs, click: openLibrary }, [ icon( 'layout-board' ) ] );

		var logo = el( 'a', { class: 'zb-logo', href: data.editUrl, title: t.exit, 'aria-label': t.exit } );
		logo.innerHTML = LOGO;
		var hasDocuments = data.documents && data.documents.length;
		var docButton = el( 'button', { type: 'button', class: 'zb-doc', title: t.documents, disabled: ! hasDocuments }, [
			icon( kindIcon() ),
			el( 'span', { class: 'zb-doc__title', text: data.title } ),
			hasDocuments ? icon( 'chevron-down' ) : null,
		] );
		var settings = el( 'button', { type: 'button', class: 'zb-icon-btn zb-settings-toggle', 'aria-label': t.settings, title: t.settings }, [ icon( 'settings' ) ] );
		refs.stylesToggle = takesStyles() ? el( 'button', { type: 'button', class: 'zb-icon-btn zb-styles-toggle', 'aria-label': t.siteStyles, title: t.siteStyles, 'aria-pressed': 'false', click: function () {
			if ( 'styles' === state.view && ! state.inserter && ! state.panelHidden ) {
				closeStyles();
			} else {
				openStyles( styles.screen, styles.tag );
			}
		} }, [ icon( 'palette' ) ] ) : null;

		var bar = el( 'header', { class: 'zb-topbar' }, [
			el( 'div', { class: 'zb-topbar__start' }, [
				logo,
				docButton,
				refs.stylesToggle,
				settings,
				hasDocuments ? buildDocuments( docButton ) : null,
				buildSettings( settings ),
			] ),
			el( 'div', { class: 'zb-topbar__main' }, [
				el( 'div', { class: 'zb-topbar__group' }, [ refs.panelToggle, refs.addToggle, designs ] ),
				el( 'div', { class: 'zb-devices', role: 'group', 'aria-label': t.screenSize }, refs.devices ),
				el( 'div', { class: 'zb-topbar__group zb-topbar__end' }, [
					refs.status,
					refs.undo,
					refs.redo,
					refs.save,
					refs.publish,
					state.status.viewUrl ? viewLink( el( 'a', { class: 'zb-icon-btn zb-preview-link', href: state.status.viewUrl, target: '_blank', rel: 'noopener', 'aria-label': t.preview, title: t.preview }, [ icon( 'player-play' ) ] ) ) : null,
				] ),
			] ),
		] );
		drawSaveButtons();
		return bar;
	}

	function setPanel( show ) {
		if ( ! show && state.inserter ) {
			setInserter( false );
		}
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
		var name = el( 'span', { class: 'zb-sample__name' } );
		var button = el( 'button', { type: 'button', class: 'zb-sample', title: t.previewPick }, [ icon( 'eye' ), name, icon( 'chevron-down' ) ] );
		var list = el( 'div', { class: 'zb-menu__list' } );
		var search = finder( 'samples', function ( items ) {
			draw( items || samples );
		} );

		function show( item ) {
			name.textContent = fill( t.previewWith, [ item.title || '#' + item.id ] );
		}
		function draw( items ) {
			list.textContent = '';
			items.forEach( function ( item ) {
				var current = item.id === state.sample;
				list.appendChild( menuItem( null, item.title || '#' + item.id, { 'aria-current': current ? 'true' : null, click: function () {
					state.sample = item.id;
					show( item );
					closeMenus();
					button.focus();
					renderPreview();
				} }, [ current ? icon( 'check' ) : null ] ) );
			} );
		}
		show( samples.filter( function ( item ) {
			return item.id === state.sample;
		} )[ 0 ] || samples[ 0 ] );
		draw( samples );
		var panel = menu( 'zb-samples', button, [ search.box, search.note, list ] );
		panel.addEventListener( 'toggle', function ( event ) {
			if ( 'closed' === event.newState ) {
				search.reset();
			}
		} );
		return el( 'div', {}, [ button, panel ] );
	}

	/** The side panel: the layers list, the options of the selected element, the site styles or the Add panel. */
	function buildSidebar() {
		refs.layers = el( 'div', { class: 'zb-layers', mousemove: trackLayer, mouseleave: dropLayerPlace, contextmenu: function ( event ) {
			var line = event.target.closest( '.zb-layer__line' );
			// The box for a new name keeps the browser's own menu, with its spelling and paste.
			if ( line && ! event.target.closest( 'input' ) ) {
				event.preventDefault();
				openLayerMenu( line.querySelector( '.zb-layer__row' ).getAttribute( 'data-node' ), event.clientX, event.clientY );
			}
		} } );
		refs.layerInsert = el( 'div', { class: 'zb-layer__insert' }, [
			// Found with the pointer only: from the keyboard, "Add to …" and the Add button do the same.
			el( 'button', { type: 'button', class: 'zb-layer__insert-btn', tabindex: '-1', title: t.addHere, 'aria-label': t.addHere, click: function () {
				var goal = layerGoal;
				hover( null );
				dropLayerPlace();
				if ( goal && find( goal.ref ) ) {
					addAt( goal );
				}
			} }, [ icon( 'plus' ) ] ),
		] );
		refs.inspector = el( 'div', { class: 'zb-inspector__body' } );
		refs.optionsView = el( 'div', { class: 'zb-inspector', hidden: true }, [ refs.inspector ] );
		refs.layersView = el( 'div', { class: 'zb-layers-view' }, [
			sampleChooser(),
			el( 'h2', { class: 'screen-reader-text', text: t.layers } ),
			refs.layers,
		] );
		refs.stylesView = el( 'div', { class: 'zb-inspector zb-styles', hidden: true } );
		return el( 'aside', { class: 'zb-sidebar', id: 'zb-sidebar', 'aria-label': t.layers }, [ refs.layersView, refs.optionsView, refs.stylesView, buildInserter() ] );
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

	/** The element copied here or on another page, or null. */
	function copied() {
		var stored = null;
		try {
			stored = JSON.parse( window.localStorage.getItem( CLIPBOARD ) || 'null' );
		} catch ( error ) {}
		return stored && 'object' === typeof stored && defs[ stored.tag ] && Array.isArray( stored.children ) ? stored : null;
	}

	/** Paste what was copied beside the selection. False when there is nothing to paste. */
	function pasteNode() {
		var stored = copied();
		if ( ! stored ) {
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
		// A menu, the color picker or a dialog has its own use for Escape, the arrows and Delete.
		var inMenu = ! modifier && !! document.querySelector( '.zb-menu:popover-open, .zb-picker:popover-open, .zb-dialog[open]' );

		if ( modifier && 's' === key ) {
			event.preventDefault();
			save();
		} else if ( inline ) {
			if ( 'Escape' === event.key || ( inline.plain && 'Enter' === event.key ) ) {
				event.preventDefault();
				finishInline();
			}
		} else if ( typing || inMenu ) {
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
		} else if ( 'Escape' === event.key && state.inserter ) {
			setInserter( false );
			refs.addToggle.focus();
		} else if ( 'Escape' === event.key && state.selected ) {
			select( null );
		}
	}

	function mount() {
		if ( takesStyles() ) {
			takeSaved();
		}
		state.tree = data.tree.map( makeNode );
		state.savedTree = signature( state.tree );

		// With src set from the start, the frame does not fire a load event for a blank page first.
		refs.iframe = el( 'iframe', { class: 'zb-preview', title: data.title, src: data.previewUrl, load: bindPreview } );
		refs.device = el( 'div', { class: 'zb-device zb-device--desktop' }, [ refs.iframe ] );
		refs.headings = el( 'p', { class: 'zb-headings', role: 'status' } );
		refs.headings.hidden = true;
		refs.canvas = el( 'main', { class: 'zb-canvas' }, [ refs.device, refs.headings ] );

		refs.app = el( 'div', { class: 'zb-app' }, [
			buildTopbar(),
			el( 'div', { class: 'zb-body' }, [
				buildSidebar(),
				refs.canvas,
			] ),
		] );
		refs.dragLabel = el( 'div', { class: 'zb-drag-label', 'aria-hidden': 'true', hidden: true } );
		refs.app.appendChild( refs.dragLabel );
		refs.app.appendChild( buildLayerMenu() );
		document.body.appendChild( refs.app );

		document.addEventListener( 'dragover', function ( event ) {
			if ( ! drag ) {
				return;
			}
			// The rows of the layers list say for themselves where it can land; nowhere else on this screen takes it.
			if ( ! event.target.closest || ! event.target.closest( '.zb-layer__row' ) ) {
				drag.target = null;
				clearLayerIndicator();
				drawPageIndicator( null );
			}
			drawDragLabel( event );
		} );
		document.addEventListener( 'keydown', onKeydown );
		document.addEventListener( 'mousedown', finishInline );
		window.addEventListener( 'beforeunload', function ( event ) {
			finishInline();
			if ( isDirty() || changedStyles() ) {
				event.preventDefault();
			}
		} );
		// Back from the tab a menu, or its mega menu, was changed in: ask for it again.
		document.addEventListener( 'visibilitychange', function () {
			if ( ! document.hidden && Object.keys( menus ).length ) {
				menus = {};
				drawInspector();
				queuePreview();
			}
		} );
		// Back from the tab a Block was changed in: show it as it is now.
		window.addEventListener( 'focus', function () {
			if ( previewDocument() && holds( state.tree, SYNCED ) ) {
				queuePreview();
			}
		} );
		refresh();
		// A template just made: choose how it starts.
		if ( '#designs' === window.location.hash ) {
			window.history.replaceState( null, '', window.location.pathname + window.location.search );
			openLibrary();
		}
	}

	mount();
} )();
