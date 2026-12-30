// The shop features in a real browser, on the throwaway store (sh shop/setup.sh, then node shop/server.mjs).
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { launch, check, finish, dir } from './lib.mjs';
import checkAi from './shop/ai.mjs';
import checkCustomizer from './shop/customizer.mjs';
import checkEditing from './shop/editing.mjs';
import checkRules from './shop/rules.mjs';
import checkStyles from './shop/styles.mjs';

const base = process.argv[ 2 ] || 'http://127.0.0.1:8899';
const browser = await launch();
try {
	// ONLY=swatches (or other parts' names below, with commas between) runs those alone.
	if ( process.env.ONLY ) {
		const parts = { shopElements, loadMore, themeOptions, swatches, stickyCart, shopFilters, catalog, popups, megaMenu, builtHeader, starterSites, setupScreen, checkoutPage, cartPage, accountPage, settingsScreen, notices, shopRules: () => checkRules( browser ), siteStyles: () => checkStyles( browser ), customizer: () => checkCustomizer( browser ), aiApps: () => checkAi( browser ), editing: () => checkEditing( browser ) };
		for ( const name of process.env.ONLY.split( ',' ) ) {
			await parts[ name ]();
		}
		throw 'only';
	}
	const page = await browser.newPage( { viewport: { width: 1280, height: 900 } } );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( base + '/shop/' );

	const grid = await page.locator( 'ul.products li.product' ).first().boundingBox();
	check( 'products fill their grid column', grid.width > 300, grid );
	check( 'sale badges show the discount', /^-\d+%$/.test( ( await page.locator( '.onsale [aria-hidden]' ).first().textContent() ).trim() ) );

	await page.locator( '.add_to_cart_button' ).first().click();
	await page.locator( 'a.added_to_cart' ).first().waitFor();
	check( 'the header count follows the cart', '1' === await page.locator( '.zola-cart__count' ).first().textContent() );
	await page.locator( '.zola-cart' ).first().hover();
	await page.locator( '.zola-cart__panel .woocommerce-mini-cart-item' ).waitFor();
	check( 'the mini cart lists the product', await page.locator( '.zola-cart__panel .woocommerce-mini-cart-item' ).isVisible() );

	const product = page.locator( 'li.product' ).nth( 2 );
	await product.hover();
	await product.locator( '.zola-quick-view-button' ).click();
	const dialog = page.locator( 'dialog.zola-quick-view' );
	await dialog.locator( '.product_title' ).waitFor();
	check( 'quick view opens with the product', await dialog.isVisible() && ( await product.locator( '.woocommerce-loop-product__title' ).textContent() ) === await dialog.locator( '.product_title' ).textContent() );
	await page.keyboard.press( 'Escape' );
	check( 'Escape closes it and focus returns', ! await dialog.isVisible() && await product.locator( '.zola-quick-view-button' ).evaluate( ( node ) => node === document.activeElement ) );

	await page.setViewportSize( { width: 390, height: 800 } );
	check( 'nothing is wider than a phone', await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	check( 'no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();
	await shopElements();
	await loadMore();
	await themeOptions();
	await swatches();
	await stickyCart();
	await shopFilters();
	await catalog();
	await popups();
	await megaMenu();
	await builtHeader();
	await starterSites();
	await setupScreen();
	await checkoutPage();
	await cartPage();
	await accountPage();
	await settingsScreen();
	await checkRules( browser );
	await checkStyles( browser );
	await checkCustomizer( browser );
	await checkAi( browser );
	await checkEditing( browser );
} catch ( error ) {
	if ( 'only' !== error ) {
		throw error;
	}
} finally {
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'swatches.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'popups.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'mega.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'starter.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'setup.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'checkout.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'cart.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'account.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'mod.php' ), 'unset', 'zola_sticky_add_to_cart', 'zola_shop_filters', 'zola_shop_pagination', 'zola_catalog_mode', 'zola_catalog_button_url' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'template.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'more.php' ), 'off' ] );
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'options.php' ), 'off' ] );
	await browser.close();
}

