/* Zola > Settings: says how many changes are not saved yet and warns before leaving with some. There and in Zola > AI: copies an address. */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-zola-copy]' );
		if ( ! button ) {
			return;
		}
		var field = document.getElementById( button.getAttribute( 'data-zola-copy' ) );
		field.select();
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( field.value ).then( function () {
				button.textContent = button.dataset.done;
			} ).catch( function () {} ); // The address stays selected, ready for the keyboard.
		}
	} );

	var form = document.querySelector( '.zola-settings__form' );
	if ( ! form ) {
		return;
	}
	var note = form.querySelector( '.zola-settings__changes' );
	var leaving = false;

	function changes() {
		return Array.prototype.filter.call( form.elements, function ( control ) {
			if ( ! control.name || 'hidden' === control.type || control.readOnly ) {
				return false;
			}
			if ( 'checkbox' === control.type ) {
				return control.checked !== control.defaultChecked;
			}
			if ( 'SELECT' === control.tagName ) {
				return Array.prototype.some.call( control.options, function ( option ) {
					return option.selected !== option.defaultSelected;
				} );
			}
			return 'defaultValue' in control && control.value !== control.defaultValue;
		} ).length;
	}

	function say() {
		var count = changes();
		note.textContent = 0 === count ? '' : ( 1 === count ? note.dataset.one : note.dataset.many.replace( '%d', count ) );
	}

	form.addEventListener( 'input', say );
	form.addEventListener( 'change', say );
	form.addEventListener( 'submit', function () {
		leaving = true;
	} );
	window.addEventListener( 'beforeunload', function ( event ) {
		if ( ! leaving && changes() ) {
			event.preventDefault();
		}
	} );
}() );
