/* Zola > Shop rules: shows the fields of the type of discount chosen, adds and
   removes steps, and keeps the example beside the form up to date. */
( function ( $ ) {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.zola-rules__list .button-link-delete' );
		if ( button && ! button.dataset.sure ) {
			// The first press asks, on the button itself.
			event.preventDefault();
			button.dataset.sure = '1';
			button.textContent = window.zolaShopRules.sure;
		}
	} );

	var form = document.querySelector( '.zola-rules__form' );
	if ( ! form ) {
		return;
	}
	var type = form.elements['rule[type]'];
	var gives = form.elements['rule[get][of]'];
	var example = form.querySelector( '[data-zola-example]' );
	var tiers = form.querySelector( '[data-zola-tiers]' );
	var added = 100;
	var waiting = 0;
	var asked = 0;

	// "sale gift" is for those two types, "gift/product" for a gift that is a product chosen.
	function show() {
		form.querySelectorAll( '[data-when]' ).forEach( function ( part ) {
			part.hidden = ! part.dataset.when.split( ' ' ).some( function ( when ) {
				return when === type.value || when === type.value + '/' + gives.value;
			} );
		} );
	}

	function ask() {
		var data = new FormData( form );
		var number = ++asked;
		data.set( 'action', 'zola_shop_rule' );
		data.set( '_ajax_nonce', data.get( '_wpnonce' ) );
		fetch( window.ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' } ).then( function ( response ) {
			return response.json();
		} ).then( function ( answer ) {
			if ( number === asked && answer.success ) {
				example.innerHTML = answer.data; // Built and escaped by the theme.
			}
		} ).catch( function () {} ); // The example stays as it was.
	}

	function changed() {
		if ( type ) {
			show();
		}
		window.clearTimeout( waiting );
		waiting = window.setTimeout( ask, 400 );
	}

	form.addEventListener( 'input', function ( event ) {
		if ( 'rule[color_own]' === event.target.name ) {
			form.elements['rule[color]'].value = 'own';
		}
		changed();
	} );
	$( form ).on( 'change', 'select', changed ); // The search fields speak through jQuery.
	form.addEventListener( 'click', function ( event ) {
		if ( event.target.matches( '[data-zola-tier-add]' ) ) {
			var row = document.createElement( 'div' );
			row.innerHTML = form.querySelector( 'template' ).innerHTML.replace( /%(?=["\]-])/g, String( ++added ) );
			var steps = tiers.querySelectorAll( 'input[name$="[from]"]' );
			tiers.append( row.firstElementChild );
			var from = tiers.lastElementChild.querySelector( 'input' );
			from.value = steps.length ? Number( steps[ steps.length - 1 ].value ) + 3 : 2;
			from.focus();
			changed();
		} else if ( event.target.matches( '[data-zola-tier-remove]' ) ) {
			event.target.parentNode.remove();
			form.querySelector( '[data-zola-tier-add]' ).focus();
			changed();
		}
	} );
	if ( type ) {
		show();
	}
}( window.jQuery ) );