// The shop elements of Zola Builder: a product page template and a page of lists.
async function shopElements() {
	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'template.php' ), 'on' ], { encoding: 'utf8' } ) );
	const page = await browser.newPage( { viewport: { width: 1280, height: 900 } } );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( made.product );

	const template = page.locator( '.zola-product-template' );
	check( 'template: the product page is drawn from the template, in the product\'s own markup', 1 === await template.count() && 1 === await page.locator( '.zola-site-template--product' ).count() );
	check( 'template: one main heading, the product\'s name', 1 === await page.locator( 'h1' ).count() && 'Striped tee' === ( await page.locator( 'h1' ).textContent() ).trim() );
	check( 'template: the product\'s data for search engines is kept', ( await page.locator( 'script[type="application/ld+json"]' ).allTextContents() ).some( ( text ) => text.includes( '"Product"' ) ) );

	// Gallery: the strip, its thumbnails and the lightbox.
	const gallery = template.locator( '.zola-el-product-gallery' );
	const slides = gallery.locator( '.zola-el-product-gallery__slide' );
	check( 'gallery: every picture of the product', await slides.count() >= 3, await slides.count() );
	await gallery.locator( '.zola-el-product-gallery__thumb' ).nth( 2 ).click();
	await page.waitForTimeout( 600 );
	const shown = await gallery.locator( '.zola-el-product-gallery__slides' ).evaluate( ( strip ) => Math.round( strip.scrollLeft / strip.clientWidth ) );
	check( 'gallery: a thumbnail shows its picture, without moving the page', 2 === shown && 'true' === await gallery.locator( '.zola-el-product-gallery__thumb' ).nth( 2 ).getAttribute( 'aria-current' ), shown );
	await slides.nth( 2 ).locator( 'a' ).click();
	const box = page.locator( 'dialog.zola-lightbox' );
	await box.waitFor( { state: 'visible' } );
	check( 'gallery: a picture opens larger in the lightbox', await box.isVisible() );
	await page.keyboard.press( 'Escape' );

	check( 'price: the saving on sale', /\d+%/.test( await template.locator( '.zola-el-product-price__saving' ).textContent() ) );
	check( 'tabs: description and reviews as tabs', 2 <= await template.locator( '.zola-el-product-tabs .zola-el-tabs__button' ).count() && 'tablist' === await template.locator( '.zola-el-product-tabs .zola-el-tabs__list' ).getAttribute( 'role' ) );
	await template.locator( '.zola-el-product-rating__count' ).click();
	check( 'rating: the review count opens the reviews tab', await template.locator( '#tab-reviews' ).isVisible() );
	check( 'related: other products, each with its own design', 0 < await template.locator( '.zola-el-products-related .zola-el-query__item' ).count() );
	check( 'next/previous: links to other products', 0 < await template.locator( '.zola-el-product-nav__link' ).count() );

	// Add to cart from the template's form: the shop's own notice says so.
	await template.locator( '.zola-el-add-to-cart .qty' ).fill( '2' );
	await template.locator( '.single_add_to_cart_button' ).click();
	await page.waitForLoadState();
	check( 'add to cart: the shop\'s notice shows on the template', await page.locator( '.woocommerce-message' ).first().isVisible() );
	check( 'add to cart: the header count follows', '2' === ( await page.locator( '.zola-cart__count' ).first().textContent() ).trim() );

	// Buy now: the quantity chosen beside it, then straight to the checkout.
	await page.locator( '.zola-product-template .zola-el-add-to-cart .qty' ).fill( '1' );
	await page.locator( '.zola-el-buy-now button' ).click();
	await page.waitForURL( /checkout/ );
	check( 'buy now: goes to the checkout', /checkout/.test( page.url() ) );
	check( 'buy now: the product is in the cart once more', '3' === ( await page.locator( '.zola-cart__count' ).first().textContent() ).trim() );

	// A product with choices: the gallery shows the picture of the choice made.
	await page.goto( made.variable );
	const first = page.locator( '.zola-product-template .zola-el-product-gallery__slide img' ).first();
	const before = await first.getAttribute( 'src' );
	await page.locator( '.zola-product-template form.variations_form select' ).first().selectOption( { index: 1 } );
	await page.waitForFunction( ( old ) => document.querySelector( '.zola-product-template .zola-el-product-gallery__slide img' ).getAttribute( 'src' ) !== old, before, { timeout: 5000 } ).catch( () => {} );
	check( 'gallery: a choice shows its own picture', made.choice === await first.getAttribute( 'src' ), await first.getAttribute( 'src' ) );

	// A page of lists: Products Query and Product Categories Query.
	await page.goto( made.page );
	const items = page.locator( '#shop-lists .zola-el-products-query .zola-el-query__item' );
	check( 'products query: three products, each with its design', 3 === await items.count() && 3 === await items.locator( '.zola-el-product-title a' ).count() );
	const tops = await items.evaluateAll( ( nodes ) => nodes.map( ( node ) => Math.round( node.getBoundingClientRect().top ) ) );
	check( 'products query: side by side', 1 === new Set( tops ).size, tops );
	check( 'products query: its pages', 0 < await page.locator( '#shop-lists .zola-el-query__nav a' ).count() );
	check( 'view product: named after the product for screen readers', ( await items.first().locator( '.zola-el-product-view a' ).textContent() ).includes( await items.first().locator( '.zola-el-product-title' ).textContent() ) );
	const simple = items.filter( { has: page.locator( '.ajax_add_to_cart' ) } ).first();
	await simple.locator( '.ajax_add_to_cart' ).click();
	await simple.locator( 'a.added_to_cart' ).waitFor();
	check( 'products query: the shop\'s button adds without leaving the page', page.url() === made.page );
	check( 'product categories query: the shop\'s categories', 0 < await page.locator( '#shop-lists .zola-el-product-categories .zola-el-query__item' ).count() );
	check( 'shop elements: their stylesheet is printed inline', 1 === await page.locator( 'style#zola-builder-shop-inline-css' ).count() );
	const small = await page.locator( '#shop-lists' ).locator( 'a, button' ).evaluateAll( ( nodes ) => nodes.filter( ( node ) => node.checkVisibility() && ( node.getBoundingClientRect().height < 24 || node.getBoundingClientRect().width < 24 ) ).map( ( node ) => node.outerHTML.slice( 0, 100 ) ) );
	check( 'shop elements: everything tapped is at least 24 pixels', ! small.length, small );
	await page.setViewportSize( { width: 390, height: 800 } );
	check( 'shop elements: nothing is wider than a phone', await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	await page.goto( made.product );
	check( 'template: nothing is wider than a phone', await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	check( 'shop elements: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();
	await shopExtras( made );
}

// The wishlist, quantity deals, free shipping, delivery dates and the other extras, in a fresh browser.
async function shopExtras( made ) {
	const page = await browser.newPage( { viewport: { width: 1280, height: 900 } } );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( made.extras );
	const box = page.locator( '#shop-extras' );

	// Wishlist: a heart keeps the product, the header counts it, its panel lists it.
	const count = box.locator( '.zola-wishlist-count' );
	check( 'wishlist: no count while empty', await count.isHidden() );
	const heart = box.locator( '.zola-el-wishlist__button' ).first();
	const name = ( await box.locator( '.zola-el-products-deals .zola-el-product-title' ).first().textContent() ).trim();
	await heart.click();
	check( 'wishlist: the heart keeps the product and says so', '1' === await count.textContent() && ( await heart.textContent() ).includes( 'Remove from wishlist' ) );
	await page.reload();
	check( 'wishlist: kept after a reload', '1' === await box.locator( '.zola-wishlist-count' ).textContent() );
	await box.locator( '.zola-el-wishlist-nav__open' ).click();
	const list = box.locator( '.zola-el-wishlist-nav .zola-wishlist__item' );
	await list.first().waitFor();
	check( 'wishlist: its panel lists the product, linked', name === ( await list.first().locator( '.zola-wishlist__name' ).textContent() ).trim() && await box.locator( '.zola-wishlist__empty' ).isHidden() );
	await list.first().locator( '.zola-wishlist__remove' ).click();
	check( 'wishlist: taken off from the panel', 0 === await list.count() && await box.locator( '.zola-wishlist__empty' ).isVisible() && await box.locator( '.zola-wishlist-count' ).isHidden() );
	await page.keyboard.press( 'Escape' );

	// Free shipping and cart deals follow the cart without a reload.
	const free = box.locator( '.zola-el-free-shipping__text' );
	check( 'free shipping: what is left to reach it', /1,500\.00/.test( await free.textContent() ), await free.textContent() );
	const deal = box.locator( '.zola-el-products-deals .zola-el-query__item' ).filter( { hasText: 'Plain tee' } );
	check( 'deal price: the lowest price with the deals', /416\.50/.test( await deal.locator( '.zola-el-deal-price' ).textContent() ) );
	await deal.locator( '.ajax_add_to_cart' ).click();
	await deal.locator( 'a.added_to_cart' ).waitFor();
	await page.waitForFunction( () => /1,010\.00/.test( document.querySelector( '.zola-el-free-shipping__text' ).textContent ), null, { timeout: 8000 } ).catch( () => {} );
	check( 'free shipping: follows the cart', /1,010\.00/.test( await free.textContent() ), await free.textContent() );
	check( 'free shipping: the bar fills up', '33' === await box.locator( '.zola-el-free-shipping__bar' ).getAttribute( 'aria-valuenow' ) );
	await page.waitForFunction( () => /add 2 more/.test( document.querySelector( '.zola-el-cart-deals' ).textContent ), null, { timeout: 8000 } ).catch( () => {} );
	check( 'cart deals: how many more for the next deal', /Plain tee: add 2 more to get 10% off\./.test( await box.locator( '.zola-el-cart-deals' ).textContent() ), await box.locator( '.zola-el-cart-deals' ).textContent() );

	// The deal in the cart: three pieces cost 10% less each.
	await page.goto( made.plain );
	await page.locator( '.zola-product-template .zola-el-add-to-cart .qty' ).fill( '2' );
	await page.locator( '.zola-product-template .single_add_to_cart_button' ).click();
	await page.waitForLoadState();
	check( 'deal tiers: the tier the cart reached is marked', ( await page.locator( '.zola-el-deal-tiers tr.is-reached th' ).textContent() ).includes( '3' ) );
	// The shop's own cart (its Store API, which the cart page uses) charges the deal price.
	const cart = await ( await page.request.get( made.plain.replace( /product\/.*$/, 'wp-json/wc/store/v1/cart' ) ) ).json();
	const item = ( cart.items || [] ).find( ( entry ) => 'Plain tee' === entry.name );
	check( 'deals: the cart charges the deal price for three', item && 3 === item.quantity && 44100 === Number( item.prices.price ) && 132300 === Number( item.totals.line_subtotal ), JSON.stringify( item && { q: item.quantity, p: item.prices, t: item.totals } ) );

	// Delivery dates, filters, checkout steps, payment icons.
	await page.goto( made.extras );
	const dates = await box.locator( '.zola-el-delivery__dates' ).textContent();
	check( 'estimated delivery: dates worked out in the browser', ! /days/.test( dates ) && /\d/.test( dates ), dates );
	await box.locator( '.zola-el-product-filters__open' ).click();
	const filters = box.locator( '.zola-el-product-filters .zola-el-panel' );
	check( 'filters: the button opens the panel with what is in it', await filters.evaluate( ( node ) => node.matches( ':popover-open' ) ) && await filters.getByText( 'Filter widgets go here' ).isVisible() );
	await page.keyboard.press( 'Escape' );
	check( 'checkout steps: three, one current', 3 === await box.locator( '.zola-el-checkout-steps__step' ).count() && 1 === await box.locator( '[aria-current="step"]' ).count() );
	check( 'payment icons: named for screen readers', ( await box.locator( '.zola-el-payment-icons__list' ).textContent() ).includes( 'PayPal' ) );
	const small = await box.locator( 'a, button' ).evaluateAll( ( nodes ) => nodes.filter( ( node ) => node.checkVisibility() && ( node.getBoundingClientRect().height < 24 || node.getBoundingClientRect().width < 24 ) ).map( ( node ) => node.outerHTML.slice( 0, 100 ) ) );
	check( 'extras: everything tapped is at least 24 pixels', ! small.length, small );
	await page.setViewportSize( { width: 390, height: 800 } );
	check( 'extras: nothing is wider than a phone', await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	check( 'extras: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();
}
finish();

// Load more on the blog's lists (a button) and infinite scroll in the shop, with two to a page.
async function loadMore() {
	// The product page template of the elements check would draw the product page: take it away.
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'template.php' ), 'off' ] );
	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'more.php' ), 'on' ], { encoding: 'utf8' } ) );
	const page = await browser.newPage( { viewport: { width: 1280, height: 900 } } );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );

	await page.goto( made.blog );
	const cards = page.locator( '.post-grid[data-zola-more] > *' );
	const more = page.locator( '.zola-more__button' );
	check( 'load more: the blog list shows its first page and a Load more link to the next', 2 === await cards.count() && await more.isVisible() && /\/page\/2\/|paged=2/.test( await more.getAttribute( 'href' ) ) );
	check( 'load more: the page numbers stay in the page, hidden', 1 === await page.locator( '.navigation.pagination[hidden]' ).count() );
	await more.click();
	await page.waitForFunction( () => document.querySelectorAll( '.post-grid[data-zola-more] > *' ).length === 4 );
	check( 'load more: a click adds the next page and moves the focus to it', 4 === await cards.count() && await cards.nth( 2 ).evaluate( ( card ) => card.contains( document.activeElement ) ) );
	check( 'load more: the added cards are said aloud', ( await page.locator( '.zola-more + [role="status"]' ).textContent() ).includes( '2' ) );
	check( 'load more: the added pictures are fetched late', ! await page.locator( '.post-grid[data-zola-more] > *:nth-child(n+3) img[fetchpriority]' ).count() );
	await more.click();
	await page.waitForFunction( () => document.querySelectorAll( '.post-grid[data-zola-more] > *' ).length === 5 );
	check( 'load more: the last page ends the list with a note', 5 === await cards.count() && ! await more.count() && await page.locator( '.zola-more--end' ).isVisible() );

	await page.goto( made.shop );
	const products = page.locator( 'ul.products[data-zola-more] > li.product' );
	check( 'infinite scroll: the shop shows six products first', 6 === await products.count() );
	// Scroll to the end of the list again and again, as a visitor would, until no page is left.
	for ( let turn = 0; turn < 6 && made.products > await products.count(); turn++ ) {
		const before = await products.count();
		await page.locator( '.zola-more' ).last().scrollIntoViewIfNeeded();
		await page.waitForFunction( ( count ) => document.querySelectorAll( 'ul.products[data-zola-more] > li.product' ).length > count, before, { timeout: 15000 } );
	}
	check( 'infinite scroll: scrolling down adds every product, page after page', made.products === await products.count() && await page.locator( '.zola-more--end' ).isVisible() );
	check( 'infinite scroll: the added products work like the first ones', await products.last().locator( '.add_to_cart_button, .product_type_variable, .product_type_simple' ).count() > 0 );
	// The product page layout from the Customizer: the gallery on the right, the details kept in view.
	await page.goto( made.product );
	const gallery = await page.locator( 'div.product div.images' ).first().boundingBox();
	const details = await page.locator( 'div.product div.summary' ).first().boundingBox();
	check( 'product layout: the gallery on the right of the details', await page.locator( 'body.zola-product-layout--right.zola-product-sticky' ).count() === 1 && gallery.x > details.x, { gallery, details } );
	check( 'product layout: the details stay in view', 'sticky' === await page.locator( 'div.product div.summary' ).first().evaluate( ( node ) => getComputedStyle( node ).position ) );
	await page.setViewportSize( { width: 390, height: 800 } );
	check( 'product layout: one column on a phone', 'none' === await page.locator( 'div.product div.images' ).first().evaluate( ( node ) => getComputedStyle( node ).float ) );
	// The shop's gallery script takes a moment to set the widths of the pictures.
	await page.goto( base + '/product/striped-tee/' );
	await page.waitForFunction( () => '1' === document.querySelector( '.woocommerce-product-gallery' ).style.opacity && document.querySelector( '.flex-control-thumbs' ) );
	const moved = await page.evaluate( () => new Promise( ( done ) => {
		new PerformanceObserver( ( list ) => done( list.getEntries().reduce( ( sum, entry ) => sum + entry.value, 0 ) ) ).observe( { type: 'layout-shift', buffered: true } );
		setTimeout( () => done( 0 ), 500 );
	} ) );
	check( 'product page: a gallery of several pictures does not push the page about on a phone', moved < 0.02, moved );
	check( 'load more: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();
}

