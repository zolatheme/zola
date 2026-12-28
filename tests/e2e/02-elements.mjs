import { fixture, output, t } from '../lib.mjs';

/**
 * Add every element under these headings of the Add panel, one after another, each to the page made so far.
 * All of them in one go take minutes, so 04-elements-rest.mjs does the other headings beside this file.
 */
export async function addAll( ui, check, headings ) {
	const { page, frame } = ui;
	const tags = await page.locator( headings.map( ( name ) => `[data-group="${ name }"] .zb-element[data-tag]:not(.is-locked)` ).join() ).evaluateAll( ( items ) => items.map( ( item ) => item.dataset.tag ) );
	for ( const tag of tags ) {
		await ui.add( tag );
		const id = await page.evaluate( () => document.querySelector( '.zb-layer__row.is-active' ) && 1 );
		check( `${ tag } is added and selected`, 1 === id && await page.locator( '.zb-inspector__head strong' ).isVisible() );
		// A click adds inside the selected container. Loops repeat what they hold in narrow columns, and a banner
		// holds text, a header lays its parts in one row, so step out of them: the elements after go on the page, where they can be seen and clicked.
		if ( [ 'zola_repeater', 'zola_query', 'zola_terms_query', 'zola_banner', 'zola_banner_grid', 'zola_header', 'zola_offcanvas' ].includes( tag ) ) {
			await page.keyboard.press( 'Escape' );
		}
	}
	check( 'every element shows on the page', ( await frame.locator( '[data-zb-id]' ).count() ) > tags.length );
	return tags;
}

