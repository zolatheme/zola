import path from 'node:path';
import { fixture, output, t, withoutPopups } from '../lib.mjs';

// The second set of elements on a live page: Popover, State Switcher, Image Comparer, Marquee, Share Icons and Age Gate,
// and the code box of the HTML element in the editor.
export default async function ( ui, check ) {
	const image = ui.site.image;
	const made = JSON.parse( fixture( 'page', 'Blocks test', `<!-- wp:shortcode -->
[zola_section anchor="blocks-test"][zola_popover label="Size guide test" title="Sizes"][zola_text]<p>Chest 90 cm</p>[/zola_text][/zola_popover][zola_switcher label="Prices"][zola_state title="Monthly"][zola_text]<p>100 a month</p>[/zola_text][/zola_state][zola_state title="Yearly"][zola_text]<p>1000 a year</p>[/zola_text][/zola_state][/zola_switcher][zola_compare before="${ image }" after="${ image }" start="40"][zola_marquee][zola_paragraph anchor="word"]Free delivery[/zola_paragraph][/zola_marquee][zola_share][/zola_section]
<!-- /wp:shortcode -->` ) );

	const live = await ui.context.newPage();
	const errors = [];
	live.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await live.goto( made.url );
	const box = live.locator( '#blocks-test' );

	// Popover: the browser's own, no script.
	const panel = box.locator( '.zola-el-popover__panel' );
	check( 'popover: the panel is hidden until its button is pressed', ! await panel.isVisible() );
	// From the keyboard, the way the focus matters: Safari does not focus a button that is clicked.
	await box.locator( '.zola-el-popover__open' ).focus();
	await live.keyboard.press( 'Enter' );
	check( 'popover: the button opens it over the page', await panel.isVisible() && await panel.evaluate( ( node ) => node.matches( ':popover-open' ) ) );
	await live.keyboard.press( 'Escape' );
	check( 'popover: Escape closes it and the focus goes back to the button', ! await panel.isVisible() && await box.locator( '.zola-el-popover__open' ).evaluate( ( button ) => button === document.activeElement ) );
	await box.locator( '.zola-el-popover__open' ).click();
	await panel.locator( '.zola-el-popover__close' ).click();
	check( 'popover: so does its close button', ! await panel.isVisible() );

	// State Switcher: radio buttons and CSS.
	const states = box.locator( '.zola-el-state' );
	check( 'switcher: only the first state shows', await states.nth( 0 ).isVisible() && ! await states.nth( 1 ).isVisible() );
	await box.locator( '.zola-el-switcher__choice' ).nth( 1 ).click();
	check( 'switcher: choosing the second shows it instead', ! await states.nth( 0 ).isVisible() && await states.nth( 1 ).isVisible() );
	// Safari does not focus a radio button that is clicked; a keyboard user is on it already.
	await box.locator( '.zola-el-switcher__choice input' ).nth( 1 ).focus();
	await live.keyboard.press( 'ArrowLeft' );
	check( 'switcher: the arrow keys move between the choices', await states.nth( 0 ).isVisible() && ! await states.nth( 1 ).isVisible() );

	// Image Comparer: a real slider moves the edge.
	const compare = box.locator( '.zola-el-compare' );
	const edge = () => compare.evaluate( ( node ) => node.style.getPropertyValue( '--zb-compare' ) );
	check( 'compare: it starts where it was set', '40%' === await edge(), await edge() );
	await compare.locator( '.zola-el-compare__range' ).focus();
	await live.keyboard.press( 'ArrowRight' );
	check( 'compare: the keyboard moves the edge', '41%' === await edge(), await edge() );
	const area = await compare.boundingBox();
	await live.mouse.click( area.x + area.width * 0.8, area.y + area.height / 2 );
	check( 'compare: so does a click on the picture', parseInt( await edge(), 10 ) > 70, await edge() );

	// Marquee: one line read out, one copy for the loop.
	const groups = box.locator( '.zola-el-marquee__group' );
	check( 'marquee: the copy is skipped by screen readers and keyboards, and names nothing twice', 2 === await groups.count() && 'true' === await groups.nth( 1 ).getAttribute( 'aria-hidden' ) && null !== await groups.nth( 1 ).getAttribute( 'inert' ) && 1 === await live.locator( '#word' ).count() );
	const moving = () => box.locator( '.zola-el-marquee__track' ).evaluate( ( track ) => getComputedStyle( track ).animationPlayState );
	check( 'marquee: it moves', 'running' === await moving() );
	await box.locator( '.zola-el-marquee__pause input' ).focus();
	await live.keyboard.press( 'Space' );
	check( 'marquee: its pause button stops it', 'paused' === await moving() );

	// Share Icons: copy the link.
	// Only Chrome knows these permissions: WebKit refuses them, and keeps the refusal for every page opened after.
	const chromium = 'chromium' === ui.context.browser().browserType().name();
	if ( chromium ) {
		await ui.context.grantPermissions( [ 'clipboard-read', 'clipboard-write' ] );
	}
	const copy = box.locator( '.zola-el-social__copy' );
	check( 'share: the copy button loads its small script, and only that', 1 === await live.locator( 'script#zola-builder-social-js' ).count() );
	await copy.click();
	await live.waitForTimeout( 200 );
	check( 'share: copying says so to screen readers', t( 'Link copied' ) === await box.locator( '.zola-el-social__status' ).textContent() );
	if ( chromium ) {
		await ui.context.clearPermissions();
	}

	await live.setViewportSize( { width: 390, height: 844 } );
	check( 'blocks: nothing is wider than a phone', await live.evaluate( () => document.documentElement.scrollWidth <= innerWidth ) );
	await live.screenshot( { path: path.join( output, 'blocks.png' ), fullPage: true } );
	check( 'blocks: no script errors on the page', ! errors.length, errors );
	await live.close();

	// Age Gate, in a browser that has not answered yet.
	const gatePage = JSON.parse( fixture( 'page', 'Age gate test', `<!-- wp:shortcode -->
[zola_age_gate age="18" days="7"]<p>Drinks inside.</p>[/zola_age_gate][zola_text]<p>Behind the gate</p>[/zola_text]
<!-- /wp:shortcode -->` ) );
	const visitor = await ui.context.browser().newContext( { ignoreHTTPSErrors: true } );
	await withoutPopups( visitor );
	const guest = await visitor.newPage();
	await guest.goto( gatePage.url );
	const gate = guest.locator( 'dialog.zola-el-age-gate' );
	await gate.waitFor( { state: 'visible' } );
	check( 'age gate: it opens over the page as a modal window', await gate.evaluate( ( node ) => node.open && node.matches( ':modal' ) ) );
	await guest.keyboard.press( 'Escape' );
	check( 'age gate: Escape does not get past it', await gate.evaluate( ( node ) => node.open ) );
	await gate.locator( '[data-age-no]' ).click();
	check( 'age gate: no shows the message and takes the buttons away', await gate.locator( '.zola-el-age-gate__sorry' ).isVisible() && ! await gate.locator( '[data-age-yes]' ).isVisible() );
	await guest.reload();
	await gate.waitFor( { state: 'visible' } );
	await gate.locator( '[data-age-yes]' ).click();
	check( 'age gate: yes closes it', ! await gate.evaluate( ( node ) => node.open ) );
	await guest.reload();
	await guest.waitForLoadState( 'load' );
	await guest.waitForTimeout( 200 );
	check( 'age gate: the answer is remembered', ! await gate.evaluate( ( node ) => node.open ) );
	await visitor.close();

	// The HTML element: code typed in its box shows on the page in the editor.
	await ui.open();
	await ui.add( 'zola_html' );
	const code = ui.page.locator( '.zb-inspector textarea.zb-code' );
	check( 'html: its options hold a code box', await code.isVisible() );
	await code.fill( '<div class="code-test"><strong>Own</strong> markup</div>' );
	await ui.settled();
	check( 'html: the code shows on the page in the editor', 'Own markup' === ( await ui.frame.locator( '.zola-el-html .code-test' ).textContent() ) );
	check( 'html: it is not edited in place on the page', null === await ui.frame.locator( '.zola-el-html' ).last().getAttribute( 'data-zb-inline' ) );
	const stored = await ui.save();
	check( 'html: the code is saved as it was typed', /<!-- wp:zola\/html -->\n\t*<div class=\"code-test\"><strong>Own<\/strong> markup<\/div>\n\t*<!-- \/wp:zola\/html -->/.test( stored ), stored.slice( -300 ) );
}
