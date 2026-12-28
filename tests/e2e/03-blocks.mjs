import { fixture, t } from '../lib.mjs';

// Saved Blocks in the builder, and the button in the block editor.
export default async function ( ui, check ) {
	const { page, frame, site } = ui;
	const block = JSON.parse( fixture( 'block' ) );

	await page.goto( block.builder );
	await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
	await ui.settled();
	check( 'a saved Block opens with the site around it', 1 === await frame.locator( 'header' ).count() && 0 === await page.locator( '.zb-menu__item', { hasText: t( 'View page' ) } ).count() );
	await ui.tab( 1 );
	await page.locator( '[data-template="stats"]' ).click();
	await ui.settled();
	const stored = await ui.save( block.id );
	check( 'the Block is stored', stored.includes( '<!-- wp:zola/counter' ) && stored.startsWith( '<!-- wp:zola/section' ), stored );

	// Used on a page through its shortcode, the elements render instead of showing as text.
	fixture( 'append', site.page, '\n\n<!-- wp:shortcode -->\n[zola_block id="zola-builder-test-block"]\n<!-- /wp:shortcode -->' );
	const live = await ui.context.newPage();
	await live.goto( fixture( 'publish', site.page ) );
	const counters = live.locator( '.zola-counter' );
	check( 'a Block made in the builder renders where it is used', 1 === await live.locator( '.zola-counter', { hasText: t( 'Years of experience' ) } ).count() && ! ( await live.content() ).includes( 'zola/counter' ) );
	check( 'its styles load', 'flex' === await counters.first().evaluate( ( node ) => getComputedStyle( node ).display ) );
	await live.close();

	// The block editor offers the builder.
	await page.goto( site.admin + 'post.php?action=edit&post=' + site.page );
	const button = page.locator( '.zola-builder-launch button' );
	await button.waitFor( { timeout: 60000 } );
	check( 'the block editor has an Edit with Zola Builder button', /Zola Builder/.test( await button.textContent() ) );
	// The welcome guide opens on a first visit.
	if ( await page.locator( '.components-modal__screen-overlay' ).count() ) {
		await page.keyboard.press( 'Escape' );
	}
	await button.click();
	await page.waitForURL( /zola_builder=/ );
	check( 'it opens the builder', true );
}