// The elements for layout, words, media and what moves; per-device options, ready-made sections, saved templates and page templates.
export default async function ( ui, check ) {
	const { page, frame, site } = ui;
	await ui.open();
	const tags = await addAll( ui, check, [ 'layout', 'content', 'media', 'interactive' ] );
	check( 'parts such as a single tab are not listed', ! tags.includes( 'zola_tab' ) && tags.includes( 'zola_tabs' ) && tags.length >= 16, tags );
	await ui.shot( 'all-elements' );

	// Children: tabs get a new tab from the options panel. A click on a title chooses that tab.
	await frame.locator( '.zola-el-tabs' ).first().click( { position: { x: 3, y: 3 } } );
	await page.locator( `.zb-actions [aria-label="${ t( 'Select the parent element' ) }"]` ).click();
	await page.locator( '.zb-add-child' ).click();
	await ui.settled();
	check( 'a tab is added from the options panel', 3 === await frame.locator( '.zola-el-tabs' ).first().locator( '.zola-el-tabs__button' ).count() );

	// Per-device values.
	// In its corner: the middle of an empty column holds a + that opens the Add panel.
	await frame.locator( '.zola-el-col[data-zb-empty]' ).first().click( { position: { x: 8, y: 8 } } );
	const columnId = await page.evaluate( () => document.querySelector( '.zb-layer__row.is-active' ) && document.querySelector( '.zb-preview' ).contentDocument.querySelector( '.zb-selected' ).dataset.zbId );
	const span = ui.field( 'span' ).locator( 'input' );
	const desktop = await span.inputValue();
	await ui.device( 'tablet' ).click();
	check( 'the tablet field shows the desktop value as a hint', desktop === await span.getAttribute( 'placeholder' ) && '' === await span.inputValue() );
	await span.fill( '6' );
	// Padding has one box per side; the same value on all four is stored once.
	for ( const side of await ui.field( 'padding' ).locator( 'input' ).all() ) {
		await side.fill( '10px' );
	}
	await ui.settled();
	const style = await frame.locator( `[data-zb-id="${ columnId }"]` ).getAttribute( 'style' );
	check( 'a tablet value is stored apart', /--zb-span-t:\s*6/.test( style ) && /--zb-col-pad-t:\s*10px/.test( style ) && ! /--zb-col-pad:/.test( style ), style );
	await ui.device( 'desktop' ).click();
	check( 'desktop keeps its own value', desktop === await span.inputValue() );

	// Shared options.
	await page.locator( '.zb-advanced:has([data-field="hide_mobile"]) > summary' ).click();
	await ui.field( 'hide_mobile' ).locator( 'input' ).check();
	await ui.field( 'anchor' ).locator( 'input' ).fill( 'my place' );
	await ui.settled();
	const column = frame.locator( `[data-zb-id="${ columnId }"]` );
	check( 'hidden and anchor options reach the page', 'my-place' === await column.getAttribute( 'id' ) && /zb-hide-mobile/.test( await column.getAttribute( 'class' ) ) );

	await ui.device( 'mobile' ).click();
	await ( await ui.design( 'features' ) ).click();
	await ui.settled();
	await ui.shot( 'editor-mobile' );
	await ui.device( 'desktop' ).click();

	// Designs.
	await ui.tab( 1 );
	check( 'designs of sections are offered, by group', ( await page.locator( '[data-designs] .zb-template__add' ).count() ) >= 50 && ( await page.locator( '[data-designs]' ).count() ) >= 13 );
	const plans = await frame.locator( '.zola-el-price' ).count();
	await ( await ui.design( 'pricing' ) ).click();
	await ui.settled();
	check( 'a design is added', plans + 3 === await frame.locator( '.zola-el-price' ).count() );
	// Near its top edge, whatever its height: the section holds every element by now and can be taller than the screen.
	const firstSection = frame.locator( '.zola-el-section' ).first();
	await firstSection.evaluate( ( node ) => node.ownerDocument.defaultView.scrollTo( 0, 0 ) );
	await ui.drag( await ui.design( 'hero' ), firstSection, Math.min( 0.1, 24 / ( await firstSection.boundingBox() ).height ) );
	check( 'a design is dropped at the top', 'H1' === await frame.locator( '.zola-el-section' ).first().locator( 'h1' ).evaluate( ( node ) => node.tagName ) );

	// Saving an element for reuse.
	await frame.locator( '.zola-el-accordion__body .zola-el-text' ).first().click();
	for ( const level of [ t( 'Accordion Item' ), t( 'Accordion' ) ] ) {
		await page.locator( `.zb-actions [aria-label="${ t( 'Select the parent element' ) }"]` ).click();
		await page.locator( '.zb-inspector__head', { hasText: new RegExp( `^${ level }$` ) } ).waitFor();
	}
	check( 'the parent button selects the accordion', t( 'Accordion' ) === await page.locator( '.zb-inspector__head' ).textContent() );
	await page.locator( `.zb-actions [aria-label="${ t( 'Save for reuse' ) }"]` ).click();
	await page.locator( '.zb-dialog input[type="text"]' ).fill( 'Test accordion' );
	await page.locator( '.zb-dialog .zb-btn--primary' ).click();
	await ui.tab( 1 );
	await page.locator( '.zb-template__add', { hasText: 'Test accordion' } ).waitFor();
	await page.locator( '.zb-template__add', { hasText: 'Test accordion' } ).click();
	await ui.settled();
	check( 'a saved element is added again', 2 === await frame.locator( '.zola-el-accordion' ).count() );
	await ui.tab( 1 );
	page.once( 'dialog', ( dialog ) => dialog.accept() );
	await page.locator( '.zb-template', { hasText: 'Test accordion' } ).locator( 'button' ).click();
	await page.locator( '.zb-template__add', { hasText: 'Test accordion' } ).waitFor( { state: 'detached' } );
	check( 'a saved element is deleted', true );

	// Page template.
	await page.locator( '.zb-settings-toggle' ).click();
	const select = page.locator( '.zb-page-template' );
	check( 'page templates are offered', ( await select.locator( 'option' ).count() ) >= 3 );
	await select.selectOption( 'templates/template-canvas.php' );
	await frame.locator( 'body.zola-canvas' ).waitFor();
	await ui.settled();
	check( 'the preview uses the chosen template', 0 === await frame.locator( 'header.site-header' ).count() && ( await frame.locator( '[data-zb-id]' ).count() ) > 10 );
	await ui.shot( 'elements' );
	await ui.save();
	check( 'the template is saved', 'templates/template-canvas.php' === JSON.parse( fixture( 'meta', site.page, '_wp_page_template' ) ) );

	// The live page.
	const live = await ui.context.newPage();
	await live.goto( fixture( 'publish', site.page ) );
	// The Icon Box, Testimonial, Counter and Call to Action bring one small stylesheet each, printed in the head.
	const own = { 'icon-box': '.zola-icon-box', testimonial: '.zola-testimonial', counter: '.zola-counter', cta: '.zola-cta' };
	for ( const [ name, selector ] of Object.entries( own ) ) {
		const inline = 1 === await live.locator( `head style#zola-builder-${ name }-inline-css` ).count() && 0 === await live.locator( `link#zola-builder-${ name }-css` ).count();
		check( `the ${ name } stylesheet is inline in the head and applies`, inline && 'flex' === await live.locator( selector ).first().evaluate( ( node ) => getComputedStyle( node ).display ) );
	}
	// A background picture fills its section behind the content, with the overlay on top of it.
	const shaded = JSON.parse( fixture( 'page', 'Background test', `<!-- wp:shortcode -->\n[zola_section bg_image="${ site.image }" overlay="#000000" overlay_opacity="50" padding="80px"][zola_row][zola_col][zola_text]<p>Over the picture</p>[/zola_text][/zola_col][/zola_row][/zola_section]\n<!-- /wp:shortcode -->` ) );
	const behind = await ui.context.newPage();
	await behind.goto( shaded.url );
	const layers = await behind.locator( '.zola-el-media' ).evaluate( ( section ) => {
		const box = section.getBoundingClientRect();
		const image = section.querySelector( '.zola-el-bg__image' ).getBoundingClientRect();
		const bg = getComputedStyle( section.querySelector( '.zola-el-bg' ) );
		return { fills: Math.abs( box.width - image.width ) < 1 && Math.abs( box.height - image.height ) < 1, behind: 'absolute' === bg.position && '-1' === bg.zIndex, overlay: getComputedStyle( section.querySelector( '.zola-el-bg__overlay' ) ).opacity };
	} );
	check( 'a background picture fills its section, behind the content', layers.fills && layers.behind && '0.5' === layers.overlay, JSON.stringify( layers ) );
	check( 'the content over it can be seen', await behind.getByText( 'Over the picture', { exact: true } ).isVisible() );
	await behind.close();

	const tabs = live.locator( '.zola-el-tabs' ).first();
	check( 'tabs show one panel', 1 === await tabs.locator( '.zola-el-tab:visible' ).count() && 'tablist' === await tabs.locator( '.zola-el-tabs__list' ).getAttribute( 'role' ) );
	await tabs.locator( '[role="tab"]' ).nth( 1 ).click();
	check( 'a tab opens its panel', 'true' === await tabs.locator( '[role="tab"]' ).nth( 1 ).getAttribute( 'aria-selected' ) && await tabs.locator( '.zola-el-tab' ).nth( 1 ).isVisible() );
	await tabs.locator( '[role="tab"]' ).nth( 1 ).press( 'ArrowRight' );
	check( 'arrow keys move between tabs', await tabs.locator( '.zola-el-tab' ).nth( 2 ).isVisible() );
	const display = () => live.locator( '#my-place' ).evaluate( ( node ) => getComputedStyle( node ).display );
	check( 'the column is on the live page with its anchor', 'block' === await display() );
	await live.setViewportSize( { width: 390, height: 800 } );
	check( 'it is hidden on a phone', 'none' === await display() );
	check( 'nothing is wider than a phone', await live.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	await live.screenshot( { path: `${ output }/live-mobile.png`, fullPage: true } );
	await live.setViewportSize( { width: 700, height: 800 } );
	check( 'a tablet uses the tablet width', 'span 6' === await live.locator( '#my-place' ).evaluate( ( node ) => getComputedStyle( node ).gridColumnEnd ) || 'span 6' === await live.locator( '#my-place' ).evaluate( ( node ) => getComputedStyle( node ).gridColumn.split( ' / ' ).pop() ) );
	await live.setViewportSize( { width: 1280, height: 900 } );
	await live.screenshot( { path: `${ output }/live.png`, fullPage: true } );
	await live.close();
}
