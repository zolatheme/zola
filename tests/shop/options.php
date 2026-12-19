<?php
/**
 * Sets up the deeper theme options in the throwaway store, or takes them away:
 *   php shop/options.php on [store folder]           boxed layout, back-to-top button, author box, post links, code, no emoji or embed links; prints JSON
 *   php shop/options.php closed [store folder]       the same, with the site under maintenance for visitors
 *   php shop/options.php off [store folder]
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( $argv[2] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) ) . '/wp-load.php';

const ZOLA_OPTIONS_TEST = 'Zola options test';
$mods = array(
	'zola_layout_style'       => 'boxed',
	'zola_boxed_background'   => '#d9e2ec',
	'zola_back_to_top_button' => true,
	'zola_single_author'      => true,
	'zola_single_nav'         => true,
	'zola_disable_emoji'      => true,
	'zola_disable_embeds'     => true,
	'zola_code_footer'        => '<script>window.zolaFooterCode = 1;</script>',
);

foreach ( get_posts( array( 'post_type' => 'post', 's' => ZOLA_OPTIONS_TEST, 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any' ) ) as $old ) {
	wp_delete_post( $old, true );
}
foreach ( array_merge( array_keys( $mods ), array( 'zola_maintenance' ) ) as $mod ) {
	remove_theme_mod( $mod );
}
$mode = $argv[1] ?? '';
if ( ! in_array( $mode, array( 'on', 'closed' ), true ) ) {
	echo "off\n";
	exit;
}

$posts = array();
for ( $index = 1; $index <= 2; $index++ ) {
	$posts[] = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_author' => 1, 'post_title' => ZOLA_OPTIONS_TEST . ' ' . $index, 'post_content' => str_repeat( '<p>A post for the theme options test, long enough to scroll.</p>', 40 ), 'post_date' => gmdate( 'Y-m-d H:i:s', time() - ( 3 - $index ) * 60 ) ) );
}
foreach ( $mods as $mod => $value ) {
	set_theme_mod( $mod, $value );
}
if ( 'closed' === $mode ) {
	set_theme_mod( 'zola_maintenance', 'maintenance' );
}

echo wp_json_encode( array(
	'post'     => get_permalink( $posts[1] ),
	'previous' => get_permalink( $posts[0] ),
	'home'     => home_url( '/' ),
) );