// The deeper theme options: a boxed site, the floating back-to-top button, the
// author box and post links, code at the end of the page, WordPress' extras left
// out, then the maintenance page visitors get.
async function themeOptions() {
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'more.php' ), 'off' ] );
	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'options.php' ), 'on' ], { encoding: 'utf8' } ) );
	const page = await browser.newPage( { viewport: { width: 1600, height: 900 } } );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( made.post );

	const body = await page.locator( 'body' ).boundingBox();
	check( 'boxed: the site sits in a box with the colour around it', await page.locator( 'body.zola-boxed' ).count() === 1 && body.x > 0 && body.width < 1600 && 'rgb(217, 226, 236)' === await page.evaluate( () => getComputedStyle( document.documentElement ).backgroundColor ), body );
	check( 'single: the author box and a link to the previous post', await page.locator( 'aside.author-box' ).isVisible() && made.previous === await page.locator( '.post-navigation .nav-previous a' ).getAttribute( 'href' ) );
	check( 'code: the footer code ran', 1 === await page.evaluate( () => window.zolaFooterCode ) );
	check( 'extras: no emoji script and no embed links', ! await page.locator( 'script#wp-emoji-settings, script[src*="wp-emoji"], link[type="application/json+oembed"]' ).count() );

	const button = page.locator( 'a.zola-to-top' );
	check( 'to top: the button is hidden at the top of the page', ! await button.isVisible() );
	await page.mouse.wheel( 0, 2400 );
	await page.waitForFunction( () => document.querySelector( '.zola-to-top.is-shown' ) );
	await page.waitForTimeout( 300 );
	const corner = await button.boundingBox();
	check( 'to top: it shows in the corner once scrolled, at least 24px', await button.isVisible() && corner.width >= 24 && corner.x + corner.width > 1500, corner );
	await button.click();
	await page.waitForFunction( () => window.scrollY < 10 );
	check( 'to top: a click goes back to the top', ( await page.evaluate( () => window.scrollY ) ) < 10 );
	check( 'theme options: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();

	// Under maintenance a visitor gets one page, with 503 and a time to come back.
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'options.php' ), 'closed' ], { encoding: 'utf8' } );
	const visitor = await browser.newContext();
	const closed = await visitor.newPage();
	const response = await closed.goto( made.home );
	check( 'maintenance: visitors get 503, a time to come back and the notice', 503 === response.status() && '3600' === response.headers()[ 'retry-after' ] && 1 === await closed.locator( 'h1' ).count() && 1 === await closed.locator( 'meta[name="robots"][content*="noindex"]' ).count() );
	const robots = await closed.request.get( made.home + 'robots.txt' );
	check( 'maintenance: robots.txt is still served', 200 === robots.status() );
	await visitor.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'options.php' ), 'off' ] );
}

// Swatches: the product's choices as colours and buttons, the shop's own select
// still deciding; colours under the product in the list.
async function swatches() {
	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'swatches.php' ), 'on' ], { encoding: 'utf8' } ) );
	const page = await browser.newPage( { viewport: { width: 1280, height: 900 } } );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( made.product );

	const colours = page.locator( '.zola-swatches[data-for="' + made.taxonomy + '"]' );
	const sizes = page.locator( '.zola-swatches[data-for="size"]' );
	const select = page.locator( 'select#' + made.taxonomy.replace( /([^\w-])/g, '\\$1' ) );
	await colours.waitFor();
	check( 'swatches: colours and sizes stand in for the lists', 3 === await colours.locator( '.zola-swatch' ).count() && 2 === await sizes.locator( '.zola-swatch' ).count() && await select.evaluate( ( node ) => node.classList.contains( 'zola-swatches__select' ) && '0' === getComputedStyle( node ).opacity && '-1' === node.getAttribute( 'tabindex' ) ) && 'radiogroup' === await colours.getAttribute( 'role' ) );
	check( 'swatches: a colour shows its colour and is named', 'rgb(47, 111, 214)' === await colours.locator( '.zola-swatch[data-value="blue"] .zola-swatch__color' ).evaluate( ( node ) => getComputedStyle( node ).backgroundColor ) && 'Blue' === ( await colours.locator( '.zola-swatch[data-value="blue"] .screen-reader-text' ).textContent() ) );
	check( 'swatches: one stop in the tab order per group', 1 === await colours.locator( '.zola-swatch[tabindex="0"]' ).count() );

	await colours.locator( '.zola-swatch[data-value="green"]' ).click();
	check( 'swatches: a click chooses in the shop’s list', 'green' === await select.inputValue() && 'true' === await colours.locator( '.zola-swatch[data-value="green"]' ).getAttribute( 'aria-checked' ) );
	await page.waitForFunction( () => document.querySelector( '.zola-swatches[data-for="size"] .zola-swatch[data-value="M"]' ).hidden );
	check( 'swatches: a size the colour does not come in is taken away', await sizes.locator( '.zola-swatch[data-value="M"]' ).isHidden() && await sizes.locator( '.zola-swatch[data-value="S"]' ).isVisible() );
	await sizes.locator( '.zola-swatch[data-value="S"]' ).click();
	await page.waitForFunction( () => document.querySelector( 'input.variation_id' ).value && ! document.querySelector( '.single_add_to_cart_button' ).classList.contains( 'disabled' ), null, { timeout: 10000 } ).catch( () => {} );
	check( 'swatches: both chosen, the shop finds that tee and can add it', '' !== await page.locator( 'input.variation_id' ).inputValue() && await page.locator( '.single_add_to_cart_button:not(.disabled)' ).count() === 1 );

	// The keyboard: arrows move along the colours and choose.
	await colours.locator( '.zola-swatch[data-value="green"]' ).focus();
	await page.keyboard.press( 'ArrowLeft' );
	check( 'swatches: the arrow keys move to the next colour and choose it', 'blue' === await select.inputValue() && await colours.locator( '.zola-swatch[data-value="blue"]' ).evaluate( ( node ) => node === document.activeElement ) );
	await page.locator( '.reset_variations' ).click();
	await page.waitForFunction( () => ! document.querySelector( '.zola-swatches .zola-swatch[aria-checked="true"]' ) );
	check( 'swatches: Clear empties every choice', '' === await select.inputValue() && await sizes.locator( '.zola-swatch[data-value="M"]' ).isVisible() );

	// In the list: the colours under the product, pointing at one shows its picture, the link chooses it.
	await page.goto( made.shop );
	const card = page.locator( 'li.product', { hasText: made.name } );
	const links = card.locator( '.zola-swatches--list .zola-swatch' );
	check( 'swatches: the list shows the colours under the product', 3 === await links.count() && ! await card.locator( 'a.woocommerce-LoopProduct-link .zola-swatches' ).count() );
	const picture = card.locator( 'img' ).first();
	const before = await picture.getAttribute( 'src' );
	const blue = links.filter( { has: page.locator( '[style*="2f6fd6"]' ) } );
	await blue.hover();
	check( 'swatches: pointing at a colour shows its picture', before !== await picture.getAttribute( 'src' ) && await picture.getAttribute( 'src' ) === await blue.getAttribute( 'data-image' ) );
	await page.mouse.move( 5, 5 );
	check( 'swatches: and puts the picture back after', before === await picture.getAttribute( 'src' ) );
	check( 'swatches: each colour is at least 24px to tap', ( await blue.boundingBox() ).width >= 24 );
	await blue.click();
	await page.waitForURL( /attribute_pa_zola-colour=blue/ );
	await page.locator( '.zola-swatches[data-for] .zola-swatch[aria-checked="true"]' ).first().waitFor();
	check( 'swatches: the link opens the product with that colour chosen', 'blue' === await page.locator( '.zola-swatches[data-for] .zola-swatch[aria-checked="true"]' ).first().getAttribute( 'data-value' ) );
	check( 'swatches: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'swatches.php' ), 'off' ] );
}

