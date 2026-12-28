<?php
/**
 * Zola Builder designs: ways to get in touch.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$el    = 'zola_builder_part';
$cols  = 'zola_builder_part_columns';
$intro = 'zola_builder_part_intro';

$ways = array(
	array( 'phone', __( 'Call us', 'zola' ), __( '02 123 4567, weekdays 9:00–18:00', 'zola' ) ),
	array( 'mail', __( 'Write to us', 'zola' ), __( 'hello@example.com, answered within a day', 'zola' ) ),
	array( 'map-pin', __( 'Visit us', 'zola' ), __( '99 Garden Road, Bangkok 10110', 'zola' ) ),
);
$way  = static fn( array $one, array $atts ): array => $el( 'icon_box', $atts + array( 'icon' => $one[0], 'icon_width' => '32px', 'icon_color' => 'global:accent', 'title' => $one[1] ), '<p>' . esc_html( $one[2] ) . '</p>' );

$book = zola_builder_form_starts()['booking'];

return array(
	'contact'       => array(
		'title' => __( 'Details beside a form', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array_merge(
					$intro( __( 'Talk to us', 'zola' ), __( 'Tell us a little about what you need. We read everything ourselves.', 'zola' ), '', 'left' ),
					array_map( static fn( array $one ): array => $way( $one, array( 'layout' => 'left', 'align' => 'left', 'mb' => '20px' ) ), $ways )
				),
				array( $el( 'form', array( 'title' => __( 'Contact form', 'zola' ), 'consent' => '1' ) ) ),
			), array( 'gap' => '64px', 'gap_m' => '32px' ) ),
		) ),
	),
	'contact-cards' => array(
		'title' => __( 'Three ways, as cards', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4' ), array_merge(
			$intro( __( 'Three ways to reach us', 'zola' ) ),
			array( $cols( array_map( static fn( array $one ): array => array( 'atts' => array( 'bg' => 'global:paper', 'radius' => '16px', 'padding' => '32px' ), 'in' => array( $way( $one, array( 'align' => 'center', 'circle' => '1', 'circle_color' => 'global:accent/12', 'icon_width' => '40px' ) ) ) ), $ways ), array( 'gap' => '20px' ) ) )
		) ),
	),
	'contact-map'   => array(
		'title' => __( 'Details beside a map', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array( 'atts' => array( 'span' => '5', 'span_t' => '12' ), 'in' => array_merge(
					$intro( __( 'Come and see us', 'zola' ), __( 'The coffee is on from nine. Parking is behind the building.', 'zola' ), '', 'left' ),
					array(
						$way( $ways[2], array( 'layout' => 'left', 'align' => 'left', 'mb' => '20px' ) ),
						$el( 'icon_box', array( 'layout' => 'left', 'align' => 'left', 'icon' => 'clock', 'icon_width' => '32px', 'icon_color' => 'global:accent', 'title' => __( 'Open', 'zola' ) ), '<p>' . esc_html__( 'Monday to Friday 9:00–18:00, Saturday 10:00–16:00', 'zola' ) . '</p>' ),
					)
				) ),
				array( 'atts' => array( 'span' => '7', 'span_t' => '12' ), 'in' => array( $el( 'map', array( 'address' => __( '99 Garden Road, Bangkok 10110', 'zola' ), 'height' => '420px', 'radius' => '16px' ) ) ) ),
			), array( 'gap' => '56px', 'gap_m' => '28px', 'valign' => 'center' ) ),
		) ),
	),
	'contact-booking' => array(
		'title' => __( 'Book a time, beside a picture', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array( $el( 'image', array( 'id' => 'art:cafe', 'alt' => __( 'A table by the window of a small café', 'zola' ), 'radius' => '20px' ) ) ),
				array_merge(
					$intro( __( 'Book a time', 'zola' ), __( 'Choose a day and we will write to you to confirm it.', 'zola' ), '', 'left' ),
					array( $el( 'form', $book['atts'], $book['children'] ) )
				),
			), array( 'gap' => '64px', 'gap_m' => '32px' ) ),
		) ),
	),
);
