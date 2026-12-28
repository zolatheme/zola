<?php
/**
 * Checks for the site's cookie notice and age gate (inc/extensions/notices/):
 * when each is printed, the theme's own and one made in the builder.
 * Included by content.php; the theme mods are only filtered.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$not_print = static function ( array $mods ): string {
	$age    =& zola_age_gate_placed();
	$cookie =& zola_cookie_notice_placed();
	$age    = false;
	$cookie = false;
	return zola_with_theme_mods( $mods, static function (): string {
		ob_start();
		zola_notices_print();
		zola_render_cookie_notice();
		return (string) ob_get_clean();
	} );
};
$not_off = array( 'zola_age_gate' => false, 'zola_cookie_notice_enabled' => false, 'zola_template_age' => 0, 'zola_template_cookie' => 0, 'zola_age_gate_version' => 1 );

zola_check( 'notices: turned off, nothing is printed', '' === $not_print( $not_off ) );
$not_out = $not_print( array( 'zola_cookie_notice_enabled' => true, 'zola_cookie_notice_delay' => 3 ) + $not_off );
zola_check( 'notices: the theme\'s own cookie notice, with the seconds it waits', 1 === substr_count( $not_out, 'data-zola-cookie-notice' ) && str_contains( $not_out, 'data-delay="3"' ), $not_out );
$not_gate = array( 'zola_age_gate' => true, 'zola_age_gate_age' => 18, 'zola_age_gate_days' => 7, 'zola_age_gate_leave' => 'https://example.com/', 'zola_age_gate_where' => 'all' ) + $not_off;
$not_out  = $not_print( $not_gate );
zola_check( 'notices: the theme\'s own age gate, with the age, days and address set', str_contains( $not_out, '<dialog class="zola-el-age-gate" data-days="7"' ) && str_contains( $not_out, '18' ) && str_contains( $not_out, 'href="https://example.com/"' ) && ! str_contains( $not_out, 'data-version' ), $not_out );
zola_check( 'notices: a raised version asks everyone again', str_contains( $not_print( array( 'zola_age_gate_version' => 2 ) + $not_gate ), 'data-version="2"' ) );

// The page viewed is the privacy policy.
$not_query = $GLOBALS['wp_query'];
$not_page  = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 1 ) )[0];
$not_id    = static fn(): int => $not_page->ID;
add_filter( 'pre_option_wp_page_for_privacy_policy', $not_id );
$GLOBALS['wp_query']                    = new WP_Query();
$GLOBALS['wp_query']->is_page           = true;
$GLOBALS['wp_query']->is_singular       = true;
$GLOBALS['wp_query']->queried_object    = $not_page;
$GLOBALS['wp_query']->queried_object_id = $not_page->ID;
zola_check( 'notices: the privacy policy can be read without answering', '' === $not_print( $not_gate ) );
remove_filter( 'pre_option_wp_page_for_privacy_policy', $not_id );
zola_check( 'notices: another page is behind the gate', '' !== $not_print( $not_gate ) );
$GLOBALS['wp_query'] = $not_query;

// Made in the builder: a Block of each, deleted again.
$not_block = static fn( string $slot, string $design ): int => (int) wp_insert_post( wp_slash( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Zola test notice', 'post_content' => zola_builder_design_content( $design ) ) ) );
$not_made  = array( 'zola_template_age' => $not_block( 'age', 'age-photo' ), 'zola_template_cookie' => $not_block( 'cookie', 'cookie-box' ) );
$not_out   = $not_print( $not_made + array( 'zola_cookie_notice_enabled' => true ) + $not_gate );
zola_check( 'notices: made in the builder, each takes the place of the theme\'s own', 1 === substr_count( $not_out, '<dialog' ) && str_contains( $not_out, 'zola-el-age-gate--cover' ) && 1 === substr_count( $not_out, 'data-zola-cookie-notice' ) && str_contains( $not_out, 'zola-el-cookie--box' ), $not_out );
$not_out = zola_with_theme_mods( $not_made + array( 'zola_cookie_notice_enabled' => true ) + $not_gate, static function (): string {
	$placed =& zola_age_gate_placed();
	$placed = true;
	$other  =& zola_cookie_notice_placed();
	$other  = true;
	ob_start();
	zola_notices_print();
	return (string) ob_get_clean();
} );
zola_check( 'notices: both step aside on a page with an element of its own', '' === $not_out, $not_out );
foreach ( $not_made as $not_one ) {
	wp_delete_post( $not_one, true );
}
$not_placed =& zola_age_gate_placed();
$not_placed = false;
$not_cookie =& zola_cookie_notice_placed();
$not_cookie = false;

$not_slots = zola_with_theme_mods( $not_off, 'zola_site_template_slots' );
zola_check( 'notices: both are parts of Zola > Site Builder, which says when one is off', str_contains( $not_slots['age']['where'], __( 'It is off now: turn it on in Zola > Settings > Modules.', 'zola' ) ) && ! str_contains( zola_with_theme_mods( $not_gate, 'zola_site_template_slots' )['age']['where'], __( 'It is off now: turn it on in Zola > Settings > Modules.', 'zola' ) ) );
