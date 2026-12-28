import { fixture, t } from '../lib.mjs';

// The icon picker in the options panel, and the icons it puts on the live page.
export default async function ( ui, check ) {
	const { page, frame, site } = ui;
	await ui.open();
	// The test user is no administrator: offer what one is offered.
	await page.evaluate( () => {
		window.ZolaBuilder.icons.manage = true;
	} );

	// Icon Box: a new one starts with an icon.
	await ui.add( 'zola_icon_box' );
	const field = ui.field( 'icon' );
	const toggle = field.locator( '.zb-icon-pick' );
	const panel = field.locator( '.zb-icon-picker' );
	const selected = frame.locator( '.zb-selected' );
	check( 'a new icon box starts with an icon, shown in its options and on the page', 'sparkles' === ( await toggle.locator( '.zb-icon-pick__name' ).textContent() ) && 1 === await toggle.locator( 'svg' ).count() && 1 === await selected.locator( 'svg.zola-icon-box__svg' ).count() );
	check( 'the panel of icons is not built until it is opened', 'false' === await toggle.getAttribute( 'aria-expanded' ) && 0 === await panel.locator( 'button' ).count() );

	await toggle.click();
	const search = panel.locator( '.zb-icon-picker__search' );
	check( 'opening it lists every icon in its group and puts the cursor in the search box', 'true' === await toggle.getAttribute( 'aria-expanded' ) && await panel.locator( '.zb-icon-picker__icon' ).count() > 250 && await panel.locator( '.zb-icon-picker__group' ).count() > 10 && await search.evaluate( ( input ) => input === document.activeElement ) );
	check( 'the icon in use is marked', 'true' === await panel.locator( '[data-icon="sparkles"]' ).getAttribute( 'aria-pressed' ) );
	await search.fill( 'shield' );
	const shown = await panel.locator( '.zb-icon-picker__icon:visible' ).evaluateAll( ( buttons ) => buttons.map( ( button ) => button.dataset.icon ) );
	check( 'searching keeps only the icons with that name', shown.length > 0 && shown.every( ( name ) => name.includes( 'shield' ) ), shown );
	const whole = async () => page.waitForFunction( () => document.querySelector( '.zb-icon-picker__more' ).hidden );
	await whole();
	check( 'a search brings in the whole library, sorted into the same groups', await panel.locator( '[data-icon="shield-lock"]' ).isVisible() && await panel.locator( '.zb-icon-picker__icon' ).count() > 3000 && await panel.locator( '.zb-icon-picker__group' ).count() < 14 );
	await search.fill( 'zzzz' );
	check( 'a search that finds nothing says so', await panel.locator( '.zb-icon-picker__empty' ).isVisible() );
	await search.fill( 'shield check' );
	await ui.shot( 'icon-picker' );
	await panel.locator( '[data-icon="shield-check"]' ).click();
	await ui.settled();
	check( 'choosing an icon closes the panel and shows it on the page', await panel.isHidden() && 'shield check' === await toggle.locator( '.zb-icon-pick__name' ).textContent() && await toggle.evaluate( ( button ) => button === document.activeElement ) && 1 === await selected.locator( 'svg.zola-icon-box__svg path' ).first().count() );
	await toggle.click();
	await page.keyboard.press( 'Escape' );
	check( 'Escape closes the panel and leaves the element selected', await panel.isHidden() && await toggle.evaluate( ( button ) => button === document.activeElement ) && 1 === await selected.count() );
	await field.locator( '.zb-btn' ).filter( { hasText: t( 'No icon' ) } ).click();
	await ui.settled();
	const cleared = { svg: await selected.locator( 'svg' ).count(), name: await toggle.locator( '.zb-icon-pick__name' ).textContent() };
	check( '"No icon" takes it away', 0 === cleared.svg && t( 'No icon' ) === cleared.name, cleared );
	await ui.undo();
	check( 'and undo brings back the icon chosen before', 1 === await selected.locator( 'svg.zola-icon-box__svg' ).count() && ( await ui.save() ).includes( '"icon":"shield-check"' ) );

	// One of the library, then an SVG of the site's own. The answer of the server is made up here, so nothing is added to the site (content-icons.php checks what it does).
	await toggle.click();
	await search.fill( 'anchor' );
	await panel.locator( '[data-icon="anchor"]' ).click();
	await ui.settled();
	check( 'an icon of the library shows on the page like the others', 1 === await selected.locator( 'svg.zola-icon-box__svg' ).count() && 'anchor' === await toggle.locator( '.zb-icon-pick__name' ).textContent() );
	const asked = [];
	await page.route( /builder(\/|%2F)icons/, ( route ) => {
		const url = new URL( route.request().url() );
		asked.push( url.searchParams.get( '_method' ) + ' ' + ( route.request().postDataJSON().label || '' ) );
		return route.fulfill( { json: 'DELETE' === url.searchParams.get( '_method' ) ? { removed: true } : { name: 'own-test', icon: { label: 'Test mark', box: '0 0 10 10', inside: '<circle cx="5" cy="5" r="4"/>' } } } );
	} );
	await toggle.click();
	await panel.locator( 'input[type="file"]' ).setInputFiles( { name: 'Test mark.svg', mimeType: 'image/svg+xml', buffer: Buffer.from( '<svg/>' ) } );
	await page.waitForFunction( () => 'Test mark' === document.querySelector( '.zb-icon-pick__name' ).textContent );
	await toggle.click();
	await search.fill( '' );
	check( 'an SVG uploaded comes first, under its own heading, and is chosen', 'POST Test mark' === asked[ 0 ] && t( 'Your own' ) === await panel.locator( '.zb-icon-picker__heading' ).first().textContent() && 'true' === await panel.locator( '[data-icon="own-test"]' ).getAttribute( 'aria-pressed' ) );
	const gone = panel.locator( '.zb-icon-picker__own .zb-btn', { hasText: t( 'Delete this icon' ) } );
	await gone.click();
	const sure = panel.locator( '.zb-icon-picker__own .zb-btn', { hasText: t( 'Really delete it from the site?' ) } );
	check( 'deleting it asks once more', 1 === asked.length && await sure.isVisible() );
	await sure.click();
	await page.waitForFunction( () => ! document.querySelector( '[data-icon="own-test"]' ) );
	check( 'then it is gone, from the element too', 'DELETE ' === asked[ 1 ] && t( 'No icon' ) === await toggle.locator( '.zb-icon-pick__name' ).textContent() );
	await page.unroute( /builder(\/|%2F)icons/ );
	await toggle.click();
	await search.fill( 'shield check' );
	await panel.locator( '[data-icon="shield-check"]' ).click();
	await ui.settled();

	// Button: an icon after the label.
	await ui.add( 'zola_button' );
	await ui.field( 'icon' ).locator( '.zb-icon-pick' ).click();
	await ui.field( 'icon' ).locator( '.zb-icon-picker__search' ).fill( 'arrow narrow right' );
	await ui.field( 'icon' ).locator( '[data-icon="arrow-narrow-right"]' ).click();
	await ui.field( 'icon_at' ).locator( '.zb-choice' ).nth( 1 ).click();
	await ui.settled();
	check( 'a button shows its icon after the label in the editor', 1 === await frame.locator( '.zb-selected.zola-el-button--icon-after' ).count() );

	const saved = await ui.save();
	check( 'the icons are saved by name', saved.includes( '"icon":"shield-check"' ) && saved.includes( '"icon":"arrow-narrow-right","iconAt":"after"' ), saved.slice( -600 ) );

	const live = await ui.context.newPage();
	await live.goto( fixture( 'publish', site.page ) );
	const box = live.locator( '.zola-icon-box__svg' ).last();
	const size = await box.boundingBox();
	check( 'the icon box icon shows at its width on the live page', size && Math.round( size.width ) === 48 && Math.round( size.height ) === 48, size );
	const after = await live.locator( '.zola-el-button--icon-after' ).last().evaluate( ( button ) => {
		const style = getComputedStyle( button, '::after' );
		return { mask: style.maskImage || style.webkitMaskImage || '', width: parseFloat( style.width ) };
	} );
	check( 'the button icon is drawn on the live page', after.mask.includes( 'data:image/svg+xml' ) && after.width > 10, after );
	await live.close();
}
