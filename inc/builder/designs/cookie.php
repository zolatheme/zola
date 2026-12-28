<?php
/**
 * Zola Builder designs: what asks visitors about cookies.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$notice = static fn( array $atts, string $text ): array => zola_builder_part( 'cookie_notice', $atts, '<p>' . $text . '</p>' );
$ask    = esc_html__( 'We use cookies to see which pages are useful and to remember what you like. You choose.', 'zola' );

return array(
	'cookie-bar'   => array(
		'title' => __( 'A bar along the bottom', 'zola' ),
		'tree'  => $notice( array(), $ask ),
	),
	'cookie-box'   => array(
		'title' => __( 'A light box in a corner', 'zola' ),
		'tree'  => $notice( array( 'look' => 'box', 'bg' => 'global:paper', 'color' => 'global:text' ), $ask ),
	),
	'cookie-color' => array(
		'title' => __( 'A bar in the site’s color', 'zola' ),
		'tree'  => $notice( array( 'bg' => 'global:accent', 'accept' => __( 'Yes, that is fine', 'zola' ), 'reject' => __( 'Only what is needed', 'zola' ) ), $ask ),
	),
);
