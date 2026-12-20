<?php
/**
 * Lays the throwaway store's My account page out in Zola Builder, or puts it back:
 *   php shop/account.php on [layout] [store folder]    the ready-made layout (account-side by default), a test customer with one order; prints JSON
 *   php shop/account.php off [layout] [store folder]   the page and its template as they were; the customer and the order deleted
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
$zola_root = $argv[3] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' );
require $zola_root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
// Making the order would mail the shop and the customer: never send anything.
add_filter( 'pre_wp_mail', '__return_false' );

const ZOLA_ACCOUNT_LOGIN = 'zola-test-customer';
const ZOLA_ACCOUNT_EMAIL = 'zola-test-customer@example.invalid';
$page  = wc_get_page_id( 'myaccount' );
$saved = get_option( 'zola_test_account_saved' );

// Back to how it was first, in either case.
if ( is_array( $saved ) ) {
	wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => $saved['content'] ) ) );
	update_post_meta( $page, '_wp_page_template', $saved['template'] );
	delete_option( 'zola_test_account_saved' );
}
$user = get_user_by( 'login', ZOLA_ACCOUNT_LOGIN );
if ( $user ) {
	foreach ( wc_get_orders( array( 'customer_id' => $user->ID, 'limit' => -1 ) ) as $order ) {
		$order->delete( true );
	}
	wp_delete_user( $user->ID );
}
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

update_option( 'zola_test_account_saved', array(
	'content'  => get_post_field( 'post_content', $page, 'raw' ),
	'template' => (string) get_post_meta( $page, '_wp_page_template', true ),
), false );
$layout   = $argv[2] ?? 'account-side';
$sections = zola_builder_ready_sections();
wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => zola_builder_serialize_tree( zola_builder_sanitize_tree( array( $sections[ $layout ]['tree'] ) ) ) ) ) );
update_post_meta( $page, '_wp_page_template', 'templates/template-full-width.php' );

$password = wp_generate_password( 20, false );
$customer = wp_insert_user( array( 'user_login' => ZOLA_ACCOUNT_LOGIN, 'user_pass' => $password, 'user_email' => ZOLA_ACCOUNT_EMAIL, 'role' => 'customer', 'first_name' => 'Test' ) );
$plain    = get_page_by_path( 'plain-tee', OBJECT, 'product' );
$order    = wc_create_order( array( 'customer_id' => $customer ) );
if ( $plain ) {
	$order->add_product( wc_get_product( $plain->ID ), 1 );
}
$order->set_billing_email( ZOLA_ACCOUNT_EMAIL );
$order->set_billing_first_name( 'Test' );
$order->calculate_totals();
$order->set_status( 'processing' );
$order->save();

echo wp_json_encode( array(
	'account'  => get_permalink( $page ),
	'login'    => ZOLA_ACCOUNT_LOGIN,
	'password' => $password,
	'order'    => $order->get_id(),
) );
