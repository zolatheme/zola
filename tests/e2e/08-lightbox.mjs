import path from 'node:path';
import { fixture, output, t } from '../lib.mjs';

// The lightbox on a live page: a gallery shown one picture after another, a single image, and a video played in the window.
export default async function ( ui, check ) {
	const ids = JSON.parse( fixture( 'images', 3 ) );
	const made = JSON.parse( fixture( 'page', 'Lightbox test', `<!-- wp:shortcode -->
[zola_section anchor="lightbox-test"][zola_gallery ids="${ ids.join( ',' ) }" lightbox="1"][zola_image id="${ ids[ 0 ] }" lightbox="1" alt="Single picture"][zola_video url="https://youtu.be/dQw4w9WgXcQ" lightbox="1" label="Test clip"][/zola_section]
<!-- /wp:shortcode -->` ) );

	const live = await ui.context.newPage();
	const errors = [];
	live.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	// YouTube is never asked during tests.
	await live.route( /youtube(-nocookie)?\.com/, ( route ) => route.abort() );
	await live.goto( made.url );

	const box = live.locator( '#lightbox-test' );
	const dialog = live.locator( 'dialog.zola-lightbox' );
	const shown = dialog.locator( '.zola-lightbox__image' );
	const count = dialog.locator( '.zola-lightbox__count' );
	const isOpen = () => dialog.evaluate( ( node ) => node.open );
	const locked = () => live.evaluate( () => document.documentElement.classList.contains( 'zola-lightbox-open' ) );
	const counter = ( at, of ) => t( '%1$d of %2$d' ).replace( '%1$d', at ).replace( '%2$d', of );

	check( 'the lightbox loads its script and prints its window once', 1 === await live.locator( 'script#zola-lightbox-js' ).count() && 1 === await live.locator( 'style#zola-lightbox-inline-css' ).count() && 1 === await dialog.count() );
	check( 'its links say they open a window', 5 === await box.locator( 'a[aria-haspopup="dialog"]' ).count() );

	// The gallery: one picture after another.
	const links = box.locator( '.zola-el-gallery a' );
	const before = live.url();
	await links.nth( 0 ).click();
	await dialog.waitFor( { state: 'visible' } );
	check( 'a gallery picture opens in the window, not as a new page', before === live.url() && await isOpen() && 'Picture 1' === await shown.getAttribute( 'alt' ) && counter( 1, 3 ) === await count.textContent(), await count.textContent() );
	check( 'the caption shows, and the page behind stops scrolling', 'Caption 1' === await dialog.locator( '.zola-lightbox__caption' ).textContent() && await locked() );
	check( 'the close button has the focus', await dialog.locator( '.zola-lightbox__close' ).evaluate( ( button ) => button === document.activeElement ) );
	await live.keyboard.press( 'ArrowRight' );
	check( 'the arrow key moves to the next picture', counter( 2, 3 ) === await count.textContent() && 'Picture 2' === await shown.getAttribute( 'alt' ) );
	await dialog.locator( '.zola-lightbox__prev' ).click();
	await dialog.locator( '.zola-lightbox__prev' ).click();
	check( 'going back from the first picture goes round to the last', counter( 3, 3 ) === await count.textContent() && 'Picture 3' === await shown.getAttribute( 'alt' ) );
	await live.waitForFunction( () => document.querySelector( '.zola-lightbox__image' ).complete );
	const fits = () => shown.evaluate( ( image ) => {
		const box = image.getBoundingClientRect();
		return box.width > 0 && box.left >= 0 && box.top >= 0 && box.right <= innerWidth && box.bottom <= innerHeight;
	} );
	check( 'the picture fits in the window', await fits() );
	await live.waitForTimeout( 300 ); // The window fades in.
	await live.screenshot( { path: path.join( output, 'lightbox.png' ) } );
	await live.keyboard.press( 'Escape' );
	const tidied = await live.waitForFunction( () => ! document.documentElement.classList.contains( 'zola-lightbox-open' ) && document.activeElement === document.querySelector( '#lightbox-test .zola-el-gallery a' ), null, { timeout: 3000 } ).then( () => true, () => false );
	check( 'Escape closes it and gives the focus back to the picture opened', tidied && ! await isOpen() );

	// A single image.
	await box.locator( '.zola-el-image a' ).click();
	await dialog.waitFor( { state: 'visible' } );
	check( 'a single picture shows no arrows and no counter', await dialog.locator( '.zola-lightbox__next' ).isHidden() && await count.isHidden() && 'Single picture' === await shown.getAttribute( 'alt' ) );
	await live.mouse.click( 5, 5 );
	await dialog.waitFor( { state: 'hidden' } );
	check( 'a click beside the picture closes it', ! await isOpen() );

	// The video.
	await box.locator( '.zola-el-video__start' ).click();
	await dialog.waitFor( { state: 'visible' } );
	const frame = dialog.locator( 'iframe.zola-lightbox__frame' );
	check( 'the video plays in the window, from the address that does not track', /^https:\/\/www\.youtube-nocookie\.com\/embed\/dQw4w9WgXcQ\?autoplay=1/.test( await frame.getAttribute( 'src' ) ) && 1 === await box.locator( '.zola-el-video__start' ).count() );
	await dialog.locator( '.zola-lightbox__close' ).click();
	await dialog.waitFor( { state: 'hidden' } );
	check( 'closing the window stops the video', 0 === await dialog.locator( 'iframe' ).count() );

	// A click with Ctrl or Cmd is the visitor asking for a new tab: the lightbox stays out of it.
	const modified = await links.nth( 1 ).evaluate( ( link ) => {
		let prevented = null;
		document.addEventListener( 'click', ( event ) => {
			prevented = event.defaultPrevented;
			event.preventDefault();
		}, { once: true } );
		link.dispatchEvent( new MouseEvent( 'click', { bubbles: true, cancelable: true, ctrlKey: true } ) );
		return prevented;
	} );
	check( 'a click with Ctrl or Cmd is left to the browser', false === modified && ! await isOpen() );

	// A phone.
	await live.setViewportSize( { width: 390, height: 844 } );
	await links.nth( 1 ).click();
	await dialog.waitFor( { state: 'visible' } );
	await live.waitForFunction( () => document.querySelector( '.zola-lightbox__image' ).complete );
	const buttons = await dialog.locator( '.zola-lightbox__button' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => {
		const box = node.getBoundingClientRect();
		return [ box.width, box.height, box.bottom <= innerHeight && box.right <= innerWidth ];
	} ) );
	check( 'on a phone the buttons are big enough to tap and on screen', 3 === buttons.length && buttons.every( ( [ width, height, inside ] ) => width >= 24 && height >= 24 && inside ) && await fits(), JSON.stringify( buttons ) );
	await live.waitForTimeout( 300 ); // The window fades in.
	await live.screenshot( { path: path.join( output, 'lightbox-mobile.png' ) } );
	await live.keyboard.press( 'Escape' );

	// Pages without one load nothing for it.
	await live.goto( ui.site.home );
	check( 'a page without a lightbox loads nothing for it', 0 === await live.locator( 'script#zola-lightbox-js' ).count() && 0 === await live.locator( 'dialog.zola-lightbox' ).count() );
	check( 'no script errors on the lightbox page', ! errors.length, errors.join( ' | ' ) );
	await live.close();
}
