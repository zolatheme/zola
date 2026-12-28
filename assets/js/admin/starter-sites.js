/*
 * Zola > Starter sites and Zola > Setup: chooses a logo, draws each preview to the size of its box, and lets the
 * one beside the form follow the logo, the colors and the look chosen there.
 */
( function () {
	'use strict';

	/* ---------- a page as wide as a screen, drawn as wide as its box ---------- */

	function fit( box ) {
		var frame = box.querySelector( 'iframe' );
		var width = Number( box.dataset.starterFrame );
		var scale = Math.min( 1, box.clientWidth / width );
		if ( ! frame || ! scale ) {
			return;
		}
		frame.style.width = width + 'px';
		frame.style.height = box.clientHeight / scale + 'px';
		frame.style.transform = 'scale(' + scale + ')';
		frame.style.marginInlineStart = Math.max( 0, ( box.clientWidth - width * scale ) / 2 ) + 'px';
	}

	var watch = new ResizeObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			fit( entry.target );
		} );
	} );
	document.querySelectorAll( '[data-starter-frame]' ).forEach( function ( box ) {
		watch.observe( box );
	} );

	/* ---------- the logo ---------- */

	document.querySelectorAll( '[data-starter-logo]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var library = window.wp.media( { title: button.dataset.starterLogo, library: { type: 'image' }, multiple: false } );
			library.on( 'select', function () {
				var picked = library.state().get( 'selection' ).first().toJSON();
				var picture = button.parentElement.querySelector( 'img' );
				var number = button.form.elements.logo;
				number.value = picked.id;
				picture.src = picked.url;
				picture.hidden = false;
				number.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
			library.open();
		} );
	} );

	/* ---------- the step for one site ---------- */

	var form = document.querySelector( '[data-starter-form]' );
	if ( ! form ) {
		return;
	}
	var box = document.querySelector( '.zola-starter__frame' );
	var frame = box.querySelector( 'iframe' );
	var look = form.elements.look;
	var waits = 0;

	/** Show the page viewed again, with what is chosen now. */
	function show() {
		var url = new URL( form.dataset.starterForm );
		var page = new URL( frame.contentWindow.location.href ).searchParams.get( 'page' );
		if ( page ) {
			url.searchParams.set( 'page', page );
		}
		if ( Number( form.elements.logo.value ) ) {
			url.searchParams.set( 'logo', form.elements.logo.value );
		}
		if ( look.checked ) {
			url.searchParams.set( 'accent', form.elements.accent.value );
			url.searchParams.set( 'secondary', form.elements.secondary.value );
		} else {
			url.searchParams.set( 'plain', '1' );
		}
		frame.contentWindow.location.replace( url );
	}

	form.addEventListener( 'input', function ( event ) {
		if ( ! [ 'accent', 'secondary', 'look', 'logo' ].includes( event.target.name ) ) {
			return;
		}
		form.elements.accent.disabled = form.elements.secondary.disabled = ! look.checked;
		clearTimeout( waits );
		waits = setTimeout( show, 250 );
	} );

	document.querySelectorAll( '[data-starter-size]' ).forEach( function ( button, index, all ) {
		button.addEventListener( 'click', function () {
			all.forEach( function ( other ) {
				other.setAttribute( 'aria-pressed', String( other === button ) );
			} );
			box.dataset.starterFrame = button.dataset.starterSize;
			fit( box );
		} );
	} );

	form.addEventListener( 'submit', function () {
		var button = form.querySelector( '[data-starter-wait]' );
		button.textContent = button.dataset.starterWait;
		button.disabled = true;
	} );
}() );