// The sticky Add to cart bar: hidden until the product's own button has scrolled away.
async function stickyCart() {
	const php = ( ...args ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'mod.php' ), ...args ] );
	php( 'set', 'zola_sticky_add_to_cart', 'true' );
	const context = await browser.newContext( { viewport: { width: 1280, height: 700 } } );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( base + '/product/plain-tee/' );
	const bar = page.locator( '[data-zola-sticky-cart]' );
	check( 'sticky cart: the bar is there but hidden at the top of the page', 1 === await bar.count() && ! await bar.isVisible() );
	await page.mouse.wheel( 0, 3000 );
	await page.waitForFunction( () => document.querySelector( '[data-zola-sticky-cart]' ).classList.contains( 'is-shown' ) );
	await page.waitForTimeout( 350 );
	const box = await bar.boundingBox();
	check( 'sticky cart: once the button scrolls away the bar shows at the bottom', await bar.isVisible() && Math.round( box.y + box.height ) === 700 && ( await bar.locator( '.zola-sticky-cart__name' ).textContent() ) === 'Plain tee' );
	await bar.locator( 'button[type="submit"]' ).click();
	await page.waitForLoadState( 'load' );
	check( 'sticky cart: its button puts the product in the cart', '1' === ( await page.locator( '.zola-cart__count' ).first().textContent() ).trim() );
	await page.mouse.wheel( 0, 3000 );
	await page.waitForFunction( () => document.querySelector( '[data-zola-sticky-cart]' ).classList.contains( 'is-shown' ) );
	await page.mouse.wheel( 0, -5000 );
	await page.waitForFunction( () => ! document.querySelector( '[data-zola-sticky-cart]' ).classList.contains( 'is-shown' ) );
	await page.waitForTimeout( 350 );
	check( 'sticky cart: back at the button, the bar goes away', ! await bar.isVisible() );

	// A product with choices: the bar takes the visitor back to them.
	await page.goto( base + '/product/hoodie/' );
	await page.mouse.wheel( 0, 3000 );
	await page.waitForFunction( () => document.querySelector( '[data-zola-sticky-cart]' ).classList.contains( 'is-shown' ) );
	await bar.locator( '.zola-sticky-cart__choose' ).click();
	await page.waitForFunction( () => document.activeElement && document.activeElement.closest( 'form.cart' ) );
	check( 'sticky cart: Choose options moves to the choices', await page.evaluate( () => !! document.activeElement.closest( '.summary form.cart' ) ) );
	await page.setViewportSize( { width: 390, height: 700 } );
	check( 'sticky cart: nothing wider than a phone', await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	check( 'sticky cart: no script errors', ! errors.length, errors.join( ' | ' ) );
	await context.close();
	php( 'unset', 'zola_sticky_add_to_cart' );
	php( 'set', 'zola_sticky_add_to_cart', 'false' );
	php( 'unset', 'zola_sticky_add_to_cart' );
}

// Filters on the shop's own list: a sidebar of the shop's filter widgets, and the list changed in place.
async function shopFilters() {
	const php = ( file, ...args ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', file ), ...args ], { encoding: 'utf8' } );
	php( 'swatches.php', 'on' );
	php( 'mod.php', 'set', 'zola_shop_filters', '"sidebar"' );
	const page = await browser.newPage( { viewport: { width: 1280, height: 900 } } );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( base + '/shop/' );
	const sidebar = page.locator( 'aside.zola-shop-sidebar' );
	const products = page.locator( '[data-zola-shop-region="results"] ul.products > li.product' );
	const all = await products.count();
	check( 'filters: a sidebar beside the products, with the shop’s own filters', await sidebar.isVisible() && await sidebar.locator( '.widget_product_categories' ).count() === 1 && await sidebar.locator( '.widget_price_filter' ).count() === 1 && await sidebar.locator( '.widget_layered_nav' ).count() >= 1 );
	const before = await sidebar.boundingBox();
	const list = await page.locator( '[data-zola-shop-region="results"]' ).boundingBox();
	check( 'filters: the sidebar is on the left of the list', before.x + before.width <= list.x );

	// A colour filter: the list changes, the page is not loaded again, the address follows.
	await page.evaluate( () => { window.zolaStillHere = true; } );
	const blue = sidebar.locator( '.widget_layered_nav a', { hasText: 'Blue' } );
	await blue.click();
	await page.waitForURL( /filter_zola-colour=blue/ );
	await page.waitForFunction( () => ! document.querySelector( '[data-zola-shop-region="results"][aria-busy]' ) );
	check( 'filters: a filter changes the list in place', true === await page.evaluate( () => window.zolaStillHere ) && 1 === await products.count() && ( await products.first().textContent() ).includes( 'Zola swatch tee' ) );
	check( 'filters: the number found is read out', /1|result/i.test( await page.locator( '.zola-shop-status' ).textContent() ) );
	check( 'filters: the active filter shows in the sidebar', 1 === await sidebar.locator( '.widget_layered_nav_filters a', { hasText: 'Blue' } ).count() );

	// The sort order, then Back.
	await page.goBack();
	await page.waitForFunction( ( count ) => document.querySelectorAll( '[data-zola-shop-region="results"] ul.products > li.product' ).length === count, all );
	check( 'filters: Back brings the whole list back', true === await page.evaluate( () => window.zolaStillHere ) && all === await products.count() );
	await page.locator( '.woocommerce-ordering select.orderby' ).selectOption( 'price-desc' );
	await page.waitForURL( /orderby=price-desc/ );
	await page.waitForFunction( () => ! document.querySelector( '[data-zola-shop-region="results"][aria-busy]' ) );
	const prices = await products.evaluateAll( ( items ) => items.map( ( item ) => Number( ( item.querySelector( '.price ins .amount, .price > .amount, .price .amount' ) || { textContent: '0' } ).textContent.replace( /[^0-9.]/g, '' ) ) ) );
	check( 'filters: the sort order changes the list in place', true === await page.evaluate( () => window.zolaStillHere ) && prices[ 0 ] >= prices[ prices.length - 1 ], prices );

	// A category link, and a new tab left to the browser.
	await sidebar.locator( '.widget_product_categories a', { hasText: 'Shirts' } ).click();
	await page.waitForURL( /product-category\/shirts/ );
	await page.waitForFunction( () => ! document.querySelector( '[data-zola-shop-region="results"][aria-busy]' ) );
	check( 'filters: a category opens in place too', true === await page.evaluate( () => window.zolaStillHere ) && ( await page.title() ).includes( 'Shirts' ) );
	check( 'filters: no script errors', ! errors.length, errors.join( ' | ' ) );

	// The panel: a Filter button opens the filters over the page; it stays open while the list changes.
	php( 'mod.php', 'set', 'zola_shop_filters', '"panel"' );
	await page.goto( base + '/shop/' );
	await page.locator( '.zola-shop-filter-button' ).click();
	const panel = page.locator( '#zola-shop-panel' );
	check( 'filters: the Filter button opens the panel', await panel.isVisible() );
	await panel.locator( '.widget_layered_nav a', { hasText: 'Red' } ).click();
	await page.waitForURL( /filter_zola-colour=red/ );
	await page.waitForFunction( () => ! document.querySelector( '[data-zola-shop-region="results"][aria-busy]' ) );
	check( 'filters: the panel stays open while the list changes', await panel.isVisible() && 1 === await products.count() );
	await page.keyboard.press( 'Escape' );
	check( 'filters: Escape closes the panel', ! await panel.isVisible() );
	await page.setViewportSize( { width: 390, height: 800 } );
	check( 'filters: nothing wider than a phone', await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	await page.close();
	php( 'mod.php', 'unset', 'zola_shop_filters' );
	php( 'swatches.php', 'off' );
}

// Catalog mode: the products without prices or buy buttons, a button of the owner's choosing, no cart.
async function catalog() {
	const php = ( ...args ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'mod.php' ), ...args ] );
	php( 'set', 'zola_catalog_mode', '"price"', 'zola_catalog_button_url', '"/sample-page/?about={product}"' );
	const context = await browser.newContext( { viewport: { width: 1280, height: 900 } } );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( base + '/shop/' );
	check( 'catalog: the shop lists products without prices or buy buttons', await page.locator( 'ul.products li.product' ).count() > 0 && 0 === await page.locator( 'ul.products .price, ul.products .add_to_cart_button' ).count() );
	check( 'catalog: no cart in the header', 0 === await page.locator( '.zola-cart' ).count() );
	await page.goto( base + '/product/plain-tee/' );
	const button = page.locator( '.zola-catalog-button a' );
	check( 'catalog: the product page has the owner’s button instead of the cart form', 0 === await page.locator( 'form.cart, .summary .price' ).count() && /about=Plain%20tee/.test( await button.getAttribute( 'href' ) ) );
	const cart = await page.goto( base + '/cart/' );
	check( 'catalog: the cart leads back to the shop', /\/shop\/?$/.test( page.url() ) && cart.ok() );
	check( 'catalog: no script errors', ! errors.length, errors.join( ' | ' ) );
	await context.close();
	php( 'unset', 'zola_catalog_mode', 'zola_catalog_button_url' );
}

// Popups: one opens by itself after a second and not again the next time; one opens only from a link, in the corner.
async function popups() {
	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'popups.php' ), 'on' ], { encoding: 'utf8' } ) );
	const context = await browser.newContext( { viewport: { width: 1280, height: 800 } } );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( made.page );
	const timed = page.locator( '#zola-popup-' + made.timed );
	const linked = page.locator( '#zola-popup-' + made.linked );
	check( 'popups: both are in the page, closed', 2 === await page.locator( 'dialog[data-zola-popup]' ).count() && ! await timed.isVisible() && ! await linked.isVisible() );
	await timed.waitFor( { state: 'visible', timeout: 5000 } );
	check( 'popups: the timed one opens by itself, modal, named and with its content', await timed.evaluate( ( node ) => node.matches( ':modal' ) ) && 'Zola popup test: news' === await timed.getAttribute( 'aria-label' ) && ( await timed.textContent() ).includes( 'Join the newsletter' ) );
	const box = await timed.boundingBox();
	check( 'popups: small is at most 420px wide, in the middle', box.width <= 420 && Math.abs( box.x + box.width / 2 - 640 ) < 4, box );
	await page.keyboard.press( 'Escape' );
	check( 'popups: Escape closes it', ! await timed.isVisible() );
	await page.reload();
	await page.waitForTimeout( 2000 );
	check( 'popups: once seen it waits its days', ! await timed.isVisible() );

	// The linked one: only from its link, in the corner, the page still usable; the close button closes it and the focus goes back.
	const link = page.locator( 'a[href="#zola-popup-' + made.linked + '"]' );
	await link.click();
	await linked.waitFor( { state: 'visible' } );
	const corner = await linked.boundingBox();
	check( 'popups: a link opens it, in the corner, not modal', await linked.evaluate( ( node ) => node.open && ! node.matches( ':modal' ) ) && corner.x + corner.width > 1200 && corner.y + corner.height > 760, corner );
	check( 'popups: the close button is at least 24px', ( await linked.locator( '.zola-popup__close' ).boundingBox() ).width >= 24 );
	await linked.locator( '.zola-popup__close' ).click();
	check( 'popups: the close button closes it and the focus goes back to the link', ! await linked.isVisible() && await link.evaluate( ( node ) => node === document.activeElement ) );
	check( 'popups: no script errors', ! errors.length, errors.join( ' | ' ) );
	await context.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'popups.php' ), 'off' ] );
}

