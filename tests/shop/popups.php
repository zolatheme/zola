<?php
/**
 * Sets up popups in the throwaway store, or takes them away:
 *   php shop/popups.php on [store folder]    one after a second on every page, once a week; one in the corner opened only from a link; prints JSON
 *   php shop/popups.php off [store folder]
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( $argv[2] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) ) . '/wp-load.php';

foreach ( get_posts( array( 'post_type' => array( 'zola_popup', 'page' ), 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids', 's' => 'Zola popup test' ) ) as $old ) {
	wp_delete_post( $old, true );
}
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

$timed = wp_insert_post( array( 'post_type' => 'zola_popup', 'post_status' => 'publish', 'post_title' => 'Zola popup test: news', 'post_content' => '[zola_heading level="h2"]Join the newsletter[/zola_heading][zola_text]<p>One email a month.</p>[/zola_text]' ) );
update_post_meta( $timed, '_zola_popup', zola_popup_clean( array( 'trigger' => 'load', 'delay' => 1, 'frequency' => 'days', 'days' => 7, 'position' => 'center', 'size' => 'small' ) ) );
$linked = wp_insert_post( array( 'post_type' => 'zola_popup', 'post_status' => 'publish', 'post_title' => 'Zola popup test: help', 'post_content' => '[zola_text]<p>Need a hand choosing a size?</p>[/zola_text]' ) );
update_post_meta( $linked, '_zola_popup', zola_popup_clean( array( 'trigger' => 'click', 'position' => 'corner' ) ) );
$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Zola popup test page', 'post_content' => '<p><a href="#zola-popup-' . $linked . '">Ask for help</a></p>' . str_repeat( '<p>Text to scroll past.</p>', 30 ) ) );

echo wp_json_encode( array( 'timed' => $timed, 'linked' => $linked, 'page' => get_permalink( $page ) ) );
