import path from 'node:path';
import { fixture, output, t, withoutPopups } from '../lib.mjs';

// Banner, Banner Grid, Lottie and Cookie Notice on a live page.
export default async function ( ui, check ) {
	const { site } = ui;
	const lottie = `${ site.theme }/tests/assets/lottie-test.json`;
	const made = JSON.parse( fixture( 'page', 'Media test', `<!-- wp:shortcode -->
[zola_section anchor="media-test"][zola_banner image="${ site.image }" overlay="#000000" overlay_opacity="40" position="bottom-left" height="360px" hover="zoom" link="${ site.home }#banner-target" bg="#111111" color="#ffffff"][zola_heading level="2"]Banner test[/zola_heading][zola_button link="${ site.home }#banner-button"]Inner button[/zola_button][/zola_banner][zola_banner_grid layout="2-1" height="480px"][zola_banner bg="#1f2937" color="#ffffff"][zola_heading level="3"]Large[/zola_heading][/zola_banner][zola_banner bg="#7c3aed" color="#ffffff"][zola_heading level="3"]Small one[/zola_heading][/zola_banner][zola_banner bg="#0f766e" color="#ffffff"][zola_heading level="3"]Small two[/zola_heading][/zola_banner][/zola_banner_grid][zola_spacer height="1400px"][zola_lottie src="${ lottie }" label="A turning square"][zola_cookie_notice look="inline"]<p>Your cookie choice.</p>[/zola_cookie_notice][zola_cookie_notice look="box" place="right"]<p>Cookies in a box.</p>[/zola_cookie_notice][/zola_section]
<!-- /wp:shortcode -->` ) );

	const visitor = await ui.context.browser().newContext( { ignoreHTTPSErrors: true, viewport: { width: 1280, height: 800 } } );
	await withoutPopups( visitor );
	await visitor.addInitScript( () => window.localStorage.setItem( 'zola-age-ok', '1' ) );
	const live = await visitor.newPage();
	const errors = [];
	live.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await live.goto( made.url );
	const box = live.locator( '#media-test' );

	// Banner: one link over it, its own button above that link.
	const banner = box.locator( '.zola-el-banner' ).first();
	check( 'banner: as tall as set', Math.round( ( await banner.boundingBox() ).height ) >= 360 );
	const area = await banner.boundingBox();
	const covering = await live.evaluate( ( [ x, y ] ) => document.elementFromPoint( x, y ).className, [ area.x + 20, area.y + 20 ] );
	check( 'banner: its link covers the picture', 'zola-el-banner__link' === covering, covering );
	const button = box.locator( '.zola-el-banner .zola-el-button' ).first();
	const spot = await button.boundingBox();
	const onTop = await live.evaluate( ( [ x, y ] ) => document.elementFromPoint( x, y ).closest( '.zola-el-button' ) !== null, [ spot.x + spot.width / 2, spot.y + spot.height / 2 ] );
	check( 'banner: its own button stays clickable above the link', onTop );
	check( 'banner: the link is named by its heading', 'Banner test' === await banner.locator( '.zola-el-banner__link' ).getAttribute( 'aria-label' ) );
	const text = await banner.locator( '.zola-el-banner__content' ).boundingBox();
	check( 'banner: the text sits bottom left', text.x - area.x < 60 && area.y + area.height - ( text.y + text.height ) < 60, JSON.stringify( [ area, text ] ) );

	// Banner Grid: one large beside two small, stacked on a phone.
	const cells = box.locator( '.zola-el-banner-grid > .zola-el-banner' );
	const [ large, small ] = [ await cells.nth( 0 ).boundingBox(), await cells.nth( 1 ).boundingBox() ];
	check( 'banner grid: the first is as tall as the two others together', large.height > small.height * 1.8 && large.width > small.width * 1.5, JSON.stringify( [ large, small ] ) );

	// Lottie: the player is fetched only when the animation comes near.
	check( 'lottie: the player is not fetched before the animation is near', 0 === await live.locator( 'script[src*="lottie_light"]' ).count() );
	await box.locator( '.zola-el-lottie' ).scrollIntoViewIfNeeded();
	await live.locator( '.zola-el-lottie svg' ).waitFor( { state: 'attached', timeout: 10000 } ).catch( () => {} );
	check( 'lottie: near the screen it loads and draws the animation', 1 === await live.locator( 'script[src*="lottie_light"]' ).count() && await live.locator( '.zola-el-lottie svg' ).count() > 0, await box.locator( '.zola-el-lottie' ).evaluate( ( node ) => node.outerHTML.slice( 0, 300 ) + ' scripts:' + document.querySelectorAll( 'script[src*=lottie]' ).length + ' y:' + node.getBoundingClientRect().top ) );
	const toggle = box.locator( '.zola-el-lottie__toggle' );
	await toggle.waitFor( { state: 'visible' } );
	await toggle.click();
	check( 'lottie: its button pauses it, and says so', 'true' === await toggle.getAttribute( 'aria-pressed' ) && t( 'Play the animation' ) === ( await toggle.textContent() ).trim() );

	// Cookie Notice: a box over the page and a panel in it share one choice.
	const floating = box.locator( '.zola-el-cookie--box' );
	const panel = box.locator( '.zola-el-cookie--inline' );
	check( 'cookie notice: the box shows to a visitor who has not chosen', await floating.isVisible() );
	check( 'cookie notice: the site\'s own notice steps aside', 0 === await live.locator( '.zola-cookie-notice:not(.zola-el-cookie)' ).count() );
	await floating.locator( '[data-zola-cookie-choice="rejected"]' ).click();
	check( 'cookie notice: answering hides the box', ! await floating.isVisible() );
	check( 'cookie notice: the panel shows the choice made', 'true' === await panel.locator( '[data-zola-cookie-choice="rejected"]' ).getAttribute( 'aria-pressed' ) );
	await panel.locator( '[data-zola-cookie-choice="accepted"]' ).click();
	check( 'cookie notice: the panel changes it', 'true' === await panel.locator( '[data-zola-cookie-choice="accepted"]' ).getAttribute( 'aria-pressed' ) && 'false' === await panel.locator( '[data-zola-cookie-choice="rejected"]' ).getAttribute( 'aria-pressed' ) );
	await live.reload();
	check( 'cookie notice: the choice is remembered', ! await floating.isVisible() && 'true' === await panel.locator( '[data-zola-cookie-choice="accepted"]' ).getAttribute( 'aria-pressed' ) );

	await live.setViewportSize( { width: 390, height: 844 } );
	const lefts = await cells.evaluateAll( ( items ) => items.map( ( item ) => Math.round( item.getBoundingClientRect().left ) ) );
	check( 'banner grid: one under another on a phone', 1 === new Set( lefts ).size, lefts );
	check( 'media: nothing is wider than a phone', await live.evaluate( () => document.documentElement.scrollWidth <= innerWidth ) );
	await live.screenshot( { path: path.join( output, 'media.png' ), fullPage: true } );
	check( 'media: no script errors on the page', ! errors.length, errors );
	await visitor.close();
}
