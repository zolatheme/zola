import { fixture, t } from '../lib.mjs';

// A page stored the older way, as shortcodes: opened, changed, saved, seen by a visitor, then opened in the block editor.
export default async function ( ui, check ) {
	const old = '<!-- wp:shortcode -->\n[zola_section][zola_row][zola_col span="6"][zola_heading]Left words[/zola_heading][/zola_col][zola_col span="6" span_m="12"][zola_text]<p>First line</p>\n<p>Second line</p>[/zola_text][/zola_col][/zola_row][zola_accordion][zola_accordion_item title="A &quot;question&quot; -- &lt; &amp;"][zola_text]<p>Its answer</p>[/zola_text][/zola_accordion_item][/zola_accordion][zola_html]<pre>one\n\n\n   two</pre>[/zola_html][zola_button link="#a"]Go[/zola_button][/zola_section]\n<!-- /wp:shortcode -->';
	const made = JSON.parse( fixture( 'page', 'Stored form test', old ) );
	const content = () => fixture( 'content', made.id ).trim();
	const live = await ui.context.newPage();
	const seen = async () => {
		await live.goto( ui.site.home + '?page_id=' + made.id );
		return ( await live.locator( '.zola-el-section' ).evaluateAll( ( sections ) => sections.map( ( section ) => section.outerHTML ).join( '' ) ) ).replace( /-\d+/g, '-N' );
	};
	const before = await seen();

	const page = await ui.context.newPage();
	const errors = [];
	// Leaving the block editor early stops the browser's own fade between screens, which is no error of a script.
	page.on( 'pageerror', ( error ) => /ViewTransition opt-in disabled/.test( error ) || errors.push( String( error ) ) );
	const frame = page.frameLocator( '.zb-preview' );
	const settled = async () => {
		await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
		await page.waitForTimeout( 260 );
		await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	};
	await page.goto( ui.site.builder.replace( /zola_builder=\d+/, 'zola_builder=' + made.id ) );
	await settled();
	const save = page.locator( '.zb-save' );
	check( 'stored: opening an old page changes nothing, so there is nothing to save', await save.isDisabled() && old === content(), content() );

	const heading = frame.locator( '.zola-el-heading' ).first();
	await heading.dblclick();
	await page.keyboard.press( 'ControlOrMeta+a' );
	await page.keyboard.type( 'New words' );
	await page.keyboard.press( 'Escape' );
	await settled();
	await save.click();
	await page.waitForFunction( () => document.querySelector( '.zb-save' ).disabled && ! /…$/.test( document.querySelector( '.zb-status' ).textContent ) );
	const stored = content();
	const wanted = `<!-- wp:zola/section -->
	<!-- wp:zola/row -->
		<!-- wp:zola/col {"span":6} -->
			<!-- wp:zola/heading -->
			<h2>New words</h2>
			<!-- /wp:zola/heading -->
		<!-- /wp:zola/col -->
		<!-- wp:zola/col {"span":{"lg":6,"sm":12}} -->
			<!-- wp:zola/text -->
			<p>First line</p>
			<p>Second line</p>
			<!-- /wp:zola/text -->
		<!-- /wp:zola/col -->
	<!-- /wp:zola/row -->
	<!-- wp:zola/accordion -->
		<!-- wp:zola/accordion-item {"title":"A \\u0022question\\u0022 \\u002d\\u002d \\u0026lt; \\u0026amp;"} -->
			<!-- wp:zola/text -->
			<p>Its answer</p>
			<!-- /wp:zola/text -->
		<!-- /wp:zola/accordion-item -->
	<!-- /wp:zola/accordion -->
	<!-- wp:zola/html -->
	<pre>one
 
 
   two</pre>
	<!-- /wp:zola/html -->
	<!-- wp:zola/button -->
	<a href="#a">Go</a>
	<!-- /wp:zola/button -->
<!-- /wp:zola/section -->`;
	check( 'stored: saved, it is written as nested blocks', wanted === stored, stored );
	const after = await seen();
	check( 'stored: visitors see the same page, but for the words changed', '' !== before && before.replace( 'Left words', 'New words' ) === after, { before, after } );
	check( 'stored: nothing of how it is stored shows on the page', ! /wp:zola|\[\/?zola_/.test( await live.locator( 'main' ).innerHTML() ) );
	await page.reload();
	await settled();
	check( 'stored: it opens again with every element', 1 === await frame.locator( '.zola-el-heading', { hasText: 'New words' } ).count() && 2 === await frame.locator( '.zola-el-text' ).count() && await save.isDisabled() );

	// The block editor does not know these blocks: it shows what they are, leaves them alone, and leads to the builder.
	await page.goto( ui.site.admin + 'post.php?action=edit&post=' + made.id );
	await page.waitForFunction( () => window.wp?.data?.select( 'core/block-editor' )?.getBlocks().length, null, { timeout: 60000 } );
	await page.evaluate( () => window.wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false ) );
	const canvas = ( await page.locator( 'iframe[name="editor-canvas"]' ).count() ) ? page.frameLocator( 'iframe[name="editor-canvas"]' ) : page;
	const card = canvas.locator( '[data-type="core/missing"]' );
	await card.locator( '.components-placeholder' ).waitFor();
	const shown = await card.innerText();
	check( 'stored: the block editor names the section, shows its first words and the way to the builder', 1 === await card.count() && shown.includes( t( 'Section' ) ) && shown.includes( 'New words First line Second line Its answer' ) && 1 === await card.getByRole( 'button', { name: t( 'Edit with Zola Builder' ) } ).count() && 0 === await canvas.locator( '.block-editor-warning' ).count(), shown );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/block-editor.png' } );
	}

	// Another block added and saved there, which writes the section anew as well.
	await page.evaluate( async () => {
		const { createBlock } = window.wp.blocks;
		window.wp.data.dispatch( 'core/block-editor' ).insertBlocks( createBlock( 'core/paragraph', { content: 'From the block editor' } ), 1 );
		await window.wp.data.dispatch( 'core/editor' ).savePost();
	} );
	const mixed = content();
	check( 'stored: saved there, the section is still whole', /^<!-- wp:zola\/section -->[\s\S]*<!-- \/wp:zola\/section -->\s+<!-- wp:paragraph -->/.test( mixed ), mixed );
	const both = await seen();
	const flat = ( markup ) => markup.replace( /\s+/g, '' );
	check( 'stored: and looks the same to visitors, code included', flat( after ) === flat( both ) && 'one\n\n\n   two' === await live.locator( '.zola-el-html pre' ).textContent() && 1 === await live.getByText( 'From the block editor' ).count(), both );

	await card.getByRole( 'button', { name: t( 'Edit with Zola Builder' ) } ).click();
	await page.waitForURL( /zola_builder=/ );
	await settled();
	check( 'stored: the button opens the builder, with everything in it', 1 === await frame.locator( '.zola-el-heading', { hasText: 'New words' } ).count() && 1 === await frame.getByText( 'From the block editor' ).count() && await save.isDisabled() );
	check( 'stored: no script errors on the way', ! errors.length, errors );
	await page.close();
	await live.close();
}
