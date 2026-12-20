<?php
/**
 * Lays the throwaway store's checkout page out in Zola Builder, or puts it back:
 *   php shop/checkout.php on [layout] [store folder]    the ready-made layout (checkout-two by default), Cash on delivery on, no mail sent; prints JSON
 *   php shop/checkout.php off [layout] [store folder]   the page, its template and the payment setting as they were; the test orders deleted
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
$zola_root = $argv[3] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' );
require $zola_root . '/wp-load.php';

const ZOLA_CHECKOUT_EMAIL = 'checkout-test@example.invalid';
$page    = wc_get_page_id( 'checkout' );
$saved   = get_option( 'zola_test_checkout_saved' );
$no_mail = $zola_root . '/wp-content/mu-plugins/zola-test-no-mail.php';

// Back to how it was first, in either case.
if ( is_array( $saved ) ) {
	wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => $saved['content'] ) ) );
	update_post_meta( $page, '_wp_page_template', $saved['template'] );
	update_option( 'woocommerce_cod_settings', $saved['cod'] );
	delete_option( 'zola_test_checkout_saved' );
}
foreach ( wc_get_orders( array( 'billing_email' => ZOLA_CHECKOUT_EMAIL, 'limit' => -1 ) ) as $order ) {
	$order->delete( true );
}
if ( file_exists( $no_mail ) ) {
	unlink( $no_mail );
}
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

update_option( 'zola_test_checkout_saved', array(
	'content'  => get_post_field( 'post_content', $page, 'raw' ),
	'template' => (string) get_post_meta( $page, '_wp_page_template', true ),
	'cod'      => get_option( 'woocommerce_cod_settings', array() ),
), false );
$layout   = $argv[2] ?? 'checkout-two';
$sections = zola_builder_ready_sections();
wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => zola_builder_serialize_tree( zola_builder_sanitize_tree( array( $sections[ $layout ]['tree'] ) ) ) ) ) );
update_post_meta( $page, '_wp_page_template', 'templates/template-full-width.php' );
update_option( 'woocommerce_cod_settings', array_merge( (array) get_option( 'woocommerce_cod_settings', array() ), array( 'enabled' => 'yes', 'title' => 'Cash on delivery' ) ) );
// The order the test places must not mail anyone, not even the local mail catcher.
wp_mkdir_p( dirname( $no_mail ) );
file_put_contents( $no_mail, "<?php\nadd_filter( 'pre_wp_mail', '__return_false' );\n" );

$plain = get_page_by_path( 'plain-tee', OBJECT, 'product' );
echo wp_json_encode( array( 'checkout' => get_permalink( $page ), 'product' => $plain ? $plain->ID : 0, 'email' => ZOLA_CHECKOUT_EMAIL ) );
