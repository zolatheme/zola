// Drives the Zola Builder in a real browser, on a temporary page with a temporary user.
import { readdirSync } from 'node:fs';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
import { fixture, launch, check, finish, dir, output, withoutPopups } from './lib.mjs';

const site = JSON.parse( fixture( 'create' ) );
const browser = await launch();

try {
	const context = await browser.newContext( { ignoreHTTPSErrors: true, viewport: { width: 1600, height: 1000 } } );
	await context.addCookies( site.cookies.map( ( cookie ) => ( { ...cookie, secure: site.home.startsWith( 'https:' ) } ) ) );
	// The page that gets every element has an Age Gate: answered once, as a visitor would, so it stays out of the way.
	// 10-blocks.mjs checks the gate itself in a browser that has not answered.
	await context.addInitScript( () => {
		try {
			window.localStorage.setItem( 'zola-age-ok', String( Date.now() + 86400000 ) );
			// Every heading of the Add panel open, so each element can be clicked. 18-on-the-page.mjs checks the headings themselves.
			if ( ! window.localStorage.getItem( 'zola-builder-groups' ) ) {
				window.localStorage.setItem( 'zola-builder-groups', JSON.stringify( Object.fromEntries( [ 'layout', 'content', 'media', 'interactive', 'navigation', 'dynamic', 'shop' ].map( ( name ) => [ name, true ] ) ) ) );
			}
		} catch ( error ) {}
	} );
	await withoutPopups( context );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => {
		// WordPress' own admin page transitions stop when the builder, outside wp-admin, opens.
		if ( ! /ViewTransition opt-in disabled/.test( String( error ) ) ) {
			errors.push( String( error ) );
		}
	} );
	page.on( 'console', ( message ) => {
		// The browser logs every HTTP error; some are provoked on purpose.
		if ( 'error' === message.type() && ! /Failed to load resource/.test( message.text() ) ) {
			errors.push( message.text() );
		}
	} );

	const frame = page.frameLocator( '.zb-preview' );
	const ui = {
		page, frame, site, context,
		async open() {
			await page.goto( site.builder );
			await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
			await ui.settled();
		},
		/** Wait until the preview shows the latest tree. */
		async settled() {
			await page.waitForTimeout( 260 );
			await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
		},
		/** Open the Add panel, then its Elements (0) or Sections (1) tab. */
		async tab( index ) {
			if ( 'true' !== await page.locator( '.zb-add-toggle' ).getAttribute( 'aria-expanded' ) ) {
				await page.locator( '.zb-add-toggle' ).click();
			}
			await page.locator( '.zb-tab' ).nth( index ).click();
		},
		/** The entry of a design in the Sections tab, its group open. */
		async design( name ) {
			await ui.tab( 1 );
			const entry = page.locator( `[data-designs] [data-template="${ name }"]` );
			await entry.evaluate( ( node ) => {
				node.closest( 'details' ).open = true;
			} );
			return entry;
		},
		device: ( name ) => page.locator( `.zb-device-btn[data-device="${ name }"]` ),
		palette: ( tag ) => page.locator( `.zb-element[data-tag="${ tag }"]` ),
		async add( tag ) {
			await ui.tab( 0 );
			await ui.palette( tag ).click();
			await ui.settled();
		},
		field: ( key ) => page.locator( `.zb-inspector [data-field="${ key }"]` ),
		async save( id = site.page ) {
			await page.locator( '.zb-save' ).click();
			await page.waitForFunction( () => document.querySelector( '.zb-save' ).disabled && ! /…$/.test( document.querySelector( '.zb-status' ).textContent ) );
			return fixture( 'content', id );
		},
		async undo( times = 1 ) {
			for ( let i = 0; i < times; i++ ) {
				await page.keyboard.press( 'ControlOrMeta+z' );
			}
			await ui.settled();
		},
		/** Drag with real mouse moves. The last extra move makes the browser settle on the target. */
		async drag( from, to, ratio = 0.5 ) {
			await to.scrollIntoViewIfNeeded();
			const a = await from.boundingBox();
			const b = await to.boundingBox();
			await page.mouse.move( a.x + a.width / 2, a.y + Math.min( a.height / 2, 12 ) );
			await page.mouse.down();
			const x = b.x + b.width / 2;
			const y = b.y + b.height * ratio;
			await page.mouse.move( a.x + a.width / 2 + 12, a.y + 14, { steps: 4 } );
			await page.mouse.move( x, y, { steps: 12 } );
			await page.mouse.move( x, y + 1 );
			await page.mouse.up();
			await ui.settled();
		},
		shot: ( name ) => page.screenshot( { path: path.join( output, name + '.png' ) } ),
	};

	const only = process.argv[ 2 ];
	for ( const file of readdirSync( path.join( dir, 'e2e' ) ).filter( ( name ) => name.endsWith( '.mjs' ) ).sort() ) {
		if ( only && ! file.includes( only ) ) {
			continue;
		}
		console.log( `\n# ${ file }` );
		errors.length = 0;
		try {
			await ( await import( pathToFileURL( path.join( dir, 'e2e', file ) ) ) ).default( ui, check );
		} catch ( error ) {
			await ui.shot( 'failure-' + file );
			check( file + ' runs to the end', false, error.stack );
		}
		check( 'no script errors', ! errors.length, errors.join( ' | ' ) );
	}
} finally {
	await browser.close();
	fixture( 'delete' );
}
finish();