// The mega menu: a saved Block as a wide panel under the header, by pointer, keyboard and on a phone.
async function megaMenu() {
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'mega.php' ), 'on' ], { encoding: 'utf8' } );
	const page = await browser.newPage( { viewport: { width: 1280, height: 800 } } );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( base + '/sample-page/' );
	const desktop = page.locator( '.site-header-builder__device--desktop' );
	const item = desktop.locator( 'li.zola-mega-item' );
	const panel = item.locator( '> .zola-mega' );
	check( 'mega menu: the item is marked, its panel closed', 1 === await item.count() && ! await panel.isVisible() );
	await item.locator( '> a' ).hover();
	await panel.waitFor( { state: 'visible' } );
	const box = await panel.boundingBox();
	const header = await page.locator( '[data-site-header]' ).boundingBox();
	check( 'mega menu: pointing opens a panel as wide as the header, right under it', box.width >= 1270 && Math.abs( box.y - ( header.y + header.height ) ) < 3, { box, header } );
	const columns = panel.locator( '.zola-el-col' );
	const first = await columns.nth( 0 ).boundingBox();
	const second = await columns.nth( 1 ).boundingBox();
	check( 'mega menu: the Block’s columns sit side by side', 3 === await columns.count() && second.x > first.x + first.width - 1 && Math.abs( second.y - first.y ) < 2 );
	check( 'mega menu: links keep their own look, not the menu’s', 'inline' === await panel.locator( '.zola-el-text a' ).first().evaluate( ( node ) => getComputedStyle( node ).display ) );
	await page.mouse.move( 640, 700 );
	await page.locator( 'body' ).click( { position: { x: 5, y: 700 } } );
	check( 'mega menu: it closes when the pointer leaves', ! await panel.isVisible() );

	// The keyboard: reaching the item's link opens it, and Tab goes on into it.
	await item.locator( '> a' ).focus();
	check( 'mega menu: the keyboard opens it from the item’s link', await panel.isVisible() );
	await page.keyboard.press( 'Tab' );
	check( 'mega menu: Tab goes into the panel', await panel.evaluate( ( node ) => node.contains( document.activeElement ) ) && await panel.isVisible() );

	// A phone: inside the menu, folded like a submenu, opened by its button.
	await page.setViewportSize( { width: 390, height: 800 } );
	await page.goto( base + '/sample-page/' );
	await page.locator( '.site-header-builder__device--mobile .menu-toggle' ).first().click();
	const phoneItem = page.locator( '.zola-mega-item:visible' ).first();
	const phonePanel = phoneItem.locator( '> .zola-mega' );
	const phoneToggle = phoneItem.locator( '> .site-nav__submenu-toggle' );
	check( 'mega menu: on a phone it starts folded', ! await phonePanel.isVisible() );
	await phoneToggle.click();
	const phoneBox = await phonePanel.boundingBox();
	check( 'mega menu: its button unfolds it inside the menu, says so, and it fits', !! phoneBox && 'true' === await phoneToggle.getAttribute( 'aria-expanded' ) && phoneBox.width <= 390 && 'static' === await phonePanel.evaluate( ( node ) => getComputedStyle( node ).position ), phoneBox );
	check( 'mega menu: nothing wider than a phone', await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	check( 'mega menu: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'mega.php' ), 'off' ] );
}

// A header made in Zola Builder: its menus, how it stays while the page scrolls, and a bar that can be closed.
async function builtHeader() {
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'mega.php' ), 'header' ], { encoding: 'utf8' } );
	const context = await browser.newContext( { viewport: { width: 1280, height: 800 } } );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( base + '/shop/' );
	const header = page.locator( '.zola-site-header' );
	const row = header.locator( '.zola-el-header' );
	const item = header.locator( '.zola-el-nav__item.has-mega' );
	const panel = item.locator( ':scope > .zola-el-nav__sub' );
	const opener = item.locator( ':scope > .zola-el-nav__open' );
	check( 'header: its menu shows the tag beside the item, the mega menu closed', 'Sale' === await item.locator( '.zola-menu-tag' ).textContent() && ! await panel.isVisible() );
	await item.locator( '> a' ).hover();
	await panel.waitFor( { state: 'visible' } );
	const box = await panel.boundingBox();
	const bar = await row.boundingBox();
	check( 'header: pointing opens the mega menu, as wide as the header and right under it', box.width >= 1150 && box.x >= 0 && box.x + box.width <= 1280 && Math.abs( box.y - ( bar.y + bar.height ) ) < 12, { box, bar } );
	await page.mouse.move( 640, 780 );
	await panel.waitFor( { state: 'hidden' } );
	await opener.focus();
	await page.keyboard.press( 'Enter' );
	check( 'header: its button opens the mega menu', await panel.isVisible() && 'true' === await opener.getAttribute( 'aria-expanded' ) );
	await page.keyboard.press( 'Tab' );
	check( 'header: Tab goes into it', await panel.evaluate( ( node ) => node.contains( document.activeElement ) ) );
	await page.keyboard.press( 'Escape' );
	const closed = await panel.waitFor( { state: 'hidden', timeout: 2000 } ).then( () => true, () => false );
	check( 'header: Escape closes it and goes back to the button', closed && await opener.evaluate( ( node ) => node === document.activeElement ) );

	// Scrolled: the bar goes, the row stays and gets lower, and the page under it does not move.
	const before = await page.evaluate( () => document.documentElement.scrollHeight );
	await page.evaluate( () => window.scrollTo( 0, 500 ) );
	await page.waitForFunction( () => document.querySelector( '.zola-site-header' ).classList.contains( 'is-stuck' ) );
	await page.waitForTimeout( 400 );
	const stuck = await row.boundingBox();
	check( 'header: scrolled, its row stays at the top and is lower', Math.abs( stuck.y ) < 2 && stuck.height < bar.height, { stuck, bar } );
	check( 'header: the page keeps its height', before === await page.evaluate( () => document.documentElement.scrollHeight ) );
	await page.evaluate( () => window.scrollTo( 0, 0 ) );
	await page.waitForFunction( () => ! document.querySelector( '.zola-site-header' ).classList.contains( 'is-stuck' ) );

	const note = header.locator( '.zola-el-announcement' );
	await note.locator( '.zola-el-announcement__close' ).click();
	check( 'announcement: its button closes it', ! await note.isVisible() );
	await page.reload();
	check( 'announcement: it stays closed on the next page', ! await note.isVisible() );

	// The branch of the page viewed starts open, so another page.
	await page.setViewportSize( { width: 390, height: 800 } );
	await page.goto( base + '/sample-page/' );
	await header.locator( '.zola-el-nav__toggle' ).click();
	const branch = header.locator( '.zola-el-nav .zola-el-panel details' ).first();
	await branch.locator( ':scope > summary' ).click();
	check( 'header: on a phone the mega menu unfolds in the menu panel and fits', await branch.locator( '.zola-mega__inner' ).isVisible() && await branch.locator( '.zola-mega__inner' ).evaluate( ( node ) => node.scrollWidth <= node.clientWidth + 1 ) && await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	check( 'header: no script errors', ! errors.length, errors.join( ' | ' ) );
	await context.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'mega.php' ), 'off' ] );
}

