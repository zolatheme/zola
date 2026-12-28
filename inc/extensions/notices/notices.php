<?php
/**
 * What stands over every page until the visitor answers it: the site's cookie
 * notice and its age gate. Both are turned on in Zola > Settings > Modules and
 * set in its Notices tab. Each is the theme's own, or a Block made in Zola
 * Builder: the parts "Cookie notice" and "Age gate" of Zola > Site Builder.
 *
 * The answers are kept in the visitor's own browser, so a page is the same for
 * everyone and a cache can keep it, and search engines read the page itself.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Whether the site asks about cookies. */
function zola_cookie_notice_on(): bool {
	return wp_validate_boolean( get_theme_mod( 'zola_cookie_notice_enabled', false ) );
}

/** Whether an Age Gate was printed on the page, so the site's own stays away. */
function &zola_age_gate_placed(): bool {
	static $placed = false;
	return $placed;
}

/** The number that asks every visitor again when it is raised. */
function zola_age_gate_version(): int {
	return max( 1, absint( get_theme_mod( 'zola_age_gate_version', 1 ) ) );
}

/** Whether the page viewed is behind the site's age gate. The privacy policy never is: visitors may want to read it first. */
function zola_age_gate_on(): bool {
	if ( ! get_theme_mod( 'zola_age_gate', false ) || is_customize_preview() || zola_builder_is_preview() ) {
		return false;
	}
	$privacy = absint( get_option( 'wp_page_for_privacy_policy', 0 ) );
	if ( $privacy && is_page( zola_with_translations( 'post', array( $privacy ) ) ) ) {
		return false;
	}
	return 'shop' !== get_theme_mod( 'zola_age_gate_where', 'all' ) || ( class_exists( 'WooCommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() ) );
}

/** The theme's own age gate, with the age and the address set in Zola > Settings. */
function zola_age_gate_own(): array {
	return zola_builder_part( 'age_gate', array(
		'age'   => (string) max( 1, min( 99, absint( get_theme_mod( 'zola_age_gate_age', 20 ) ) ) ),
		'leave' => (string) get_theme_mod( 'zola_age_gate_leave', '' ),
		'days'  => (string) max( 0, min( 365, absint( get_theme_mod( 'zola_age_gate_days', 30 ) ) ) ),
	), '<p>' . esc_html__( 'Some of what is shown here is for adults. Please confirm your age to go on.', 'zola' ) . '</p>' );
}

/** What this page prints of the two: part => its elements as stored. */
function zola_notices_for_request(): array {
	$block   = static fn( string $slot ): string => (string) get_post_field( 'post_content', zola_site_template_id( $slot ) ?: -1 );
	$notices = array();
	if ( zola_age_gate_on() ) {
		$own            = $block( 'age' );
		$notices['age'] = '' !== $own ? $own : zola_builder_serialize_tree( zola_builder_sanitize_tree( array( zola_age_gate_own() ) ) );
	}
	if ( zola_cookie_notice_on() ) {
		$notices['cookie'] = $block( 'cookie' );
	}
	return array_filter( $notices );
}

/** Their styles and scripts, in the head with the page's own. */
function zola_notices_assets(): void {
	array_map( 'zola_builder_enqueue_used', zola_notices_for_request() );
}
add_action( 'wp_enqueue_scripts', 'zola_notices_assets', 11 );

/** Print them at the end of the page, before the theme's own cookie notice, which steps aside for one made in the builder. */
function zola_notices_print(): void {
	foreach ( zola_notices_for_request() as $slot => $content ) {
		if ( 'age' === $slot ? zola_age_gate_placed() : zola_cookie_notice_placed() ) {
			continue;
		}
		echo zola_builder_render_html( $content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elements escape their own output.
	}
}
add_action( 'wp_footer', 'zola_notices_print', 4 );

/** The two as parts of the site that can be made in Zola Builder. */
function zola_notices_slots( array $slots ): array {
	$off = ' ' . __( 'It is off now: turn it on in Zola > Settings > Modules.', 'zola' );
	return $slots + array(
		'cookie' => array( 'label' => __( 'Cookie notice', 'zola' ), 'where' => __( 'What asks visitors about cookies. Keep the Cookie Notice element in it.', 'zola' ) . ( zola_cookie_notice_on() ? '' : $off ) ),
		'age'    => array( 'label' => __( 'Age gate', 'zola' ), 'where' => __( 'The window that asks visitors their age. Keep the Age Gate element in it.', 'zola' ) . ( get_theme_mod( 'zola_age_gate', false ) ? '' : $off ) ),
	);
}
add_filter( 'zola_site_template_slots', 'zola_notices_slots', 30 );
