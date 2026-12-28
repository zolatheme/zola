// Zola > Shop rules, the side cart, the badges and the quick view, in a real browser on the throwaway store.
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { check, dir } from '../lib.mjs';

const base = process.argv[ 2 ] || 'http://127.0.0.1:8899';

export default async function checkRules( browser ) {
	const run = ( mode ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'rules-screen.php' ), mode ], { encoding: 'utf8' } );
	const made = JSON.parse( run( 'on' ) );
	const admin = await browser.newContext( { viewport: { width: 1360, height: 950 } } );
	await admin.addCookies( made.cookies );
	const guest = await browser.newContext( { viewport: { width: 1280, height: 900 } } );
	const errors = [];
	try {
		const screen = await admin.newPage();
		const visitor = await guest.newPage();
		[ screen, visitor ].forEach( ( page ) => page.on( 'pageerror', ( error ) => /ViewTransition/.test( error ) || errors.push( String( error ) ) ) ); // The dashboard's own, when it is left quickly.
		const shot = async ( page, name ) => process.env.SHOTS && page.screenshot( { path: `${ process.env.SHOTS }/${ name }.png` } );
		const open = ( tab, more = '' ) => screen.goto( `${ base }/wp-admin/admin.php?page=zola-shop-rules&tab=${ tab }${ more }` );
		const save = ( selector = '[name="do"][value="save"]' ) => Promise.all( [ screen.waitForURL( /saved=1/ ), screen.locator( selector ).click() ] );
		const example = screen.locator( '[data-zola-example]' );
		// The shop's own search field.
		const choose = async ( field, words ) => {
			await screen.locator( `#${ field } + .select2 .select2-selection` ).click();
			await screen.keyboard.type( words );
			await screen.locator( '.select2-results__option', { hasText: words } ).first().click();
		};

		// A ready-made discount, for one product.
		await open( 'deals' );
		check( 'rules: ready-made discounts, with what customers would pay', 8 === await screen.locator( '.zola-rules__start' ).count() && /3 × /.test( await screen.locator( '.zola-rules__start', { hasText: 'Buy 2, get 1 free' } ).innerText() ) );
		await screen.locator( '.zola-rules__start', { hasText: 'Buy 2, get 1 free' } ).locator( 'a' ).click();
		check( 'rules: only the fields of its type show', await screen.locator( '#zola-rule-by' ).isVisible() && await screen.locator( '[data-zola-tier-add]' ).isHidden() && await screen.locator( '#zola-rule-product + .select2' ).isHidden() );
		await choose( 'zola-in-product', 'Plain tee' );
		await screen.waitForFunction( () => /3 × Plain tee/.test( document.querySelector( '[data-zola-example]' ).textContent ), null, { timeout: 8000 } ).catch( () => {} );
		check( 'rules: the example follows the form', /3 × Plain tee\s+฿1,470\.00 ฿980\.00/.test( await example.innerText() ), await example.innerText() );
		await shot( screen, 'rules-form' );
		await save();
		// Another, with a step added by hand.
		await open( 'deals', '&edit=new&start=more' );
		await choose( 'zola-in-product', 'Oxford shirt' );
		await screen.locator( '[data-zola-tier-add]' ).click();
		await screen.keyboard.press( 'Tab' );
		await screen.keyboard.type( '25' );
		await screen.waitForFunction( () => /9 × Oxford shirt/.test( document.querySelector( '[data-zola-example]' ).textContent ), null, { timeout: 8000 } ).catch( () => {} );
		check( 'rules: a step added counts at once', /9 × Oxford shirt\s+฿10,710\.00 ฿8,032\.50/.test( await example.innerText() ), await example.innerText() );
		await save();
		const rows = screen.locator( '.zola-rules__list tbody tr' );
		check( 'rules: the list says what each does, for what, and that it runs', 2 === await rows.count() && /From 3: 10% off, from 6: 15% off, from 9: 25% off\s+Oxford shirt\s+Running/.test( await rows.nth( 1 ).innerText() ), await rows.allInnerTexts() );
		await shot( screen, 'rules-list' );

		// The offer on the product page, and the side cart.
		await visitor.goto( made.plain );
		check( 'offers: on the shop\'s own product page', 'Buy 2, get 1 free' === ( await visitor.locator( '.summary .zola-el-offers' ).innerText() ).trim() );
		await visitor.locator( 'form.cart .qty' ).fill( '3' );
		await visitor.locator( '.single_add_to_cart_button' ).click();
		const cart = visitor.locator( '#zola-side-cart' );
		await cart.waitFor( { state: 'visible' } );
		check( 'side cart: opens when something is added, on the same page', visitor.url() === made.plain && /Plain tee/.test( await cart.innerText() ) );
		check( 'side cart: the offer is in the price and said', /Subtotal:\s*฿980\.00/.test( await cart.innerText() ) && /You got the offer: Buy 2, get 1 free\./.test( await cart.innerText() ), await cart.innerText() );
		check( 'side cart: the count in the header follows', '3' === ( await visitor.locator( '.zola-cart__count' ).first().textContent() ).trim() );
		await visitor.waitForTimeout( 400 );
		await shot( visitor, 'side-cart' );
		await cart.locator( '[data-step="-1"]' ).click();
		await visitor.waitForFunction( () => '2' === document.querySelector( '.zola-cart__count' ).textContent.trim(), null, { timeout: 8000 } ).catch( () => {} );
		check( 'side cart: one less, and it says what is missing', '2' === await cart.locator( '.zola-cart-quantity input' ).inputValue() && /฿980\.00/.test( await cart.innerText() ) && /add 1 more/.test( await cart.innerText() ), await cart.innerText() );
		check( 'side cart: the button keeps the focus', await visitor.evaluate( () => '-1' === document.activeElement.dataset.step ) );
		await cart.locator( '.remove_from_cart_button' ).click();
		await cart.locator( '.woocommerce-mini-cart__empty-message' ).waitFor();
		await visitor.keyboard.press( 'Escape' );
		check( 'side cart: Escape closes it', await cart.isHidden() );
		await visitor.locator( '.site-header__cart' ).first().click();
		check( 'side cart: the cart in the header opens it', await cart.isVisible() && visitor.url() === made.plain );
		await visitor.keyboard.press( 'Escape' );

		// The price by quantity: a line chooses it.
		await visitor.goto( made.oxford );
		await visitor.locator( '[data-zola-pick="6"]' ).click();
		check( 'deal tiers: a line chooses its quantity, and is marked', '6' === await visitor.locator( 'form.cart .qty' ).inputValue() && 'true' === await visitor.locator( '[data-zola-pick="6"]' ).getAttribute( 'aria-pressed' ) );
		await shot( visitor, 'product-tiers' );

		// How many, how long, and a badge.
		await open( 'quantities', '&edit=new' );
		await screen.locator( '#zola-rule-min' ).fill( '2' );
		await screen.locator( '#zola-rule-max' ).fill( '6' );
		await screen.locator( '#zola-rule-step' ).fill( '2' );
		await choose( 'zola-in-product', 'Plain tee' );
		await screen.waitForFunction( () => /2, 4, 6$/.test( document.querySelector( '[data-zola-example]' ).textContent.trim() ), null, { timeout: 8000 } ).catch( () => {} );
		check( 'quantities: the example says what can be ordered', /At least 2, at most 6, in packs of 2\s+Customers can order: 2, 4, 6$/.test( ( await example.innerText() ).trim() ), await example.innerText() );
		await save();
		await open( 'delivery', '&edit=new' );
		await save();
		await screen.locator( '#zola-holidays' ).fill( '12-31\n2027-01-01' );
		await save( '[name="do"][value="days"]' );
		check( 'delivery: the holidays are kept', '12-31\n2027-01-01' === await screen.locator( '#zola-holidays' ).inputValue() );
		await open( 'badges', '&edit=new' );
		await screen.locator( '#zola-rule-text' ).fill( 'Staff pick' );
		await screen.locator( '[name="rule[color_own]"]' ).fill( '#ffe08a' );
		await screen.waitForFunction( () => /ffe08a/.test( document.querySelector( '[data-zola-example]' ).innerHTML ), null, { timeout: 8000 } ).catch( () => {} );
		check( 'badges: a color of its own is chosen by picking it', 'own' === await screen.locator( '#zola-rule-color' ).inputValue() && /ffe08a/.test( await example.innerHTML() ) );
		await save();

		await visitor.goto( made.plain );
		const quantity = visitor.locator( 'form.cart .qty' );
		check( 'quantities: the field starts at the least and goes in packs', '2' === await quantity.inputValue() && '2' === await quantity.getAttribute( 'step' ) && '6' === await quantity.getAttribute( 'max' ) );
		const dates = await visitor.locator( '.summary .zola-el-delivery__dates' ).textContent();
		check( 'delivery: the dates on the product page', ! /working/.test( dates ) && /\d/.test( dates ), dates );
		check( 'badges: together in the corner of the picture', 'Staff pick' === ( await visitor.locator( 'div.product > .zola-badges' ).innerText() ).trim() );
		await visitor.evaluate( () => document.querySelector( 'form.cart .qty' ).removeAttribute( 'step' ) );
		await quantity.fill( '3' );
		await visitor.locator( '.single_add_to_cart_button' ).click();
		await visitor.locator( '.zola-cart-forms__error' ).waitFor();
		check( 'quantities: what cannot be ordered is said beside the button', /sold in packs of 2/.test( await visitor.locator( '.zola-cart-forms__error' ).textContent() ) && await cart.isHidden() );

		// The quick view: a product with choices, chosen and bought there.
		const view = visitor.locator( 'dialog.zola-quick-view' );
		const look = async () => {
			await visitor.goto( base + '/shop/' );
			const card = visitor.locator( 'li.product', { hasText: 'Hoodie' } );
			await card.hover();
			await card.locator( '[data-zola-quick-view]' ).click();
			await view.locator( '.variations_form' ).waitFor();
		};
		await look();
		await visitor.waitForTimeout( 400 );
		await shot( visitor, 'quick-view' );
		const buy = async () => {
			await view.locator( '.variations_form' ).evaluate( ( form ) => {
				const select = form.querySelector( 'select' );
				select.value = [ ...select.options ].map( ( option ) => option.value ).filter( Boolean )[ 0 ];
				window.jQuery( select ).trigger( 'change' );
			} );
			await view.locator( '.single_add_to_cart_button:not(.disabled)' ).waitFor();
			await view.locator( '.single_add_to_cart_button' ).click();
			await cart.waitFor( { state: 'visible' } );
		};
		await buy();
		check( 'quick view: a product with choices is bought there, and the cart takes its place', await view.isHidden() && /Hoodie/.test( await cart.innerText() ), await cart.innerText() );

		// One made in the builder.
		await screen.goto( base + '/wp-admin/admin.php?page=zola-site-builder' );
		await Promise.all( [ screen.waitForURL( /zola_builder=/ ), screen.locator( '.zola-admin-card', { hasText: 'Quick view' } ).locator( '.button-primary' ).click() ] );
		const frame = screen.frameLocator( '.zb-preview' );
		await frame.locator( '.zola-quick-view--preview .zola-el-product-gallery' ).waitFor();
		await screen.locator( '.zb-library' ).waitFor();
		check( 'quick view: the builder offers designs for it', 'quickview' === await screen.locator( '.zb-library__group' ).first().getAttribute( 'data-group' ) );
		await screen.waitForTimeout( 1200 );
		await shot( screen, 'quick-view-library' );
		await screen.keyboard.press( 'Escape' );
		await screen.locator( '.zb-library' ).waitFor( { state: 'detached' } );
		await shot( screen, 'quick-view-builder' );
		await screen.locator( '.zb-publish' ).click();
		await screen.waitForFunction( () => document.querySelector( '.zb-publish' ).hidden );
		await look();
		await visitor.waitForTimeout( 500 );
		await shot( visitor, 'quick-view-own' );
		check( 'quick view: the one made in the builder shows, with the product\'s own gallery', 1 === await view.locator( '.zola-quick-view__body--own .zola-el-product-gallery' ).count() && 'Hoodie' === ( await view.locator( '.product_title' ).textContent() ).trim() );
		await buy();
		check( 'quick view: and buys as well', /2 items|Hoodie/.test( await cart.innerText() ) && '2' === ( await visitor.locator( '.zola-cart__count' ).first().textContent() ).trim(), await cart.innerText() );

		await visitor.setViewportSize( { width: 390, height: 800 } );
		check( 'side cart: fits a phone', await cart.evaluate( ( node ) => node.scrollWidth <= 390 ) );
		await visitor.waitForTimeout( 300 );
		await shot( visitor, 'side-cart-phone' );
		await look();
		check( 'quick view: fits a phone', await view.evaluate( ( node ) => node.scrollWidth <= node.clientWidth + 1 ) );
		await shot( visitor, 'quick-view-phone' );

		// The buttons of the list.
		await open( 'deals' );
		await save( '[name="do"][value^="down:"]:not([disabled])' );
		check( 'rules: moved down', /Oxford/.test( await rows.first().innerText() ) );
		await save( '[name="do"][value^="copy:"] >> nth=0' );
		check( 'rules: duplicated, turned off until wanted', 3 === await rows.count() && /\(copy\)[\s\S]*Off/.test( await rows.nth( 1 ).innerText() ), await rows.allInnerTexts() );
		await rows.nth( 1 ).locator( '.button-link-delete' ).click();
		check( 'rules: deleting asks first', 3 === await rows.count() && 'Really delete?' === await rows.nth( 1 ).locator( '.button-link-delete' ).textContent() );
		await Promise.all( [ screen.waitForURL( /saved=1/ ), rows.nth( 1 ).locator( '.button-link-delete' ).click() ] );
		await screen.waitForLoadState();
		check( 'rules: and then does', 2 === await rows.count() );
		await rows.nth( 1 ).locator( '[value^="toggle:"]' ).click();
		await screen.locator( '.zola-rules__list tbody tr:nth-child(2) .zola-status--off' ).waitFor();
		await visitor.goto( made.plain );
		check( 'rules: turned off, the offer is gone', 0 === await visitor.locator( '.zola-el-offers' ).count() );
		await screen.setViewportSize( { width: 390, height: 844 } );
		await open( 'deals', '&edit=new&start=more' );
		check( 'rules: the form fits a phone', await screen.evaluate( () => document.querySelector( '.zola-rules' ).scrollWidth <= 390 ), await screen.evaluate( () => document.querySelector( '.zola-rules' ).scrollWidth ) );
		await shot( screen, 'rules-phone' );
		check( 'rules, side cart and quick view: no errors on the way', 0 === errors.length, errors.join( ' | ' ) );
	} finally {
		await admin.close();
		await guest.close();
		run( 'off' );
	}
}
