// The site styles, changed by an administrator in Zola Builder, saved, and seen by a visitor.
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { check, dir } from '../lib.mjs';

export default async function ( browser ) {
	const run = ( mode ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'styles.php' ), mode ], { encoding: 'utf8' } );
	const made = JSON.parse( run( 'on' ) );
	const admin = await browser.newContext( { viewport: { width: 1440, height: 1000 } } );
	await admin.addCookies( made.cookies );
	const guest = await browser.newContext( { colorScheme: 'light' } );
	const errors = [];
	try {
		const page = await admin.newPage();
		page.setDefaultTimeout( 10000 );
		page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
		const frame = page.frameLocator( '.zb-preview' );
		const panel = page.locator( '.zb-styles' );
		const save = panel.locator( '.zb-styles__actions .zb-btn--primary' );
		const ready = async () => {
			await frame.locator( '.zola-el-button' ).first().waitFor();
			await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
		};
		const go = ( label ) => panel.locator( '.zb-row', { hasText: label } ).first().click();
		const back = () => panel.locator( '.zb-back' ).click();
		const css = ( place, name ) => place.first().evaluate( ( node, property ) => getComputedStyle( node ).getPropertyValue( property ), name );
		// The page takes the server's CSS a moment after a change.
		const becomes = async ( place, name, value ) => {
			for ( let tries = 0; tries < 40; tries++ ) {
				if ( value === await css( place, name ) ) {
					return true;
				}
				await page.waitForTimeout( 100 );
			}
			return false;
		};
		const one = frame.locator( '.zola-el-button' ).first();
		const shot = async ( name ) => process.env.SHOTS && page.screenshot( { path: `${ process.env.SHOTS }/${ name }.png` } );

		await page.goto( made.builder );
		await ready();
		await page.locator( '.zb-doc' ).click();
		await page.locator( '.zb-styles-open' ).click();
		check( 'styles: they open from the document menu in the side panel, a screen for each kind', await panel.isVisible() && ! await page.locator( '.zb-layers-view' ).isVisible() && 11 === await panel.locator( '.zb-row' ).count() );
		check( 'styles: nothing to save before a change', await save.isDisabled() );

		// Colors: the site's own, one more, a gradient, and dark.
		await go( 'Colors' );
		const accent = panel.locator( '[data-field="zola_accent_color"]' );
		const hex = page.locator( '.zb-picker .zb-hex' );
		await accent.locator( '.zb-color' ).click();
		check( 'styles: the picker of a site color offers no site colors and no opacity', await hex.isVisible() && ! await page.locator( '.zb-picker .zb-swatch, .zb-picker .zb-fade' ).count() );
		await hex.fill( '#ffcc00' );
		check( 'styles: the page shows a new color, with letters that read on it', await becomes( one, 'background-color', 'rgb(255, 204, 0)' ) && await becomes( one, 'color', 'rgb(22, 24, 29)' ) );
		await hex.fill( 'red;}' );
		check( 'styles: a color that cannot be used is marked and not shown', 'true' === await hex.getAttribute( 'aria-invalid' ) && 'rgb(255, 204, 0)' === await css( one, 'background-color' ) );
		await page.keyboard.press( 'Escape' );
		check( 'styles: Escape closes the picker and the button says the color', ! await page.locator( '.zb-picker' ).isVisible() && ( await accent.locator( '.zb-color' ).textContent() ).includes( '#ffcc00' ) );
		check( 'styles: its letters are shown beside it', 'rgb(22, 24, 29)' === await css( accent.locator( '.zb-letters' ), 'color' ) );
		await accent.locator( '.zb-letters' ).click();
		await hex.fill( '#7a0000' );
		await page.keyboard.press( 'Escape' );
		check( 'styles: and can be chosen', await becomes( one, 'color', 'rgb(122, 0, 0)' ) );
		await panel.locator( '.zb-own__add' ).first().click();
		await page.keyboard.type( 'Mint' );
		await panel.locator( '.zb-own .zb-color' ).first().click();
		await hex.fill( '#00ffaa' );
		await page.keyboard.press( 'Escape' );
		await panel.locator( '.zb-own__add' ).nth( 1 ).click();
		await page.keyboard.type( 'Sunset' );
		await panel.locator( '[data-field="zola_color_scheme"] select' ).selectOption( 'switch' );
		await panel.locator( '.zb-choice', { hasText: 'Dark' } ).click();
		check( 'styles: the page can be looked at dark', await becomes( frame.locator( 'body' ), 'background-color', 'rgb(18, 20, 25)' ) );
		await accent.locator( '.zb-color' ).click();
		await hex.fill( '#88aaff' );
		await page.keyboard.press( 'Escape' );
		check( 'styles: a color has a dark value of its own', await becomes( one, 'background-color', 'rgb(136, 170, 255)' ) );
		await shot( 'styles-dark' );
		await panel.locator( '.zb-choice', { hasText: 'Light' } ).click();
		check( 'styles: light again, the light value is back', await becomes( one, 'background-color', 'rgb(255, 204, 0)' ) );
		await back();

		await go( 'Headings' );
		await panel.locator( '[data-field="h2_size"] input' ).fill( '50px' );
		await panel.locator( '[data-field="h2_size"] .zb-icon-btn' ).click();
		await panel.locator( '[data-field="h2_size"] .zb-icon-btn' ).click();
		check( 'styles: a size on phones starts from the one on larger screens', '50px' === await panel.locator( '[data-field="h2_size"] input' ).getAttribute( 'placeholder' ) );
		await panel.locator( '[data-field="h2_size"] input' ).fill( '26px' );
		check( 'styles: and is shown there', await becomes( frame.locator( 'h2' ), 'font-size', '26px' ) );
		await panel.locator( '[data-field="h2_size"] .zb-icon-btn' ).click();
		check( 'styles: the larger one on a wide screen', await becomes( frame.locator( 'h2' ), 'font-size', '50px' ) );
		await back();

		await go( 'Buttons' );
		await panel.locator( '[data-field="zola_button_radius"] input' ).fill( '30' );
		await panel.locator( '[data-field="button_bg"] .zb-color' ).click();
		await page.locator( '.zb-picker__kind .zb-choice' ).nth( 1 ).click();
		await page.locator( '.zb-gradient__stops > .zb-btn' ).click();
		check( 'styles: a gradient takes a third color', 3 === await page.locator( '.zb-gradient__stop' ).count() );
		await hex.fill( '#0000ff' );
		await page.keyboard.press( 'Escape' );
		await page.waitForFunction( () => getComputedStyle( document.querySelector( '.zb-preview' ).contentDocument.querySelector( '.zola-el-button' ) ).backgroundImage.includes( 'rgb(0, 0, 255) 100%' ) );
		check( 'styles: every button has the gradient and the round corners', 'rgb(0, 0, 255)' !== await css( one, 'background-color' ) && '30px' === await css( one, 'border-top-left-radius' ) );
		await back();

		await go( 'Layout' );
		await panel.locator( '[data-field="zola_layout_style"] select' ).selectOption( 'boxed' );
		await panel.locator( '[data-field="box_space"] input' ).fill( '30' );
		check( 'styles: the site in a box, with space around it', await becomes( frame.locator( 'body' ), 'margin-top', '30px' ) );
		await panel.locator( '[data-field="zola_layout_style"] select' ).selectOption( 'full' );
		check( 'styles: what belongs to the box is offered only with it', 0 === await panel.locator( '[data-field="box_space"]' ).count() );
		await back();

		await go( 'CSS' );
		const code = panel.locator( '.zb-code' );
		await code.first().fill( '.zola-el-text { letter-spacing: 2px; }' );
		check( 'styles: CSS shows as it is typed', '2px' === await css( frame.locator( '.zola-el-text' ), 'letter-spacing' ) );
		await code.nth( 2 ).fill( '/* } */ .a::before { content: "}";\n' );
		check( 'styles: a bracket left open is pointed out, one in a comment or in quotes is not', /\{.*1/.test( await panel.locator( '.zb-field__error' ).nth( 2 ).textContent() ) && await panel.locator( '.zb-field__error' ).first().isHidden() );
		await code.nth( 2 ).fill( '' );
		await shot( 'styles-css' );
		await back();

		// What a Button starts from.
		await go( 'Elements' );
		await panel.locator( '.zb-search' ).fill( 'butt' );
		await panel.locator( '.zb-row:visible', { hasText: /^Button$/ } ).click();
		check( 'styles: only looks can be set for every element, not what one says or when it shows', 1 === await panel.locator( '[data-field="size"]' ).count() && 0 === await panel.locator( '[data-field="link"], [data-field="show_if"], [data-field="hide_mobile"]' ).count() );
		await panel.locator( '[data-field="size"] select' ).selectOption( 'large' );
		await frame.locator( '.zola-el-button--large' ).waitFor();
		check( 'styles: a button takes the size, one with a size of its own keeps it', 1 === await frame.locator( '.zola-el-button--large' ).count() && 1 === await frame.locator( '.zola-el-button--small' ).count() );
		await shot( 'styles-element' );

		// Back to the layers and in again: the changes are still there, not saved.
		await back();
		await back();
		await back();
		check( 'styles: the changes wait while one is elsewhere, with a mark on the button', await page.locator( '.zb-layers-view' ).isVisible() && await page.locator( '.zb-styles-toggle.has-changes' ).isVisible() );
		await page.locator( '.zb-styles-toggle' ).click();
		check( 'styles: the button in the top bar opens them too', await panel.isVisible() && await save.isEnabled() && 'true' === await page.locator( '.zb-styles-toggle' ).getAttribute( 'aria-pressed' ) );
		const visitor = await guest.newPage();
		await visitor.goto( made.url );
		const seen = visitor.locator( '.zola-el-button' ).first();
		check( 'styles: visitors see nothing of it yet', 'rgb(37, 99, 235)' === await css( seen, 'background-color' ) && 0 === await visitor.locator( '.zola-scheme' ).count() );
		await save.click();
		await page.waitForFunction( () => document.querySelector( '.zb-status' ).textContent.includes( 'Site styles saved' ) );
		check( 'styles: saved, nothing is left to save', await save.isDisabled() && ! await page.locator( '.zb-styles-toggle.has-changes' ).count() );

		await visitor.reload();
		check( 'styles: visitors see them', ( await css( seen, 'background-image' ) ).includes( 'rgb(0, 0, 255) 100%' ) && ( await seen.getAttribute( 'class' ) ).includes( '--large' ) && '50px' === await css( visitor.locator( 'h2' ), 'font-size' ) && '2px' === await css( visitor.locator( '.zola-el-text' ), 'letter-spacing' ) );
		await visitor.locator( '.zola-scheme' ).click();
		check( 'styles: a visitor can make the site dark', 'rgb(18, 20, 25)' === await css( visitor.locator( 'body' ), 'background-color' ) && 'true' === await visitor.locator( '.zola-scheme' ).getAttribute( 'aria-pressed' ) );
		await visitor.reload();
		check( 'styles: and finds it dark the next time', 'dark' === await visitor.locator( 'html' ).getAttribute( 'data-zola-scheme' ) && 'rgb(18, 20, 25)' === await css( visitor.locator( 'body' ), 'background-color' ) );

		// The element options offer what was added.
		await frame.locator( '.zola-el-button' ).nth( 1 ).click();
		const inspector = page.locator( '.zb-options-view, .zb-inspector:not(.zb-styles)' ).first();
		check( 'styles: a button starts at the new size in its options', 'small' === await inspector.locator( '[data-field="size"] select' ).inputValue() );
		await inspector.locator( '[data-field="bg"] .zb-color' ).click();
		await page.locator( '.zb-picker .zb-swatch', { hasText: 'Mint' } ).click();
		check( 'styles: the new color is there for elements', await becomes( frame.locator( '.zola-el-button' ).nth( 1 ), 'background-color', 'rgb(0, 255, 170)' ) );
		await page.locator( '.zb-picker__kind .zb-choice' ).nth( 1 ).click();
		await page.locator( '.zb-picker .zb-swatch', { hasText: 'Sunset' } ).click();
		await shot( 'styles-picker' );
		await page.locator( '.zb-picker .zb-more' ).click();
		check( 'styles: the picker leads to the site colors', await panel.isVisible() && await accent.isVisible() && ! await page.locator( '.zb-picker' ).isVisible() );
		await Promise.all( [ page.waitForResponse( ( response ) => response.url().endsWith( '/save' ) ), page.locator( '.zb-save' ).click() ] );
		await visitor.reload();
		check( 'styles: the page keeps the gradient by its name', ( await visitor.locator( '.zola-el-button' ).nth( 1 ).getAttribute( 'style' ) ).includes( 'var(--zola-gradient-' ) );

		// Undo changes: what was saved is back on the page.
		await panel.locator( '[data-field="zola_color_scheme"] select' ).selectOption( 'light' );
		await accent.locator( '.zb-letters' ).click();
		await hex.fill( '#00ff00' );
		await page.keyboard.press( 'Escape' );
		await panel.locator( '.zb-styles__actions .zb-btn:not(.zb-btn--primary)' ).click();
		check( 'styles: undoing goes back to the saved ones', await save.isDisabled() && 'switch' === await panel.locator( '[data-field="zola_color_scheme"] select' ).inputValue() );
		await page.reload();
		await ready();
		check( 'styles: loaded again, the page and the options have them', ( await css( one, 'background-image' ) ).includes( 'rgb(0, 0, 255) 100%' ) );
		await frame.locator( '.zola-el-button' ).first().click();
		check( 'styles: an element without a size of its own shows the site\'s', 'large' === await inspector.locator( '[data-field="size"] select' ).inputValue() );
		await inspector.locator( '.zb-more' ).last().click();
		check( 'styles: from an element straight to what all of them start from', 'large' === await panel.locator( '[data-field="size"] select' ).inputValue() );
		check( 'styles: no script errors', ! errors.length, errors.join( '\n' ) );
	} finally {
		await admin.close();
		await guest.close();
		run( 'off' );
	}
}
