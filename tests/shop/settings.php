<?php
/**
 * For the browser checks of Zola > Settings and the site templates, in the throwaway store:
 *   php shop/settings.php on    prints JSON: an administrator's cookies and two products, one in a category of its own
 *   php shop/settings.php off   takes back what the checks changed
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) . '/wp-load.php';

const ZOLA_SETTINGS_TEST = 'Zola settings test';
$admin = (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0];
wp_set_current_user( $admin );

foreach ( array_merge( array_keys( zola_settings_fields() ), array_keys( zola_settings_modules() ), array( 'zola_maintenance_key', 'zola_template_rules' ) ) as $key ) {
	remove_theme_mod( $key );
}
foreach ( zola_site_template_slots() as $slot => $info ) {
	remove_theme_mod( zola_site_template_setting( (string) $slot ) );
}
foreach ( get_posts( array( 'post_type' => array( 'wp_block', 'product' ), 'post_status' => 'any', 'numberposts' => -1, 's' => ZOLA_SETTINGS_TEST ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}
$term = term_exists( ZOLA_SETTINGS_TEST, 'product_cat' );
if ( $term ) {
	wp_delete_term( (int) $term['term_id'], 'product_cat' );
}
WP_Session_Tokens::get_instance( $admin )->destroy_all();
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

$term     = wp_insert_term( ZOLA_SETTINGS_TEST, 'product_cat' );
$products = array();
foreach ( array( array( (int) $term['term_id'] ), array() ) as $index => $cats ) {
	$product = new WC_Product_Simple();
	$product->set_name( ZOLA_SETTINGS_TEST . ' ' . ( $index + 1 ) );
	$product->set_regular_price( '10' );
	$product->set_category_ids( $cats );
	$products[] = get_permalink( $product->save() );
}
$expires = time() + HOUR_IN_SECONDS;
$token   = WP_Session_Tokens::get_instance( $admin )->create( $expires );
$cookies = array();
foreach ( array( AUTH_COOKIE => 'auth', LOGGED_IN_COOKIE => 'logged_in' ) as $name => $scheme ) {
	$cookies[] = array( 'name' => $name, 'value' => wp_generate_auth_cookie( $admin, $expires, $scheme, $token ), 'domain' => '127.0.0.1', 'path' => '/' );
}
echo wp_json_encode( array( 'cookies' => $cookies, 'products' => $products, 'builder' => zola_builder_launch_url( (int) wc_get_page_id( 'shop' ) ), 'category' => ZOLA_SETTINGS_TEST ) );
