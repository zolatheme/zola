<?php
/**
 * For the browser checks of the site styles, in the throwaway store:
 *   php shop/styles.php on    a page to style; prints JSON: an administrator's cookies, the page and its editor
 *   php shop/styles.php off   takes back what the checks changed
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) . '/wp-load.php';

const ZOLA_STYLES_TEST = 'Zola styles test';
$admin = (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0];
wp_set_current_user( $admin );

$mods = array_keys( array_filter( zola_style_fields(), static fn( array $field ): bool => $field['mod'] ) );
foreach ( array_merge( $mods, array_keys( zola_custom_css_parts() ), array( 'zola_styles', 'zola_palette', 'zola_element_defaults' ) ) as $mod ) {
	remove_theme_mod( $mod );
}
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 's' => ZOLA_STYLES_TEST ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}
WP_Session_Tokens::get_instance( $admin )->destroy_all();
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

$content = '[zola_section][zola_row][zola_col][zola_heading level="1"]Styles[/zola_heading][zola_heading level="2"]Second[/zola_heading][zola_text]<p>Words with <a href="#a">a link</a>.</p>[/zola_text][zola_button link="#one"]One[/zola_button][zola_button link="#two" bg="#111827" size="small"]Two[/zola_button][/zola_col][/zola_row][/zola_section]';
$page_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => ZOLA_STYLES_TEST, 'post_content' => zola_builder_serialize_tree( zola_builder_sanitize_tree( zola_builder_parse_content( $content ) ) ) ) );
$expires = time() + HOUR_IN_SECONDS;
$token   = WP_Session_Tokens::get_instance( $admin )->create( $expires );
$cookies = array();
foreach ( array( AUTH_COOKIE => 'auth', LOGGED_IN_COOKIE => 'logged_in' ) as $name => $scheme ) {
	$cookies[] = array( 'name' => $name, 'value' => wp_generate_auth_cookie( $admin, $expires, $scheme, $token ), 'domain' => '127.0.0.1', 'path' => '/' );
}
echo wp_json_encode( array( 'cookies' => $cookies, 'url' => get_permalink( $page_id ), 'builder' => zola_builder_launch_url( $page_id ) ) );
