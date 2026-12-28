// What elements can do: laid over, shown on conditions, kept in step as a Block, sliders and tabs, in Zola Builder and on the page.
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { check, dir } from '../lib.mjs';

export default async function ( browser ) {
	const run = ( mode ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'editing.php' ), mode ], { encoding: 'utf8' } );
	const made = JSON.parse( run( 'on' ) );
	const admin = await browser.newContext( { viewport: { width: 1440, height: 1000 } } );
	await admin.addCookies( made.cookies );
	const guest = await browser.newContext( { viewport: { width: 1200, height: 800 } } );
	try {
		await editor( admin, guest, made, run );
		await visitor( guest, made );
	} finally {
		await admin.close();
		await guest.close();
		run( 'off' );
	}
}

async function editor( admin, guest, made, run ) {
	const page = await admin.newPage();
	const errors = [];
	page.setDefaultTimeout( 5000 );
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	const frame = page.frameLocator( '.zb-preview' );
	const panel = page.locator( '.zb-inspector' );
	const drawn = async () => {
		// A change waits a moment before the page is asked for again.
		await page.waitForTimeout( 500 );
		await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	};
	const open = ( heading ) => panel.locator( 'summary', { hasText: heading } ).click();
	const save = async () => {
		await page.locator( '.zb-publish, .zb-save' ).locator( 'visible=true' ).first().click();
		await page.waitForFunction( () => document.querySelector( '.zb-save' ).disabled );
		return run( 'stored' );
	};
	const shot = async ( name ) => process.env.SHOTS && page.screenshot( { path: `${ process.env.SHOTS }/${ name }.png` } );

	await page.goto( made.builder );
	await frame.locator( '.zola-over' ).waitFor();
	await drawn();

	// Laid over its container: dragged, and moved with the arrow keys.
	const badge = frame.locator( '.zola-over' );
	await badge.click();
	const before = await badge.boundingBox();
	const at = [ before.x + before.width / 2, before.y + before.height / 2 ];
	await page.mouse.move( ...at );
	await page.mouse.down();
	await page.mouse.move( at[ 0 ] - 66, at[ 1 ] - 38, { steps: 6 } );
	await page.mouse.up();
	await drawn();
	const after = await badge.boundingBox();
	check( 'over: dragged, it follows eight pixels at a time', Math.abs( before.x - after.x - 64 ) < 2 && Math.abs( before.y - after.y - 40 ) < 2, [ before, after ] );
	await page.keyboard.press( 'Shift+ArrowLeft' );
	await page.keyboard.press( 'ArrowUp' );
	await drawn();
	const moved = await badge.boundingBox();
	check( 'over: the arrow keys move it, eight pixels with Shift', Math.abs( after.x - moved.x - 8 ) < 2 && Math.abs( after.y - moved.y - 1 ) < 2, [ after, moved ] );
	await open( 'Position' );
	check( 'over: the options say how far it is from its corner', '72px' === await panel.locator( '[data-field="place_x"] input' ).inputValue() && '41px' === await panel.locator( '[data-field="place_y"] input' ).inputValue() );
	await panel.locator( '[data-field="place"] .zb-choice' ).first().click();
	check( 'over: back in its place, the distances mean nothing and are not offered', ! await panel.locator( '[data-field="place_x"]' ).isVisible() );
	await panel.locator( '[data-field="place"] .zb-choice' ).nth( 1 ).click();
	await shot( 'editing-over' );

	// Conditions: one or another, and what is inside each.
	await open( 'Display conditions' );
	const when = panel.locator( '.zb-when' );
	const add = ( label ) => when.locator( '.zb-btn', { hasText: label } );
	await add( /^Add a condition|^Add/ ).first().click();
	const checks = when.locator( '.zb-when__check' );
	await checks.first().locator( 'select' ).nth( 1 ).selectOption( 'out' );
	await when.locator( '.zb-when__group .zb-btn' ).first().click();
	await checks.nth( 1 ).locator( 'select' ).first().selectOption( 'price' );
	await checks.nth( 1 ).locator( 'input' ).fill( '500' );
	await when.locator( ':scope > .zb-btn' ).click();
	check( 'conditions: "or" starts another group', 2 === await when.locator( '.zb-when__group' ).count() && await when.locator( '.zb-when__or' ).isVisible() );
	await when.locator( '.zb-when__group' ).nth( 1 ).locator( '.zb-icon-btn' ).click();
	check( 'conditions: a group goes with its last check', 1 === await when.locator( '.zb-when__group' ).count() );
	await shot( 'editing-conditions' );

	// A Synced Block is one element here: a click in it chooses it, and its words are not typed in.
	await frame.getByText( 'Talk to us today' ).click();
	check( 'synced: a click in it chooses the Block, whose name it shows', 'Synced Block' === await panel.locator( '.zb-inspector__head strong' ).textContent() && /: strip$/.test( await frame.locator( '.zb-tag--selected' ).textContent() ) );
	check( 'synced: nothing in it is an element of this page', 0 === await frame.locator( '.zola-el-synced :is([data-zb-id], [data-zb-inline])' ).count() );
	const [ original ] = await Promise.all( [ admin.waitForEvent( 'page' ), panel.locator( '.zb-field__tools a' ).click() ] );
	await original.frameLocator( '.zb-preview' ).getByText( 'Talk to us today' ).waitFor();
	check( 'synced: the original opens in a tab of its own', /zola_builder=\d+/.test( original.url() ) );
	await original.close();
	await panel.locator( '.zb-field__tools button' ).click();
	await drawn();
	check( 'synced: detached, its elements belong to the page', 'Section' === await panel.locator( '.zb-inspector__head strong' ).textContent() && 1 === await frame.locator( 'h2[data-zb-inline]', { hasText: 'Talk to us today' } ).count() && 0 === await frame.locator( '.zola-el-synced' ).count() );

	// Kept again, as a Block every page shows.
	await panel.locator( '[title="Save for reuse"]' ).click();
	const dialog = page.locator( '.zb-dialog' );
	check( 'reuse: a copy each time unless asked otherwise', await dialog.locator( '[value="copy"]' ).isChecked() );
	await dialog.locator( 'input[type="text"]' ).fill( 'Zola editing test: made here' );
	await dialog.locator( '[value="sync"]' ).check();
	await shot( 'editing-reuse' );
	await dialog.locator( '.zb-btn--primary' ).click();
	await frame.locator( '.zola-el-synced' ).waitFor();
	check( 'reuse: kept in step, the Block takes its place on the page', 'Synced Block' === await panel.locator( '.zb-inspector__head strong' ).textContent() && ! await dialog.count() );
	await page.keyboard.press( 'Control+z' );
	await drawn();
	check( 'reuse: one step back and the elements are there again', 0 === await frame.locator( '.zola-el-synced' ).count() );
	await page.keyboard.press( 'Control+Shift+z' );
	await frame.locator( '.zola-el-synced' ).waitFor();
	await page.locator( '.zb-add-toggle' ).click();
	await page.locator( '#zb-tab-sections' ).click();
	const listed = page.locator( '[data-synced] .zb-template__add' );
	check( 'reuse: the Add panel lists the Blocks', 3 <= await listed.count() );
	await listed.filter( { hasText: ': line' } ).click();
	await drawn();
	check( 'synced: a Block without sections of its own gets one around it on the page', 1 === await frame.locator( '.zola-el-section .zola-el-synced' ).count() );

	// Tabs: a click on a title opens that tab and chooses it.
	await frame.locator( '.zola-el-tabs__button' ).nth( 1 ).click();
	check( 'tabs: a click on a title chooses that tab and shows it', 'Two' === await panel.locator( '[data-field="title"] input' ).inputValue() && await frame.getByText( 'Second words' ).isVisible() );
	await panel.locator( '[data-field="title"] input' ).fill( 'Second' );
	await drawn();
	check( 'tabs: it stays open when the page is drawn again', await frame.getByText( 'Second words' ).isVisible() && 'true' === await frame.locator( '.zola-el-tabs__button' ).nth( 1 ).getAttribute( 'aria-selected' ) );

	// What a new element starts as.
	await page.locator( '.zb-add-toggle' ).click();
	await page.locator( '#zb-tab-elements' ).click();
	await page.locator( '#zb-inserter .zb-search' ).fill( 'slider' );
	await page.locator( '[data-tag="zola_slider"]' ).click();
	await drawn();
	check( 'starts: a new slider offers ready-made ones', 4 === await panel.locator( '.zb-start' ).count() );
	await panel.locator( '.zb-start' ).nth( 1 ).click();
	await drawn();
	const slider = frame.locator( '.zola-el-slider' ).last();
	const second = slider.locator( '.zola-el-slide' ).nth( 1 );
	await slider.locator( '.zola-el-slider__arrow--next' ).click();
	await page.waitForTimeout( 700 );
	check( 'slider: its arrows work while it is edited', await second.evaluate( ( node ) => Math.abs( node.getBoundingClientRect().left - node.parentNode.getBoundingClientRect().left ) < 3 ) );

	const stored = await save();
	check( 'editing: all of it is stored as options of the elements', [ '"placeX":"72px"', '"placeY":"41px"', '"showIf":"visitor out and price less 500"', 'wp:zola/synced {"block":', '"title":"Second"' ].every( ( part ) => stored.includes( part ) ) && ! stored.includes( 'Talk to us today' ), stored );
	check( 'editing: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();

	const view = await guest.newPage();
	await view.goto( made.edited );
	check( 'synced: visitors see the Block', await view.getByText( 'Talk to us today' ).isVisible() && await view.getByText( 'Call us on 02 123 4567' ).isVisible() );
	await view.close();
}

async function visitor( guest, made ) {
	const page = await guest.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( made.seen );
	const width = () => page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth );

	check( 'page: a list shown as a slider has its styles in the head', 1 === await page.locator( 'head #zola-builder-slider-inline-css' ).count() );
	const strip = page.locator( '.zola-el-gallery .zola-el-slider__track, .zola-el-slider--list .zola-el-slider__track' ).first();
	const box = await strip.boundingBox();
	await page.mouse.move( box.x + 700, box.y + 60 );
	await page.mouse.down();
	await page.mouse.move( box.x + 250, box.y + 60, { steps: 8 } );
	await page.mouse.up();
	await page.waitForTimeout( 700 );
	check( 'slider: dragged with the mouse, it stops at a slide', await strip.evaluate( ( node ) => node.scrollLeft > 100 && [ ...node.children ].some( ( one ) => Math.abs( one.getBoundingClientRect().left - node.getBoundingClientRect().left ) < 3 ) ) );

	const fade = page.locator( '.zola-el-slider', { hasText: 'Slide one' } );
	await fade.locator( '.zola-el-slider__dot' ).nth( 1 ).click();
	await page.waitForTimeout( 700 );
	check( 'slider: fading, one slide at a time shows', await fade.locator( '.zola-el-slide' ).evaluateAll( ( all ) => '0,1' === all.map( ( one ) => getComputedStyle( one ).opacity ).join() ) );

	const lefts = () => page.locator( 'p', { hasText: /^(Left|Right)$/ } ).evaluateAll( ( all ) => all.map( ( one ) => one.getBoundingClientRect() ).map( ( one ) => [ Math.round( one.left ), Math.round( one.top ) ] ) );
	const wide = await lefts();
	check( 'columns: in their order on wide screens', wide[ 0 ][ 0 ] < wide[ 1 ][ 0 ] && wide[ 0 ][ 1 ] === wide[ 1 ][ 1 ], wide );

	const image = page.locator( 'picture img' );
	const words = page.getByText( 'Words over it' );
	await image.scrollIntoViewIfNeeded();
	const faded = await words.evaluate( ( node ) => +getComputedStyle( node ).opacity );
	await image.hover();
	await page.waitForTimeout( 600 );
	check( 'image: its words show when it is pointed at', 0 === faded && 1 === await words.evaluate( ( node ) => +getComputedStyle( node ).opacity ), faded );

	const cards = page.locator( '.zola-el-col.zola-anim' );
	check( 'motion: hidden at once before it is in sight, not on the way out', '0,0,0' === ( await cards.evaluateAll( ( all ) => all.map( ( one ) => getComputedStyle( one ).opacity ) ) ).join() );
	await cards.first().scrollIntoViewIfNeeded();
	await page.waitForTimeout( 450 );
	const midway = await cards.evaluateAll( ( all ) => all.map( ( one ) => +getComputedStyle( one ).opacity ) );
	check( 'motion: the parts come one after another', midway[ 0 ] > midway[ 1 ] && midway[ 1 ] >= midway[ 2 ] && 0 === midway[ 2 ], midway );

	const data = ( await page.locator( 'script[type="application/ld+json"]' ).allTextContents() ).filter( ( one ) => one.includes( 'FAQPage' ) );
	check( 'accordion: questions and answers for search engines, once', 1 === data.length && 'Two days.' === JSON.parse( data[ 0 ] ).mainEntity[ 0 ].acceptedAnswer.text, data );
	check( 'synced: one with sections is as wide as the page', 1200 === Math.round( ( await page.locator( '.zola-el-synced.alignfull' ).boundingBox() ).width ) );
	check( 'page: nothing is wider than the screen', await width() <= 0 );

	await page.setViewportSize( { width: 390, height: 800 } );
	await page.goto( made.seen );
	const small = await lefts();
	check( 'columns: the other way round on phones', small[ 1 ][ 1 ] < small[ 0 ][ 1 ], small );
	await image.scrollIntoViewIfNeeded();
	await page.waitForFunction( () => document.querySelector( 'picture img' ).complete );
	const base = ( address ) => address.split( '/' ).pop().replace( /(-\d+x\d+)?\.\w+$/, '' );
	check( 'image: a picture of its own on phones', base( made.pictures[ 1 ] ) === base( await image.evaluate( ( node ) => node.currentSrc ) ) );
	check( 'page: nothing is wider than a phone', await width() <= 0 );
	check( 'page: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();
}