// Starter sites: the screen where one is chosen, its preview, and the imported shop site as a visitor sees it.
async function starterSites() {
	const editor = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'editing.php' ), 'on' ], { encoding: 'utf8' } ) );
	const admin = await browser.newContext( { viewport: { width: 1440, height: 900 } } );
	await admin.addCookies( editor.cookies );
	const screen = await admin.newPage();
	screen.setDefaultTimeout( 10000 );
	const errors = [];
	screen.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await screen.goto( base + '/wp-admin/admin.php?page=zola-starter-sites' );
	const shot = screen.locator( '.zola-starter__shot' ).first();
	const drawn = await shot.evaluate( ( box ) => {
		const frame = box.querySelector( 'iframe' );
		return { box: box.clientWidth, frame: frame.getBoundingClientRect().width, page: frame.offsetWidth };
	} );
	check( 'starter sites: each is drawn as wide as a screen, scaled into its card', 6 <= await screen.locator( '.zola-starter__card' ).count() && 1280 === drawn.page && Math.abs( drawn.box - drawn.frame ) < 2, drawn );

	await screen.goto( base + '/wp-admin/admin.php?page=zola-starter-sites&site=cafe' );
	const view = screen.frameLocator( '.zola-starter__frame iframe' );
	const button = () => view.locator( '.zola-site-header a.zola-el-button' ).first().evaluate( ( node ) => getComputedStyle( node ).backgroundColor, null, { timeout: 2000 } );
	check( 'starter sites: the preview is the site, with its header, menu and one main heading', 1 === await view.locator( 'h1' ).count() && 4 <= await view.locator( '.zola-el-nav__menu a' ).count() );
	await screen.locator( 'input[name="accent"]' ).evaluate( ( input ) => {
		input.value = '#7c3aed';
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	} );
	await view.locator( 'html' ).waitFor();
	const colored = async ( color ) => {
		for ( let i = 0; i < 40; i++ ) {
			if ( color === await button().catch( () => '' ) ) {
				return true;
			}
			await screen.waitForTimeout( 150 );
		}
		return false;
	};
	check( 'starter sites: the preview follows the color chosen', await colored( 'rgb(124, 58, 237)' ) );
	await view.locator( '.zola-el-nav__menu a', { hasText: 'Contact' } ).first().click();
	await view.locator( '.zola-el-form' ).first().waitFor();
	check( 'starter sites: its links lead to its other pages, still in that color', await colored( 'rgb(124, 58, 237)' ) );
	await screen.locator( 'input[name="look"]' ).uncheck();
	await screen.waitForTimeout( 800 );
	check( 'starter sites: without its look the page shows in the site’s own, and stays the page viewed', 0 < await view.locator( '.zola-el-form' ).count() && ! await colored( 'rgb(124, 58, 237)' ) && await screen.locator( 'input[name="accent"]' ).isDisabled() );
	await screen.click( '[data-starter-size="390"]' );
	check( 'starter sites: the preview as on a phone', 390 === await screen.locator( '.zola-starter__frame iframe' ).evaluate( ( node ) => node.offsetWidth ) && await view.locator( 'html' ).evaluate( ( node ) => node.scrollWidth <= 390 ) );
	const refused = await browser.newPage();
	check( 'starter sites: a visitor is not shown the preview', 403 === ( await refused.goto( base + '/?zola_starter_preview=cafe' ) ).status() );
	await refused.close();

	// Adding one with the form, and taking it away again.
	await screen.goto( base + '/wp-admin/admin.php?page=zola-starter-sites&site=studio' );
	await Promise.all( [ screen.waitForURL( /done=import/ ), screen.locator( '[data-starter-wait]' ).click() ] );
	check( 'starter sites: the form adds the site, and the screen says which is in place', 1 === await screen.locator( '.notice-success' ).count() && 4 === await screen.locator( '.zola-starter__current li' ).count() && 0 === await screen.locator( '.zola-starter__card .button-primary' ).count() );
	await screen.goto( base + '/wp-admin/admin.php?page=zola-starter-sites&remove=1' );
	await Promise.all( [ screen.waitForURL( /done=remove/ ), screen.locator( '.wrap input[type="submit"]' ).click() ] );
	check( 'starter sites: and takes it away', 1 === await screen.locator( '.notice-success' ).count() && 0 === await screen.locator( '.zola-starter__current' ).count() );
	check( 'starter sites: no script errors on the screen', ! errors.length, errors.join( ' | ' ) );
	await admin.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'editing.php' ), 'off' ] );

	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'starter.php' ), 'on' ], { encoding: 'utf8' } ) );
	const page = await browser.newPage( { viewport: { width: 1280, height: 800 } } );
	errors.length = 0;
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( base + '/' );
	check( 'starter sites: its Home page is the home page, with one main heading', 1 === await page.locator( 'h1' ).count() );
	check( 'starter sites: the home page shows the shop’s products and categories', 4 <= await page.locator( '.zola-el-products li.product' ).count() && 4 <= await page.locator( '.zola-el-product-categories__items > *' ).count() );
	const nav = page.locator( '.zola-site-header .zola-el-nav' ).first();
	check( 'starter sites: its menu is in the header', 0 < await nav.getByRole( 'link', { name: 'About us' } ).count() && 0 < await nav.getByRole( 'link', { name: 'Contact' } ).count() );
	check( 'starter sites: every picture is there', 0 === await page.evaluate( () => [ ...document.images ].filter( ( image ) => image.complete && ! image.naturalWidth ).length ) );
	await page.goto( made.contact );
	check( 'starter sites: the contact page has one main heading and a form', 1 === await page.locator( 'h1' ).count() && 0 < await page.locator( 'form.zola-el-form, .zola-el-form form' ).count() );
	await page.setViewportSize( { width: 390, height: 800 } );
	await page.goto( base + '/' );
	check( 'starter sites: nothing wider than a phone', await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	check( 'starter sites: no script errors', ! errors.length, errors.join( ' | ' ) );
	await page.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'starter.php' ), 'off' ] );
}

// Zola > Setup: a store that looks new gets its name, colors, features and first pages, step by step.
async function setupScreen() {
	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'setup.php' ), 'on' ], { encoding: 'utf8' } ) );
	const context = await browser.newContext( { viewport: { width: 1280, height: 900 } } );
	await context.addCookies( made.cookies );
	const page = await context.newPage();
	page.setDefaultTimeout( 10000 );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	const next = async ( step, button ) => Promise.all( [ page.waitForURL( new RegExp( 'step=' + step ) ), page.locator( '.zola-setup ' + button ).click() ] );

	await page.goto( base + '/wp-admin/themes.php?activated=true' );
	check( 'setup: it opens by itself when the theme is turned on at a new site', page.url().includes( 'page=zola-setup' ) && 'site' === await page.locator( '[name="step"]' ).inputValue() );
	await page.locator( '[name="blogname"]' ).fill( 'Corner & Co' );
	await page.locator( '[name="zola_accent_color"]' ).fill( '#7c3aed' );
	await next( 'features', '[type="submit"]' );
	await page.locator( '#zola_breadcrumbs' ).check();
	await next( 'start', '[type="submit"]' );
	check( 'setup: pages to begin with, or a starter site', 3 === await page.locator( '.zola-setup__card [type="checkbox"]' ).count() && 6 <= await page.locator( '.zola-starter__card' ).count() );
	await page.locator( '.zola-starter__card .button-primary' ).first().click();
	const accent = page.locator( '[data-starter-form] [name="accent"]' );
	check( 'setup: a starter site begins with the color chosen', '#7c3aed' === await accent.inputValue() && ( await page.locator( '.zola-starter__frame iframe' ).getAttribute( 'src' ) ).includes( '7c3aed' ) );
	await page.locator( '.zola-setup > p > a' ).click();
	await next( 'done', '.zola-setup__card [type="submit"]' );
	const checks = page.locator( '.zola-setup__checks li' );
	check( 'setup: it says what is done and what is left', 0 < await checks.locator( '.zola-status--ok' ).count() && 0 < await checks.locator( '.zola-status--notice' ).count() && 1 === await checks.first().locator( '.zola-status--ok' ).count() );
	await page.goto( base + '/wp-admin/themes.php?activated=true' );
	check( 'setup: later it stays away', page.url().includes( 'themes.php' ) );
	await page.goto( base + '/' );
	const look = await page.evaluate( () => [ '--zola-accent', '--zola-link-color' ].map( ( name ) => getComputedStyle( document.documentElement ).getPropertyValue( name ).trim() ) );
	check( 'setup: the site has its name, its color and a homepage', ( await page.title() ).includes( 'Corner & Co' ) && look.every( ( color ) => '#7c3aed' === color ) && 1 === await page.locator( 'h1' ).count() && 1 === await page.locator( 'body.home.page' ).count(), look );
	await page.goto( base + '/contact/' );
	check( 'setup: the contact page has a form', 1 === await page.locator( 'form.zola-el-form' ).count() );
	await page.goto( base + '/wp-admin/admin.php?page=zola-setup&step=features' );
	check( 'setup: a feature turned on is on', await page.locator( '#zola_breadcrumbs' ).isChecked() );
	check( 'setup: no script errors', ! errors.length, errors.join( ' | ' ) );
	await context.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'setup.php' ), 'off' ] );
}

// The cart page laid out in Zola Builder: the shop's own form and totals in the builder's columns, updated in place.
async function cartPage() {
	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'cart.php' ), 'on' ], { encoding: 'utf8' } ) );
	const context = await browser.newContext( { viewport: { width: 1280, height: 900 } } );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( base + '/?add-to-cart=' + made.product );
	await page.goto( made.cart );
	const cart = page.locator( '.zola-el-cart' );
	check( 'cart: the builder’s page holds the shop’s cart form and totals, once each', 1 === await cart.locator( 'form.woocommerce-cart-form' ).count() && 1 === await cart.locator( '.cart_totals' ).count() && 0 === await page.locator( '.cart-collaterals' ).count() );
	check( 'cart: the product is listed with its quantity', /Plain tee/.test( await cart.locator( '.woocommerce-cart-form' ).textContent() ) && '1' === await cart.locator( 'input.qty' ).first().inputValue() );
	const items = await cart.locator( '.zola-el-cart-items' ).boundingBox();
	const totals = await cart.locator( '.zola-el-cart-totals' ).boundingBox();
	check( 'cart: the products and the totals sit side by side on a wide screen', totals.x > items.x + items.width - 1, { items, totals } );
	check( 'cart: the steps above show the cart as the current one', /Shopping cart|ตะกร้า/.test( await page.locator( '.zola-el-checkout-steps [aria-current="step"]' ).textContent() ) );
	check( 'cart: the products suggested for it are shown', ( await cart.locator( '.zola-el-cart-cross-sells' ).textContent() ).includes( made.suggests ) );
	check( 'cart: Proceed to checkout leads to the checkout', made.checkout === await cart.locator( '.cart_totals a.checkout-button' ).getAttribute( 'href' ) );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/cart-1-desktop.png', fullPage: true } );
	}

	// A new quantity: the shop's script sends the form and swaps the totals in place, wherever they sit.
	const before = await cart.locator( '.cart_totals .order-total' ).textContent();
	await cart.locator( 'input.qty' ).first().fill( '3' );
	await cart.locator( 'button[name="update_cart"]' ).click();
	await page.waitForFunction( ( was ) => {
		const total = document.querySelector( '.cart_totals .order-total' );
		return total && total.textContent !== was && ! document.querySelector( '.blockUI' );
	}, before, { timeout: 20000 } ).catch( () => {} );
	const after = ( await cart.locator( '.cart_totals .order-total' ).textContent() ).replace( /[^\d.]/g, '' );
	check( 'cart: a new quantity updates the totals in their own column, without reloading', Math.abs( parseFloat( after ) - made.price * 3 ) < 0.01 && 1 === await page.locator( '.zola-el-cart-totals .cart_totals' ).count(), after );

	// A phone: one column, nothing wider than the screen.
	await page.setViewportSize( { width: 390, height: 844 } );
	await page.reload();
	const narrowItems = await page.locator( '.zola-el-cart-items' ).boundingBox();
	const narrowTotals = await page.locator( '.zola-el-cart-totals' ).boundingBox();
	check( 'cart: on a phone the totals come below the products, nothing wider than the screen', narrowTotals.y > narrowItems.y + narrowItems.height - 1 && await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/cart-2-phone.png', fullPage: true } );
	}

	// Taking the last product out: the shop's own empty cart message, in place.
	await page.setViewportSize( { width: 1280, height: 900 } );
	await page.locator( '.woocommerce-cart-form a.remove' ).first().click();
	await page.locator( '.wc-empty-cart-message' ).waitFor( { timeout: 20000 } ).catch( () => {} );
	check( 'cart: taking the last product out shows the shop’s empty cart message', 1 === await page.locator( '.zola-el-cart .wc-empty-cart-message' ).count() && 0 === await page.locator( 'form.woocommerce-cart-form' ).count() );
	await page.waitForFunction( () => '0' === document.querySelector( '.zola-cart__count' )?.textContent.trim(), null, { timeout: 10000 } ).catch( () => {} );
	check( 'cart: the header’s count follows the emptied cart', '0' === ( await page.locator( '.zola-cart__count' ).first().textContent() ).trim() );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/cart-3-empty.png' } );
	}
	check( 'cart: no script errors', ! errors.length, errors.join( ' | ' ) );
	await context.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'cart.php' ), 'off' ] );
}

