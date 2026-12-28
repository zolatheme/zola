<?php
/**
 * For the browser checks of Zola > Shop rules, the side cart and the quick view, in the throwaway store:
 *   php shop/rules-screen.php on    prints JSON: an administrator's cookies and the products used
 *   php shop/rules-screen.php off   takes back what the checks changed
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) . '/wp-load.php';

$admin = (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0];
wp_set_current_user( $admin );
delete_option( 'zola_shop_rules' );
delete_option( 'zola_shop_delivery' );
wp_clear_scheduled_hook( 'zola_rules_turn' );
$block = (int) get_theme_mod( 'zola_template_quickview', 0 );
if ( $block ) {
	wp_delete_post( $block, true );
}
foreach ( array( 'zola_side_cart', 'zola_side_cart_open', 'zola_badge_new', 'zola_badge_new_days', 'zola_badge_sold_out', 'zola_template_quickview' ) as $mod ) {
	remove_theme_mod( $mod );
}
WP_Session_Tokens::get_instance( $admin )->destroy_all();
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

set_theme_mod( 'zola_side_cart', true );
$expires = time() + HOUR_IN_SECONDS;
$token   = WP_Session_Tokens::get_instance( $admin )->create( $expires );
$cookies = array();
foreach ( array( AUTH_COOKIE => 'auth', LOGGED_IN_COOKIE => 'logged_in' ) as $name => $scheme ) {
	$cookies[] = array( 'name' => $name, 'value' => wp_generate_auth_cookie( $admin, $expires, $scheme, $token ), 'domain' => '127.0.0.1', 'path' => '/' );
}
$link = static fn( string $name ): string => get_permalink( wc_get_products( array( 'name' => $name, 'limit' => 1, 'return' => 'ids' ) )[0] );
echo wp_json_encode( array( 'cookies' => $cookies, 'plain' => $link( 'Plain tee' ), 'oxford' => $link( 'Oxford shirt' ), 'hoodie' => $link( 'Hoodie' ) ) );
