import { fixture, t } from '../lib.mjs';

// What search engines and speed tests look at: one main heading, share tags, tap targets and motion.
export default async function ( ui, check ) {
	const { page, frame, site } = ui;

	// The editor says when a page has no main heading, or more than one.
	await ui.open();
	const note = page.locator( '.zb-headings' );
	const headings = () => frame.locator( 'h1' ).count();
	const start = await headings();
	check( 'the heading note matches the page', 1 === start ? await note.isHidden() : await note.isVisible(), String( start ) );
	await ui.add( 'zola_heading' );
	await ui.field( 'level' ).locator( 'select' ).selectOption( '1' );
	await ui.settled();
	const many = await headings();
	check( 'a second main heading is pointed out', start + 1 === many && await note.isVisible() && t( 'This page has %d main headings (H1). Keep one and set the others to H2.' ).replace( '%d', many ) === await note.textContent(), await note.textContent() );
	check( 'the note never gets in the way of the page', 'none' === await note.evaluate( ( node ) => getComputedStyle( node ).pointerEvents ) );
	await ui.undo( 2 );
	check( 'it goes once the heading does', start === await headings() && ( 1 === start ) === await note.isHidden() );

	// On a live page of this test's own, with no main heading in its content.
	const made = JSON.parse( fixture( 'page', 'SEO test', `<!-- wp:zola/section {"anchor":"seo-test"} -->
	<!-- wp:zola/heading -->
	<h2>Section</h2>
	<!-- /wp:zola/heading -->
	<!-- wp:zola/slider -->
		${ [ 'One', 'Two', 'Three' ].map( ( word ) => `<!-- wp:zola/slide -->\n<p>${ word }</p>\n<!-- /wp:zola/slide -->` ).join( '\n' ) }
	<!-- /wp:zola/slider -->
	<!-- wp:zola/hotspot {"id":${ site.image }} -->
		<!-- wp:zola/hotspot-point {"x":50,"y":50,"title":"Here"} -->
		<p>Point</p>
		<!-- /wp:zola/hotspot-point -->
	<!-- /wp:zola/hotspot -->
<!-- /wp:zola/section -->` ) );
	const live = await ui.context.newPage();
	await live.goto( made.url );

	const dots = await live.locator( '#seo-test .zola-el-slider__dot' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => {
		const box = node.getBoundingClientRect();
		return [ box.width, box.height ];
	} ) );
	check( 'slider dots are big enough to tap', 3 === dots.length && dots.every( ( [ width, height ] ) => width >= 24 && height >= 24 ), JSON.stringify( dots ) );

	const pulse = () => live.locator( '#seo-test .zola-el-hotspot__dot' ).evaluate( ( node ) => [ getComputedStyle( node ).animationName, getComputedStyle( node, '::before' ).animationName ] );
	check( 'the hotspot pulse moves a ring of its own, which the browser draws without repainting', [ 'none', 'zola-hotspot-pulse' ].join() === ( await pulse() ).join(), String( await pulse() ) );
	await live.emulateMedia( { reducedMotion: 'reduce' } );
	check( 'and it stops for visitors who ask for less motion', 'none' === ( await pulse() )[ 1 ] );
	await live.emulateMedia( { reducedMotion: null } );

	const meta = ( name ) => live.locator( `meta[property="${ name }"], meta[name="${ name }"]` ).getAttribute( 'content' );
	// The tags come from the theme, or from Rank Math once it is set up (its title adds the site name); either way, once each.
	const once = async ( name ) => 1 === await live.locator( `meta[property="${ name }"], meta[name="${ name }"]` ).count();
	check( 'shared links get a title, an address and a summary', ( await meta( 'og:title' ) ).startsWith( 'SEO test' ) && made.url === await meta( 'og:url' ) && /^Section One Two Three/.test( await meta( 'og:description' ) ) && /^Section One Two Three/.test( await live.locator( 'meta[name="description"]' ).getAttribute( 'content' ) ), await meta( 'og:description' ) );
	check( 'each tag once', ( await Promise.all( [ 'description', 'og:title', 'og:url', 'og:image', 'twitter:card' ].map( once ) ) ).every( Boolean ) && 1 === await live.locator( 'link[rel="canonical"]' ).count() );
	check( 'and the first picture on the page', /zola-builder-test/.test( await meta( 'og:image' ) ), await meta( 'og:image' ) );
	const listed = () => live.evaluate( () => [ ...document.querySelectorAll( 'h1' ) ].map( ( node ) => node.outerHTML + ' ' + node.getBoundingClientRect().width ).join( ' | ' ) );
	check( 'one main heading, the page title', 1 === await live.locator( 'h1' ).count() && 'SEO test' === ( await live.locator( 'h1' ).textContent() ).trim(), await listed() );

	// A template without a title still gives search engines one main heading, out of sight.
	for ( const template of [ 'template-full-width.php', 'template-canvas.php' ] ) {
		fixture( 'template', made.id, template );
		await live.reload();
		const heading = live.locator( 'h1' );
		check( `${ template }: one main heading, for machines only`, 1 === await heading.count() && 'SEO test' === await heading.textContent() && await heading.evaluate( ( node ) => node.classList.contains( 'screen-reader-text' ) && node.getBoundingClientRect().width <= 1 ), await listed() );
	}

	// Unless the page has one of its own.
	const own = JSON.parse( fixture( 'page', 'SEO test 2', '<!-- wp:shortcode -->\n[zola_heading level="1"]Our own title[/zola_heading]\n<!-- /wp:shortcode -->' ) );
	fixture( 'template', own.id, 'template-full-width.php' );
	await live.goto( own.url );
	check( 'a page with its own main heading gets no second one', 1 === await live.locator( 'h1' ).count() && 'Our own title' === await live.locator( 'h1' ).textContent(), await listed() );

	// The theme's own lists: the blog and a page of a list. Two posts of the tests' own, so the blog is never empty.
	fixture( 'post', 'SEO blog test one' );
	fixture( 'post', 'SEO blog test two' );
	await live.goto( site.home );
	const canonical = () => live.locator( 'link[rel="canonical"]' ).getAttribute( 'href' );
	check( 'the blog is described, has its own address and one main heading', ( await live.locator( 'meta[name="description"]' ).getAttribute( 'content' ) ).length > 0 && site.home === await canonical() && site.home === await meta( 'og:url' ) && 1 === await live.locator( 'h1' ).count(), await canonical() );
	const title = live.locator( '.post-card__title' ).first();
	check( 'post card titles keep their look', '20px' === await title.evaluate( ( node ) => getComputedStyle( node ).fontSize ) && '650' === await title.evaluate( ( node ) => getComputedStyle( node ).fontWeight ) );
	const card = live.locator( '.post-card img' ).first();
	if ( await card.count() ) {
		check( 'a card picture is fetched for the card, not the whole page', ! /^\(max-width: 1024px\)/.test( await card.getAttribute( 'sizes' ) ), await card.getAttribute( 'sizes' ) );
	}

	// In the post editor, an SEO plugin's content analysis is handed the builder's HTML instead of what is stored, before and after a change.
	if ( site.seo ) {
		await live.goto( site.admin + `post.php?post=${ made.id }&action=edit` );
		await live.waitForFunction( () => window.wp && window.wp.data && window.wp.data.select( 'core/editor' ) && window.wp.data.select( 'core/editor' ).getEditedPostContent().includes( 'wp:zola/' ) );
		const analysed = await live.evaluate( () => {
			const { select } = window.wp.data;
			return [ select( 'core/editor' ).getEditedPostContent(), window.wp.blocks.serialize( select( 'core/block-editor' ).getBlocks() ) ].map( ( content ) => window.wp.hooks.applyFilters( 'rank_math_content', content ) );
		} );
		check( 'the post editor hands SEO analysis the page as visitors see it', !! await live.evaluate( () => window.zolaSeoContent ) && analysed.every( ( content ) => content.includes( 'zola-el-slider' ) && ! content.includes( 'wp:zola/' ) ), analysed.map( ( content ) => content.slice( 0, 200 ) ) );
	}
	await live.close();
}
