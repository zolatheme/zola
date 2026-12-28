import { fixture, t } from '../lib.mjs';

// Making and publishing from the editor: the empty page's two ways to start, Save draft and Publish, a new page
// from the document menu, the homepage and the site's templates. The test user is an editor, so what only an
// administrator gets is given to the page, and those requests are answered here: the site's settings stay as they are.
export default async function ( ui, check ) {
	const { page, frame } = ui;
	ui.context.setDefaultTimeout( 10000 );
	const made = JSON.parse( fixture( 'draft', 'Zola builder draft' ) );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	const open = async ( target, url ) => {
		await target.goto( url );
		await target.frameLocator( '.zb-preview' ).locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
		await target.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	};

	await open( page, made.builder );
	const starts = frame.locator( '.zb-page-empty__btn' );
	await starts.first().waitFor();
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: `${ process.env.SHOTS }/empty.png` } );
	}
	check( 'an empty page asks how to start, in two ways', 2 === await starts.count() );
	await starts.nth( 1 ).click();
	const library = page.locator( '.zb-library' );
	const designs = library.frameLocator( 'iframe' );
	await designs.locator( '.zola-library__use' ).first().waitFor();
	const groups = library.locator( '.zb-library__group' );
	check( 'a design: the library opens on the first group, each design drawn', 'true' === await groups.first().getAttribute( 'aria-current' ) && await groups.first().locator( 'small' ).textContent() === String( await designs.locator( '.zola-library__card' ).count() ) && 0 < await designs.locator( '.zola-library__card .zola-el-section' ).count() );
	await library.locator( '[data-group="faq"]' ).click();
	await designs.locator( '[data-design^="faq"]' ).first().waitFor();
	check( 'library: another group shows its designs', 'true' === await library.locator( '[data-group="faq"]' ).getAttribute( 'aria-current' ) && 0 === await designs.locator( '[data-design^="hero"]' ).count() );
	await designs.locator( '[data-design^="faq"]' ).first().click();
	await ui.settled();
	check( 'library: a click adds the design and closes the library', 0 === await library.count() && 1 === await frame.locator( '.zola-el-section .zola-el-accordion' ).count() );
	await ui.undo();
	await starts.first().waitFor();
	await starts.nth( 0 ).click();
	check( 'an element: it opens on the elements', await page.locator( '#zb-pane-elements' ).isVisible() );

	const save = page.locator( '.zb-save' );
	const publish = page.locator( '.zb-publish' );
	check( 'a draft has Save draft and Publish, with nothing to save yet', t( 'Save draft' ) === await save.textContent() && t( 'Publish' ) === await publish.textContent() && await save.isDisabled() && await publish.isEnabled() );
	await page.locator( '.zb-element[data-tag="zola_heading"]' ).click();
	await save.click();
	await page.waitForFunction( () => document.querySelector( '.zb-save' ).disabled );
	check( 'Save draft keeps it a draft', 'draft' === fixture( 'status', String( made.id ) ).trim() );
	const preview = await page.locator( '.zb-preview-link' ).getAttribute( 'href' );
	await publish.click();
	await page.waitForFunction( () => document.querySelector( '.zb-publish' ).hidden );
	check( 'Publish publishes it, says so and leaves one Update button', 'publish' === fixture( 'status', String( made.id ) ).trim() && t( 'Update' ) === await save.textContent() && t( 'Published' ) === await page.locator( '.zb-status' ).textContent() && ! await publish.isVisible() );
	check( 'the preview link leads to the page visitors see', preview !== await page.locator( '.zb-preview-link' ).getAttribute( 'href' ) );

	// A new page from the document menu.
	await page.locator( '.zb-doc' ).click();
	await page.locator( '.zb-menu--docs .zb-menu__item', { hasText: t( 'Pages' ) } ).first().click();
	await page.locator( `.zb-menu__bar [aria-label="${ t( 'Add a page' ) }"]` ).click();
	const dialog = page.locator( '.zb-dialog' );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: `${ process.env.SHOTS }/new-page.png` } );
	}
	check( 'the + in the list of pages asks for a title', await dialog.isVisible() && 'zb-new-title' === await page.evaluate( () => document.activeElement.id ) );
	await page.keyboard.press( 'Escape' );
	await dialog.waitFor( { state: 'detached' } );
	check( 'Escape closes it', 0 === await dialog.count() );
	await page.locator( '.zb-doc' ).click();
	await page.locator( '.zb-menu--docs .zb-menu__item', { hasText: t( 'Pages' ) } ).first().click();
	await page.locator( `.zb-menu__bar [aria-label="${ t( 'Add a page' ) }"]` ).click();
	await dialog.locator( 'input' ).fill( 'Zola builder new page' );
	await Promise.all( [ page.waitForURL( ( url ) => url.searchParams.has( 'zola_builder' ) && url.searchParams.get( 'zola_builder' ) !== String( made.id ) ), dialog.locator( '.zb-btn--primary' ).click() ] );
	await frame.locator( '.zb-page-empty__btn' ).first().waitFor();
	check( 'it opens in the builder as an empty draft', 'Zola builder new page' === await page.locator( '.zb-doc__title' ).textContent() && await publish.isVisible() );
	check( 'an editor is not offered the homepage or the templates', 0 === await page.locator( '.zb-front' ).count() );

	// What an administrator has.
	const admin = await ui.context.newPage();
	admin.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	fixture( 'block' );
	const given = JSON.parse( fixture( 'manage', String( made.id ) ) );
	// On a site without a homepage of its own there would be nothing to ask.
	given.front.now = given.front.now || 'Old homepage';
	await admin.addInitScript( ( data ) => {
		Object.defineProperty( window, 'ZolaBuilder', {
			configurable: true,
			get: () => undefined,
			set( value ) {
				Object.defineProperty( window, 'ZolaBuilder', { value: Object.assign( value, data ), writable: true, configurable: true } );
			},
		} );
	}, given );
	const asked = [];
	const parts = ( change ) => given.documents.find( ( list ) => 'parts' === list.name ).items.map( ( part ) => 'search' === part.slot ? { ...part, ...change } : part );
	await admin.route( '**/zola/v1/builder/**', async ( route ) => {
		const body = route.request().postDataJSON();
		const url = route.request().url();
		const answer = ( json ) => route.fulfill( { status: 200, contentType: 'application/json', body: JSON.stringify( json ) } );
		if ( /\/templates/.test( url ) ) {
			asked.push( body );
			const own = { title: 'My search page', url: '#', current: false, draft: false };
			return answer( { url: '', parts: parts( 'use' === body.do ? { own, part: own.title, url: '#', empty: false } : {} ) } );
		}
		if ( /\/front/.test( url ) ) {
			asked.push( { front: true } );
			return answer( { front: { is: true, now: 'Zola builder draft' } } );
		}
		if ( /\/find/.test( url ) && 'targets' === body.what ) {
			asked.push( body );
			return answer( { items: [ { target: 'term-7', title: 'News', kind: 'Category' } ] } );
		}
		return route.continue();
	} );
	const dialogs = [];
	admin.on( 'dialog', ( box ) => {
		dialogs.push( box.message() );
		box.accept();
	} );
	await open( admin, made.builder );
	await admin.locator( '.zb-settings-toggle' ).click();
	await admin.locator( '.zb-front' ).click();
	await admin.waitForFunction( ( words ) => words === document.querySelector( '.zb-status' ).textContent, t( 'This page is the homepage now' ) );
	check( 'Set as homepage asks first, naming the page it replaces', 1 === dialogs.length && dialogs[ 0 ].includes( given.front.now ) && asked.some( ( one ) => one.front ) );
	await admin.locator( '.zb-settings-toggle' ).click();
	check( 'then it says this is the homepage', t( 'This is the homepage' ) === await admin.locator( '.zb-front .zb-menu__label' ).textContent() && await admin.locator( '.zb-front' ).isDisabled() );
	await admin.keyboard.press( 'Escape' );

	const menu = admin.locator( '.zb-menu--docs' );
	const templates = async () => {
		await admin.locator( '.zb-doc' ).click();
		await menu.locator( '.zb-menu__home .zb-menu__item', { hasText: t( 'Site templates' ) } ).click();
	};
	await templates();
	if ( process.env.SHOTS ) {
		await admin.screenshot( { path: `${ process.env.SHOTS }/parts.png` } );
	}
	check( 'the menu lists every part of the site', await menu.locator( '.zb-menu__list > *' ).count() === parts( {} ).length );
	await menu.locator( '.zb-menu__list .zb-menu__item', { hasText: t( 'Search results' ) } ).click();
	if ( process.env.SHOTS ) {
		await admin.screenshot( { path: `${ process.env.SHOTS }/part-empty.png` } );
	}
	check( 'a part without a template offers to make one or to use a Block', await menu.locator( '.zb-part-make' ).isVisible() && await menu.locator( '.zb-part-choose' ).isVisible() );
	await menu.locator( '.zb-part-choose' ).click();
	await menu.locator( '.zb-menu__list .zb-menu__item' ).first().click();
	await menu.locator( '.zb-menu__row', { hasText: 'My search page' } ).waitFor();
	const used = asked.find( ( one ) => 'use' === one.do );
	check( 'the Block chosen is used and shown as the template', used && 'search' === used.slot && 0 < used.block );
	await menu.locator( '.zb-menu__row .zb-icon-btn' ).click();
	await menu.locator( '.zb-part-make' ).waitFor();
	check( 'and it can be stopped again, after a question', asked.some( ( one ) => 'stop' === one.do && 'search' === one.slot ) && dialogs[ dialogs.length - 1 ].includes( 'My search page' ) );
	if ( process.env.SHOTS ) {
		await admin.screenshot( { path: `${ process.env.SHOTS }/part.png` } );
	}
	await admin.keyboard.press( 'Escape' );
	await templates();
	await menu.locator( '.zb-menu__list .zb-menu__item', { hasText: t( 'Single post' ) } ).click();
	await menu.locator( '.zb-menu__sub .zb-search' ).fill( 'new' );
	await menu.locator( '.zb-menu__sub .zb-menu__item', { hasText: 'News' } ).click();
	await admin.waitForTimeout( 100 );
	check( 'a template for one category is found by its name and made', asked.some( ( one ) => 'targets' === one.what && 'single' === one.slot ) && asked.some( ( one ) => 'make' === one.do && 'term-7' === one.target && 'single' === one.slot ) );
	await admin.close();
	ui.context.setDefaultTimeout( 30000 );
	check( 'no errors on the way', 0 === errors.length, errors.join( ' | ' ) );
}
