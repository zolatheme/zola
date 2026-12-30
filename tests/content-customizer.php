<?php
/**
 * Checks for the Customizer (inc/admin/customizer/): every name its lists use is
 * an option that is there, defaults survive their own cleaning and are the same
 * as in Zola > Settings, and what redraws without loading the page again.
 * Included by content.php. Only builds the options in memory, never saves one.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';

$cz_was   = get_current_user_id();
$cz_admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $cz_admin[0] );
$cz_before = $GLOBALS['wp_customize'] ?? null;
$cz        = new WP_Customize_Manager();
$GLOBALS['wp_customize'] = $cz;
do_action( 'customize_register', $cz );

$cz_settings = array_keys( $cz->settings() );
$cz_controls = array_keys( $cz->controls() );
$cz_unknown  = static fn( array $names, array $known ): string => implode( ', ', array_diff( array_unique( $names ), $known ) );

/* ---------- the lists name what is there ---------- */

// A shop's or a portfolio plugin's options are only there with the plugin.
$cz_optional = array( 'zola_portfolio_', ...( class_exists( 'WooCommerce' ) ? array() : array( 'zola_header_cart_', 'zola_shop_', 'zola_side_cart', 'zola_badge_' ) ) );
$cz_expected = static fn( array $names ): array => array_filter( $names, static fn( string $name ): bool => ! array_filter( $cz_optional, static fn( string $start ): bool => str_starts_with( $name, $start ) ) );

$cz_listed = array_merge( array_keys( zola_customize_css_settings() ), zola_customize_header_settings(), array_keys( zola_customize_body_classes() ), array_values( zola_customize_pencils() ), array_keys( zola_customize_page_of()['settings'] ) );
foreach ( zola_customize_parts() as $cz_part ) {
	$cz_listed = array_merge( $cz_listed, $cz_part['settings'] );
}
$cz_missing = $cz_unknown( $cz_expected( $cz_listed ), $cz_settings );
zola_check( 'Customizer: every option that redraws a part, sets a class, has a pencil or opens a page is there', '' === $cz_missing, $cz_missing );

$cz_needed = array();
foreach ( zola_customize_needs() as $cz_ways ) {
	foreach ( $cz_ways as $cz_way ) {
		$cz_needed = array_merge( $cz_needed, array_keys( $cz_way ) );
	}
}
$cz_missing = $cz_unknown( $cz_expected( array_keys( zola_customize_needs() ) ), $cz_controls ) . $cz_unknown( $cz_expected( $cz_needed ), $cz_settings );
zola_check( 'Customizer: every option that waits for another, and the one it waits for, is there', '' === $cz_missing, $cz_missing );

$cz_sections = array_diff( array_keys( zola_customize_page_of()['sections'] ), '' === zola_portfolio_post_type() ? array( 'zola_portfolio' ) : array() );
$cz_missing  = $cz_unknown( $cz_sections, array_keys( $cz->sections() ) );
zola_check( 'Customizer: the sections that open a page of their own are there', '' === $cz_missing, $cz_missing );

/* ---------- each option ---------- */

$cz_changed = array();
$cz_lost    = array();
$cz_unnamed = array();
foreach ( $cz->settings() as $cz_id => $cz_setting ) {
	if ( ! str_starts_with( $cz_id, 'zola_' ) ) {
		continue;
	}
	$cz_clean = $cz_setting->sanitize( $cz_setting->default );
	if ( is_wp_error( $cz_clean ) || wp_json_encode( $cz_clean ) !== wp_json_encode( $cz_setting->default ) && (string) wp_json_encode( $cz_clean ) !== (string) wp_json_encode( (string) ( is_scalar( $cz_setting->default ) ? $cz_setting->default : '' ) ) ) {
		$cz_changed[] = $cz_id;
	}
}
foreach ( $cz->controls() as $cz_id => $cz_control ) { // The presets have a heading of their own.
	if ( ! str_starts_with( $cz_id, 'zola_' ) ) {
		continue;
	}
	if ( ! $cz->get_section( $cz_control->section ) ) {
		$cz_lost[] = $cz_id;
	}
	if ( $cz_control->setting instanceof WP_Customize_Setting && 'zola_header_presets_control' !== $cz_id && '' === trim( (string) $cz_control->label ) ) {
		$cz_unnamed[] = $cz_id;
	}
}
zola_check( 'Customizer: a default is not changed by its own cleaning', ! $cz_changed, implode( ', ', $cz_changed ) );
zola_check( 'Customizer: every option sits in a section', ! $cz_lost, implode( ', ', $cz_lost ) );
zola_check( 'Customizer: every option has a name', ! $cz_unnamed, implode( ', ', $cz_unnamed ) );

$cz_differs = array();
foreach ( zola_settings_fields() as $cz_id => $cz_field ) {
	$cz_setting = $cz->get_setting( $cz_id );
	if ( $cz_setting && (string) wp_json_encode( zola_settings_clean( $cz_field, $cz_setting->default ) ) !== (string) wp_json_encode( zola_settings_clean( $cz_field, $cz_field['default'] ) ) ) {
		$cz_differs[] = $cz_id;
	}
}
zola_check( 'Customizer: an option that is in Zola > Settings too has the same default there', ! $cz_differs, implode( ', ', $cz_differs ) );

/* ---------- the header's layout ---------- */

$cz_layout = $cz->get_setting( 'zola_header_builder_layout' );
$cz_rows   = array( 'desktop' => array( 'rows' => array( 'main' => array( 'left' => array( 'logo', 'menu_top', 'nothing', 'logo' ) ) ) ), 'mobile' => array( 'rows' => array( 'main' => array( 'left' => array( 'logo', 'menu_top' ) ) ) ) );
$cz_clean  = json_decode( (string) wp_json_encode( $cz_layout->sanitize( wp_json_encode( $cz_rows ) ) ), true );
$cz_clean  = is_string( $cz_clean ) ? json_decode( $cz_clean, true ) : $cz_clean;
zola_check( 'Customizer: a layout keeps each known element once', array( 'logo', 'menu_top' ) === ( $cz_clean['desktop']['rows']['main']['left'] ?? null ), (string) wp_json_encode( $cz_clean['desktop'] ?? null ) );
zola_check( 'Customizer: the menus of a desktop row are left out on phones', array( 'logo' ) === ( $cz_clean['mobile']['rows']['main']['left'] ?? null ), (string) wp_json_encode( $cz_clean['mobile'] ?? null ) );

ob_start();
zola_fallback_menu( array( 'menu_class' => 'menu zola-mobile-menu__list' ) );
zola_check( 'Header: without a menu the list of pages looks like the menu it stands for', str_starts_with( (string) ob_get_clean(), '<ul class="menu zola-mobile-menu__list">' ) );

/* ---------- redrawn without loading the page again ---------- */

$cz_partials = array_keys( $cz->selective_refresh->partials() );
zola_check( 'Customizer: the CSS, header, footer and cookie notice are redrawn on their own', ! array_diff( array( 'zola_css', 'zola_header', 'zola_footer', 'zola_cookie' ), $cz_partials ) );
zola_check( 'Customizer: the logo is drawn with the header, not a second time', ! in_array( 'custom_logo', $cz_partials, true ) );
zola_check( 'Customizer: a colour changes the page at once', 'postMessage' === $cz->get_setting( 'zola_accent_color' )->transport );

$GLOBALS['wp_customize'] = $cz_before;
wp_set_current_user( $cz_was );
