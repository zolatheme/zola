import { fixture } from '../lib.mjs';

// Adding, dragging, typing, undo, saving and conflicts.
export default async function ( ui, check ) {
	const { page, frame, site } = ui;
	await ui.open();
	check( 'existing content is shown', await frame.getByText( 'Existing paragraph' ).isVisible() );

	await ui.add( 'zola_row' );
	check( 'a row is wrapped in a section', 2 === await frame.locator( '.zola-el-section > .zola-el-section__inner > .zola-el-row > .zola-el-col' ).count() );

	await ui.tab( 0 );
	await ui.drag( ui.palette( 'zola_text' ), frame.locator( '.zola-el-col' ).first() );
	check( 'an element is dropped into the first column', 1 === await frame.locator( '.zola-el-col:nth-child(1) .zola-el-text' ).count() );
	await ui.tab( 0 );
	await ui.drag( ui.palette( 'zola_button' ), frame.locator( '.zola-el-col' ).nth( 1 ) );
	await ui.drag( frame.locator( '.zola-el-button' ), frame.locator( '.zola-el-col:nth-child(1) .zola-el-text' ), 0.9 );
	check( 'an element moves between columns', 1 === await frame.locator( '.zola-el-col:nth-child(1) .zola-el-text ~ * , .zola-el-col:nth-child(1) .zola-el-text + .zola-el-button' ).count() );

	await frame.locator( '.zola-el-text p' ).dblclick();
	await page.keyboard.press( 'ControlOrMeta+a' );
	await page.keyboard.type( 'Typed on the page' );
	await page.locator( '.zb-status' ).click();
	await ui.settled();
	check( 'text is edited on the page', await frame.getByText( 'Typed on the page' ).isVisible() );
	await ui.undo();
	check( 'undo brings the old text back', 0 === await frame.getByText( 'Typed on the page' ).count() );
	await page.keyboard.press( 'ControlOrMeta+Shift+z' );
	await ui.settled();
	check( 'redo applies it again', 1 === await frame.getByText( 'Typed on the page' ).count() );

	const stored = await ui.save();
	check( 'the page is stored, existing content first', /^<!-- wp:paragraph -->[\s\S]*<!-- wp:shortcode -->\n\[zola_section\]\[zola_row\]/.test( stored ) && stored.includes( 'Typed on the page' ), stored );

	const inEditor = ( await frame.locator( '.zola-el-section' ).innerText() ).trim();
	const live = await ui.context.newPage();
	await live.goto( site.view );
	check( 'the live page shows the same', ( await live.locator( '.zola-el-section' ).innerText() ).trim() === inEditor );
	check( 'the live page has no editor markup', 0 === await live.locator( '[data-zb-id]' ).count() );
	await live.close();

	// Somebody else changes the page.
	fixture( 'append', site.page, "\n\n<!-- wp:paragraph -->\n<p>From elsewhere</p>\n<!-- /wp:paragraph -->" );
	await ui.add( 'zola_section' );
	let question = '';
	page.once( 'dialog', ( dialog ) => {
		question = dialog.message();
		dialog.dismiss();
	} );
	await page.locator( '.zb-btn--primary' ).click();
	await page.waitForTimeout( 1500 );
	check( 'a change made elsewhere is noticed', '' !== question && fixture( 'content', site.page ).includes( 'From elsewhere' ) );
	page.once( 'dialog', ( dialog ) => dialog.accept() );
	check( 'it is overwritten only after asking', ! ( await ui.save() ).includes( 'From elsewhere' ) );

	// An expired nonce is renewed.
	await page.route( '**/wp-json/zola/**', ( route ) => route.continue( { headers: { ...route.request().headers(), 'x-wp-nonce': 'expired' } } ), { times: 1 } );
	await ui.add( 'zola_text' );
	check( 'an expired session key is renewed', ! await page.locator( '.zb-status.is-error' ).count() );
	await ui.save();

	const visitor = await ui.page.context().browser().newContext( { ignoreHTTPSErrors: true } );
	const response = await visitor.request.get( site.builder );
	check( 'visitors cannot open the builder', 403 === response.status(), response.status() );
	await visitor.close();
}
