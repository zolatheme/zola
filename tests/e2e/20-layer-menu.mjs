import { fixture, t } from '../lib.mjs';

// SHOTS=<folder> keeps pictures of the menu, for showing the feature; never in the repo.
const shot = ( page, name, width = 640 ) => process.env.SHOTS ? page.screenshot( { path: process.env.SHOTS + '/' + name + '.png', clip: { x: 0, y: 60, width, height: 560 } } ) : null;

// The right-click menu of the layers list and of the page in the middle, on a page of its own. Nothing here is saved.
export default async function ( ui, check ) {
	const band = ( name ) => `[zola_section layer="${ name }"][zola_heading]Words of ${ name }[/zola_heading][/zola_section]`;
	const made = JSON.parse( fixture( 'page', 'Layer menu test', '<!-- wp:shortcode -->\n' + band( 'One' ) + band( 'Two' ) + '\n<!-- /wp:shortcode -->\n\n<!-- wp:paragraph -->\n<p>Made elsewhere</p>\n<!-- /wp:paragraph -->' ) );
	const page = await ui.context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( ui.site.builder.replace( /zola_builder=\d+/, 'zola_builder=' + made.id ) );
	await page.evaluate( () => window.localStorage.removeItem( 'zola-builder-clipboard' ) );
	const frame = page.frameLocator( '.zb-preview' );
	await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
	const settled = async () => {
		await page.waitForTimeout( 260 );
		await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	};
	await settled();

	const rows = page.locator( '.zb-layers > .zb-layer > .zb-layer__line .zb-layer__row' );
	const menu = page.locator( '.zb-menu--layer' );
	const item = ( label ) => menu.locator( '.zb-menu__item', { hasText: label } );
	const names = async () => ( await rows.locator( '.zb-layer__title' ).allTextContents() ).join( ' ' );
	const active = () => page.locator( '.zb-layer__row.is-active .zb-layer__title' ).textContent();
	const focused = () => page.evaluate( () => document.activeElement.querySelector( '.zb-menu__label' )?.textContent ?? document.activeElement.className );
	const right = ( index ) => rows.nth( index ).click( { button: 'right', position: { x: 120, y: 18 } } );
	const choose = async ( label ) => {
		await item( label ).click();
		await settled();
	};
	const other = ( await names() ).replace( 'One Two ', '' );

	/* ---------- opening it ---------- */
	await right( 1 );
	await page.waitForTimeout( 300 );
	const spot = await rows.nth( 1 ).boundingBox();
	const place = await menu.boundingBox();
	check( 'layer menu: a right click opens it at the pointer, and it stays open', !! place && Math.abs( place.x - spot.x - 120 ) < 2 && Math.abs( place.y - spot.y - 18 ) < 2, { spot, place } );
	check( 'layer menu: the layer is chosen and the list stays', 'Two' === await active() && await page.locator( '.zb-layers-view' ).isVisible() );
	check( 'layer menu: everything to manage a layer is in it', [ 'Rename', 'Copy', 'Paste', 'Duplicate', 'Move up', 'Move down', 'Hide on desktop', 'Save for reuse', 'Delete' ].map( t ).join() === ( await menu.locator( '.zb-menu__label' ).allTextContents() ).join(), await menu.locator( '.zb-menu__label' ).allTextContents() );
	check( 'layer menu: nothing to paste yet', await item( t( 'Paste' ) ).isDisabled() );
	await shot( page, 'layer-menu-1' );

	/* ---------- the commands ---------- */
	await choose( t( 'Duplicate' ) );
	check( 'layer menu: Duplicate puts a copy after it', 'One Two Two ' + other === await names() && ! await menu.isVisible(), await names() );
	await right( 0 );
	check( 'layer menu: the first layer cannot move up', await item( t( 'Move up' ) ).isDisabled() && ! await item( t( 'Move down' ) ).isDisabled() );
	await choose( t( 'Move down' ) );
	check( 'layer menu: Move down moves it one place', 'Two One Two ' + other === await names(), await names() );
	await right( 1 );
	await choose( t( 'Copy' ) );
	await right( 2 );
	await choose( t( 'Paste' ) );
	check( 'layer menu: Copy and Paste put it after the layer chosen, the list still there', 'Two One Two One ' + other === await names() && await page.locator( '.zb-layers-view' ).isVisible(), await names() );
	await right( 1 );
	await choose( t( 'Hide on desktop' ) );
	check( 'layer menu: Hide on desktop hides it on the size shown', 1 === await page.locator( '.zb-layer__row.is-hidden' ).count() );
	await right( 1 );
	check( 'layer menu: and is ticked from then on', 'true' === await item( t( 'Hide on desktop' ) ).getAttribute( 'aria-checked' ) );
	await shot( page, 'layer-menu-2' );
	await choose( t( 'Hide on desktop' ) );
	check( 'layer menu: once more shows it again', ! await page.locator( '.zb-layer__row.is-hidden' ).count() );
	await right( 0 );
	await item( t( 'Rename' ) ).click();
	await page.keyboard.type( 'Three' );
	await page.keyboard.press( 'Enter' );
	check( 'layer menu: Rename is ready to type', ( await names() ).startsWith( 'Three One ' ), await names() );

	/* ---------- the keyboard ---------- */
	await rows.nth( 0 ).focus();
	await page.keyboard.press( 'Shift+F10' );
	check( 'layer menu: Shift+F10 opens it at the first command', await menu.isVisible() && t( 'Rename' ) === await focused(), await focused() );
	await page.keyboard.press( 'ArrowUp' );
	const end = await focused();
	await page.keyboard.press( 'ArrowDown' );
	check( 'layer menu: the arrows go round', t( 'Delete' ) === end && t( 'Rename' ) === await focused(), end );
	await page.keyboard.press( 'Escape' );
	check( 'layer menu: Escape closes it, the layer still chosen and in focus', ! await menu.isVisible() && 'Three' === await active() && /zb-layer__row/.test( await focused() ), await focused() );
	await page.keyboard.press( 'Shift+F10' );
	await page.keyboard.press( 'End' );
	await page.keyboard.press( 'Enter' );
	await settled();
	check( 'layer menu: Delete takes it away', 'One Two One ' + other === await names(), await names() );
	await right( 0 );
	await page.keyboard.press( 'ControlOrMeta+d' );
	await settled();
	check( 'layer menu: a shortcut works while it is open', 'One One Two One ' + other === await names() && ! await menu.isVisible(), await names() );

	/* ---------- closing it, and content made elsewhere ---------- */
	await right( 1 );
	await page.mouse.click( 800, 30 );
	const elsewhere = await menu.isVisible();
	await right( 1 );
	await frame.locator( '.zola-el-heading' ).first().click();
	check( 'layer menu: a click elsewhere, or on the page, closes it', ! elsewhere && ! await menu.isVisible() );

	/* ---------- on the page ---------- */
	const options = page.locator( '.zb-inspector:not( .zb-styles )' );
	const heading = frame.locator( '.zola-el-heading' );
	const sections = frame.locator( '.zola-el-section' );
	check( 'page menu: the click before left the options open', await options.isVisible() );
	const middle = await sections.nth( 1 ).boundingBox();
	await page.mouse.click( middle.x + 200, middle.y + 8, { button: 'right' } );
	await page.waitForTimeout( 300 );
	const there = await menu.boundingBox();
	check( 'page menu: a right click on an element opens the menu at the pointer', !! there && Math.abs( there.x - middle.x - 200 ) < 2 && Math.abs( there.y - middle.y - 8 ) < 2, { middle, there } );
	check( 'page menu: it is for the element there, its options still in the side panel', 'One' === await menu.getAttribute( 'aria-label' ) && await options.isVisible(), await menu.getAttribute( 'aria-label' ) );
	check( 'page menu: the + of the edge near it is out of the way', ! await frame.locator( '.zb-insert--near .zb-insert__btn' ).isVisible() );
	await shot( page, 'page-menu', 1200 );
	const many = await sections.count();
	await choose( t( 'Duplicate' ) );
	check( 'page menu: Duplicate adds one to the page', many + 1 === await sections.count() );
	await heading.first().click( { button: 'right' } );
	await choose( t( 'Copy' ) );
	await page.locator( '.zb-back' ).click();
	await heading.nth( 1 ).click( { button: 'right' } );
	check( 'page menu: with the layers list open, the list stays', await page.locator( '.zb-layers-view' ).isVisible() );
	const words = await heading.count();
	await choose( t( 'Paste' ) );
	check( 'page menu: Paste adds it to the page', words + 1 === await heading.count() );
	await page.locator( '.zb-panel-toggle, [aria-controls="zb-sidebar"]' ).first().click();
	await heading.first().click( { button: 'right' } );
	await item( t( 'Rename' ) ).click();
	await page.keyboard.type( 'Big words' );
	await page.keyboard.press( 'Enter' );
	check( 'page menu: Rename brings the layers back, even inside a closed one, with the name ready to type', 'Big words' === await active() && await page.locator( '.zb-layers-view' ).isVisible(), await active() );
	await heading.first().click( { button: 'right' } );
	const typing = heading.nth( 1 );
	await typing.dblclick();
	await typing.click( { button: 'right' } );
	check( 'page menu: while text is typed the browser’s own menu shows', ! await menu.isVisible() && 'true' === await typing.getAttribute( 'contenteditable' ) );
	await page.keyboard.press( 'Escape' );
	await settled();
	await heading.first().click( { button: 'right' } );
	await page.mouse.move( 900, 500 );
	await page.mouse.wheel( 0, 60 );
	await page.waitForTimeout( 200 );
	check( 'page menu: scrolling the page closes it', ! await menu.isVisible() );
	await frame.locator( '.site-header' ).first().click( { button: 'right', position: { x: 5, y: 5 } } );
	check( 'page menu: none on the site’s own header', ! await menu.isVisible() );
	if ( await page.locator( '.zb-back' ).isVisible() ) {
		await page.locator( '.zb-back' ).click();
	}

	await page.setViewportSize( { width: 1600, height: 420 } );
	await rows.last().click( { button: 'right', position: { x: 120, y: 18 } } );
	const low = await menu.boundingBox();
	check( 'layer menu: near the bottom it stays on the screen', low.y >= 8 && low.y + low.height <= 412, low );
	check( 'layer menu: content made elsewhere can be moved, duplicated and deleted only', [ 'Paste', 'Duplicate', 'Move up', 'Move down', 'Delete' ].map( t ).join() === ( await menu.locator( '.zb-menu__label' ).allTextContents() ).join(), await menu.locator( '.zb-menu__label' ).allTextContents() );
	check( 'layer menu: no script errors', ! errors.length, errors );
	await page.close();
}
