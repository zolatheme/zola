<?php
/**
 * Zola Builder designs: what customers say.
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

$all   = array(
	array( __( 'Malee S.', 'zola' ), __( 'Café owner', 'zola' ), __( 'They listened first and talked later. Our new shop opened on the day they promised.', 'zola' ), 'art:person-1' ),
	array( __( 'Daniel K.', 'zola' ), __( 'Runs a bike workshop', 'zola' ), __( 'I had a question on a Friday evening and got an answer on Friday evening.', 'zola' ), 'art:person-2' ),
	array( __( 'Ploy T.', 'zola' ), __( 'Interior designer', 'zola' ), __( 'The price at the end was the price at the start. That never happens.', 'zola' ), 'art:person-3' ),
	array( __( 'Anna W.', 'zola' ), __( 'Farmer', 'zola' ), __( 'Simple enough for me, good enough for my daughter, who knows about these things.', 'zola' ), 'art:person-4' ),
);
$quote = static fn( array $one, array $atts = array() ): array => $el( 'testimonial', $atts + array( 'name' => $one[0], 'role' => $one[1], 'id' => $one[3], 'rating' => '5', 'card' => '1' ), '<p>' . esc_html( $one[2] ) . '</p>' );

return array(
	'testimonials'        => array(
		'title' => __( 'Three cards', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'What customers say', 'zola' ), __( 'Real words from people we have worked with.', 'zola' ) ),
			array( $cols( array_map( static fn( array $one ): array => array( $quote( $one ) ), array_slice( $all, 0, 3 ) ), array( 'gap' => '24px' ) ) )
		) ),
	),
	'testimonials-one'    => array(
		'title' => __( 'One, with a large picture', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:accent/6' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '4', 'span_t' => '12' ), 'in' => array( $el( 'image', array( 'id' => 'art:person-3', 'alt' => __( 'A smiling customer', 'zola' ), 'radius' => '20px' ) ) ) ),
				array( 'atts' => array( 'span' => '8', 'span_t' => '12' ), 'in' => array(
					$el( 'rating', array( 'score' => '5', 'mb' => '16px' ) ),
					$el( 'paragraph', array( 'font' => 'heading', 'size' => '30px', 'size_m' => '22px', 'leading' => '1.4', 'weight' => '600' ), __( 'We came for a new kitchen and left with friends. Two years on, everything still closes without a sound.', 'zola' ) ),
					$el( 'paragraph', array( 'mt' => '20px' ), $all[2][0] . ', ' . $all[2][1] ),
				) ),
			), array( 'gap' => '56px', 'gap_m' => '24px', 'valign' => 'center' ) ),
		) ),
	),
	'testimonials-slider' => array(
		'title' => __( 'Slider', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4' ), array_merge(
			$intro( __( 'Kind words', 'zola' ) ),
			array( $el( 'slider', array( 'per_view' => '3', 'per_view_t' => '2', 'per_view_m' => '1', 'gap' => '20px', 'arrows_place' => 'under' ), array_map( static fn( array $one ): array => $el( 'slide', array(), array( $quote( $one ) ) ), $all ) ) )
		) ),
	),
	'testimonials-side'   => array(
		'title' => __( 'Beside a heading', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array( 'atts' => array( 'span' => '4', 'span_t' => '12' ), 'in' => array_merge(
					$intro( __( '4.9 out of 5', 'zola' ), __( 'The average of more than 300 reviews in the last year.', 'zola' ), '', 'left' ),
					array( $el( 'rating', array( 'score' => '5', 'size' => '26px' ) ) )
				) ),
				array( 'atts' => array( 'span' => '8', 'span_t' => '12' ), 'in' => array(
					$el( 'grid', array( 'columns' => '2', 'columns_m' => '1', 'gap' => '20px' ), array_map( static fn( array $one ): array => $quote( $one ), $all ) ),
				) ),
			), array( 'gap' => '56px', 'gap_m' => '24px' ) ),
		) ),
	),
);
