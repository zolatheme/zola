<?php
/**
 * For the browser checks of Zola > Setup, in the throwaway store:
 *   php shop/setup.php on    keeps what the steps change, makes the store look new, and prints an administrator's cookies
 *   php shop/setup.php off   puts everything back and deletes the pages made
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) . '/wp-load.php';

const ZOLA_SETUP_OPTIONS = array( 'blogname', 'blogdescription', 'fresh_site', 'show_on_front', 'page_on_front', 'page_for_posts' );
$admin = (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0];
wp_set_current_user( $admin );

$kept = get_option( 'zola_test_setup' );
if ( is_array( $kept ) ) {
	foreach ( $kept['options'] as $name => $value ) {
		update_option( $name, $value );
	}
	update_option( 'theme_mods_' . get_stylesheet(), $kept['mods'] );
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'exclude' => $kept['pages'] ) ) as $id ) {
		wp_delete_post( $id, true );
	}
	WP_Session_Tokens::get_instance( $admin )->destroy_all();
	delete_option( 'zola_test_setup' );
}
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}
update_option( 'zola_test_setup', array(
	'options' => array_combine( ZOLA_SETUP_OPTIONS, array_map( 'get_option', ZOLA_SETUP_OPTIONS ) ),
	'mods'    => get_option( 'theme_mods_' . get_stylesheet(), array() ),
	'pages'   => get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ),
), false );
update_option( 'fresh_site', 1 );

$expires = time() + HOUR_IN_SECONDS;
$token   = WP_Session_Tokens::get_instance( $admin )->create( $expires );
$cookies = array();
foreach ( array( AUTH_COOKIE => 'auth', LOGGED_IN_COOKIE => 'logged_in' ) as $name => $scheme ) {
	$cookies[] = array( 'name' => $name, 'value' => wp_generate_auth_cookie( $admin, $expires, $scheme, $token ), 'domain' => '127.0.0.1', 'path' => '/' );
}
echo wp_json_encode( array( 'cookies' => $cookies ) );
