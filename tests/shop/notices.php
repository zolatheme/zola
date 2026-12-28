<?php
/**
 * Turns on the cookie notice and the age gate in the throwaway store, for the browser checks:
 *   php shop/notices.php on     both as the theme draws them, the gate on the shop's pages, and a popup that opens at once
 *   php shop/notices.php own    a gate and a notice made in the builder, for every page
 *   php shop/notices.php off    takes it all away
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) . '/wp-load.php';

$mode = $argv[1] ?? 'off';
if ( 'own' !== $mode ) {
	foreach ( get_posts( array( 'post_type' => array( 'wp_block', 'zola_popup' ), 'post_status' => 'any', 'numberposts' => -1, 'title' => 'Zola test notice' ) ) as $old ) {
		wp_delete_post( $old->ID, true );
	}
	foreach ( array( 'zola_age_gate', 'zola_age_gate_where', 'zola_age_gate_version', 'zola_cookie_notice_enabled', 'zola_cookie_notice_delay', 'zola_template_age', 'zola_template_cookie' ) as $mod ) {
		remove_theme_mod( $mod );
	}
}
if ( 'on' === $mode ) {
	set_theme_mod( 'zola_age_gate', true );
	set_theme_mod( 'zola_age_gate_where', 'shop' );
	set_theme_mod( 'zola_cookie_notice_enabled', true );
	set_theme_mod( 'zola_cookie_notice_delay', 1 );
	$popup = wp_insert_post( wp_slash( array( 'post_type' => 'zola_popup', 'post_status' => 'publish', 'post_title' => 'Zola test notice', 'post_content' => zola_builder_design_content( 'popup-note' ) ) ) );
	update_post_meta( $popup, '_zola_popup', zola_popup_clean( array( 'trigger' => 'load', 'delay' => 0, 'where' => 'all', 'frequency' => 'always' ) ) );
}
if ( 'own' === $mode ) {
	foreach ( array( 'age' => 'age-photo', 'cookie' => 'cookie-box' ) as $slot => $design ) {
		set_theme_mod( 'zola_template_' . $slot, (int) wp_insert_post( wp_slash( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Zola test notice', 'post_content' => zola_builder_design_content( $design ) ) ) ) );
	}
	set_theme_mod( 'zola_age_gate_where', 'all' );
	set_theme_mod( 'zola_age_gate_version', 2 );
}
echo "done\n";
