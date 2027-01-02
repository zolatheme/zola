import path from 'node:path';
import { fixture, output, t } from '../lib.mjs';

// Price Table, Team Member, Countdown, Map, Hotspot and Contact Form on a live page, with their script.
export default async function ( ui, check ) {
	const { site } = ui;
	const soon = new Date( Date.now() + 26 * 3600 * 1000 ).toISOString().slice( 0, 16 );
	fixture( 'append', site.page, `

<!-- wp:shortcode -->
[zola_section anchor="extra-test"][zola_row][zola_col span="4"][zola_price_table title="Starter" price="490" period="/ month" button="Buy" link="#"]<ul><li>One</li><li>Two</li></ul>[/zola_price_table][/zola_col][zola_col span="4"][zola_price_table title="Business" price="990" featured="1" badge="Popular" button="Buy" link="#"]<ul><li>One</li><li>Two</li></ul>[/zola_price_table][/zola_col][zola_col span="4"][zola_team id="${ site.image }" name="Ann Example" role="Founder" email="ann@example.com" linkedin="https://www.linkedin.com/"]<p>About Ann.</p>[/zola_team][/zola_col][/zola_row][zola_countdown date="${ soon }"]Started[/zola_countdown][zola_map address="Bangkok" height="260px"][/zola_map][zola_hotspot id="${ site.image }"][zola_hotspot_point x="25" y="35" title="First"]<p>One</p>[/zola_hotspot_point][zola_hotspot_point x="75" y="65" title="Second"]<p>Two</p>[/zola_hotspot_point][/zola_hotspot][zola_form phone="1"][/zola_form][/zola_section]
<!-- /wp:shortcode -->` );

	const live = await ui.context.newPage();
	const errors = [];
	live.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await live.goto( fixture( 'publish', site.page ) );

	const box = live.locator( '#extra-test' );
	check( 'the new elements load their own stylesheet and script', 1 === await live.locator( 'link#zola-builder-extra-css' ).count() && 1 === await live.locator( 'script#zola-builder-extra-js' ).count() );
	check( 'price tables and a team member show', 2 === await box.locator( '.zola-el-price' ).count() && 1 === await box.locator( '.zola-el-price.is-featured' ).count() && 1 === await box.locator( '.zola-el-team__photo' ).count() );

	const tall = await box.locator( '.zola-el-price' ).evaluateAll( ( tables ) => tables.map( ( table ) => Math.round( table.getBoundingClientRect().height ) ) );
	check( 'price tables side by side are as tall as each other', tall[ 0 ] === tall[ 1 ], tall );

	const seconds = box.locator( '.zola-el-countdown [data-unit="seconds"]' );
	const first = await seconds.textContent();
	const ticked = await live.waitForFunction( ( was ) => was !== document.querySelector( '#extra-test .zola-el-countdown [data-unit="seconds"]' ).textContent, first, { timeout: 4000 } ).then( () => true, () => false );
	check( 'the countdown ticks', ticked && '1' === await box.locator( '.zola-el-countdown [data-unit="days"]' ).textContent() );

	const map = box.locator( '.zola-el-map' );
	check( 'the map waits for a click', 0 === await map.locator( 'iframe' ).count() );
	const start = map.locator( '.zola-el-map__start' );
	check( 'the map address is ready for the click', /^https:\/\/maps\.google\.com\/maps\?q=Bangkok/.test( await start.getAttribute( 'data-embed' ) ) );
	// The map service is never asked during tests: the frame gets an empty page instead.
	await start.evaluate( ( link ) => {
		link.dataset.embed = 'about:blank';
	} );
	const before = live.url();
	await start.click();
	check( 'a click loads the map in place', 'about:blank' === await map.locator( 'iframe' ).getAttribute( 'src' ) && before === live.url() );

	// Left, center and right, in a column whose own text is centered.
	const sides = [ 'left', 'center', 'right' ];
	const aligned = JSON.parse( fixture( 'page', 'Align test', '<!-- wp:shortcode -->\n[zola_section]' + sides.map( ( side ) => `[zola_row][zola_col align="center"][zola_countdown align="${ side }" date="${ soon }"]Started[/zola_countdown][zola_price_table align="${ side }" title="Plan" price="490" badge="New"][/zola_price_table][zola_team align="${ side }" id="${ site.image }" name="Ann" email="ann@example.com"][/zola_team][/zola_col][/zola_row]` ).join( '' ) + '[/zola_section]\n<!-- /wp:shortcode -->' ) );
	const other = await ui.context.newPage();
	await other.goto( aligned.url );
	const places = await other.evaluate( () => {
		// Where a part lies in its element: at the start, in the middle or at the end.
		const place = ( part, holder ) => {
			const range = document.createRange();
			range.selectNodeContents( part );
			const a = 'IMG' === part.tagName ? part.getBoundingClientRect() : range.getBoundingClientRect();
			const b = holder.getBoundingClientRect();
			const before = a.left - b.left;
			const after = b.right - a.right;
			return Math.abs( before - after ) < 2 ? 'center' : before < after ? 'left' : 'right';
		};
		const all = {};
		for ( const [ name, holder, parts ] of [ [ 'countdown', '.zola-el-countdown', [ '.zola-el-countdown__units' ] ], [ 'price', '.zola-el-price', [ '.zola-el-price__badge', '.zola-el-price__title', '.zola-el-price__amount' ] ], [ 'team', '.zola-el-team', [ '.zola-el-team__photo', '.zola-el-team__name', '.zola-el-team__links' ] ] ] ) {
			all[ name ] = [ ...document.querySelectorAll( holder ) ].map( ( node ) => [ ...new Set( parts.map( ( part ) => place( node.querySelector( part ), node ) ) ) ].join( '+' ) ).join();
		}
		return all;
	} );
	check( 'a countdown, a price table and a team member go left, center and right', Object.values( places ).every( ( found ) => sides.join() === found ), places );
	const held = await other.evaluate( () => [ ...document.querySelectorAll( '.zola-el-team' ) ].every( ( team ) => team.getBoundingClientRect().bottom <= team.closest( '.zola-el-col' ).getBoundingClientRect().bottom + 1 ) );
	check( 'a price table leaves room for what is under it in its column', held );
	await other.setViewportSize( { width: 1100, height: 1000 } );
	await other.screenshot( { path: path.join( output, 'extra-align.png' ), fullPage: true } );
	await other.close();

	const points = box.locator( '.zola-el-hotspot__point' );
	await points.nth( 0 ).locator( 'summary' ).click();
	await points.nth( 1 ).locator( 'summary' ).click();
	check( 'one hotspot card is open at a time', ! await points.nth( 0 ).evaluate( ( node ) => node.open ) && await points.nth( 1 ).evaluate( ( node ) => node.open ) );
	await live.keyboard.press( 'Escape' );
	check( 'Escape closes the card', ! await points.nth( 1 ).evaluate( ( node ) => node.open ) );

	// No mail is ever sent here: the first send fills the robot trap, the second goes out too quickly.
	const form = box.locator( 'form.zola-el-form' );
	const status = form.locator( '.zola-el-form__status' );
	const fill = async () => {
		await form.locator( '[name="name"]' ).fill( 'Test' );
		await form.locator( '[name="email"]' ).fill( 'test@example.invalid' );
		await form.locator( '[name="message"]' ).fill( 'Hello' );
	};
	await fill();
	await form.locator( '[name="website"]' ).evaluate( ( input ) => {
		input.value = 'robot';
	} );
	const address = live.url();
	await form.locator( 'button[type="submit"]' ).click();
	await status.filter( { hasText: /\S/ } ).waitFor();
	check( 'the form answers in place and empties itself', address === live.url() && /is-sent/.test( await status.getAttribute( 'class' ) ) && '' === await form.locator( '[name="message"]' ).inputValue() );
	// Only spaces as the message: refused before any mail, as too quick or as empty, whichever the server meets first.
	await live.reload();
	await fill();
	await form.locator( '[name="message"]' ).fill( '   ' );
	await form.locator( 'button[type="submit"]' ).click();
	await status.filter( { hasText: /\S/ } ).waitFor();
	const refused = [ t( 'That was very quick. Please wait a moment and send it again.' ), t( 'Please fill in your name, a valid email address and a message.' ) ];
	check( 'a refused message says why, in place', refused.includes( ( await status.textContent() ).trim() ) && /is-error/.test( await status.getAttribute( 'class' ) ), await status.textContent() );
	check( 'the hidden field stays out of reach', ! await form.locator( '[name="website"]' ).isVisible() || 1 >= ( await form.locator( '.zola-el-form__trap' ).boundingBox() ).width );

	await live.screenshot( { path: path.join( output, 'extra.png' ), fullPage: true } );
	await live.setViewportSize( { width: 390, height: 844 } );
	await live.screenshot( { path: path.join( output, 'extra-mobile.png' ), fullPage: true } );
	check( 'nothing is wider than a phone screen', await live.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth ) );
	check( 'no script errors on the page', 0 === errors.length, errors.join( '\n' ) );
	await live.close();
}
