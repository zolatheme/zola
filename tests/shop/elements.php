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
zola_shop_check( 'registry: forty-eight shop elements in the panel, each with an icon of the set', 48 === count( $shop ) && ! array_filter( $shop, static fn( array $element ): bool => ! zola_icon_exists( $element['icon'] ) ), implode( ', ', array_keys( $shop ) ) );

// Outside a product, the shop elements print nothing; the editor shows the newest product.
zola_shop_check( 'no product: nothing on the page', '' === trim( $html( '[zola_product_title][zola_product_price][zola_product_gallery][zola_product_add_to_cart]' ) ) );
$shows = static fn( string $when ): bool => str_contains( $html( '[zola_paragraph show_if="' . $when . '"]Shown now[/zola_paragraph]' ), 'Shown now' );
zola_shop_check( 'no product: no condition about one is met, also not the other way round', ! $shows( 'sale some' ) && ! $shows( 'sale none' ) );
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

// Display conditions about the product shown.
$shirts = (int) get_term_by( 'slug', 'shirts', 'product_cat' )->term_id;
$price  = (float) wc_get_product( $sale )->get_price();
zola_shop_check( 'conditions: on sale, in stock, its type and its category', $shows( 'sale some' ) && ! $shows( 'sale none' ) && $shows( 'stock is instock' ) && ! $shows( 'stock is outofstock' ) && $shows( 'product is ' . wc_get_product( $sale )->get_type() ) && $shows( "cat is $shirts" ) && ! $shows( "cat not $shirts" ) );
zola_shop_check( 'conditions: its price', $shows( 'price less ' . ( $price + 1 ) ) && ! $shows( 'price more ' . $price ) && $shows( 'price more ' . ( $price - 0.5 ) ) );
zola_shop_check( 'conditions: "and" and "or" with one about the visitor', $shows( 'sale some and visitor out' ) && ! $shows( 'sale some and visitor in' ) && $shows( 'sale none or visitor out' ) );
zola_shop_check( 'conditions: other products and up-sells there are', $shows( 'related some' ) && $shows( 'upsells none' ) );
$sold_out = static fn( string $status, WC_Product $product ): string => $sale === $product->get_id() ? 'outofstock' : $status;
add_filter( 'woocommerce_product_get_stock_status', $sold_out, 10, 2 );
zola_shop_check( 'conditions: sold out', $shows( 'stock is outofstock' ) );
$out = $html( '[zola_products_query count="12" pagination=""][zola_product_title][zola_badge show_if="stock is outofstock"]Sold out[/zola_badge][/zola_products_query]' );
zola_shop_check( 'conditions: in a list each product answers for itself', 1 === substr_count( $out, 'Sold out' ) && 1 < substr_count( $out, 'zola-el-product-title' ), $out );
remove_filter( 'woocommerce_product_get_stock_status', $sold_out, 10 );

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
$shirts = get_term_by( 'name', 'Shirts', 'product_cat' );
$inside = wp_insert_term( 'Zola inside', 'product_cat', array( 'parent' => $shirts->term_id ) )['term_id'];
$list   = '[zola_product_categories which="inside" empty_terms="1"][zola_post_title level="3"][/zola_product_categories]';
$tops   = $html( $list );
$GLOBALS['wp_query'] = new WP_Query( array( 'product_cat' => 'shirts' ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$below  = $html( $list );
$GLOBALS['wp_query'] = new WP_Query( array( 'product_cat' => 'zola-inside' ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$none   = $html( $list );
wp_delete_term( $inside, 'product_cat' );
wp_reset_query();
zola_shop_check( 'product categories query: the ones inside the category viewed, the top ones elsewhere, nothing where there are none', str_contains( $tops, 'Shirts' ) && ! str_contains( $tops, 'Zola inside' ) && str_contains( $below, 'Zola inside' ) && ! str_contains( $below, 'Shirts' ) && '' === $none, $below );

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

// Quantity deals.
$typed = zola_deal_parse_tiers( "6 = 15,5%\n3: 10\n1 = 50\n4 = 100\nnonsense\n2000 = 5" );
zola_shop_check( 'deals: tiers typed on the product, sensible ones kept, in order', array( 3 => 10.0, 6 => 15.5 ) === array_column( $typed, 'value', 'from' ), wp_json_encode( $typed ) );
zola_shop_check( 'deals: the tier reached and the next one', null === zola_deal_reached( $typed, 2 ) && 3 === zola_deal_reached( $typed, 5 )['from'] && 6 === zola_deal_next( $typed, 4 )['from'] && null === zola_deal_next( $typed, 9 ) );
$deal_product = wc_get_product( $plain );
$deal_product->update_meta_data( '_zola_deal_tiers', array( 3 => 10, 6 => 15 ) );
$deal_product->save();
$view( $plain );
$out = $html( '[zola_product_deal_price][zola_product_deal_tiers]' );
zola_shop_check( 'deal price: the lowest price each, from how many', (bool) preg_match( '~As low as <strong>.*416\.50.*</strong> each from 6~s', $out ), $out );
zola_shop_check( 'deal tiers: a row for one, then each tier, with what is saved', 3 === substr_count( $out, '<th scope="row">' ) && str_contains( $out, '>1–2<' ) && str_contains( $out, '>6+<' ) && str_contains( $out, '15% off' ), $out );
wc_load_cart();
WC()->cart->empty_cart();
WC()->cart->add_to_cart( $plain, 3 );
WC()->cart->calculate_totals();
WC()->cart->calculate_totals(); // Twice: never discounted twice.
$line = array_values( WC()->cart->get_cart() )[0] ?? array();
zola_shop_check( 'deals: the cart charges 10% less each from three, however often it is worked out', isset( $line['data'] ) && 441.0 === (float) $line['data']->get_price() && 1323.0 === (float) WC()->cart->get_subtotal(), isset( $line['data'] ) ? (string) $line['data']->get_price() : 'no line' );
$out = zola_builder_cart_deals_html();
zola_shop_check( 'cart deals: the saving reached and the next one', str_contains( $out, 'Plain tee: you get 10% off. Add 3 more to get 15% off.' ), $out );
zola_shop_check( 'cart deals: sent with the cart fragments', isset( apply_filters( 'woocommerce_add_to_cart_fragments', array() )['div.zola-el-cart-deals'] ) );
zola_shop_check( 'deals: never kept in the session', ! isset( zola_deal_session_item( array( 'zola_deal' => array( 'base' => 50 ) ) )['zola_deal'] ) );
$out = $html( '[zola_free_shipping amount="1500"]' );
zola_shop_check( 'free shipping: what is left, from the cart', str_contains( $out, '177.00' ) && str_contains( $out, 'aria-valuenow="88"' ), $out );
WC()->cart->empty_cart();
$deal_product->delete_meta_data( '_zola_deal_tiers' );
$deal_product->save();
$out = $html( '[zola_product_deal_price][zola_product_deal_tiers]' );
zola_shop_check( 'deals: nothing for a product without deals', '' === trim( $out ), $out );
$out = $html( '[zola_product_deals][zola_product_title][/zola_product_deals]' );
zola_shop_check( 'product deals: nothing when no product has deals', '' === trim( $out ), $out );
wp_reset_query();

// Wishlist.
$route = rest_do_request( new WP_REST_Request( 'GET', '/zola/v1/wishlist' ) );
zola_shop_check( 'wishlist: the route answers anyone, with nothing for nothing', 200 === $route->get_status() && array() === $route->get_data()['items'] );
$request = new WP_REST_Request( 'GET', '/zola/v1/wishlist' );
$draft   = wp_insert_post( array( 'post_type' => 'product', 'post_status' => 'draft', 'post_title' => 'Secret draft' ) );
$request->set_param( 'ids', $sale . ',' . $draft . ',abc,' . $sale . ',' . implode( ',', range( 100000, 100060 ) ) );
$data = rest_do_request( $request )->get_data();
wp_delete_post( $draft, true );
zola_shop_check( 'wishlist: only published products, each once', 1 === count( $data['items'] ) && $sale === $data['items'][0]['id'] && ! str_contains( wp_json_encode( $data ), 'Secret draft' ), wp_json_encode( $data ) );
zola_shop_check( 'wishlist: each with a named button to take it off', str_contains( $data['items'][0]['html'] ?? '', 'data-zola-wishlist-remove="' . $sale . '"' ) && str_contains( $data['items'][0]['html'] ?? '', 'Remove Striped tee from the wishlist' ) );
$view( $sale );
$out = $html( '[zola_product_wishlist add="&lt;i&gt;Keep&lt;/i&gt;"]' );
zola_shop_check( 'add to wishlist: a button for the product, its words cleaned, the script named', str_contains( $out, 'data-zola-wishlist="' . $sale . '"' ) && ! str_contains( $out, '<i>' ) && in_array( 'zola-wishlist', zola_builder_get_element( 'zola_product_wishlist' )['scripts'], true ), $out );
wp_reset_query();
$out = $html( '[zola_wishlist_nav]' );
zola_shop_check( 'wishlist nav: a heart with a count, its list in a panel', str_contains( $out, 'zola-wishlist-count' ) && str_contains( $out, 'data-zola-wishlist-list' ) && str_contains( $out, ' popover ' ), $out );

// The other extras.
$out = $html( '[zola_estimated_delivery min="5" max="2" text="no placeholder" cutoff="99"]' );
zola_shop_check( 'estimated delivery: days kept in order, the cut-off kept in a day, the words keep where the dates go', str_contains( $out, 'data-min="5" data-max="5"' ) && str_contains( $out, 'data-cutoff="23:00"' ) && str_contains( $out, 'Get it <strong class="zola-el-delivery__dates">in 5 working days</strong>' ), $out );
zola_shop_check( 'payment icons: nothing chosen, nothing shown', '' === trim( $html( '[zola_payment_icons visa="" mastercard="" qr="" bank=""]' ) ) );
$out = $html( '[zola_payment_icons cash="1"]' );
zola_shop_check( 'payment icons: a named list', str_contains( $out, 'aria-label="Ways to pay"' ) && str_contains( $out, 'Cash on delivery' ) && str_contains( $out, 'Visa' ), $out );
$out = zola_builder_render_preview( zola_builder_sanitize_tree( zola_builder_parse_content( '[zola_checkout_breadcrumbs][zola_product_filters][zola_paragraph]x[/zola_paragraph][/zola_product_filters]' ) ) );
zola_shop_check( 'editor: the checkout steps on the second step, the filters panel open in the page', str_contains( $out, 'is-current"><span aria-current="step"><span class="zola-el-checkout-steps__number" aria-hidden="true">2</span>' ) && str_contains( $out, 'zola-el-panel--preview' ), $out );
zola_shop_check( 'filters: the shop filters widget area, which a new toggle shows', isset( $GLOBALS['wp_registered_sidebars']['zola-shop-filters'] ) && 'zola-shop-filters' === zola_builder_get_element( 'zola_product_filters' )['preset']['children'][0]['atts']['area'] );

// The designs of a product page: four of them, each a whole page that stores and renders.
$ready = zola_builder_designs( 'product' );
zola_shop_check( 'product layouts: four designs of a product page', array( 'product-classic', 'product-right', 'product-wide', 'product-centered' ) === array_keys( $ready ), implode( ', ', array_keys( $ready ) ) );
$view( $plain );
foreach ( $ready as $name => $design ) {
	$nodes  = zola_builder_sanitize_tree( $design['nodes'] );
	$stored = zola_builder_serialize_tree( $nodes );
	$out    = $html( $stored );
	zola_shop_check( "product layouts: $name keeps every element and shows the product", count( $nodes ) === 1 && str_contains( $stored, 'wp:zola/product-gallery' ) && str_contains( $stored, 'wp:zola/product-add-to-cart' ) && str_contains( $out, 'Plain tee' ) && str_contains( $out, 'zola-el-' ), $stored );
}
zola_shop_check( 'product layouts: the details stay in view beside the gallery', str_contains( $html( zola_builder_serialize_tree( zola_builder_sanitize_tree( $ready['product-classic']['nodes'] ) ) ), 'zola-el-col--sticky' ) );
wp_reset_query();

// Swatches: the Hoodie's sizes (an attribute typed on the product) as buttons only when every choice is asked for.
$hoodie_id = (int) ( wc_get_products( array( 'name' => 'Hoodie', 'limit' => 1, 'return' => 'ids' ) )[0] ?? 0 );
$hoodie    = wc_get_product( $hoodie_id );
$select    = '<select id="size" name="attribute_size"><option value="">Choose</option></select>';
$args      = array( 'product' => $hoodie, 'attribute' => 'Size', 'options' => array( 'S', 'M', 'L<b>' ), 'selected' => 'M', 'id' => 'size' );
zola_shop_check( 'swatches: by default a list of sizes stays a list', $select === zola_swatches_dropdown( $select, $args ) );
$swatch_mode = static fn(): string => 'all';
add_filter( 'theme_mod_zola_swatches', $swatch_mode );
$out = zola_swatches_dropdown( $select, $args );
remove_filter( 'theme_mod_zola_swatches', $swatch_mode );
zola_shop_check( 'swatches: every choice as buttons, the list kept and marked', str_contains( $out, '<select data-zola-swatched="1" id="size"' ) && 3 === substr_count( $out, 'class="zola-swatch"' ) && str_contains( $out, 'role="radiogroup"' ) && str_contains( $out, 'data-for="size" hidden' ), $out );
zola_shop_check( 'swatches: the chosen one is checked and the only tab stop', 1 === substr_count( $out, 'aria-checked="true"' ) && 1 === substr_count( $out, 'tabindex="0"' ) && (bool) preg_match( '~aria-checked="true" tabindex="0" data-value="M"~', $out ), $out );
zola_shop_check( 'swatches: values and labels are escaped', ! str_contains( $out, 'L<b>' ) && str_contains( $out, 'L&lt;b&gt;' ) );
$swatch_off = static fn(): string => 'off';
add_filter( 'theme_mod_zola_swatches', $swatch_off );
zola_shop_check( 'swatches: off leaves every list alone', $select === zola_swatches_dropdown( $select, $args ) && '' === zola_swatches_list_html( $hoodie ) . '' );
remove_filter( 'theme_mod_zola_swatches', $swatch_off );
zola_shop_check( 'swatches: a product without colours shows none in lists', '' === zola_swatches_list_html( $hoodie ) );
$bad_meta = static fn( $value, $id, $key ) => 'zola_swatch_color' === $key ? array( 'red;}body{display:none' ) : $value;
add_filter( 'get_term_metadata', $bad_meta, 10, 3 );
zola_shop_check( 'swatches: a colour that is not one is dropped', '' === zola_swatch_color( 1 ) );
remove_filter( 'get_term_metadata', $bad_meta );

// The sticky Add to cart bar: off by default; a product without choices gets a form, one with choices a link to them.
$view( $hoodie_id );
zola_shop_check( 'sticky cart: off by default', null === zola_sticky_cart_product() );
$sticky_on = static fn(): bool => true;
add_filter( 'theme_mod_zola_sticky_add_to_cart', $sticky_on );
$bar_product = zola_sticky_cart_product();
remove_filter( 'theme_mod_zola_sticky_add_to_cart', $sticky_on );
zola_shop_check( 'sticky cart: on a product page with the setting on', $bar_product instanceof WC_Product && $hoodie_id === $bar_product->get_id() );
wp_reset_query();
$bar = zola_sticky_cart_html( $hoodie );
zola_shop_check( 'sticky cart: a product with choices links to them', str_contains( $bar, 'href="#product-' . $hoodie_id . '"' ) && ! str_contains( $bar, 'name="add-to-cart"' ) && str_contains( $bar, 'aria-label="Buy Hoodie"' ) );
$bar = zola_sticky_cart_html( wc_get_product( $plain ) );
zola_shop_check( 'sticky cart: a product without choices is added from its own form', str_contains( $bar, '<input type="hidden" name="add-to-cart" value="' . $plain . '">' ) && str_contains( $bar, 'method="post"' ) );
zola_shop_check( 'sticky cart: not on other pages', null === zola_sticky_cart_product() );

// Shop filters: none by default; the list is still wrapped so a theme script finds it; the shop's own filters fill an empty area.
zola_shop_check( 'filters: none by default', 'off' === zola_shop_filters_mode() );
ob_start();
zola_shop_filters_open();
zola_shop_filters_close();
zola_shop_check( 'filters: off, the list is only marked', '<div data-zola-shop-region="results"></div>' === ob_get_clean() );
$filters_html = zola_shop_filters_html();
zola_shop_check( 'filters: an empty widget area gives the shop’s own filters', str_contains( $filters_html, 'data-zola-shop-region="filters"' ) && str_contains( $filters_html, 'widget_product_categories' ), substr( $filters_html, 0, 400 ) );
$filters_bad = static fn(): string => 'everywhere';
add_filter( 'theme_mod_zola_shop_filters', $filters_bad );
zola_shop_check( 'filters: a setting outside the choices means none', 'off' === zola_shop_filters_mode() );
remove_filter( 'theme_mod_zola_shop_filters', $filters_bad );

// Catalog mode: off by default; on, nothing can be bought and, when asked, no price shows; signed-in customers can be left out of it.
$plain_product = wc_get_product( $plain );
zola_shop_check( 'catalog: off by default, the shop sells', 'off' === zola_catalog_mode() && $plain_product->is_purchasable() && '' !== $plain_product->get_price_html() );
$catalog = static fn(): string => 'price';
$catalog_url = static fn(): string => 'https://example.com/contact/?about={product}';
add_filter( 'theme_mod_zola_catalog_mode', $catalog );
add_filter( 'theme_mod_zola_catalog_button_url', $catalog_url );
$plain_product = wc_get_product( $plain );
zola_shop_check( 'catalog: nothing can be bought and no price shows', 'price' === zola_catalog_mode() && ! $plain_product->is_purchasable() && '' === $plain_product->get_price_html() && ! $hoodie->is_purchasable() );
$catalog_button = zola_catalog_button_html( $plain_product );
zola_shop_check( 'catalog: the product page button names the product in its address', str_contains( $catalog_button, 'href="https://example.com/contact/?about=Plain%20tee"' ) && str_contains( $catalog_button, '>Ask about this product</a>' ), $catalog_button );
ob_start();
zola_header_cart();
zola_shop_check( 'catalog: no header cart', '' === ob_get_clean() );
$catalog_guests = static fn(): bool => true;
add_filter( 'theme_mod_zola_catalog_guests_only', $catalog_guests );
$catalog_user = get_current_user_id();
wp_set_current_user( 1 );
zola_shop_check( 'catalog: signed in, a customer still buys when only visitors are left out', 'off' === zola_catalog_mode() && wc_get_product( $plain )->is_purchasable() );
wp_set_current_user( $catalog_user );
remove_filter( 'theme_mod_zola_catalog_guests_only', $catalog_guests );
remove_filter( 'theme_mod_zola_catalog_mode', $catalog );
remove_filter( 'theme_mod_zola_catalog_button_url', $catalog_url );
zola_shop_check( 'catalog: no address, no button', '' === zola_catalog_button_html( $plain_product ) );

// Mega menu: a top-level item names a published saved Block and opens it; anything else is a plain item.
$mega_block = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Zola mega check', 'post_content' => '<!-- wp:shortcode -->' . "\n" . '[zola_row][zola_col][zola_heading]Mega check[/zola_heading][/zola_col][/zola_row]' . "\n" . '<!-- /wp:shortcode -->' ) );
$mega_menu  = wp_create_nav_menu( 'Zola mega check' );
$mega_item  = wp_update_nav_menu_item( $mega_menu, 0, array( 'menu-item-title' => 'Shop', 'menu-item-url' => home_url( '/shop/' ), 'menu-item-status' => 'publish' ) );
$mega_post  = get_post( $mega_item );
zola_shop_check( 'mega menu: an item without a Block is a plain item', 0 === zola_mega_block( $mega_item ) && array( 'menu-item' ) === zola_mega_item_class( array( 'menu-item' ), $mega_post, null, 0 ) );
update_post_meta( $mega_item, '_zola_mega_block', $mega_block );
$mega_html = zola_mega_item_output( '<a href="#">Shop</a>', $mega_post, 0 );
zola_shop_check( 'mega menu: its Block is rendered after the link, in the panel', $mega_block === zola_mega_block( $mega_item ) && str_starts_with( $mega_html, '<a href="#">Shop</a><div class="zola-mega"><div class="zola-mega__inner' ) && str_contains( $mega_html, 'Mega check</h2>' ) && ! str_contains( $mega_html, '[zola_' ), $mega_html );
zola_shop_check( 'mega menu: the item is marked as one with a submenu', in_array( 'zola-mega-item', zola_mega_item_class( array(), $mega_post, null, 0 ), true ) && in_array( 'menu-item-has-children', zola_mega_item_class( array(), $mega_post, null, 0 ), true ) );
zola_shop_check( 'mega menu: deeper items never open one', array() === zola_mega_item_class( array(), $mega_post, null, 1 ) && 'x' === zola_mega_item_output( 'x', $mega_post, 1 ) );
wp_update_post( array( 'ID' => $mega_block, 'post_status' => 'draft' ) );
zola_shop_check( 'mega menu: a Block that is not published is not shown', 0 === zola_mega_block( $mega_item ) && 'x' === zola_mega_item_output( 'x', $mega_post, 0 ) );
update_post_meta( $mega_item, '_zola_mega_block', $plain );
zola_shop_check( 'mega menu: a post that is not a Block is not shown', 0 === zola_mega_block( $mega_item ) );
wp_delete_nav_menu( $mega_menu );
wp_delete_post( $mega_block, true );
$mega_places = static fn(): array => array( 'primary' => 999999, 'footer' => $mega_menu, 'secondary' => -3 );
add_filter( 'theme_mod_nav_menu_locations', $mega_places );
$mega_warnings = array();
set_error_handler( static function ( int $level, string $message ) use ( &$mega_warnings ): bool { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
	$mega_warnings[] = $message;
	return true;
} );
zola_mega_assets( get_nav_menu_locations() );
restore_error_handler();
remove_filter( 'theme_mod_nav_menu_locations', $mega_places );
zola_shop_check( 'mega menu: a menu place naming a deleted or unsaved menu gives no warning', ! $mega_warnings, implode( ' | ', $mega_warnings ) );

// Starter sites: an import adds pages, products, a header, a footer and a menu; removing puts it all back.
$starter_user = get_current_user_id();
wp_set_current_user( 1 );
$starter_all   = array_fill_keys( array( 'front', 'parts', 'look', 'samples' ), true );
$starter_state = static function (): array {
	global $wpdb;
	wp_cache_flush();
	$mods = array_diff_key( (array) get_theme_mods(), array( 'sidebars_widgets' => 0 ) );
	ksort( $mods );
	return array(
		'mods'  => $mods + array( 'nav_menu_locations' => array() ),
		'front' => array( get_option( 'show_on_front' ), (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ),
		'posts' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts WHERE post_status <> 'trash' AND post_type <> 'revision'" ),
		'terms' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->terms" ),
		'files' => count( (array) glob( wp_upload_dir()['path'] . '/sample-*' ) ),
		'there' => zola_starter_current(),
	);
};
$starter_wipe = static function ( array $record ): void {
	foreach ( array_merge( $record['pages'], $record['posts'] ) as $id ) {
		wp_delete_post( $id, true );
	}
};
$starter_before = $starter_state();
$starter        = zola_starter_import( 'shop', $starter_all );
zola_shop_check( 'starter sites: the shop site imports, with its pages, products and pictures', is_array( $starter ) && $starter['done'] && 4 === count( $starter['pages'] ) && 8 === count( $starter['files'] ) && 8 === count( array_filter( $starter['posts'], static fn( int $id ): bool => 'product' === get_post_type( $id ) ) ), is_wp_error( $starter ) ? $starter->get_error_message() : '' );
if ( is_array( $starter ) ) {
	$starter_home = $starter['pages'][0];
	zola_shop_check( 'starter sites: its pages are published, marked and full width', ! array_filter( $starter['pages'], static fn( int $id ): bool => 'publish' !== get_post_status( $id ) || 'shop' !== get_post_meta( $id, '_zola_starter', true ) || 'templates/template-full-width.php' !== get_post_meta( $id, '_wp_page_template', true ) ) );
	zola_shop_check( 'starter sites: its Home page is the home page, its header, footer and page not found are in use, its colors are set', 'page' === get_option( 'show_on_front' ) && $starter_home === (int) get_option( 'page_on_front' ) && ! array_filter( array( 'header', 'footer', '404' ), static fn( string $slot ): bool => ! in_array( zola_site_template_id( $slot ), $starter['posts'], true ) ) && zola_starter_sites()['shop']['look']['zola_accent_color'] === get_theme_mod( 'zola_accent_color' ) );
	$starter_menu = $starter['menus'][0];
	$starter_tree = zola_builder_menu_tree( (string) $starter_menu );
	$starter_mega = array_values( array_filter( array_column( array_column( $starter_tree, 'extras' ), 'mega' ) ) );
	zola_shop_check( 'starter sites: its menu is in the header, with a mega menu that has something in it', $starter_menu === (int) get_theme_mod( 'nav_menu_locations' )['primary'] && get_permalink( $starter_home ) === $starter_tree[0]['url'] && $starter_mega && in_array( $starter_mega[0], $starter['posts'], true ) && str_contains( get_post_field( 'post_content', $starter_mega[0] ), 'wp:zola/' ), wp_json_encode( $starter_tree ) );
	$starter_link = get_term_link( (int) $starter['terms'][0], 'product_cat' );
	zola_shop_check( 'starter sites: links lead to its pages and categories, none is left open', str_contains( implode( '', array_map( static fn( int $id ): string => get_post_field( 'post_content', $id ), array_merge( $starter['posts'], $starter['pages'] ) ) ), $starter_link ) && ! str_contains( zola_builder_render_html( get_post_field( 'post_content', $starter_home ) ), 'href="#"' ), $starter_link );
	zola_shop_check( 'starter sites: a second one waits until the first is removed', is_wp_error( zola_starter_import( 'business' ) ) );
	zola_shop_check( 'starter sites: removing moves what it added to the trash and puts everything back', 16 === zola_starter_remove() && 'trash' === get_post_status( $starter_home ) && $starter_before === $starter_state(), wp_json_encode( array( $starter_before, $starter_state() ) ) );
	$starter_wipe( $starter );
}

// Cut off half way: nothing is left behind.
$starter_count = 0;
$starter_stop  = static function ( $empty ) use ( &$starter_count ) {
	return ++$starter_count > 15 ? true : $empty;
};
add_filter( 'wp_insert_post_empty_content', $starter_stop );
$starter = zola_starter_import( 'shop', $starter_all );
remove_filter( 'wp_insert_post_empty_content', $starter_stop );
zola_shop_check( 'starter sites: an import that fails takes back all it had added', is_wp_error( $starter ) && $starter_before === $starter_state(), wp_json_encode( $starter_state() ) );

// Only the pages, and only what is the starter site's is removed.
$starter_kept = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Zola kept page' ) );
$starter      = zola_starter_import( 'business' );
zola_shop_check( 'starter sites: without the choices only its pages come, and settings stay as they were', is_array( $starter ) && ! $starter['posts'] && ! $starter['menus'] && ! $starter['files'] && $starter_before['mods'] === $starter_state()['mods'] && $starter_before['front'] === $starter_state()['front'] );
if ( is_array( $starter ) ) {
	update_option( 'zola_starter_import', array( 'pages' => array_merge( $starter['pages'], array( $starter_kept ) ) ) + $starter );
	zola_starter_remove();
	zola_shop_check( 'starter sites: removing never touches a page it did not add', 'publish' === get_post_status( $starter_kept ) );
	$starter_wipe( $starter );
}
wp_delete_post( $starter_kept, true );

// A setting changed since stays, the rest goes back.
$starter = zola_starter_import( 'cafe', $starter_all );
if ( is_array( $starter ) ) {
	set_theme_mod( 'zola_accent_color', '#123456' );
	zola_starter_remove();
	zola_shop_check( 'starter sites: a color changed after the import stays when it is removed', '#123456' === get_theme_mod( 'zola_accent_color' ) );
	remove_theme_mod( 'zola_accent_color' );
	$starter_wipe( $starter );
}
zola_shop_check( 'starter sites: everything is as before', $starter_before === $starter_state(), wp_json_encode( array( $starter_before, $starter_state() ) ) );
wp_set_current_user( $starter_user );

// The checkout page laid out in the builder: three designs, the shop's own form around the parts,
// the payment methods shown in the editor with an empty cart, the shop's own page after an order.
$ready = zola_builder_designs( 'checkout' );
zola_shop_check( 'checkout layouts: three designs of a checkout page', array( 'checkout-two', 'checkout-trust', 'checkout-one' ) === array_keys( $ready ), implode( ', ', array_keys( $ready ) ) );
foreach ( $ready as $name => $design ) {
	$stored = zola_builder_serialize_tree( zola_builder_sanitize_tree( $design['nodes'] ) );
	zola_shop_check( "checkout layouts: $name keeps every part inside the checkout", (bool) preg_match( '/wp:zola\/checkout .*wp:zola\/checkout-billing.*wp:zola\/checkout-review.*wp:zola\/checkout-payment.*\/wp:zola\/checkout /s', $stored ), $stored );
}
zola_shop_check( 'checkout layouts: one shows the ways to pay and how far to free shipping', str_contains( zola_builder_serialize_tree( zola_builder_sanitize_tree( $ready['checkout-trust']['nodes'] ) ), 'wp:zola/payment-icons' ) );
$checkout_stored = zola_builder_serialize_tree( zola_builder_sanitize_tree( $ready['checkout-two']['nodes'] ) );
$cod             = WC()->payment_gateways()->payment_gateways()['cod'] ?? null;
$cod_was         = $cod ? $cod->enabled : '';
if ( $cod ) {
	$cod->enabled = 'yes'; // In memory only.
}
WC()->cart->empty_cart();
$out = $preview( $checkout_stored );
zola_shop_check( 'checkout: in the editor with an empty cart, the form, the fields, a note in the summary and the methods the shop turned on', str_contains( $out, '<form name="checkout"' ) && str_contains( $out, 'id="billing_first_name"' ) && str_contains( $out, 'zola-el-dyn-empty' ) && str_contains( $out, 'id="place_order"' ) && ( ! $cod || str_contains( $out, 'payment_method_cod' ) ), $out );
zola_shop_check( 'checkout: the editor never says the empty cart needs no payment for long', ! has_filter( 'woocommerce_cart_needs_payment', '__return_true' ) );
$rendering =& zola_builder_rendering_for_editor();
$rendering = true;
$kept      = apply_filters( 'woocommerce_checkout_redirect_empty_cart', true );
$rendering = false;
zola_shop_check( 'checkout: the editor stays on an empty checkout; visitors still go back to the cart', false === $kept && true === apply_filters( 'woocommerce_checkout_redirect_empty_cart', true ) );
zola_shop_check( 'checkout: the live page with an empty cart is the shop’s own, with no form of ours', ! str_contains( $html( $checkout_stored ), '<form name="checkout"' ) );
WC()->cart->add_to_cart( $plain );
$out = $html( $checkout_stored );
zola_shop_check( 'checkout: with a product in the cart, one form holds the fields, the product, the payment and its nonce', 1 === substr_count( $out, '<form name="checkout"' ) && str_contains( $out, 'Plain tee' ) && str_contains( $out, 'woocommerce-process-checkout-nonce' ) && strpos( $out, 'id="billing_first_name"' ) < strpos( $out, 'id="place_order"' ) && strpos( $out, 'id="place_order"' ) < strrpos( $out, '</form>' ), $out );
$GLOBALS['wp']->query_vars['order-received'] = 0;
$out = $html( $checkout_stored );
unset( $GLOBALS['wp']->query_vars['order-received'] );
zola_shop_check( 'checkout: after an order the shop’s own page shows, with no fields of ours', ! str_contains( $out, '<form name="checkout"' ) && ! str_contains( $out, 'zola-el-checkout-billing' ), $out );
WC()->cart->empty_cart();
if ( $cod ) {
	$cod->enabled = $cod_was;
}

// Coming soon mode: Zola Builder's preview still shows the page; anywhere else the shop decides.
zola_shop_check( 'coming soon: the builder preview is let through, nothing else', false !== has_filter( 'woocommerce_coming_soon_exclude', 'zola_woocommerce_coming_soon_preview' ) && false === apply_filters( 'woocommerce_coming_soon_exclude', false ) && true === zola_woocommerce_coming_soon_preview( true ) );

// The shop's cart, checkout and account pages are noindex: the editor does not ask them for a main heading.
$unindexed = array_map( static fn( string $page ): bool => zola_builder_unindexed_page( get_post( wc_get_page_id( $page ) ) ), array( 'cart', 'checkout', 'myaccount' ) );
zola_shop_check( 'editor: no main-heading advice on the cart, checkout and account pages, but on the shop page', array( true, true, true ) === $unindexed && ! zola_builder_unindexed_page( get_post( wc_get_page_id( 'shop' ) ) ) && ! zola_builder_unindexed_page( new WP_Post( (object) array( 'ID' => 0 ) ) ), wp_json_encode( $unindexed ) );

// The cart page laid out in the builder: three designs, the shop's own form and totals as parts,
// its hooks run once, a note in the editor with an empty cart, the shop's own message for an empty cart.
$ready = zola_builder_designs( 'cart' );
zola_shop_check( 'cart layouts: three designs of a cart page', array( 'cart-two', 'cart-trust', 'cart-one' ) === array_keys( $ready ), implode( ', ', array_keys( $ready ) ) );
foreach ( $ready as $name => $design ) {
	$stored = zola_builder_serialize_tree( zola_builder_sanitize_tree( $design['nodes'] ) );
	zola_shop_check( "cart layouts: $name keeps every part inside the cart", (bool) preg_match( '/wp:zola\/cart .*wp:zola\/cart-items.*wp:zola\/cart-totals.*\/wp:zola\/cart /s', $stored ), $stored );
}
zola_shop_check( 'cart layouts: one shows free shipping, the deals and the ways to pay', (bool) preg_match( '/wp:zola\/free-shipping.*wp:zola\/payment-icons/s', zola_builder_serialize_tree( zola_builder_sanitize_tree( $ready['cart-trust']['nodes'] ) ) ) && str_contains( zola_builder_serialize_tree( zola_builder_sanitize_tree( $ready['cart-trust']['nodes'] ) ), 'wp:zola/cart-deals' ) );
$cart_stored = zola_builder_serialize_tree( zola_builder_sanitize_tree( $ready['cart-two']['nodes'] ) );
WC()->cart->empty_cart();
$out = $preview( $cart_stored );
zola_shop_check( 'cart: in the editor with an empty cart, the form, the totals, a note and a stand-in for the suggestions', str_contains( $out, 'woocommerce-cart-form' ) && str_contains( $out, 'class="cart_totals' ) && str_contains( $out, 'zola-el-dyn-empty' ) && str_contains( $out, 'zola-el-cart-cross-sells zola-el-dyn-empty' ), $out );
$out = $html( $cart_stored );
zola_shop_check( 'cart: the live page with an empty cart shows the shop’s own message, with no form', str_contains( $out, 'wc-empty-cart-message' ) && ! str_contains( $out, 'woocommerce-cart-form' ), $out );
$before_cart = 0;
$count_hook  = static function () use ( &$before_cart ): void {
	++$before_cart;
};
add_action( 'woocommerce_before_cart', $count_hook );
WC()->cart->add_to_cart( $plain );
$out = $html( $cart_stored );
remove_action( 'woocommerce_before_cart', $count_hook );
zola_shop_check( 'cart: with a product, one form with its nonce and the product, one totals box with the way to the checkout', 1 === substr_count( $out, '<form class="woocommerce-cart-form"' ) && str_contains( $out, 'woocommerce-cart-nonce' ) && str_contains( $out, 'Plain tee' ) && 1 === substr_count( $out, 'class="cart_totals' ) && str_contains( $out, esc_url( wc_get_checkout_url() ) ), $out );
zola_shop_check( 'cart: the shop’s hooks around the cart run once, and no empty totals box is left behind', 1 === $before_cart && ! str_contains( $out, 'cart-collaterals' ), (string) $before_cart );
zola_shop_check( 'cart: the shop’s own hooks are all back afterwards', false !== has_action( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals' ) && false !== has_action( 'woocommerce_before_cart', 'woocommerce_output_all_notices' ) );
WC()->cart->empty_cart();

// The My account page laid out in the builder: the shop's sign-in form for visitors, the parts for a customer,
// drawn where the shop would draw its account, the shop's template filter taken off again.
$ready = zola_builder_designs( 'account' );
zola_shop_check( 'account layouts: two designs of an account page', array( 'account-side', 'account-tabs' ) === array_keys( $ready ), implode( ', ', array_keys( $ready ) ) );
foreach ( $ready as $name => $design ) {
	$stored = zola_builder_serialize_tree( zola_builder_sanitize_tree( $design['nodes'] ) );
	zola_shop_check( "account layouts: $name keeps the menu and the content inside the account", (bool) preg_match( '/wp:zola\/account .*wp:zola\/account-navigation.*wp:zola\/account-content.*\/wp:zola\/account /s', $stored ), $stored );
}
$account_stored = zola_builder_serialize_tree( zola_builder_sanitize_tree( $ready['account-side']['nodes'] ) );
$account_user   = get_current_user_id();
wp_set_current_user( 0 );
$out = $html( $account_stored );
zola_shop_check( 'account: signed out, the shop’s own sign-in form, and no parts', str_contains( $out, 'woocommerce-form-login' ) && ! str_contains( $out, 'woocommerce-MyAccount-navigation' ) && str_contains( $out, 'zola-el-account' ), $out );
wp_set_current_user( 1 );
$out = $html( $account_stored );
zola_shop_check( 'account: signed in, the menu and the content once each, in the builder’s columns', 1 === substr_count( $out, '<nav class="woocommerce-MyAccount-navigation' ) && 1 === substr_count( $out, 'class="woocommerce-MyAccount-content"' ) && str_contains( $out, 'zola-el-account-nav--list' ) && str_contains( $out, 'zola-el-col' ) && ! str_contains( $out, 'woocommerce-form-login' ), $out );
zola_shop_check( 'account: the shop’s template is its own again afterwards', false === has_filter( 'wc_get_template', 'zola_builder_account_template' ) && null === zola_builder_account_parts() && str_ends_with( wc_locate_template( 'myaccount/my-account.php' ), 'myaccount/my-account.php' ) && ! str_contains( wc_locate_template( 'myaccount/my-account.php' ), 'account-parts' ) );
zola_shop_check( 'account: a part outside an Account element prints nothing on the page', '' === $html( '[zola_account_navigation][zola_account_content]' ) );
$out = $preview( $account_stored );
zola_shop_check( 'account: in the editor, the parts as the editor’s own account', str_contains( $out, 'woocommerce-MyAccount-navigation' ) && str_contains( $out, 'woocommerce-MyAccount-content' ) );
zola_shop_check( 'account: in the editor, the Dashboard link is marked as the one open, and only it', (bool) preg_match( '/navigation-link--dashboard[^"]*is-active/', $out ) && 1 === substr_count( $out, 'is-active' ) && false === has_filter( 'woocommerce_account_menu_item_classes', 'zola_builder_account_dashboard_active' ), $out );
$out = $preview( zola_builder_serialize_tree( zola_builder_sanitize_tree( $ready['account-tabs']['nodes'] ) ) );
zola_shop_check( 'account: the menu as tabs', str_contains( $out, 'zola-el-account-nav--tabs' ) );
wp_set_current_user( $account_user );

// The Thank-you Page inside the Checkout element: drawn after an order the shop has checked, between the
// shop's own hooks (each run once); the shop's own words for a wrong key or a failed order.
// Making and failing an order mails the shop: never send anything.
add_filter( 'pre_wp_mail', '__return_false' );
$thanks_page  = zola_builder_serialize_tree( zola_builder_sanitize_tree( zola_builder_designs( 'checkout' )['checkout-two']['nodes'] ) );
$thanks_order = wc_create_order();
$thanks_order->add_product( wc_get_product( $plain ), 1 );
$thanks_order->set_billing_email( 'thanks-test@example.invalid' );
$thanks_order->set_payment_method( 'cod' );
$thanks_order->set_payment_method_title( 'Cash on delivery' );
$thanks_order->calculate_totals();
$thanks_order->save();
$thanks_hooks = array( 'woocommerce_thankyou' => did_action( 'woocommerce_thankyou' ), 'woocommerce_thankyou_cod' => did_action( 'woocommerce_thankyou_cod' ) );
$GLOBALS['wp']->query_vars['order-received'] = (string) $thanks_order->get_id();
$_GET['key'] = $thanks_order->get_order_key();
$out = $html( $thanks_page );
zola_shop_check( 'thank-you: after an order, its parts instead of the form, with the order', str_contains( $out, 'zola-el-thankyou' ) && str_contains( $out, 'woocommerce-order-overview__order' ) && str_contains( $out, '<strong>' . $thanks_order->get_order_number() . '</strong>' ) && ! str_contains( $out, '<form name="checkout"' ) && str_contains( $out, 'Continue shopping' ), $out );
zola_shop_check( 'thank-you: the order’s table once, and the shop’s two hooks run once each', 1 === substr_count( $out, '<section class="woocommerce-order-details"' ) && did_action( 'woocommerce_thankyou' ) === $thanks_hooks['woocommerce_thankyou'] + 1 && did_action( 'woocommerce_thankyou_cod' ) === $thanks_hooks['woocommerce_thankyou_cod'] + 1, (string) substr_count( $out, '<section class="woocommerce-order-details"' ) );
zola_shop_check( 'thank-you: the shop’s hooks and template are its own again afterwards', false === has_filter( 'wc_get_template', 'zola_builder_thankyou_template' ) && 10 === has_action( 'woocommerce_thankyou', 'woocommerce_order_details_table' ) && null === zola_builder_thankyou_state() );
$_GET['key'] = 'wc_order_wrong';
$out = $html( $thanks_page );
zola_shop_check( 'thank-you: a wrong order key shows nothing of the order', ! str_contains( $out, 'zola-el-thankyou' ) && ! str_contains( $out, 'woocommerce-order-overview__order' ), $out );
$_GET['key'] = $thanks_order->get_order_key();
$thanks_order->set_status( 'failed' );
$thanks_order->save();
$out = $html( $thanks_page );
zola_shop_check( 'thank-you: a failed order keeps the shop’s own page, with its Pay button', ! str_contains( $out, 'zola-el-thankyou' ) && str_contains( $out, 'woocommerce-thankyou-order-failed' ), $out );
unset( $GLOBALS['wp']->query_vars['order-received'], $_GET['key'] );
zola_shop_check( 'thank-you: on the checkout itself it prints nothing', ! str_contains( $html( '[zola_thankyou][zola_order_overview][/zola_thankyou]' ), 'order_details' ) );
$thanks_user = get_current_user_id();
wp_set_current_user( 1 );
$thanks_hooks = array( 'woocommerce_thankyou' => did_action( 'woocommerce_thankyou' ), 'woocommerce_thankyou_cod' => did_action( 'woocommerce_thankyou_cod' ) );
$out = $preview( $thanks_page );
zola_shop_check( 'thank-you: the editor shows it below the form with the newest order, never running the payment method’s hook', str_contains( $out, 'zola-el-thankyou' ) && str_contains( $out, 'woocommerce-order-overview__order' ) && did_action( 'woocommerce_thankyou_cod' ) === $thanks_hooks['woocommerce_thankyou_cod'] && did_action( 'woocommerce_thankyou' ) === $thanks_hooks['woocommerce_thankyou'], $out );
wp_set_current_user( $thanks_user );
$thanks_order->delete( true );
remove_filter( 'pre_wp_mail', '__return_false' );

echo $failed ? "\n{$failed} FAILED\n" : "\nALL OK\n";
exit( $failed ? 1 : 0 );
