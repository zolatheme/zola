<?php
/**
 * Zola Builder designs: the window that asks visitors their age.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gate = static fn( array $atts, string $text ): array => zola_builder_part( 'age_gate', $atts, '<p>' . $text . '</p>' );
$ask  = esc_html__( 'Some of what is shown here is for adults. Please confirm your age to go on.', 'zola' );

return array(
	'age-box'   => array(
		'title' => __( 'A box with your logo', 'zola' ),
		'tree'  => $gate( array( 'logo' => '1' ), $ask ),
	),
	'age-photo' => array(
		'title' => __( 'The whole screen, over a picture', 'zola' ),
		'tree'  => $gate( array( 'look' => 'cover', 'logo' => '1', 'color' => '#ffffff', 'bg' => 'global:ink', 'bg_image' => 'art:plants', 'overlay' => '#000000', 'overlay_opacity' => '65' ), $ask ),
	),
	'age-color' => array(
		'title' => __( 'The whole screen, in a dark color', 'zola' ),
		'tree'  => $gate( array( 'look' => 'cover', 'bg' => 'global:ink', 'title' => __( 'Welcome. How old are you?', 'zola' ) ), $ask ),
	),
);
