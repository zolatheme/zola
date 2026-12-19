import { t } from '../lib.mjs';

// The editor's own screen: the layers list, the Add panel, names on the page, the menus, screen sizes and the clipboard.
export default async function ( ui, check ) {
	const { page, frame } = ui;
	await ui.open();

	// The side panel starts on the layers list, with "Add block" under it.
	check( 'the layers list shows first', await page.locator( '.zb-layers-view' ).isVisible() && await page.locator( '.zb-add-block' ).isVisible() );
	check( 'the Add panel starts closed', ! await page.locator( '.zb-inserter' ).isVisible() && 'false' === await page.locator( '.zb-add-toggle' ).getAttribute( 'aria-expanded' ) );

	// "Add block" adds at the end of the page, and says so.
	await page.locator( '.zb-add-block' ).click();
	check( 'Add block opens the Add panel at the search box', await page.locator( '.zb-inserter' ).isVisible() && await page.locator( '.zb-search' ).evaluate( ( node ) => node === document.activeElement ) );
	check( 'adding at the end of the page needs no note', ! await page.locator( '.zb-adding' ).isVisible() );
	await ui.tab( 1 );
	// With the shop on, four product page layouts sit under their own heading; without it, none.
	const shopOn = await page.locator( '.zb-element[data-tag="zola_product_title"]:not(.is-locked)' ).count();
	check( 'the product page layouts are offered only with the shop', ( shopOn ? 4 : 0 ) === await page.locator( '[data-ready-group="shop"] [data-template]' ).count() );
	// Other tests may have left a Hero on the page already: the new one is the last.
	const heroes = page.locator( '.zb-layer__row', { hasText: t( 'Hero' ) } );
	const before = await heroes.count();
	await page.locator( '[data-template="hero"]' ).click();
	await ui.settled();
	const hero = heroes.last();
	check( 'a ready-made section keeps its name in the layers', before + 1 === await heroes.count() );

	// Selecting shows the options; the back button shows the layers again, the element still chosen.
	check( 'the new section is selected and its options show', await page.locator( '.zb-inspector__head' ).isVisible() && ! await page.locator( '.zb-layers-view' ).isVisible() );
	await page.locator( '.zb-back' ).click();
	check( 'back shows the layers, the section still chosen', await page.locator( '.zb-layers-view' ).isVisible() && 1 === await page.locator( '.zb-layer__row.is-active', { hasText: t( 'Hero' ) } ).count() );

	// The name of the selected element shows on the page.
	const tag = frame.locator( '.zb-tag--selected' );
	check( 'the selected element is named on the page', await tag.isVisible() && t( 'Hero' ) === ( await tag.textContent() ).trim() );

	// Open the section in the layers list and add into it with "Add to …".
	await page.locator( '.zb-layer__line', { has: page.locator( '.zb-layer__row.is-active' ) } ).locator( '.zb-layer__toggle' ).click();
	const addTo = page.locator( '.zb-layer__add', { hasText: t( 'Add to %s' ).replace( '%s', t( 'Hero' ) ) } );
	check( 'an open container offers Add to …', await addTo.isVisible() );
	await addTo.click();
	check( 'it says which container new elements go in', ( await page.locator( '.zb-adding' ).textContent() ).includes( t( 'Hero' ) ) );
	await ui.tab( 0 );
	await page.locator( '.zb-search' ).fill( t( 'Divider' ) );
	check( 'the search leaves only the matching elements', 1 === await page.locator( '.zb-element:visible' ).count() && await ui.palette( 'zola_divider' ).isVisible() );
	await ui.palette( 'zola_divider' ).click();
	await ui.settled();
	check( 'Add to … puts it at the end of that container', 1 === await frame.locator( '.zola-el-section' ).last().locator( '.zola-el-divider' ).count() );
	await page.locator( '.zb-search' ).fill( '' );

	// Renaming in the layers list is kept in the page.
	await page.locator( '.zb-back' ).click();
	await hero.click();
	await page.locator( `.zb-actions [aria-label="${ t( 'Rename' ) }"]` ).click();
	await page.locator( '.zb-layer__rename' ).fill( 'Welcome band' );
	await page.keyboard.press( 'Enter' );
	check( 'a layer can be renamed', 1 === await page.locator( '.zb-layer__row', { hasText: 'Welcome band' } ).count() );
	const stored = await ui.save();
	check( 'the name is stored with the element', stored.includes( 'layer="Welcome band"' ), stored );
	const live = await ui.context.newPage();
	await live.goto( ui.site.view );
	check( 'the name never reaches the page', ! ( await live.content() ).includes( 'Welcome band' ) );
	await live.close();

	// Display conditions: the layer is marked, the condition is stored, and the editor still shows the element.
	if ( await page.locator( '.zb-layers-view' ).isVisible() ) {
		await page.locator( '.zb-layer__row', { hasText: 'Welcome band' } ).click();
	}
	await page.locator( '.zb-advanced summary', { hasText: t( 'Display conditions' ) } ).click();
	await page.locator( '[data-field="show_to"] select' ).selectOption( 'out' );
	await ui.settled();
	await page.locator( '.zb-back' ).click();
	check( 'a layer with display conditions is marked', 1 === await page.locator( '.zb-layer__row', { hasText: 'Welcome band' } ).locator( '.zb-layer__conditional' ).count() );
	check( 'the editor still shows an element with conditions', await frame.locator( '.zola-el-section' ).last().isVisible() );
	const ruled = await ui.save();
	check( 'the condition is stored with the element', ruled.includes( 'show_to="out"' ), ruled );
	const member = await ui.context.newPage();
	await member.goto( ui.site.view );
	check( 'a signed-in visitor does not get an element for visitors who are not signed in', ! ( await member.content() ).includes( 'data-zb-id' ) && await member.locator( '.zola-el-section' ).count() < await frame.locator( '.zola-el-section' ).count() );
	await member.close();

	// Copy and paste with the keyboard.
	await page.locator( '.zb-layer__row', { hasText: 'Welcome band' } ).click();
	await page.locator( '.zb-layer__row.is-active' ).focus();
	const sections = await frame.locator( '.zola-el-section' ).count();
	await page.keyboard.press( 'ControlOrMeta+c' );
	await page.keyboard.press( 'ControlOrMeta+v' );
	await ui.settled();
	check( 'a copied section is pasted after it', sections + 1 === await frame.locator( '.zola-el-section' ).count() );

	// Screen sizes: a dot marks one where the selected element has values of its own.
	await frame.locator( '.zola-el-section h1' ).first().click();
	check( 'a device with values of its own is marked', await ui.device( 'mobile' ).evaluate( ( node ) => node.classList.contains( 'has-values' ) ) );
	await ui.device( 'mobile' ).click();
	check( 'the chosen screen size is pressed', 'true' === await ui.device( 'mobile' ).getAttribute( 'aria-pressed' ) && 'false' === await ui.device( 'desktop' ).getAttribute( 'aria-pressed' ) );
	await ui.device( 'desktop' ).click();

	// The document menu lists the pages, the one open marked.
	await page.locator( '.zb-doc' ).click();
	await page.locator( '#zb-docs .zb-menu__item' ).first().click();
	check( 'the document menu lists this page', 1 === await page.locator( '#zb-docs [aria-current="page"]' ).count() );
	await page.keyboard.press( 'Escape' );
	check( 'Escape closes the menu', ! await page.locator( '#zb-docs' ).isVisible() );

	// On a site without the shop, its elements show greyed out with a note, and a click adds nothing.
	// The editor is opened here as such a site would send it, so the check runs with the shop on or off.
	const bare = await ui.context.newPage();
	await bare.addInitScript( () => {
		Object.defineProperty( window, 'ZolaBuilder', {
			configurable: true,
			get: () => undefined,
			set( value ) {
				value.needs.shop.ready = false;
				value.elements.forEach( ( element ) => {
					if ( 'shop' === element.needs ) {
						element.listed = false;
					}
				} );
				Object.defineProperty( window, 'ZolaBuilder', { value, writable: true, configurable: true } );
			},
		} );
	} );
	await bare.goto( ui.site.builder );
	await bare.frameLocator( '.zb-preview' ).locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
	await bare.locator( '.zb-add-toggle' ).click();
	const locked = bare.locator( '.zb-element.is-locked' );
	await bare.waitForTimeout( 400 );
	await bare.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	const nodes = await bare.locator( '.zb-layer__row' ).count();
	check( 'without the shop, its elements show greyed out under a note', 41 === await locked.count() && 'true' === await locked.first().getAttribute( 'aria-disabled' ) && await bare.locator( '.zb-locked-note' ).first().isVisible() );
	await locked.first().click( { force: true } );
	await bare.waitForTimeout( 400 );
	check( 'a greyed-out element adds nothing', nodes === await bare.locator( '.zb-layer__row' ).count(), nodes );
	await bare.close();

	// The side panel can be hidden for a wider page.
	const wide = ( await page.locator( '.zb-canvas' ).boundingBox() ).width;
	await page.locator( '.zb-panel-toggle' ).click();
	check( 'hiding the side panel widens the page', ( await page.locator( '.zb-canvas' ).boundingBox() ).width > wide && 'false' === await page.locator( '.zb-panel-toggle' ).getAttribute( 'aria-expanded' ) );
	await page.locator( '.zb-panel-toggle' ).click();
}
