<?php
/**
 * Lays the throwaway store's cart page out in Zola Builder, or puts it back:
 *   php shop/cart.php on [layout] [store folder]    the ready-made layout (cart-two by default), the Plain tee suggesting the Striped tee; prints JSON
 *   php shop/cart.php off [layout] [store folder]   the page, its template and the Plain tee's cross-sells as they were
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
$zola_root = $argv[3] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' );
require $zola_root . '/wp-load.php';

$page    = wc_get_page_id( 'cart' );
$saved   = get_option( 'zola_test_cart_saved' );
$plain   = get_page_by_path( 'plain-tee', OBJECT, 'product' );
$striped = get_page_by_path( 'striped-tee', OBJECT, 'product' );

// Back to how it was first, in either case.
if ( is_array( $saved ) ) {
	wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => $saved['content'] ) ) );
	update_post_meta( $page, '_wp_page_template', $saved['template'] );
	if ( $plain ) {
		$product = wc_get_product( $plain->ID );
		$product->set_cross_sell_ids( $saved['cross_sells'] );
		$product->save();
	}
	delete_option( 'zola_test_cart_saved' );
}
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

update_option( 'zola_test_cart_saved', array(
	'content'     => get_post_field( 'post_content', $page, 'raw' ),
	'template'    => (string) get_post_meta( $page, '_wp_page_template', true ),
	'cross_sells' => $plain ? wc_get_product( $plain->ID )->get_cross_sell_ids( 'edit' ) : array(),
), false );
$layout   = $argv[2] ?? 'cart-two';
$sections = zola_builder_ready_sections();
wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => zola_builder_serialize_tree( zola_builder_sanitize_tree( array( $sections[ $layout ]['tree'] ) ) ) ) ) );
update_post_meta( $page, '_wp_page_template', 'templates/template-full-width.php' );
if ( $plain && $striped ) {
	$product = wc_get_product( $plain->ID );
	$product->set_cross_sell_ids( array( $striped->ID ) );
	$product->save();
}

echo wp_json_encode( array(
	'cart'     => get_permalink( $page ),
	'checkout' => wc_get_checkout_url(),
	'product'  => $plain ? $plain->ID : 0,
	'price'    => $plain ? (float) wc_get_product( $plain->ID )->get_price() : 0,
	'suggests' => $striped ? $striped->post_title : '',
) );
