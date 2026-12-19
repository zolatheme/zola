import { fixture } from '../lib.mjs';

// SHOTS=<folder> keeps pictures of the steps, for showing the feature; never in the repo.
const shot = ( page, name, options = {} ) => process.env.SHOTS ? page.screenshot( { path: process.env.SHOTS + '/' + name + '.png', ...options } ) : null;

// The header of one page: chosen in the builder's page settings, shown in the preview at once,
// saved with the page, and on the live page lying over a dark first section in light text until scrolled.
export default async function ( ui, check ) {
	const hero = '<!-- wp:shortcode -->\n[zola_section bg="#101828" color="#ffffff" padding="120px"][zola_heading level="1"]A dark first section[/zola_heading][/zola_section][zola_section][zola_text]<p>' + 'Words to scroll past. '.repeat( 400 ) + '</p>[/zola_text][/zola_section]\n<!-- /wp:shortcode -->';
	const made = JSON.parse( fixture( 'page', 'Header test', hero ) );
	fixture( 'template', String( made.id ), 'template-full-width.php' );
	const page = await ui.context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );

	// The live page before any choice: a solid header, the content below it.
	await page.goto( made.url );
	const header = page.locator( '[data-site-header]' );
	check( 'page header: solid by default on a page that is not the home page', /site-header--solid/.test( await header.getAttribute( 'class' ) ) );

	// In the builder: transparent, text left automatic.
	await page.goto( ui.site.builder.replace( /zola_builder=\d+/, 'zola_builder=' + made.id ) );
	const frame = page.frameLocator( '.zb-preview' );
	await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
	await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	await page.locator( '.zb-settings-toggle' ).click();
	const style = page.locator( 'select.zb-page-header[data-key="style"]' );
	const text = page.locator( 'select.zb-page-header[data-key="text"]' );
	check( 'page header: the page settings offer the header and its text', await style.isVisible() && await text.isVisible() && '' === await style.inputValue() );
	await style.selectOption( 'overlay' );
	const previewClass = await headerAfterReload( page, 'zola_builder_header_style=overlay' );
	await page.waitForTimeout( 400 );
	await shot( page, 'header-1-builder-settings' );
	check( 'page header: the preview shows it transparent, light over the dark section, before saving', /site-header--overlay/.test( previewClass ) && /site-header--over-light/.test( previewClass ), previewClass );
	await page.keyboard.press( 'Escape' );
	const saved = page.waitForResponse( ( response ) => /\/builder\/\d+\/save/.test( response.url() ) );
	await page.locator( '.zb-btn--primary' ).first().click();
	check( 'page header: saving sends the choice', 'overlay' === ( await saved ).request().postDataJSON().header_style );
	check( 'page header: saving keeps the choice, text left automatic', '"overlay"' === fixture( 'meta', String( made.id ), '_zola_header_style' ) && '""' === fixture( 'meta', String( made.id ), '_zola_header_text' ) );

	// The live page: over the section, light, the section at the very top; solid and dark once scrolled.
	await page.goto( made.url );
	const live = await header.getAttribute( 'class' );
	const color = () => header.evaluate( ( node ) => getComputedStyle( node ).color );
	const first = await page.locator( '.zola-el-section' ).first().boundingBox();
	const top = await header.boundingBox();
	check( 'page header: the live page lies the header over its dark first section in light text', /site-header--overlay/.test( live ) && /site-header--over-light/.test( live ) && 'rgb(255, 255, 255)' === await color() && Math.abs( first.y - top.y ) < 2, { live, first, top } );
	await shot( page, 'header-2-live-top' );
	await page.mouse.wheel( 0, 1500 );
	await page.waitForFunction( () => document.querySelector( '[data-site-header]' ).classList.contains( 'is-scrolled' ) );
	await page.waitForTimeout( 400 );
	await shot( page, 'header-3-live-scrolled' );
	check( 'page header: once scrolled it is solid with the site’s own dark text', 'rgb(255, 255, 255)' !== await color() );

	// Dark text chosen by hand wins over the section.
	await page.goto( ui.site.builder.replace( /zola_builder=\d+/, 'zola_builder=' + made.id ) );
	await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
	await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	await page.locator( '.zb-settings-toggle' ).click();
	check( 'page header: the builder opens with the saved choice', 'overlay' === await style.inputValue() );
	await text.selectOption( 'dark' );
	const darkClass = await headerAfterReload( page, 'zola_builder_header_text=dark' );
	check( 'page header: dark text chosen by hand shows in the preview', /site-header--over-dark/.test( darkClass ), darkClass );
	if ( process.env.SHOTS ) {
		// The box in the post editor.
		await page.goto( ui.site.admin + 'post.php?post=' + made.id + '&action=edit' );
		await page.waitForTimeout( 3000 );
		await page.keyboard.press( 'Escape' );
		const box = page.locator( '#zola-page-header' );
		if ( await box.count() ) {
			await box.scrollIntoViewIfNeeded();
			await shot( page, 'header-4-post-editor-box' );
		}
	}
	check( 'page header: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();
}

/** The preview's header classes once the frame has loaded the address with the given setting. */
async function headerAfterReload( page, setting ) {
	const handle = await page.waitForFunction( ( wanted ) => {
		const frame = document.querySelector( '.zb-preview' );
		const doc = frame && frame.contentDocument;
		const header = doc && doc.location.href.includes( wanted ) && 'complete' === doc.readyState ? doc.querySelector( '[data-site-header]' ) : null;
		return header ? header.className : false;
	}, setting, { timeout: 20000 } );
	return handle.jsonValue();
}
