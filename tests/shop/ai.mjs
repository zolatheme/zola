// An AI app from the outside: it finds out where to sign in, a person lets it in, it builds a page, and the person ends it.
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import path from 'node:path';
import { check, dir } from '../lib.mjs';

const run = ( state ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'ai.php' ), state ], { encoding: 'utf8' } );

export default async function aiApps( browser ) {
	const made = JSON.parse( run( 'on' ) );
	const { origin, pathname } = new URL( made.url );
	const redirect = 'http://127.0.0.1:4711/callback';
	const admin = await browser.newContext( { viewport: { width: 1280, height: 900 }, permissions: [ 'clipboard-read', 'clipboard-write' ] } );
	const guest = await browser.newContext( { viewport: { width: 1280, height: 900 } } );
	await admin.addCookies( made.cookies );
	const errors = [];
	let access = '';
	let count = 0;
	const send = ( body, headers = {} ) => fetch( made.url, { method: 'POST', headers: { 'content-type': 'application/json', accept: 'application/json, text/event-stream', ...( access && { authorization: 'Bearer ' + access } ), ...headers }, body: JSON.stringify( body ) } );
	const ask = async ( method, params = {} ) => ( await ( await send( { jsonrpc: '2.0', id: ++count, method, params } ) ).json() );
	const use = async ( name, args = {} ) => {
		const { result } = await ask( 'tools/call', { name, arguments: args } );
		return result.isError ? { error: result.content[ 0 ].text } : JSON.parse( result.content[ 0 ].text );
	};
	const form = ( url, fields ) => fetch( url, { method: 'POST', body: new URLSearchParams( fields ) } );
	try {
		const screen = await admin.newPage();
		screen.setDefaultTimeout( 10000 );
		screen.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
		// The app is not really there: what the browser is sent to is only read.
		let back = null;
		await screen.route( redirect + '*', ( route ) => {
			back = new URL( route.request().url() ).searchParams;
			return route.fulfill( { contentType: 'text/html', body: '<p>Back in the app</p>' } );
		} );
		const shot = async ( name, page = screen ) => process.env.SHOTS && page.screenshot( { path: `${ process.env.SHOTS }/${ name }.png`, fullPage: true } );
		const narrow = async () => {
			await screen.setViewportSize( { width: 390, height: 800 } );
			const fits = await screen.evaluate( () => document.documentElement.scrollWidth <= 390 );
			return fits;
		};
		const wide = () => screen.setViewportSize( { width: 1280, height: 900 } );
		const save = ( button ) => Promise.all( [ screen.waitForURL( /saved=/ ), button.click() ] );
		const settings = `${ origin }/wp-admin/admin.php?page=zola-ai`;

		check( 'ai: turned off, the site has no address for apps', 404 === ( await send( {} ) ).status && 404 === ( await fetch( origin + '/.well-known/oauth-protected-resource' + pathname ) ).status );
		await screen.goto( settings );
		await save( screen.locator( '.zola-ai__switch button' ) );
		check( 'ai: turned on, the screen gives the address', made.url === await screen.locator( '#zola-ai-url' ).inputValue() );
		await screen.locator( '[data-zola-copy="zola-ai-url"]' ).click();
		check( 'ai: the address can be copied', made.url === await screen.evaluate( () => navigator.clipboard.readText() ) );

		// Finding the way in, as apps do.
		const closed = await send( { jsonrpc: '2.0', id: 1, method: 'initialize', params: {} } );
		const pointer = /resource_metadata="([^"]+)"/.exec( closed.headers.get( 'www-authenticate' ) || '' )?.[ 1 ];
		const resource = await ( await fetch( pointer ) ).json();
		check( 'ai: without a key an app is told where to look', 401 === closed.status && made.url === resource.resource && made.issuer === resource.authorization_servers[ 0 ], resource );
		const issuer = new URL( made.issuer );
		const about = await Promise.all( [ `${ origin }/.well-known/oauth-authorization-server${ issuer.pathname }`, `${ origin }/.well-known/openid-configuration${ issuer.pathname }`, `${ made.issuer }/.well-known/openid-configuration` ].map( async ( url ) => ( await fetch( url ) ).text() ) );
		const server = JSON.parse( about[ 0 ] );
		check( 'ai: all three places apps look at say the same', made.issuer === server.issuer && about[ 0 ] === about[ 1 ] && JSON.stringify( server ) === JSON.stringify( JSON.parse( about[ 2 ] ) ), about );
		const client = ( await ( await fetch( server.registration_endpoint, { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify( { client_name: 'Test <i>app</i>', redirect_uris: [ redirect ] } ) } ) ).json() ).client_id;
		const verifier = 'v'.repeat( 60 );
		const door = ( more = {} ) => `${ server.authorization_endpoint }?${ new URLSearchParams( { response_type: 'code', client_id: client, redirect_uri: redirect, code_challenge: createHash( 'sha256' ).update( verifier ).digest( 'base64url' ), code_challenge_method: 'S256', state: 'a b&c', resource: made.url, ...more } ) }`;
		const words = ( url ) => JSON.stringify( [ new URL( url ).pathname, ...[ ...new URL( url ).searchParams ].sort() ] );

		// The page where a person lets it in.
		const visitor = await guest.newPage();
		await visitor.goto( door() );
		check( 'ai: a visitor signs in first, and comes back to the same question', visitor.url().includes( 'wp-login.php' ) && words( door() ) === words( new URL( visitor.url() ).searchParams.get( 'redirect_to' ) || made.url ), visitor.url() );
		const strange = await screen.goto( door( { redirect_uri: 'https://evil.example/' } ) );
		check( 'ai: nobody is sent to an address that is not the app’s', 400 === strange.status() && screen.url().startsWith( server.authorization_endpoint ) && 0 === await screen.locator( 'form' ).count() );
		await shot( 'ai-door-error' );
		const asked = await screen.goto( door() );
		check( 'ai: the page says who asks, and nobody can frame or keep it', /Test app/.test( await screen.locator( 'h1' ).textContent() ) && 'DENY' === asked.headers()[ 'x-frame-options' ] && /no-(cache|store)/.test( asked.headers()[ 'cache-control' ] ) );
		check( 'ai: only looking is what is chosen at first', await screen.locator( '[value="read"]' ).isChecked() && ! await screen.locator( '[name="zola_ai_delete"]' ).isChecked() );
		await shot( 'ai-door' );
		check( 'ai: the page fits a phone', await narrow() );
		await shot( 'ai-door-phone' );
		await wide();
		await screen.locator( '[name="zola_ai_answer"][value="no"]' ).click();
		await screen.waitForURL( redirect + '*' );
		check( 'ai: No sends the person back without a code', 'access_denied' === back.get( 'error' ) && 'a b&c' === back.get( 'state' ) && ! back.get( 'code' ), String( back ) );
		await screen.goto( door() );
		check( 'ai: deleting is offered only with changing', await screen.locator( '[name="zola_ai_delete"]' ).isHidden() );
		await screen.locator( '[value="write"]' ).check();
		check( 'ai: then it can be ticked too', await screen.locator( '[name="zola_ai_delete"]' ).isVisible() );
		await screen.locator( '[name="zola_ai_answer"][value="yes"]' ).click();
		await screen.waitForURL( redirect + '*' );
		check( 'ai: Yes sends them back with a code, and says who gave it', !! back.get( 'code' ) && made.issuer === back.get( 'iss' ) && 'a b&c' === back.get( 'state' ), String( back ) );
		const keys = await ( await form( server.token_endpoint, { grant_type: 'authorization_code', code: back.get( 'code' ), redirect_uri: redirect, client_id: client, code_verifier: verifier, resource: made.url } ) ).json();
		access = keys.access_token;
		check( 'ai: the code becomes a key', !! access && /write/.test( keys.scope ), keys );

		// At work.
		const hello = await ask( 'initialize', { protocolVersion: '2025-11-25', capabilities: {}, clientInfo: { name: 'test', version: '1' } } );
		check( 'ai: it is greeted, and told how the site works', '2025-11-25' === hello.result?.protocolVersion && hello.result.instructions.length > 200, hello );
		const told = await send( { jsonrpc: '2.0', method: 'notifications/initialized' } );
		check( 'ai: what is only told is taken', 202 === told.status && '' === await told.text() );
		const tools = ( await ask( 'tools/list' ) ).result.tools;
		check( 'ai: it sees the tools it may use, each with what it takes', tools.some( ( tool ) => 'create_content' === tool.name ) && ! tools.some( ( tool ) => 'delete_content' === tool.name ) && tools.every( ( tool ) => 'object' === tool.inputSchema.type && ! Array.isArray( tool.inputSchema.properties ) ), tools.map( ( tool ) => tool.name ) );
		const page = await use( 'create_content', { title: 'Made by an app', status: 'publish', elements: [ { design: 'hero-split' }, { element: 'section', children: [ { element: 'row', children: [ { element: 'col', children: [ { element: 'heading', text: 'Built from a talk' } ] } ] } ] } ] } );
		await visitor.goto( page.address );
		check( 'ai: the page it made is on the site', 1 === await visitor.locator( 'h1' ).count() && await visitor.locator( 'h2', { hasText: 'Built from a talk' } ).isVisible(), page );
		await screen.goto( page.edit );
		await screen.frameLocator( '.zb-preview' ).locator( 'h2', { hasText: 'Built from a talk' } ).waitFor();
		check( 'ai: and it opens in the builder, where nothing has changed yet', await screen.locator( '.zb-publish' ).isHidden() || await screen.locator( '.zb-publish' ).isDisabled() );
		const next = await ( await form( server.token_endpoint, { grant_type: 'refresh_token', refresh_token: keys.refresh_token, client_id: client } ) ).json();
		access = next.access_token;
		check( 'ai: a new key works after the first', !! ( await ask( 'ping' ) ).result );

		// What the person sees and decides.
		await screen.goto( settings );
		const app = screen.locator( '.zola-ai__app' );
		check( 'ai: the app is listed by its name', 1 === await app.count() && 'Test app' === await app.locator( 'h3' ).textContent() && await app.locator( '[name="write"]' ).isChecked() && ! await app.locator( '[name="delete"]' ).isChecked() && /24 .*26/.test( await app.locator( 'summary' ).first().textContent() ) );
		for ( const part of await app.locator( 'summary' ).all() ) {
			await part.click();
		}
		check( 'ai: with what it did last', ( await app.locator( '.zola-ai__log tbody tr' ).first().textContent() ).includes( 'Made by an app' ) );
		await shot( 'ai-screen' );
		check( 'ai: the screen fits a phone', await narrow() );
		await shot( 'ai-screen-phone' );
		await wide();
		await app.locator( '[name="write"]' ).uncheck();
		await app.locator( '[value="get_settings"]' ).uncheck();
		await save( app.locator( '[value="save"]' ) );
		const fewer = ( await ask( 'tools/list' ) ).result.tools.map( ( tool ) => tool.name );
		check( 'ai: what the person takes away is gone at once', ! fewer.includes( 'create_content' ) && ! fewer.includes( 'get_settings' ) && fewer.includes( 'get_site' ) && !! ( await use( 'create_content', { title: 'x', elements: [] } ) ).error, fewer );
		await screen.goto( settings + '&check=1' );
		const checks = await screen.locator( '.zola-ai__checks li' ).allTextContents();
		// The store is on this computer only and has no HTTPS, so application passwords are off: two things to look at.
		check( 'ai: the check finds only what is really in the way', 8 === checks.length && 6 === await screen.locator( '.zola-ai__checks .zola-status--ok' ).count(), checks );
		await shot( 'ai-check' );
		await save( app.locator( '[value="end"]' ) );
		check( 'ai: an app that is disconnected is out', 401 === ( await send( { jsonrpc: '2.0', id: 1, method: 'ping' } ) ).status && 400 === ( await form( server.token_endpoint, { grant_type: 'refresh_token', refresh_token: next.refresh_token, client_id: client } ) ).status && 0 === await app.count() );
		check( 'ai: no script errors', 0 === errors.length, errors.join( ' | ' ) );
	} finally {
		await admin.close();
		await guest.close();
		run( 'off' );
	}
}
