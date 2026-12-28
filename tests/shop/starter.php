<?php
/**
 * Adds a starter site to the throwaway store, or takes it away:
 *   php shop/starter.php on [site] [store folder]    imports it whole (shop by default); prints JSON
 *   php shop/starter.php off [site] [store folder]
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( $argv[3] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) ) . '/wp-load.php';

wp_set_current_user( 1 );
zola_starter_remove();
// What the checks added and removed waits in the trash.
foreach ( get_posts( array( 'post_type' => array( 'page', 'post', 'product', 'wp_block' ), 'post_status' => 'trash', 'meta_key' => '_zola_starter', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
	wp_delete_post( $id, true );
}
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}
$record = zola_starter_import( $argv[2] ?? 'shop', array_fill_keys( array( 'front', 'parts', 'look', 'samples' ), true ) );
echo is_wp_error( $record ) ? $record->get_error_message() : wp_json_encode( array( 'pages' => $record['pages'], 'contact' => get_permalink( end( $record['pages'] ) ) ) );
