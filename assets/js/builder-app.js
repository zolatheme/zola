/**
 * Zola Builder — shell app (Phase 2).
 *
 * Builds a full-screen editor shell from window.ZolaBuilder:
 *   topbar · left sidebar (Elements / Layers tabs) · live preview iframe · inspector.
 *
 * Read-only for now: selecting an element or layer previews its options schema.
 * Drag/drop, inline editing and saving land in Phase 3. Plain JS, no build step.
 */
( function () {
	'use strict';

	var data = window.ZolaBuilder;
	if ( ! data ) {
		return;
	}

	var t = data.i18n || {};

	/* ---------- small DOM helpers ---------- */

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( key ) {
				if ( 'class' === key ) {
					node.className = attrs[ key ];
				} else if ( 'text' === key ) {
					node.textContent = attrs[ key ];
				} else if ( 'html' === key ) {
					node.innerHTML = attrs[ key ];
				} else if ( null !== attrs[ key ] && undefined !== attrs[ key ] ) {
					node.setAttribute( key, attrs[ key ] );
				}
			} );
		}
		( children || [] ).forEach( function ( child ) {
			if ( null === child || undefined === child ) {
				return;
			}
			node.appendChild( 'string' === typeof child ? document.createTextNode( child ) : child );
		} );
		return node;
	}

	function icon( name ) {
		return el( 'span', { class: 'dashicons dashicons-' + ( name || 'block-default' ) } );
	}

	/* ---------- state ---------- */

	var refs = {};

	/* ---------- inspector ---------- */

	function fieldRow( key, field, value ) {
		var label = ( field && field.label ) ? field.label : key;
		var type = ( field && field.type ) ? field.type : 'text';
		var input;

		if ( 'select' === type && field.choices ) {
			input = el( 'select', { disabled: 'disabled' },
				field.choices.map( function ( choice ) {
					var opt = el( 'option', { text: '' === choice ? '—' : String( choice ) } );
					if ( String( value ) === String( choice ) ) {
						opt.selected = true;
					}
					return opt;
				} )
			);
		} else if ( 'toggle' === type ) {
			input = el( 'input', { type: 'checkbox', disabled: 'disabled' } );
			if ( value ) {
				input.checked = true;
			}
		} else {
			input = el( 'input', { type: 'text', disabled: 'disabled', value: undefined === value || null === value ? '' : String( value ) } );
		}

		return el( 'label', { class: 'zb-field' }, [
			el( 'span', { class: 'zb-field__label', text: label } ),
			input,
		] );
	}

	function showInspector( title, iconName, options, values ) {
		var body = refs.inspectorBody;
		body.innerHTML = '';
		values = values || {};

		body.appendChild( el( 'div', { class: 'zb-inspector__head' }, [
			icon( iconName ),
			el( 'span', { text: title } ),
		] ) );

		var keys = options ? Object.keys( options ) : [];
		if ( ! keys.length ) {
			body.appendChild( el( 'p', { class: 'zb-muted', text: t.selectHint || '' } ) );
		} else {
			keys.forEach( function ( key ) {
				body.appendChild( fieldRow( key, options[ key ], values[ key ] ) );
			} );
			body.appendChild( el( 'p', { class: 'zb-phase3', text: t.phase3 || '' } ) );
		}
	}

	function clearInspector() {
		refs.inspectorBody.innerHTML = '';
		refs.inspectorBody.appendChild( el( 'p', { class: 'zb-muted', text: t.selectHint || '' } ) );
	}

	/* ---------- elements tab ---------- */

	function buildElements() {
		var list = el( 'div', { class: 'zb-elements' } );
		( data.elements || [] ).forEach( function ( element ) {
			var item = el( 'button', { type: 'button', class: 'zb-element', 'data-tag': element.tag }, [
				icon( element.icon ),
				el( 'span', { class: 'zb-element__title', text: element.title } ),
				element.container ? el( 'span', { class: 'zb-tag', text: t.container || '' } ) : null,
			] );
			item.addEventListener( 'click', function () {
				setActive( item, '.zb-element' );
				showInspector( element.title, element.icon, element.options, defaultsOf( element.options ) );
			} );
			list.appendChild( item );
		} );
		return list;
	}

	function defaultsOf( options ) {
		var out = {};
		Object.keys( options || {} ).forEach( function ( key ) {
			out[ key ] = options[ key ] && undefined !== options[ key ].default ? options[ key ].default : '';
		} );
		return out;
	}

	/* ---------- layers tab ---------- */

	function elementByTag( tag ) {
		var found = null;
		( data.elements || [] ).forEach( function ( element ) {
			if ( element.tag === tag ) {
				found = element;
			}
		} );
		return found;
	}

	function buildLayerNode( node ) {
		var def = elementByTag( node.tag );
		var row = el( 'div', { class: 'zb-layer__row' }, [
			icon( node.icon ),
			el( 'span', { class: 'zb-layer__title', text: node.title || node.tag } ),
			node.text ? el( 'span', { class: 'zb-layer__text', text: node.text } ) : null,
		] );
		row.addEventListener( 'click', function ( event ) {
			event.stopPropagation();
			setActive( row, '.zb-layer__row' );
			showInspector( node.title || node.tag, node.icon, def ? def.options : {}, node.atts || {} );
		} );

		var item = el( 'div', { class: 'zb-layer' }, [ row ] );
		if ( node.children && node.children.length ) {
			var kids = el( 'div', { class: 'zb-layer__children' },
				node.children.map( buildLayerNode )
			);
			item.appendChild( kids );
		}
		return item;
	}

	function buildLayers() {
		var tree = data.tree || [];
		if ( ! tree.length ) {
			return el( 'p', { class: 'zb-muted zb-empty', text: t.empty || '' } );
		}
		return el( 'div', { class: 'zb-layers' }, tree.map( buildLayerNode ) );
	}

	/* ---------- active highlight ---------- */

	function setActive( node, selector ) {
		Array.prototype.forEach.call( document.querySelectorAll( selector + '.is-active' ), function ( other ) {
			other.classList.remove( 'is-active' );
		} );
		node.classList.add( 'is-active' );
	}

	/* ---------- tabs ---------- */

	function buildSidebar() {
		var elementsPane = el( 'div', { class: 'zb-pane is-active', 'data-pane': 'elements' }, [ buildElements() ] );
		var layersPane = el( 'div', { class: 'zb-pane', 'data-pane': 'layers' }, [ buildLayers() ] );

		function tab( key, label ) {
			var button = el( 'button', { type: 'button', class: 'zb-tab' + ( 'elements' === key ? ' is-active' : '' ), 'data-tab': key, text: label } );
			button.addEventListener( 'click', function () {
				Array.prototype.forEach.call( document.querySelectorAll( '.zb-tab' ), function ( b ) {
					b.classList.toggle( 'is-active', b === button );
				} );
				Array.prototype.forEach.call( document.querySelectorAll( '.zb-pane' ), function ( p ) {
					p.classList.toggle( 'is-active', p.getAttribute( 'data-pane' ) === key );
				} );
			} );
			return button;
		}

		return el( 'aside', { class: 'zb-sidebar' }, [
			el( 'div', { class: 'zb-tabs' }, [
				tab( 'elements', t.elements || 'Elements' ),
				tab( 'layers', t.layers || 'Layers' ),
			] ),
			el( 'div', { class: 'zb-panes' }, [ elementsPane, layersPane ] ),
		] );
	}

	/* ---------- canvas ---------- */

	function buildCanvas() {
		var iframe = el( 'iframe', { class: 'zb-preview', src: data.previewUrl || data.homeUrl, title: data.title || '' } );
		refs.iframe = iframe;
		var frame = el( 'div', { class: 'zb-device zb-device--desktop' }, [ iframe ] );
		refs.deviceFrame = frame;
		return el( 'main', { class: 'zb-canvas' }, [ frame ] );
	}

	function setDevice( kind, button ) {
		refs.deviceFrame.className = 'zb-device zb-device--' + kind;
		Array.prototype.forEach.call( document.querySelectorAll( '.zb-device-btn' ), function ( b ) {
			b.classList.toggle( 'is-active', b === button );
		} );
	}

	/* ---------- topbar ---------- */

	function deviceButton( kind, label, iconName ) {
		var button = el( 'button', { type: 'button', class: 'zb-device-btn' + ( 'desktop' === kind ? ' is-active' : '' ), title: label, 'aria-label': label }, [ icon( iconName ) ] );
		button.addEventListener( 'click', function () {
			setDevice( kind, button );
		} );
		return button;
	}

	function buildTopbar() {
		var save = el( 'button', { type: 'button', class: 'zb-btn zb-btn--ghost', disabled: 'disabled', text: t.save || 'Save' } );

		var reload = el( 'button', { type: 'button', class: 'zb-btn', title: t.reload || 'Reload', 'aria-label': t.reload || 'Reload' }, [ icon( 'update' ) ] );
		reload.addEventListener( 'click', function () {
			if ( refs.iframe ) {
				refs.iframe.src = refs.iframe.src;
			}
		} );

		var exit = el( 'a', { class: 'zb-btn zb-btn--primary', href: data.editUrl || data.homeUrl, text: t.exit || 'Exit' } );

		return el( 'header', { class: 'zb-topbar' }, [
			el( 'div', { class: 'zb-topbar__left' }, [
				el( 'span', { class: 'zb-brand' }, [ icon( 'layout' ), el( 'span', { text: 'Zola Builder' } ) ] ),
				el( 'span', { class: 'zb-doc-title', text: data.title || '' } ),
			] ),
			el( 'div', { class: 'zb-topbar__center' }, [
				deviceButton( 'desktop', t.desktop || 'Desktop', 'desktop' ),
				deviceButton( 'tablet', t.tablet || 'Tablet', 'tablet' ),
				deviceButton( 'mobile', t.mobile || 'Mobile', 'smartphone' ),
			] ),
			el( 'div', { class: 'zb-topbar__right' }, [ reload, save, exit ] ),
		] );
	}

	/* ---------- inspector rail ---------- */

	function buildInspector() {
		var body = el( 'div', { class: 'zb-inspector__body' } );
		refs.inspectorBody = body;
		return el( 'aside', { class: 'zb-inspector' }, [
			el( 'div', { class: 'zb-inspector__title', text: t.inspector || 'Inspector' } ),
			body,
		] );
	}

	/* ---------- mount ---------- */

	function mount() {
		var root = el( 'div', { class: 'zb-app' }, [
			buildTopbar(),
			el( 'div', { class: 'zb-body' }, [
				buildSidebar(),
				buildCanvas(),
				buildInspector(),
			] ),
		] );
		document.body.appendChild( root );
		clearInspector();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', mount );
	} else {
		mount();
	}
} )();
