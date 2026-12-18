import { fixture } from '../lib.mjs';

// The theme's Section block in the WordPress block editor. Icon Box, Testimonial,
// Counter and Call to Action are Zola Builder elements, not blocks.
export default async function ( ui, check ) {
	const { page, site } = ui;
	await page.goto( site.admin + 'post.php?action=edit&post=' + site.page );
	await page.waitForFunction( () => window.wp?.data?.select( 'core/block-editor' ) && window.wp.blocks.getBlockType( 'zola/section' ), null, { timeout: 60000 } );
	if ( await page.locator( '.components-modal__screen-overlay' ).count() ) {
		await page.keyboard.press( 'Escape' );
	}

	const listed = await page.evaluate( () => window.wp.blocks.getBlockTypes().filter( ( type ) => 'zola' === type.category ).map( ( type ) => type.name ) );
	check( 'the Section block is the only theme block', 1 === listed.length && 'zola/section' === listed[ 0 ], listed );

	await page.evaluate( () => {
		const { createBlock } = window.wp.blocks;
		window.wp.data.dispatch( 'core/block-editor' ).insertBlocks( createBlock( 'zola/section', {}, [ createBlock( 'core/paragraph', { content: 'Inside a section' } ) ] ) );
	} );
	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	await canvas.locator( '.wp-block-zola-section' ).waitFor( { timeout: 30000 } );
	check( 'the block shows in the editor', 1 === await canvas.locator( '[data-type="zola/section"]' ).count() );
	check( 'it reports no error', 0 === await canvas.locator( '.block-editor-warning' ).count() );

	await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );
	await page.waitForFunction( () => ! window.wp.data.select( 'core/editor' ).isSavingPost() && ! window.wp.data.select( 'core/editor' ).isEditedPostDirty() );
	const stored = fixture( 'content', site.page );
	check( 'the block is saved', stored.includes( '<!-- wp:zola/section' ), stored.slice( 0, 400 ) );

	const live = await ui.context.newPage();
	await live.goto( fixture( 'publish', site.page ) );
	check( 'the page shows what is inside it', await live.getByText( 'Inside a section', { exact: true } ).first().isVisible() );
	await live.close();
}