// The My account page laid out in Zola Builder: the shop's sign-in form for visitors, the menu and content where the builder put them.
async function accountPage() {
	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'account.php' ), 'on' ], { encoding: 'utf8' } ) );
	const context = await browser.newContext( { viewport: { width: 1280, height: 900 } } );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( made.account );
	check( 'account: signed out, the shop’s own sign-in form shows in the builder’s page', 1 === await page.locator( '.zola-el-account form.woocommerce-form-login' ).count() && 0 === await page.locator( '.zola-el-account-nav, .zola-el-account-content' ).count() );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/account-3-signin.png' } );
	}

	await page.fill( '#username', made.login );
	await page.fill( '#password', made.password );
	await page.locator( 'button[name="login"]' ).click();
	const nav = page.locator( '.zola-el-account-nav .woocommerce-MyAccount-navigation' );
	await nav.waitFor( { timeout: 20000 } ).catch( () => {} );
	const menu = await page.locator( '.zola-el-account-nav' ).boundingBox();
	const content = await page.locator( '.zola-el-account-content' ).boundingBox();
	check( 'account: signed in, the menu and the content sit side by side', menu && content && content.x > menu.x + menu.width - 1, { menu, content } );
	check( 'account: the menu and the content are there once each', 1 === await nav.count() && 1 === await page.locator( '.woocommerce-MyAccount-content' ).count() );
	check( 'account: the dashboard is the menu’s current link', 1 === await nav.locator( '.woocommerce-MyAccount-navigation-link--dashboard.is-active' ).count() );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/account-1-desktop.png', fullPage: true } );
	}

	await nav.locator( '.woocommerce-MyAccount-navigation-link--orders a' ).click();
	await page.waitForURL( /orders/ );
	check( 'account: Orders lists the customer’s order, the menu marking it', ( await page.locator( '.zola-el-account-content' ).textContent() ).includes( '#' + made.order ) && 1 === await page.locator( '.woocommerce-MyAccount-navigation-link--orders.is-active' ).count() );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/account-2-orders.png', fullPage: true } );
	}

	// The shop's own notices still show: signing out from a plain link asks first.
	await page.goto( made.account + 'customer-logout/' );
	check( 'account: the shop’s notices show above the content', 1 === await page.locator( '.zola-el-account-content .woocommerce-notices-wrapper a[href*="action=logout"]' ).count() );

	await page.setViewportSize( { width: 390, height: 844 } );
	await page.goto( made.account );
	const narrowMenu = await page.locator( '.zola-el-account-nav' ).boundingBox();
	const narrowContent = await page.locator( '.zola-el-account-content' ).boundingBox();
	check( 'account: on a phone the content comes below the menu, nothing wider than the screen', narrowContent.y > narrowMenu.y + narrowMenu.height - 1 && await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	check( 'account: no script errors', ! errors.length, errors.join( ' | ' ) );
	await context.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'account.php' ), 'off' ] );
}

// The checkout page laid out in Zola Builder: the shop's own form in the builder's columns, and an order placed through it.
async function checkoutPage() {
	const made = JSON.parse( execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'checkout.php' ), 'on' ], { encoding: 'utf8' } ) );
	const context = await browser.newContext( { viewport: { width: 1280, height: 900 } } );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( base + '/?add-to-cart=' + made.product );
	await page.goto( made.checkout );
	const form = page.locator( 'form.checkout.woocommerce-checkout' );
	check( 'checkout: the builder’s page holds the shop’s checkout form', 1 === await form.count() );
	check( 'checkout: billing, order summary and payment sit inside the form', 1 === await form.locator( '#billing_first_name' ).count() && 1 === await form.locator( '.woocommerce-checkout-review-order-table' ).count() && 1 === await form.locator( '#place_order' ).count() && 1 === await form.locator( '[name="woocommerce-process-checkout-nonce"]' ).count() );
	check( 'checkout: the cart’s product is in the order summary', /Plain tee/.test( await form.locator( '.woocommerce-checkout-review-order-table' ).textContent() ) );
	const details = await form.locator( '.zola-el-checkout-billing' ).boundingBox();
	const order = await form.locator( '.zola-el-checkout-review' ).boundingBox();
	check( 'checkout: the details and the order sit side by side on a wide screen', order.x > details.x + details.width - 1, { details, order } );
	check( 'checkout: the steps above show the checkout as the current one', 1 === await page.locator( '.zola-el-checkout-steps [aria-current="step"]' ).count() );
	// The shop's script refreshes the order summary in place, as on its own checkout.
	await page.waitForFunction( () => ! document.querySelector( '.woocommerce-checkout-payment .blockUI, .woocommerce-checkout-review-order-table.processing' ) );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/checkout-1-desktop.png', fullPage: true } );
	}

	// Fill what the form asks for and place the order.
	await page.fill( '#billing_first_name', 'Test' );
	await page.fill( '#billing_last_name', 'Buyer' );
	await page.fill( '#billing_email', made.email );
	for ( const field of await form.locator( '.woocommerce-billing-fields .validate-required' ).all() ) {
		const input = field.locator( 'input:visible' );
		if ( await input.count() && '' === await input.first().inputValue() ) {
			await input.first().fill( /postcode/.test( await input.first().getAttribute( 'id' ) ) ? '10110' : /phone/.test( await input.first().getAttribute( 'id' ) ) ? '0812345678' : 'Somewhere 1' );
		}
		const select = field.locator( 'select' );
		if ( await select.count() && '' === await select.first().inputValue() ) {
			const value = await select.first().locator( 'option:not([value=""])' ).first().getAttribute( 'value' );
			await select.first().selectOption( value, { force: true } );
		}
	}
	await page.waitForFunction( () => ! document.querySelector( '.blockUI' ) );
	await page.check( '#payment_method_cod', { force: true } );
	await page.click( '#place_order' );
	await page.waitForURL( /order-received/, { timeout: 20000 } ).catch( () => {} );
	check( 'checkout: placing the order through it reaches the shop’s own thank-you page', /order-received/.test( page.url() ) && 1 === await page.locator( '.woocommerce-order-overview, .woocommerce-thankyou-order-details' ).count(), page.url() + ' ' + ( await page.locator( '.woocommerce-error, .woocommerce-NoticeGroup' ).allTextContents() ).join( ' ' ) );
	check( 'checkout: the thank-you page is the one laid out in the builder, with the order', 1 === await page.locator( '.zola-el-thankyou .woocommerce-order-overview__order' ).count() && 1 === await page.locator( '.zola-el-thankyou section.woocommerce-order-details' ).count() && 0 === await page.locator( 'form.checkout' ).count() );
	check( 'checkout: the steps above mark the order as complete', /Order complete|เรียบร้อย/.test( await page.locator( '.zola-el-checkout-steps [aria-current="step"]' ).textContent() ) );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/checkout-3-thanks.png', fullPage: true } );
	}

	// A phone: one column, nothing wider than the screen.
	await page.goto( base + '/?add-to-cart=' + made.product );
	await page.setViewportSize( { width: 390, height: 844 } );
	await page.goto( made.checkout );
	const narrowDetails = await page.locator( '.zola-el-checkout-billing' ).boundingBox();
	const narrowOrder = await page.locator( '.zola-el-checkout-review' ).boundingBox();
	check( 'checkout: on a phone the order comes below the details, nothing wider than the screen', narrowOrder.y > narrowDetails.y + narrowDetails.height - 1 && await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	if ( process.env.SHOTS ) {
		await page.screenshot( { path: process.env.SHOTS + '/checkout-2-phone.png', fullPage: true } );
	}
	check( 'checkout: no script errors', ! errors.length, errors.join( ' | ' ) );
	await context.close();
	execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'checkout.php' ), 'off' ] );
}

