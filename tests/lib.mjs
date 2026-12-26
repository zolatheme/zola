// Shared helpers for the browser tests.
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { mkdirSync } from 'node:fs';
import path from 'node:path';
import * as playwright from 'playwright-core';

export const dir = path.dirname( fileURLToPath( import.meta.url ) );
export const output = path.join( dir, '.output' );
mkdirSync( output, { recursive: true } );

export function fixture( ...args ) {
	return execFileSync( process.env.PHP || 'php', [ path.join( dir, 'fixture.php' ), ...args.map( String ) ], { encoding: 'utf8' } );
}

const translated = new Map();

// The theme's text in the site's language, as the page shows it.
export function t( text ) {
	if ( ! translated.has( text ) ) {
		translated.set( text, fixture( 'translate', text ) );
	}
	return translated.get( text );
}

// BROWSER=webkit or firefox needs `npx playwright-core install <name>` first; chromium uses the installed Chrome.
export function launch() {
	const name = process.env.BROWSER || 'chromium';
	return playwright[ name ].launch( { headless: ! process.env.HEADED, channel: 'chromium' === name ? 'chrome' : undefined } );
}

// Popups the site's owner made show on the test pages too: they are taken out of the page as it loads, never changed on the site.
export async function withoutPopups( context ) {
	await context.addInitScript( () => {
		// "interactive" comes before the page's deferred scripts run.
		document.addEventListener( 'readystatechange', () => 'interactive' === document.readyState && document.querySelectorAll( 'dialog.zola-popup' ).forEach( ( popup ) => popup.remove() ) );
	} );
}

let failures = 0;

export function check( name, passed, detail = '' ) {
	console.log( ( passed ? 'ok    ' : 'FAIL  ' ) + name );
	if ( ! passed ) {
		failures++;
		console.log( '      ' + String( 'object' === typeof detail ? JSON.stringify( detail ) : detail ).slice( 0, 2000 ) );
	}
}

export function finish() {
	console.log( failures ? `\n${ failures } FAILED` : '\nALL OK' );
	process.exitCode = failures ? 1 : 0;
}
