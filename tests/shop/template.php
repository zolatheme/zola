<?php
/**
 * Sets up the shop elements in the throwaway store, or takes them away:
 *   php shop/template.php on [store folder]   a product page template, pictures for one product, a page of lists; prints JSON
 *   php shop/template.php off [store folder]
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( $argv[2] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) ) . '/wp-load.php';

const ZOLA_SHOP_TEST = 'Zola shop elements test';

foreach ( get_posts( array( 'post_type' => array( 'wp_block', 'page' ), 'title' => ZOLA_SHOP_TEST, 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any' ) ) as $old ) {
	wp_delete_post( $old, true );
}
remove_theme_mod( 'zola_template_product' );
$plain = wc_get_product( wc_get_products( array( 'name' => 'Plain tee', 'limit' => 1, 'return' => 'ids' ) )[0] ?? 0 );
if ( $plain ) {
	$plain->delete_meta_data( '_zola_deal_tiers' );
	$plain->save();
}
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

$block = static fn( string $content ): string => "<!-- wp:shortcode -->\n" . $content . "\n<!-- /wp:shortcode -->";
$template = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => ZOLA_SHOP_TEST, 'post_content' => $block( '[zola_section][zola_row][zola_col width="50%"][zola_product_gallery][/zola_col][zola_col width="50%"][zola_product_title][zola_product_rating empty="1" count="1"][zola_product_price saving="1"][zola_product_deal_tiers][zola_product_short_description][zola_product_add_to_cart][zola_product_buy_now][zola_product_meta][zola_product_nav][/zola_col][/zola_row][zola_product_tabs][zola_product_related count="4"][zola_product_image][zola_product_title level="3"][zola_product_price][zola_product_add_to_cart][/zola_product_related][/zola_section]' ) ) );
set_theme_mod( 'zola_template_product', $template );

// Pictures for one product's gallery, and a picture for one choice of the product with choices.
$images  = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 6, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) );
$striped = wc_get_product( wc_get_products( array( 'name' => 'Striped tee', 'limit' => 1, 'return' => 'ids' ) )[0] ?? 0 );
$striped->set_gallery_image_ids( array_values( array_diff( array_slice( $images, 0, 4 ), array( (int) $striped->get_image_id() ) ) ) );
$striped->save();
$hoodie = wc_get_product( wc_get_products( array( 'name' => 'Hoodie', 'limit' => 1, 'return' => 'ids' ) )[0] ?? 0 );
$choice = $hoodie ? wc_get_product( $hoodie->get_children()[0] ?? 0 ) : null;
if ( $choice ) {
	$choice->set_image_id( (int) end( $images ) );
	$choice->save();
}

$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => ZOLA_SHOP_TEST, 'post_content' => $block( '[zola_section anchor="shop-lists"][zola_products_query count="3" columns="3" pagination="numbers"][zola_flex direction="column" align="stretch" gap="8px"][zola_product_image badge="1"][zola_product_title level="3"][zola_product_price][zola_product_add_to_cart][zola_product_view][/zola_flex][/zola_products_query][zola_product_categories][zola_post_title level="3"][/zola_product_categories][/zola_section]' ) ) );
// Quantity deals on one product, and a page with the wishlist, deals, free shipping and the other extras.
$plain->update_meta_data( '_zola_deal_tiers', array( 3 => 10, 6 => 15 ) );
$plain->save();
$extras = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => ZOLA_SHOP_TEST, 'post_content' => $block( '[zola_section anchor="shop-extras"][zola_header][zola_checkout_breadcrumbs][zola_wishlist_nav][/zola_header][zola_free_shipping amount="1500"][zola_cart_deals][zola_estimated_delivery min="2" max="4"][zola_payment_icons paypal="1" label="We accept"][zola_product_filters text="Filter products"][zola_paragraph]Filter widgets go here[/zola_paragraph][/zola_product_filters][zola_product_deals count="2" columns="2"][zola_flex direction="column" align="stretch"][zola_product_title level="3"][zola_product_deal_price][zola_product_wishlist][zola_product_add_to_cart][/zola_flex][/zola_product_deals][/zola_section]' ) ) );
echo wp_json_encode( array(
	'extras'   => get_permalink( $extras ),
	'plain'    => $plain->get_permalink(),
	'template' => $template,
	'page'     => get_permalink( $page ),
	'product'  => $striped->get_permalink(),
	'variable' => $hoodie ? $hoodie->get_permalink() : '',
	'choice'   => $choice ? (string) wp_get_attachment_image_url( (int) end( $images ), 'woocommerce_single' ) : '',
) );