// The site's cookie notice and age gate: the theme's own on the shop's pages, then ones made in the builder on every page.
async function notices() {
	const php = ( mode ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'notices.php' ), mode ] );
	php( 'on' );
	const guest = await browser.newContext( { viewport: { width: 1280, height: 800 } } );
	const errors = [];
	try {
		const page = await guest.newPage();
		page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
		const gate = page.locator( 'dialog.zola-el-age-gate' );
		const notice = page.locator( '[data-zola-cookie-notice]' );
		const popup = page.locator( 'dialog.zola-popup' );
		const shot = async ( name ) => process.env.SHOTS && page.screenshot( { path: `${ process.env.SHOTS }/${ name }.png` } );

		await page.goto( base + '/' );
		check( 'notices: a page outside the shop has no age gate, and the cookie notice waits', 0 === await gate.count() && ! await notice.isVisible() );
		await notice.waitFor( { state: 'visible', timeout: 3000 } );
		check( 'notices: then it shows', await notice.isVisible() );
		await popup.locator( '.zola-popup__close' ).click();
		await page.goto( base + '/shop/' );
		await gate.waitFor( { state: 'visible' } );
		await page.waitForTimeout( 300 );
		check( 'notices: the shop is behind the gate, and a popup waits for the answer', ! await popup.isVisible() );
		await shot( 'notice-age-own' );
		await page.keyboard.press( 'Escape' );
		check( 'notices: Escape does not get past the gate', await gate.isVisible() );
		await gate.locator( '[data-age-yes]' ).click();
		await popup.waitFor( { state: 'visible', timeout: 3000 } );
		check( 'notices: with a yes the shop opens, and the popup comes now', ! await gate.isVisible() );
		await popup.locator( '.zola-popup__close' ).click();
		await notice.waitFor( { state: 'visible', timeout: 3000 } );
		await notice.locator( '[data-zola-cookie-choice="rejected"]' ).click();
		await page.goto( base + '/product/plain-tee/' );
		await page.waitForTimeout( 1300 );
		check( 'notices: both answers are remembered', ! await gate.isVisible() && ! await notice.isVisible() );

		php( 'own' );
		await page.goto( base + '/' );
		await gate.waitFor( { state: 'visible' } );
		const box = await gate.boundingBox();
		check( 'notices: one made in the builder asks again when the version is raised, over the whole screen', 1280 === Math.round( box.width ) && 800 === Math.round( box.height ) && 1 === await gate.count(), box );
		await gate.locator( '.zola-el-bg__image' ).evaluate( ( image ) => image.decode().catch( () => {} ) );
		await shot( 'notice-age-photo' );
		await gate.locator( '[data-age-no]' ).click();
		check( 'notices: a no says why and leaves no way on', await gate.locator( '.zola-el-age-gate__sorry' ).isVisible() && ! await gate.locator( '[data-age-yes]' ).isVisible() );
		await page.setViewportSize( { width: 390, height: 800 } );
		await page.reload();
		await gate.locator( '[data-age-yes]' ).waitFor();
		check( 'notices: it fits a phone', await page.evaluate( () => document.documentElement.scrollWidth <= 390 ) && ( await gate.locator( '[data-age-yes]' ).boundingBox() ).width <= 358 );
		await shot( 'notice-age-phone' );
		const other = await browser.newContext( { viewport: { width: 1280, height: 800 } } );
		const second = await other.newPage();
		await second.goto( base + '/' );
		await second.locator( 'dialog.zola-el-age-gate [data-age-yes]' ).click();
		await second.locator( 'dialog.zola-popup .zola-popup__close' ).click();
		await second.locator( '.zola-el-cookie--box' ).waitFor( { state: 'visible', timeout: 3000 } );
		check( 'notices: the cookie notice made in the builder takes the place of the theme\'s own', 1 === await second.locator( '[data-zola-cookie-notice]' ).count() );
		if ( process.env.SHOTS ) {
			await second.screenshot( { path: `${ process.env.SHOTS }/notice-cookie-box.png` } );
		}
		await other.close();
		check( 'notices: no script errors', 0 === errors.length, errors.join( ' | ' ) );
	} finally {
		await guest.close();
		php( 'off' );
	}
}

/** Zola > Settings used by an administrator, a closed site opened with the secret link, and a template for one product category. */
async function settingsScreen() {
	const run = ( mode ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'settings.php' ), mode ], { encoding: 'utf8' } );
	const made = JSON.parse( run( 'on' ) );
	const admin = await browser.newContext( { viewport: { width: 1440, height: 1000 } } );
	await admin.addCookies( made.cookies );
	const guest = await browser.newContext();
	const errors = [];
	try {
		const screen = await admin.newPage();
		screen.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
		screen.on( 'dialog', ( box ) => box.accept() );
		const visitor = await guest.newPage();
		const tab = ( name ) => screen.goto( `${ base }/wp-admin/admin.php?page=zola-settings&tab=${ name }` );
		const submit = ( selector = '.zola-settings__save .button-primary' ) => Promise.all( [ screen.waitForURL( /saved=1/ ), screen.locator( selector ).click() ] );
		const shot = async ( name ) => process.env.SHOTS && screen.screenshot( { path: `${ process.env.SHOTS }/${ name }.png` } );

		await tab( 'modules' );
		check( 'settings: the modules are switches with a count of those on', 15 === await screen.locator( '.zola-switch[role="switch"]' ).count() && /\d+ .*7/.test( await screen.locator( '.zola-settings__group-head span' ).last().textContent() ) );
		check( 'settings: nothing is said before a change', '' === await screen.locator( '.zola-settings__changes' ).textContent() );
		await screen.locator( '#zola_sticky_add_to_cart' ).check();
		await screen.locator( '#zola_shop_quick_view' ).uncheck();
		check( 'settings: unsaved changes are counted', /2/.test( await screen.locator( '.zola-settings__changes' ).textContent() ) );
		await shot( 'settings-modules' );
		await submit();
		check( 'settings: the switches stay as saved', await screen.locator( '#zola_sticky_add_to_cart' ).isChecked() && ! await screen.locator( '#zola_shop_quick_view' ).isChecked() );
		await visitor.goto( made.products[ 0 ] );
		check( 'settings: a module turned on shows on the site', 1 === await visitor.locator( '.zola-sticky-cart' ).count() );
		await visitor.goto( base + '/shop/' );
		check( 'settings: one turned off is gone', 0 === await visitor.locator( '.zola-quick-view-button' ).count() );

		await tab( 'shop' );
		await screen.locator( '#zola_shop_per_page' ).fill( '2' );
		await shot( 'settings-shop' );
		await submit();
		await visitor.reload();
		check( 'settings: products per page follow', 2 === await visitor.locator( 'ul.products li.product' ).count() );
		await screen.setViewportSize( { width: 390, height: 844 } );
		check( 'settings: the screen fits a phone', await screen.evaluate( () => document.querySelector( '.zola-settings' ).scrollWidth <= 390 ) );
		await screen.setViewportSize( { width: 1440, height: 1000 } );

		await tab( 'maintenance' );
		await screen.locator( '#zola_maintenance' ).selectOption( 'maintenance' );
		await submit( '[name="zola_link"][value="new"]' );
		const link = await screen.locator( '#zola-maintenance-link' ).inputValue();
		await shot( 'settings-maintenance' );
		check( 'maintenance: making the link keeps the choice made beside it', 'maintenance' === await screen.locator( '#zola_maintenance' ).inputValue() && /zola_access=\w{24}/.test( link ) );
		check( 'maintenance: a visitor sees the closed page', 503 === ( await visitor.goto( base + '/shop/' ) ).status() );
		check( 'maintenance: a wrong key opens nothing', 503 === ( await visitor.goto( base + '/?zola_access=aaaaaaaaaaaaaaaaaaaaaaaa' ) ).status() );
		const open = await visitor.goto( link );
		check( 'maintenance: the secret link shows the site, without the key in the address', 200 === open.status() && ! visitor.url().includes( 'zola_access' ) );
		const other = await visitor.goto( base + '/shop/' );
		check( 'maintenance: and the other pages after it, never kept by a cache', 200 === other.status() && /no-(cache|store)/.test( other.headers()[ 'cache-control' ] || '' ) );
		await submit( '[name="zola_link"][value="new"]' );
		check( 'maintenance: a new link closes the site to the old one', 503 === ( await visitor.goto( base + '/shop/' ) ).status() );
		await screen.locator( '#zola_maintenance' ).selectOption( 'off' );
		await submit();

		// A template for the products of one category, made, published and seen.
		await screen.goto( made.builder );
		const menu = screen.locator( '.zb-menu--docs' );
		await screen.locator( '.zb-doc' ).click();
		await menu.locator( '.zb-menu__home .zb-menu__item', { hasText: 'Site templates' } ).click();
		await menu.locator( '.zb-menu__list .zb-menu__item', { hasText: 'Product page' } ).click();
		await menu.locator( '.zb-menu__sub .zb-search' ).fill( made.category );
		await shot( 'template-rule' );
		await Promise.all( [ screen.waitForURL( ( url ) => url.href !== made.builder && url.searchParams.has( 'zola_builder' ) ), menu.locator( '.zb-menu__sub .zb-menu__item', { hasText: made.category } ).first().click() ] );
		await screen.frameLocator( '.zb-preview' ).locator( '.zola-el-product-gallery' ).first().waitFor();
		check( 'templates: made for a category, it opens with a layout and a product of that category', ( await screen.locator( '.zb-sample__name' ).textContent() ).includes( made.category + ' 1' ) );
		await screen.locator( '.zb-library' ).waitFor();
		check( 'templates: a new one offers the designs for it at once', 'product' === await screen.locator( '.zb-library__group' ).first().getAttribute( 'data-group' ) );
		await screen.keyboard.press( 'Escape' );
		await screen.locator( '.zb-library' ).waitFor( { state: 'detached' } );
		await shot( 'template-product' );
		await visitor.goto( made.products[ 0 ] );
		check( 'templates: as a draft it changes nothing', 0 === await visitor.locator( '.zola-site-template--product' ).count() );
		await screen.locator( '.zb-publish' ).click();
		await screen.waitForFunction( () => document.querySelector( '.zb-publish' ).hidden );
		await visitor.goto( made.products[ 0 ] );
		const inside = await visitor.locator( '.zola-site-template--product' ).count();
		await visitor.goto( made.products[ 1 ] );
		check( 'templates: published, the products of that category use it and the others do not', 1 === inside && 0 === await visitor.locator( '.zola-site-template--product' ).count() );
		check( 'settings and templates: no errors on the way', 0 === errors.length, errors.join( ' | ' ) );
	} finally {
		await admin.close();
		await guest.close();
		run( 'off' );
	}
}
