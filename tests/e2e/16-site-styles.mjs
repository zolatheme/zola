import { fixture, t } from '../lib.mjs';

// Site styles from the document menu: the page shows a change at once, and saving sends only what changed.
// The test user is an editor, who cannot change the site's styles: the panel is given the data an
// administrator gets, and the save is answered here, so nothing reaches the site's settings.
export default async function ( ui, check ) {
	const styles = JSON.parse( fixture( 'styles' ) );
	const page = await ui.context.newPage();
	await page.addInitScript( ( given ) => {
		Object.defineProperty( window, 'ZolaBuilder', {
			configurable: true,
			get: () => undefined,
			set( value ) {
				value.styles = given;
				Object.defineProperty( window, 'ZolaBuilder', { value, writable: true, configurable: true } );
			},
		} );
	}, styles );
	let sent = null;
	await page.route( '**/zola/v1/builder/styles**', async ( route ) => {
		sent = route.request().postDataJSON();
		const values = Object.fromEntries( styles.fields.map( ( field ) => [ field.key, field.value ] ) );
		await route.fulfill( { status: 200, contentType: 'application/json', body: JSON.stringify( { values: { ...values, ...sent.values } } ) } );
	} );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( ui.site.builder );
	const frame = page.frameLocator( '.zb-preview' );
	await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
	await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );

	await page.locator( '.zb-doc' ).click();
	await page.locator( '.zb-styles-open' ).click();
	const panel = page.locator( '.zb-styles' );
	check( 'site styles open from the document menu in the side panel', await panel.isVisible() && ! await page.locator( '.zb-layers-view' ).isVisible() );
	const save = panel.locator( '.zb-btn--primary' );
	check( 'nothing to save before a change', await save.isDisabled() );

	// Each color is a button that opens the picker, which has a box for its hex.
	const color = panel.locator( '[data-style="zola_accent_color"] .zb-color' );
	const accent = page.locator( '.zb-picker .zb-hex' );
	await color.click();
	check( 'the picker of a theme color offers no theme colors and no opacity', await accent.isVisible() && ! await page.locator( '.zb-picker .zb-swatch, .zb-picker .zb-fade' ).count() );
	await accent.fill( '#aa3300' );
	const root = () => frame.locator( 'html' ).evaluate( ( node ) => node.style.getPropertyValue( '--zola-accent' ) );
	check( 'the page shows a new color at once', '#aa3300' === await root() );
	await accent.fill( 'red;}' );
	check( 'a color that cannot be used is marked and not shown', 'true' === await accent.getAttribute( 'aria-invalid' ) && '#aa3300' === await root() );
	await accent.fill( '#aa3300' );
	await page.keyboard.press( 'Escape' );
	check( 'Escape closes the picker and the button says the color', ! await page.locator( '.zb-picker' ).isVisible() && ( await color.textContent() ).includes( '#aa3300' ) );
	await panel.locator( '[data-style="zola_site_width"] input' ).fill( '1200' );
	check( 'a width is shown at once too', '1200px' === await frame.locator( 'html' ).evaluate( ( node ) => node.style.getPropertyValue( '--zola-wrap' ) ) );

	// Back to the layers and in again: the changes are still there, not saved.
	await panel.locator( '.zb-back' ).click();
	check( 'back shows the layers', await page.locator( '.zb-layers-view' ).isVisible() && ! await panel.isVisible() );
	await page.locator( '.zb-styles-toggle' ).click();
	check( 'the button in the top bar opens the styles too, the changes waiting there', ( await color.textContent() ).includes( '#aa3300' ) && await save.isEnabled() && 'true' === await page.locator( '.zb-styles-toggle' ).getAttribute( 'aria-pressed' ) );

	const said = t( 'Site styles saved' );
	await save.click();
	await page.waitForFunction( ( words ) => document.querySelector( '.zb-status' ).textContent.includes( words ), said );
	check( 'saving sends only what changed', sent && '#aa3300' === sent.values.zola_accent_color && '1200' === sent.values.zola_site_width && 2 === Object.keys( sent.values ).length, JSON.stringify( sent ) );
	check( 'saved: the page keeps showing the new color, the button rests', '#aa3300' === await root() && await save.isDisabled() );
	check( 'saved: it says so', ( await page.locator( '.zb-status' ).textContent() ).includes( said ) );

	// A theme color offered by the color options follows the saved one.
	await page.locator( '.zb-back' ).click();
	await page.locator( '.zb-add-block' ).click();
	await page.locator( '.zb-element[data-tag="zola_section"]' ).click();
	await page.locator( '.zb-inspector [data-field="bg"] .zb-color' ).click();
	const swatch = page.locator( '.zb-picker .zb-swatch[data-color="accent"] .zb-chip' );
	check( 'the theme colors offered by the options follow the saved color', ( await swatch.getAttribute( 'style' ) ).includes( '#aa3300' ) );
	await page.locator( '.zb-picker__more' ).click();
	check( 'the picker leads to the site styles', await panel.isVisible() && ! await page.locator( '.zb-picker' ).isVisible() );
	check( 'site styles: no script errors', ! errors.length, errors.join( '\n' ) );
	await page.close();
}
