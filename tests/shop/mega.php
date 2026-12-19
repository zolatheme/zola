<?php
/**
 * Sets up a mega menu in the throwaway store, or takes it away:
 *   php shop/mega.php on [store folder]    a saved Block of three columns, opened by the Shop item of a menu in the Primary place; prints JSON
 *   php shop/mega.php off [store folder]
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( $argv[2] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) ) . '/wp-load.php';

const ZOLA_MEGA_TEST = 'Zola mega test';

$menu = wp_get_nav_menu_object( ZOLA_MEGA_TEST );
if ( $menu ) {
	wp_delete_nav_menu( $menu->term_id );
}
foreach ( get_posts( array( 'post_type' => 'wp_block', 'title' => ZOLA_MEGA_TEST, 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ) ) as $old ) {
	wp_delete_post( $old, true );
}
$locations = get_theme_mod( 'nav_menu_locations', array() );
unset( $locations['primary'] );
set_theme_mod( 'nav_menu_locations', $locations );
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

$columns = '';
foreach ( array( 'Shirts', 'Jackets', 'Sale' ) as $name ) {
	$columns .= '[zola_col span="4"][zola_heading]' . $name . '[/zola_heading][zola_text]<p><a href="/shop/">All ' . strtolower( $name ) . '</a></p>[/zola_text][/zola_col]';
}
$block = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => ZOLA_MEGA_TEST, 'post_content' => '<!-- wp:shortcode -->' . "\n" . '[zola_row]' . $columns . '[/zola_row]' . "\n" . '<!-- /wp:shortcode -->' ) );
$menu_id = wp_create_nav_menu( ZOLA_MEGA_TEST );
$shop    = wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'Shop', 'menu-item-url' => home_url( '/shop/' ), 'menu-item-status' => 'publish' ) );
wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'About', 'menu-item-url' => home_url( '/sample-page/' ), 'menu-item-status' => 'publish' ) );
update_post_meta( $shop, '_zola_mega_block', $block );
$locations['primary'] = $menu_id;
set_theme_mod( 'nav_menu_locations', $locations );

echo wp_json_encode( array( 'block' => $block, 'item' => $shop ) );
