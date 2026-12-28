<?php
/**
 * For the browser checks of AI apps, in the throwaway store:
 *   php shop/ai.php on    keeps the settings and the list of pages, and prints an administrator's cookies
 *   php shop/ai.php off   puts the settings back and deletes the pages and connections made
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) . '/wp-load.php';

$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0];
$pages = static fn( array $but = array() ): array => get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'exclude' => $but ) );
wp_set_current_user( $admin->ID );

$kept = get_option( 'zola_test_ai' );
if ( is_array( $kept ) ) {
	update_option( 'theme_mods_' . get_stylesheet(), $kept['mods'] );
	foreach ( $pages( $kept['pages'] ) as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( zola_ai_connections() as $connection ) {
		zola_ai_disconnect( $connection->ID );
	}
	WP_Session_Tokens::get_instance( $admin->ID )->destroy_all();
	delete_option( 'zola_test_ai' );
}
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}
update_option( 'zola_test_ai', array( 'mods' => get_option( 'theme_mods_' . get_stylesheet(), array() ), 'pages' => $pages() ), false );

$expires = time() + HOUR_IN_SECONDS;
$token   = WP_Session_Tokens::get_instance( $admin->ID )->create( $expires );
$cookies = array();
foreach ( array( AUTH_COOKIE => 'auth', LOGGED_IN_COOKIE => 'logged_in' ) as $name => $scheme ) {
	$cookies[] = array( 'name' => $name, 'value' => wp_generate_auth_cookie( $admin->ID, $expires, $scheme, $token ), 'domain' => '127.0.0.1', 'path' => '/' );
}
echo wp_json_encode( array( 'cookies' => $cookies, 'url' => zola_ai_url(), 'issuer' => zola_ai_issuer() ) );
