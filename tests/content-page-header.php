<?php
/**
 * Checks for the header of one page (inc/structure/page-header.php): the automatic
 * text read from the first section, the choice per page, the header's classes and
 * the box in the post editor. Included by content.php. Nothing is written: posts are
 * made in memory and their meta is answered through filters.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$ph_post = static fn( string $content, int $id = 987650 ): WP_Post => new WP_Post( (object) array( 'ID' => $id, 'post_type' => 'page', 'post_title' => 'Header check', 'post_content' => $content, 'post_status' => 'publish', 'filter' => 'raw' ) );
$ph_wrap = static fn( string $shortcodes ): string => "<!-- wp:shortcode -->\n" . $shortcodes . "\n<!-- /wp:shortcode -->";

zola_check( 'page header: lightness of colours, and -1 for what is not one', zola_page_header_lightness( '#ffffff' ) > 0.99 && zola_page_header_lightness( '#000' ) < 0.01 && -1.0 === zola_page_header_lightness( 'red;}' ) );
$ph_cases = array(
	'a dark section asks for light text'                     => array( '[zola_section bg="#101828"][zola_heading]Hi[/zola_heading][/zola_section]', 'light' ),
	'a light section asks for dark text'                     => array( '[zola_section bg="#f5f6f7"][zola_heading]Hi[/zola_heading][/zola_section]', 'dark' ),
	'the section’s own white text wins over its background'  => array( '[zola_section bg="#f5f6f7" color="#ffffff"][/zola_section]', 'light' ),
	'a background picture asks for light text'               => array( '[zola_section bg_image="12"][/zola_section]', 'light' ),
	'a light overlay over a picture asks for dark text'      => array( '[zola_section bg_image="12" overlay="#ffffff" overlay_opacity="70"][/zola_section]', 'dark' ),
	'a theme colour is read too'                             => array( '[zola_section bg="global:ink"][/zola_section]', zola_page_header_lightness( 'global:ink' ) < 0.4 ? 'light' : 'dark' ),
	'a dark gradient asks for light text'                    => array( '[zola_section bg="linear-gradient(135deg, #101828 0%, #1e3a8a 100%)"][/zola_section]', 'light' ),
	'a background video asks for light text'                 => array( '[zola_section bg_video="https://example.com/a.mp4"][/zola_section]', 'light' ),
	'a slider is read from its first slide'                  => array( '[zola_slider][zola_slide bg="#111827"][/zola_slide][zola_slide bg="#ffffff"][/zola_slide][/zola_slider]', 'light' ),
	'a section with no background says nothing'              => array( '[zola_section][zola_heading]Hi[/zola_heading][/zola_section]', '' ),
);
foreach ( $ph_cases as $ph_name => $ph_case ) {
	$ph_got = zola_page_header_auto_text( $ph_post( $ph_wrap( $ph_case[0] ) ) );
	zola_check( 'page header: ' . $ph_name, $ph_case[1] === $ph_got, $ph_got );
}
zola_check( 'page header: text before any section, or a page without the builder, says nothing', '' === zola_page_header_auto_text( $ph_post( "<p>Hello</p>\n\n" . $ph_wrap( '[zola_section bg="#000000"][/zola_section]' ) ) ) && '' === zola_page_header_auto_text( $ph_post( '<p>Plain words</p>' ) ) );

// The page viewed: a query in memory, its choice answered by a meta filter.
$ph_saved_query = $GLOBALS['wp_query'];
$ph_meta        = array();
$ph_meta_filter = static function ( $value, $object_id, $key ) use ( &$ph_meta ) {
	return 987650 === (int) $object_id && isset( $ph_meta[ $key ] ) ? array( $ph_meta[ $key ] ) : $value;
};
add_filter( 'get_post_metadata', $ph_meta_filter, 10, 3 );
$ph_view = static function ( string $content ) use ( $ph_post ): void {
	$query                    = new WP_Query();
	$query->is_page           = true;
	$query->is_singular       = true;
	$query->queried_object    = $ph_post( $content );
	$query->queried_object_id = 987650;
	$GLOBALS['wp_query']      = $query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back below.
};
$ph_dark = $ph_wrap( '[zola_section bg="#101828"][zola_heading]Hi[/zola_heading][/zola_section]' );
$ph_view( $ph_dark );
zola_check( 'page header: a page with no choice keeps the site’s solid header', array( 'overlay' => false, 'text' => '' ) === zola_page_header() );
$ph_meta = array( '_zola_header_style' => 'overlay' );
zola_check( 'page header: transparent chosen, the dark first section gives light text', array( 'overlay' => true, 'text' => 'light' ) === zola_page_header() );
zola_check( 'page header: the body is marked so the content starts at the top', in_array( 'zola-header-overlay', zola_page_header_body_class( array() ), true ) );
$ph_warnings = array();
set_error_handler( static function ( int $level, string $message, string $file = '', int $line = 0 ) use ( &$ph_warnings ): bool { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
	$ph_warnings[] = $message . ' (' . basename( $file ) . ':' . $line . ')';
	return true;
} );
$ph_logo = static fn(): int => 1;
$ph_light = static fn(): int => 1;
ob_start();
zola_render_header_builder();
// Again with a logo and a light one, which take their own path.
add_filter( 'theme_mod_custom_logo', $ph_logo );
add_filter( 'theme_mod_zola_logo_light_image', $ph_light );
zola_render_header_builder();
remove_filter( 'theme_mod_custom_logo', $ph_logo );
remove_filter( 'theme_mod_zola_logo_light_image', $ph_light );
$ph_header = (string) ob_get_clean();
restore_error_handler();
zola_check( 'page header: the header carries the overlay and the text classes', 1 === preg_match( '/<header class="[^"]*site-header--overlay site-header--over-light/', $ph_header ), substr( $ph_header, 0, 300 ) );
zola_check( 'page header: the header prints with no warning, with or without a logo', ! $ph_warnings, implode( ' | ', $ph_warnings ) );
$ph_meta = array( '_zola_header_style' => 'overlay', '_zola_header_text' => 'dark' );
zola_check( 'page header: text chosen by hand wins over the section', 'dark' === zola_page_header()['text'] );
$ph_meta = array( '_zola_header_style' => 'solid', '_zola_header_text' => 'light' );
zola_check( 'page header: solid chosen, no overlay and no overlay text', array( 'overlay' => false, 'text' => '' ) === zola_page_header() && ! zola_page_header_body_class( array() ) );
$ph_meta = array( '_zola_header_style' => '<script>', '_zola_header_text' => 'pink' );
zola_check( 'page header: values outside the choices count as none', array( 'style' => '', 'text' => '' ) === zola_page_header_meta( 987650 ) );
$ph_meta = array();
$GLOBALS['wp_query'] = $ph_saved_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
remove_filter( 'get_post_metadata', $ph_meta_filter, 10 );

// The box in the post editor, and storing: writes are caught, nothing reaches the database.
ob_start();
zola_page_header_meta_box_html( $ph_post( '' ) );
$ph_box = (string) ob_get_clean();
zola_check( 'page header: the box offers both choices with a nonce', str_contains( $ph_box, 'name="zola_header_style"' ) && str_contains( $ph_box, 'name="zola_header_text"' ) && str_contains( $ph_box, 'name="zola_page_header_nonce"' ) && str_contains( $ph_box, 'value="overlay"' ) );
$ph_writes = array();
$ph_catch_update = static function ( $check, $object_id, $key, $value ) use ( &$ph_writes ) {
	$ph_writes[] = 'set ' . $key . '=' . $value;
	return true;
};
$ph_catch_delete = static function ( $check, $object_id, $key ) use ( &$ph_writes ) {
	$ph_writes[] = 'delete ' . $key;
	return true;
};
add_filter( 'update_post_metadata', $ph_catch_update, 10, 4 );
add_filter( 'delete_post_metadata', $ph_catch_delete, 10, 3 );
zola_page_header_store( 987650, 'overlay', 'nonsense' );
remove_filter( 'update_post_metadata', $ph_catch_update, 10 );
remove_filter( 'delete_post_metadata', $ph_catch_delete, 10 );
zola_check( 'page header: only a real choice is stored, anything else is removed', array( 'set _zola_header_style=overlay', 'delete _zola_header_text' ) === $ph_writes, implode( ', ', $ph_writes ) );
$_POST = array( 'zola_header_style' => 'overlay' );
$ph_writes = array();
add_filter( 'update_post_metadata', $ph_catch_update, 10, 4 );
zola_page_header_save( 987650 );
remove_filter( 'update_post_metadata', $ph_catch_update, 10 );
$_POST = array();
zola_check( 'page header: the box is not saved without its nonce', ! $ph_writes );
