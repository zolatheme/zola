<?php
/**
 * Checks for the shop elements of Zola Builder, in the throwaway store:
 *   php shop/elements.php [store folder]
 * Everything is rendered in memory; nothing in the store is changed.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST']   = '127.0.0.1:8899';
$_SERVER['REQUEST_URI'] = '/';
require ( $argv[1] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) ) . '/wp-load.php';

$failed = 0;
function zola_shop_check( string $name, bool $passed, string $detail = '' ): void {
	global $failed;
	echo ( $passed ? 'ok    ' : 'FAIL  ' ) . $name . "\n";
	if ( ! $passed ) {
		++$failed;
		echo '      ' . substr( $detail, 0, 1500 ) . "\n";
	}
}
$html    = static fn( string $content ): string => zola_builder_render_html( $content );
$preview = static fn( string $content ): string => zola_builder_render_preview( zola_builder_sanitize_tree( zola_builder_parse_content( $content ) ) );
$view    = static function ( int $id ): void {
	$GLOBALS['wp_query']     = new WP_Query( array( 'post_type' => 'product', 'p' => $id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$GLOBALS['wp_the_query'] = $GLOBALS['wp_query']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$GLOBALS['wp_query']->the_post();
};
$id_of = static fn( string $name ): int => (int) ( wc_get_products( array( 'name' => $name, 'limit' => 1, 'return' => 'ids' ) )[0] ?? 0 );
$sale  = $id_of( 'Striped tee' );
$plain = $id_of( 'Plain tee' );
$hood  = $id_of( 'Hoodie' );

$shop = array_filter( zola_builder_get_elements(), static fn( array $element ): bool => 'shop' === $element['group'] && ! empty( $element['listed'] ) );
zola_shop_check( 'registry: twenty shop elements in the panel, each with an icon of the set', 20 === count( $shop ) && ! array_filter( $shop, static fn( array $element ): bool => ! zola_icon_exists( $element['icon'] ) ), implode( ', ', array_keys( $shop ) ) );

// Outside a product, the shop elements print nothing; the editor shows the newest product.
zola_shop_check( 'no product: nothing on the page', '' === trim( $html( '[zola_product_title][zola_product_price][zola_product_gallery][zola_product_add_to_cart]' ) ) );
$out = $preview( '[zola_product_title][zola_product_price]' );
zola_shop_check( 'editor: the newest product stands in', str_contains( $out, 'zola-el-product-title' ) && str_contains( $out, 'woocommerce-Price-amount' ), $out );

$view( $sale );
$out = $html( '[zola_product_title][zola_product_price saving="1"][zola_product_meta sku="" stock="1"][zola_product_short_description words="3"]' );
zola_shop_check( 'title: the main heading on the product page, not linked', str_contains( $out, '<h1 class="zola-el-product-title product_title">Striped tee</h1>' ), $out );
zola_shop_check( 'price: the sale price and the saving', str_contains( $out, '<del aria-hidden="true">' ) && (bool) preg_match( '~Save \d+%~', $out ), $out );
zola_shop_check( 'meta: categories, and the lines switched off left out', str_contains( $out, 'product-category/shirts' ) && ! str_contains( $out, 'class="sku"' ), $out );
zola_shop_check( 'short description: shortened to the words chosen', str_contains( $out, '<p>A comfortable everyday&hellip;</p>' ), $out );
$out = $html( '[zola_product_image]' );
zola_shop_check( 'image: the sale badge, the name as its words, not linked on its own page', str_contains( $out, 'class="onsale"' ) && str_contains( $out, 'alt="Striped tee"' ) && ! str_contains( $out, '<a ' ), $out );
$out = $html( '[zola_product_add_to_cart quantity="" full="1"]' );
zola_shop_check( 'add to cart: the shop\'s form on the product page', str_contains( $out, '<form class="cart"' ) && str_contains( $out, 'name="add-to-cart" value="' . $sale . '"' ) && str_contains( $out, 'zola-el-add-to-cart--no-quantity' ) && str_contains( $out, 'zola-el-add-to-cart--full' ), $out );
$out = $html( '[zola_product_buy_now text="Get it &lt;b&gt;now&lt;/b&gt;"]' );
zola_shop_check( 'buy now: a form to the checkout, never a link a search engine follows', str_contains( $out, 'method="post" action="' . esc_url( wc_get_checkout_url() ) . '"' ) && str_contains( $out, 'name="add-to-cart" value="' . $sale . '"' ) && ! str_contains( $out, '<b>' ), $out );
$out = $html( '[zola_product_tabs][zola_product_accordion one="1"]' );
zola_shop_check( 'tabs: the product\'s tabs in the Tabs markup, the reviews where the rating links', str_contains( $out, 'zola-el-tabs__button' ) && str_contains( $out, 'id="tab-reviews"' ) && str_contains( $out, 'id="reviews"' ), $out );
zola_shop_check( 'accordion: one open at a time when asked', (bool) preg_match( '~<details class="zola-el-product-accordion__item" id="tab-description" name="zola-product-accordion-\d+" open>~', $out ), $out );
$out = $html( '[zola_product_hook hook="woocommerce_single_product_summary"]' );
zola_shop_check( 'hook: prints what the shop hangs there', str_contains( $out, 'zola-el-product-hook' ) && str_contains( $out, 'product_title' ), substr( $out, 0, 400 ) );
zola_shop_check( 'hook: only the shop\'s product hooks', ! str_contains( $html( '[zola_product_hook hook="wp_footer"]' ), 'wp-block-' ) && 'woocommerce_share' === zola_builder_sanitize_value( zola_builder_get_element( 'zola_product_hook' )['options']['hook'], 'wp_footer' ) );
$out = $html( '[zola_product_nav same=""]' );
zola_shop_check( 'next/previous: named links to the products around it', str_contains( $out, 'aria-label="More products"' ) && str_contains( $out, 'rel="prev"' ), $out );
$out = $html( '[zola_product_related count="3"][zola_product_title level="3"][/zola_product_related]' );
zola_shop_check( 'related: other products, never itself', str_contains( $out, 'Related products' ) && substr_count( $out, 'class="zola-el-query__item"' ) >= 1 && ! str_contains( $out, '>Striped tee<' ), $out );
zola_shop_check( 'up-sells: nothing when the product has none', '' === trim( $html( '[zola_product_upsells][zola_product_title][/zola_product_upsells]' ) ) );

// In a list: the product of the item, a linked title, the shop's button.
wp_reset_query();
$out = $html( '[zola_products_query count="3" show="sale" order="title"][zola_product_image][zola_product_title level="3"][zola_product_add_to_cart][/zola_products_query]' );
zola_shop_check( 'products query: the products on sale (a product with choices too), in order', 3 === substr_count( $out, 'class="zola-el-query__item"' ) && strpos( $out, 'Hoodie' ) < strpos( $out, 'Linen shirt' ) && strpos( $out, 'Linen shirt' ) < strpos( $out, 'Striped tee' ) && ! str_contains( $out, 'Plain tee' ), $out );
zola_shop_check( 'products query: each title links to its product, the picture\'s link stays out of the keyboard\'s way', str_contains( $out, '<h3 class="zola-el-product-title product_title"><a href="' . esc_url( get_permalink( $sale ) ) . '">' ) && str_contains( $out, 'tabindex="-1" aria-hidden="true"' ), $out );
zola_shop_check( 'products query: the shop\'s button that adds without leaving the page', str_contains( $out, 'ajax_add_to_cart' ) && ! str_contains( $out, '<form class="cart"' ), $out );
zola_shop_check( 'products query: a later page keeps its number in the canonical address', str_contains( apply_filters( 'get_canonical_url', 'https://x.test/a/', get_post( wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'tmp', 'post_content' => '[zola_products_query][/zola_products_query]' ) ) ) ), 'https://x.test/a/' ) );
foreach ( get_posts( array( 'post_type' => 'page', 'title' => 'tmp', 'fields' => 'ids', 'post_status' => 'any', 'numberposts' => -1 ) ) as $tmp ) {
	wp_delete_post( $tmp, true );
}
$out = $html( '[zola_products_query terms="nope-none"][zola_product_title][/zola_products_query]' );
zola_shop_check( 'products query: its text when nothing matches', str_contains( $out, 'No products to show here yet.' ), $out );
$out = $html( '[zola_product_categories empty_terms=""][zola_post_title level="3"][/zola_product_categories]' );
zola_shop_check( 'product categories: the shop\'s categories, without "Uncategorized"', str_contains( $out, '>Shirts<' ) && ! str_contains( $out, 'Uncategorized' ), $out );

// A product with choices.
$view( $hood );
$out = $html( '[zola_product_add_to_cart][zola_product_buy_now]' );
zola_shop_check( 'choices: the shop\'s form with its choices, Buy now goes to the product', str_contains( $out, 'variations_form' ) && str_contains( $out, '<a class="zola-el-product-button' ) && ! str_contains( $out, 'zola-el-buy-now" method' ), substr( $out, 0, 600 ) );
wp_reset_query();

// Templates: the product page and the shop's lists.
zola_shop_check( 'templates: the shop adds a product page and a shop template', isset( zola_site_template_slots()['product'], zola_site_template_slots()['shop'] ) );
$view( $plain );
zola_shop_check( 'templates: a product page uses the product template', 'product' === zola_site_template_for_request() );
wp_reset_query();

echo $failed ? "\n{$failed} FAILED\n" : "\nALL OK\n";
exit( $failed ? 1 : 0 );
