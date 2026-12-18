import { fixture } from '../lib.mjs';

// The theme's blocks in the WordPress block editor.
export default async function ( ui, check ) {
	const { page, site } = ui;
	await page.goto( site.admin + 'post.php?action=edit&post=' + site.page );
	await page.waitForFunction( () => window.wp?.data?.select( 'core/block-editor' ) && window.wp.blocks.getBlockType( 'zola/counter' ), null, { timeout: 60000 } );
	if ( await page.locator( '.components-modal__screen-overlay' ).count() ) {
		await page.keyboard.press( 'Escape' );
	}

	const blocks = {
		'zola/section': { innerBlocks: [ [ 'core/paragraph', { content: 'Inside a section' } ] ] },
		'zola/icon-box': { title: 'Icon box title', text: 'Icon box text' },
		'zola/testimonial': { quote: 'A kind quote', authorName: 'A customer', rating: 4 },
		'zola/call-to-action': { heading: 'Act now', primaryText: 'Go', primaryUrl: '#' },
		'zola/counter': { number: '42', label: 'Counted' },
	};
	const listed = await page.evaluate( () => window.wp.blocks.getBlockTypes().filter( ( type ) => 'zola' === type.category ).map( ( type ) => type.name ) );
	check( 'the five theme blocks are registered', Object.keys( blocks ).every( ( name ) => listed.includes( name ) ), listed );

	await page.evaluate( ( list ) => {
		const { createBlock } = window.wp.blocks;
		Object.entries( list ).forEach( ( [ name, attributes ] ) => {
			const { innerBlocks = [], ...rest } = attributes;
			window.wp.data.dispatch( 'core/block-editor' ).insertBlocks( createBlock( name, rest, innerBlocks.map( ( inner ) => createBlock( ...inner ) ) ) );
		} );
	}, blocks );
	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	await canvas.locator( '.wp-block-zola-counter' ).waitFor( { timeout: 30000 } );
	check( 'each block shows in the editor', 5 === await canvas.locator( '[data-type^="zola/"]' ).count() );
	check( 'no block reports an error', 0 === await canvas.locator( '.block-editor-warning' ).count() );

	await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );
	await page.waitForFunction( () => ! window.wp.data.select( 'core/editor' ).isSavingPost() && ! window.wp.data.select( 'core/editor' ).isEditedPostDirty() );
	const stored = fixture( 'content', site.page );
	check( 'the blocks are saved', Object.keys( blocks ).every( ( name ) => stored.includes( '<!-- wp:' + name ) ), stored.slice( 0, 400 ) );

	const live = await ui.context.newPage();
	await live.goto( fixture( 'publish', site.page ) );
	for ( const text of [ 'Inside a section', 'Icon box title', 'A kind quote', 'Act now', 'Counted' ] ) {
		check( `the page shows “${ text }”`, await live.getByText( text, { exact: true } ).first().isVisible() );
	}
	await live.close();
}
