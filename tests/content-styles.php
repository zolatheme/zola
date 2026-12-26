<?php
/**
 * Checks for the site styles panel of Zola Builder (inc/builder/styles.php). Included by
 * content.php. Nothing is stored: saving is caught before the theme mods are written,
 * and the users are switched in memory only.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$st_was    = get_current_user_id();
$st_option = 'theme_mods_' . get_option( 'stylesheet' );
$st_wrote  = null;
// Keep the stored mods as they are, and gather what would have been written (one mod a write): what differs from those stored.
$st_catch = static function ( $value, $old ) use ( &$st_wrote ) {
	$st_wrote = array_merge( (array) $st_wrote, array_udiff_assoc( (array) $value, (array) $old, static fn( $a, $b ): int => $a === $b ? 0 : 1 ) );
	return $old;
};
add_filter( 'pre_update_option_' . $st_option, $st_catch, 10, 2 );

$st_ask = static function ( array $values ): WP_REST_Response {
	$request = new WP_REST_Request( 'POST', '/zola/v1/builder/styles' );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_body( wp_json_encode( array( 'values' => $values ) ) );
	return rest_do_request( $request );
};

wp_set_current_user( 0 );
zola_check( 'styles: nothing for a visitor in the editor data', array() === zola_builder_styles_for_ui() );
zola_check( 'styles: a visitor cannot save', 401 === $st_ask( array( 'zola_accent_color' => '#ff0000' ) )->get_status() );
$st_editor = get_users( array( 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ) );
if ( $st_editor ) {
	wp_set_current_user( (int) $st_editor[0] );
	zola_check( 'styles: an editor cannot change the site\'s styles', 403 === $st_ask( array( 'zola_accent_color' => '#ff0000' ) )->get_status() && array() === zola_builder_styles_for_ui() );
}

$st_admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( $st_admin ) {
	wp_set_current_user( (int) $st_admin[0] );
	$st_ui   = zola_builder_styles_for_ui();
	$st_keys = array_column( $st_ui['fields'], 'key' );
	zola_check( 'styles: the colors, fonts, widths and button corners are offered', in_array( 'zola_accent_color', $st_keys, true ) && in_array( 'zola_font_family', $st_keys, true ) && in_array( 'zola_site_width', $st_keys, true ) && in_array( 'zola_button_radius', $st_keys, true ) && 9 === count( array_filter( $st_ui['fields'], static fn( array $field ): bool => 'color' === $field['type'] ) ) );
	zola_check( 'styles: each color says which CSS variables show it on the page', array( '--zola-accent' ) === $st_ui['fields'][ array_search( 'zola_accent_color', $st_keys, true ) ]['vars'] );

	$st_wrote = null;
	$st_res   = $st_ask( array( 'zola_accent_color' => '#AA3300', 'zola_site_width' => '5000', 'zola_font_family' => 'prompt', 'blogname' => 'Hacked', 'zola_unknown' => 'x' ) );
	zola_check( 'styles: saved, a width kept inside its limits', 200 === $st_res->get_status() && is_array( $st_wrote ) && '#AA3300' === strtoupper( $st_wrote['zola_accent_color'] ?? '' ) && 1680 === ( $st_wrote['zola_site_width'] ?? 0 ) && 'prompt' === ( $st_wrote['zola_font_family'] ?? '' ), wp_json_encode( $st_wrote ) );
	zola_check( 'styles: keys outside the panel are never written', is_array( $st_wrote ) && ! isset( $st_wrote['blogname'] ) && ! isset( $st_wrote['zola_unknown'] ) && 'Hacked' !== get_option( 'blogname' ) );
	$st_wrote = null;
	zola_check( 'styles: a value that cannot be used is refused, nothing written', 400 === $st_ask( array( 'zola_accent_color' => 'red;}' ) )->get_status() && null === $st_wrote );
	zola_check( 'styles: a font outside the list is refused', 400 === $st_ask( array( 'zola_font_family' => 'Comic' ) )->get_status() );
}

remove_filter( 'pre_update_option_' . $st_option, $st_catch, 10 );
wp_set_current_user( $st_was );
