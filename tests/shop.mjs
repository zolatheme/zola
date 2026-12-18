// The shop features in a real browser, on the throwaway store (sh shop/setup.sh, then node shop/server.mjs).
import { launch, check, finish } from './lib.mjs';

const base = process.argv[ 2 ] || 'http://127.0.0.1:8899';
const browser = await launch();
try {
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
} finally {
	await browser.close();
}
finish();
