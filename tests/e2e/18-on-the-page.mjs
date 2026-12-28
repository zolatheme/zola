import { t } from '../lib.mjs';

// Building on the page: the + between elements and in empty ones, the label while dragging, the Add panel's
// headings and the elements used last, the color picker, and the searches of the menus.
// A page of its own: the shared one holds what the other files left on it. Nothing here is saved.
export default async function ( ui, check ) {
	const page = await ui.context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	// A template shows one of these posts; the test page is given two to choose from.
	await page.addInitScript( () => {
		Object.defineProperty( window, 'ZolaBuilder', {
			configurable: true,
			get: () => undefined,
			set( value ) {
				value.samples = { chosen: 11, items: [ { id: 11, title: 'Newest post' }, { id: 12, title: 'Older $& post' } ] };
				Object.defineProperty( window, 'ZolaBuilder', { value, writable: true, configurable: true } );
			},
		} );
		// The headings as someone new to the editor finds them.
		window.localStorage.setItem( 'zola-builder-groups', '{}' );
		window.localStorage.removeItem( 'zola-builder-recent' );
	} );
	await page.goto( ui.site.builder );
	const frame = page.frameLocator( '.zb-preview' );
	await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
	const settled = async () => {
		await page.waitForTimeout( 260 );
		await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	};
	const palette = ( tag ) => page.locator( `.zb-element[data-tag="${ tag }"]` );
	const note = page.locator( '.zb-adding' );
	// The line itself has no height or width: its + is what can be seen.
	const near = frame.locator( '.zb-insert--near .zb-insert__btn' );
	const here = frame.locator( '.zb-insert--here .zb-insert__btn' );
	const upright = () => near.evaluate( ( node ) => node.parentNode.classList.contains( 'is-across' ) );
	await settled();

	/* ---------- the Add panel ---------- */
	await page.locator( '.zb-add-block' ).click();
	const open = () => page.locator( '#zb-pane-elements .zb-element-group[open]' ).evaluateAll( ( groups ) => groups.map( ( group ) => group.dataset.group ).join() );
	check( 'the most used headings are open, the others closed', 'layout,content' === await open(), await open() );
	check( 'nothing is listed as used lately yet', ! await page.locator( '[data-recent]' ).count() );
	await palette( 'zola_section' ).click();
	await settled();
	const section = frame.locator( '.zola-el-section[data-zb-id]' ).last();
	// A new section comes with a row of one column.
	const column = section.locator( '.zola-el-col[data-zb-id]' ).first();

	/* ---------- the + in an empty container ---------- */
	await column.locator( '> .zb-insert__btn' ).click();
	check( 'the + in an empty container says where things go', ( await note.textContent() ).includes( t( 'Adding to: %s' ).replace( '%s', '' ).trim() ) );
	await palette( 'zola_heading' ).click();
	await settled();
	check( 'and it goes in there', 1 === await column.locator( '.zola-el-heading' ).count() );
	check( 'an element inside: no + in the middle any more', ! await column.locator( '> .zb-insert__btn' ).count() );

	/* ---------- the + beside an element ---------- */
	const heading = section.locator( '.zola-el-heading' ).first();
	const edge = async ( element, x, y ) => {
		const box = await element.boundingBox();
		await page.mouse.move( box.x + box.width / 2, box.y + box.height / 2 );
		await page.mouse.move( box.x + ( x < 0 ? box.width + x : x ), box.y + ( y < 0 ? box.height + y : y ), { steps: 4 } );
		await page.waitForTimeout( 80 );
	};
	await heading.scrollIntoViewIfNeeded();
	await page.waitForTimeout( 500 );
	await edge( heading, 30, 2 );
	check( 'a line with a + shows at the edge of an element', await near.isVisible() && ! await upright() );
	await near.click();
	check( 'it opens the Add panel for that place', await page.locator( '.zb-inserter' ).isVisible() && ( await note.textContent() ).startsWith( t( 'Adding before: %s' ).split( '%s' )[ 0 ] ) );
	check( 'the place stays marked on the page', await here.isVisible() );
	check( 'the search is ready to type in', await page.locator( '.zb-inserter .zb-search' ).evaluate( ( node ) => node === document.activeElement ) );
	await palette( 'zola_text' ).click();
	await settled();
	const order = () => column.locator( '[data-zb-id]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => ( /zola-el-([a-z]+)/.exec( node.className ) || [] )[ 1 ] ).join() );
	check( 'the new element is before the other', 'text,heading' === await order(), await order() );
	await page.locator( '.zb-add-toggle' ).click();
	await palette( 'zola_divider' ).click();
	await settled();
	check( 'the next one goes after the one just added', 'text,divider,heading' === await order(), await order() );
	await edge( heading, 30, 2 );
	await near.click();
	await heading.click();
	check( 'choosing an element ends it', ! await note.isVisible() && ! await here.isVisible() );

	/* ---------- a row takes columns only ---------- */
	await page.locator( '.zb-add-toggle' ).click();
	await palette( 'zola_row' ).click();
	await settled();
	const columns = column.locator( '.zola-el-col[data-zb-id]' );
	const before = await columns.count();
	await columns.first().scrollIntoViewIfNeeded();
	await page.waitForTimeout( 500 );
	await edge( columns.first(), -2, 12 );
	check( 'between columns the line stands upright', await near.isVisible() && await upright() );
	await near.click();
	await settled();
	check( 'its + adds a column at once', before + 1 === await columns.count() && ! await page.locator( '.zb-inserter' ).isVisible() );

	/* ---------- used lately ---------- */
	await page.locator( '.zb-add-toggle' ).click();
	const lately = await page.locator( '[data-recent]' ).evaluateAll( ( items ) => items.map( ( item ) => item.dataset.recent ).join() );
	check( 'the elements used last are at the top, newest first', 'zola_row,zola_divider,zola_text,zola_heading,zola_section' === lately, lately );
	await page.locator( '.zb-element-group[data-group="media"] summary' ).click();
	await page.locator( '.zb-element-group[data-group="layout"] summary' ).click();
	await page.waitForTimeout( 100 );
	const kept = await page.evaluate( () => JSON.parse( window.localStorage.getItem( 'zola-builder-groups' ) ) );
	check( 'a heading opened or closed is remembered', true === kept.media && false === kept.layout, kept );
	const search = page.locator( '.zb-inserter .zb-search' );
	await search.fill( t( 'Divider' ) );
	check( 'a search looks under closed headings too', await palette( 'zola_divider' ).isVisible() && 1 === await page.locator( '.zb-element:visible' ).count() );
	await search.fill( '' );
	await page.waitForTimeout( 100 );
	check( 'and leaves them as they were', 'recent,content,media' === await open(), await open() );

	/* ---------- dragging ---------- */
	const label = page.locator( '.zb-drag-label' );
	const from = await page.locator( '[data-recent="zola_divider"]' ).boundingBox();
	await heading.scrollIntoViewIfNeeded();
	await page.waitForTimeout( 500 );
	const to = await heading.boundingBox();
	await page.mouse.move( from.x + 20, from.y + 20 );
	await page.mouse.down();
	await page.mouse.move( from.x + 40, from.y + 30, { steps: 4 } );
	await page.waitForTimeout( 60 );
	check( 'over nothing that takes it, the label only names what is dragged', t( 'Divider' ) === await label.textContent(), await label.textContent() );
	await page.mouse.move( to.x + 40, to.y + 4, { steps: 10 } );
	await page.mouse.move( to.x + 41, to.y + 5 );
	await page.waitForTimeout( 60 );
	const adds = t( 'Add %1$s to %2$s' ).replace( '%1$s', t( 'Divider' ) ).replace( '%2$s', t( 'Column' ) );
	check( 'the label by the pointer says where it would land', await label.isVisible() && adds === await label.textContent(), await label.textContent() );
	await page.mouse.up();
	await settled();
	check( 'dropped, the label is gone', ! await label.isVisible() && ( await order() ).startsWith( 'text,divider,divider,heading' ), await order() );

	/* ---------- layers ---------- */
	await page.locator( '.zb-back' ).click();
	const row = page.locator( '.zb-layer__row', { hasText: t( 'Heading' ) } ).last();
	await row.hover();
	check( 'a layer under the pointer marks its element on the page', await heading.evaluate( ( node ) => node.classList.contains( 'zb-hover' ) ) );
	await page.mouse.move( 900, 30 );
	check( 'and lets go of it', ! await frame.locator( '.zb-hover' ).count() );

	/* ---------- colors ---------- */
	await section.click( { position: { x: 4, y: 4 } } );
	const field = page.locator( '[data-field="bg"]' );
	const picker = page.locator( '.zb-picker' );
	const style = () => section.getAttribute( 'style' );
	check( 'without a color the button says so', ( await field.locator( '.zb-color' ).textContent() ).includes( t( 'No color' ) ) );
	await field.locator( '.zb-color' ).click();
	check( 'the picker offers the theme colors by name', 9 === await picker.locator( '.zb-swatch' ).count() );
	check( 'opacity waits for a color', await picker.locator( '.zb-fade' ).isDisabled() );
	await picker.locator( '.zb-swatch[data-color="accent"]' ).click();
	await picker.locator( '.zb-percent' ).fill( '40' );
	await settled();
	check( 'a see-through theme color stays tied to the theme', /color-mix\(in srgb,var\(--zola-accent,#[0-9a-f]+\) 40%,transparent\)/i.test( await style() ), await style() );
	check( 'the button names it with its opacity', /40%/.test( await field.locator( '.zb-color' ).textContent() ) );
	await picker.locator( '.zb-shade' ).click( { position: { x: 200, y: 20 } } );
	await settled();
	check( 'the shade area picks a color of its own, the opacity kept', /color-mix\(in srgb,#[0-9a-f]{6} 40%,transparent\)/i.test( await style() ), await style() );
	const first = await style();
	await page.keyboard.press( 'ArrowDown' );
	await page.keyboard.press( 'Shift+ArrowLeft' );
	await settled();
	check( 'the arrow keys move it', first !== await style() && await section.count() );
	await picker.locator( '.zb-hex' ).fill( '#nothex' );
	check( 'a hex that is not one is marked', 'true' === await picker.locator( '.zb-hex' ).getAttribute( 'aria-invalid' ) );
	await picker.locator( '.zb-hex' ).fill( '#1188cc' );
	await picker.locator( '.zb-percent' ).fill( '100' );
	await settled();
	check( 'fully opaque is stored as the plain color', ( await style() ).includes( 'background-color:#1188cc;' ), await style() );
	await page.keyboard.press( 'Escape' );
	check( 'Escape closes the picker and leaves the element chosen', ! await picker.isVisible() && await field.isVisible() );
	await field.locator( `[aria-label="${ t( 'Clear' ) }"]` ).click();
	await settled();
	check( 'the color can be cleared', ! /background-color/.test( await style() || '' ), await style() );
	await page.locator( '.zb-advanced summary', { hasText: t( 'Background' ) } ).click();
	await page.locator( '[data-field="overlay"] .zb-color' ).click();
	check( 'an overlay has an opacity of its own: none in its picker', await picker.isVisible() && ! await picker.locator( '.zb-fade' ).count() );
	await page.keyboard.press( 'Escape' );

	/* ---------- the searches ---------- */
	await page.locator( '.zb-doc' ).click();
	const find = page.locator( '#zb-docs .zb-search' );
	await find.fill( 'Builder te' );
	const found = page.locator( '#zb-docs .zb-menu__found .zb-menu__item' );
	await found.first().waitFor();
	check( 'the document menu finds a page by its title', 0 < await found.filter( { hasText: 'Builder test' } ).count() && 1 === await page.locator( '#zb-docs .zb-menu__found [aria-current="page"]' ).count() );
	await find.fill( 'no such title anywhere' );
	await page.waitForFunction( ( words ) => document.querySelector( '#zb-docs .zb-menu__none' ).textContent === words, t( 'Nothing has that name.' ) );
	check( 'it says when there is none', ! await found.count() );
	await find.fill( '' );
	check( 'an empty search shows the lists again', await page.locator( '#zb-docs .zb-menu__home' ).isVisible() );
	await page.keyboard.press( 'Escape' );

	await page.locator( '.zb-back' ).click();
	const sample = page.locator( 'button.zb-sample' );
	check( 'a template says what it is shown with', t( 'Preview: %s' ).replace( '%s', 'Newest post' ) === ( await sample.textContent() ).trim() );
	let asked = null;
	page.on( 'request', ( request ) => {
		if ( /\/preview(\?|$)/.test( request.url() ) && 'POST' === request.method() ) {
			asked = request.postDataJSON().sample;
		}
	} );
	await sample.click();
	await page.locator( '#zb-samples .zb-menu__item', { hasText: 'Older' } ).click();
	await settled();
	check( 'another can be picked from the list', 12 === asked && ( await sample.textContent() ).includes( 'Older $& post' ), asked );

	check( 'on the page: no script errors', ! errors.length, errors.join( '\n' ) );
	// Nothing was saved, so nothing is asked on leaving.
	await page.close();
}
