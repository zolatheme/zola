<?php
/**
 * Sets up Load more and infinite scroll in the throwaway store, or takes them away:
 *   php shop/more.php on [store folder]    six products and two posts a page, eight more products, five posts; prints JSON
 *   php shop/more.php off [store folder]
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( $argv[2] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) ) . '/wp-load.php';

const ZOLA_MORE_TEST = 'Zola load more test';

foreach ( get_posts( array( 'post_type' => array( 'post', 'product' ), 's' => ZOLA_MORE_TEST, 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any' ) ) as $old ) {
	wp_delete_post( $old, true );
}
foreach ( array( 'zola_blog_pagination', 'zola_shop_pagination', 'zola_shop_per_page', 'zola_product_layout', 'zola_product_sticky' ) as $mod ) {
	remove_theme_mod( $mod );
}
update_option( 'posts_per_page', 10 );
$term = get_term_by( 'name', ZOLA_MORE_TEST, 'category' );
if ( $term ) {
	wp_delete_term( $term->term_id, 'category' );
}
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

// The posts go in a category of their own: its archive lists them and nothing else.
$term = wp_insert_term( ZOLA_MORE_TEST, 'category' );
for ( $index = 1; $index <= 5; $index++ ) {
	wp_insert_post( array( 'post_category' => array( (int) $term['term_id'] ), 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => ZOLA_MORE_TEST . ' ' . $index, 'post_content' => '<p>A post for the Load more test.</p>', 'post_date' => gmdate( 'Y-m-d H:i:s', time() - $index * 60 ) ) );
}
// The shop shows at least six a page: eight more products make three pages.
for ( $index = 1; $index <= 8; $index++ ) {
	$product = new WC_Product_Simple();
	$product->set_name( ZOLA_MORE_TEST . ' product ' . $index );
	$product->set_regular_price( (string) ( 10 + $index ) );
	$product->set_status( 'publish' );
	$product->save();
}
update_option( 'posts_per_page', 2 );
set_theme_mod( 'zola_blog_pagination', 'button' );
set_theme_mod( 'zola_shop_pagination', 'scroll' );
set_theme_mod( 'zola_shop_per_page', 6 );
// The shop's own product page, laid out from the Customizer.
set_theme_mod( 'zola_product_layout', 'right' );
set_theme_mod( 'zola_product_sticky', true );

echo wp_json_encode( array(
	'blog'     => get_category_link( (int) $term['term_id'] ),
	'posts'    => 5,
	'shop'     => get_permalink( wc_get_page_id( 'shop' ) ),
	'products' => (int) wp_count_posts( 'product' )->publish,
	'product'  => get_permalink( (int) ( wc_get_products( array( 'name' => 'Hoodie', 'limit' => 1, 'return' => 'ids' ) )[0] ?? 0 ) ),
) );
