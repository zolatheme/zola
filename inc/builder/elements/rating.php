<?php
/**
 * Zola Builder element: Rating — up to five stars, halves included, read
 * out as a score by screen readers.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Rating element. */
function zola_builder_register_rating_element(): void {
	$scores = array();
	for ( $half = 0; $half <= 10; $half++ ) {
		$score            = (string) ( $half / 2 );
		$scores[ $score ] = $score;
	}
	zola_builder_register_element( 'zola_rating', array(
		'title'   => __( 'Rating', 'zola' ),
		'icon'    => 'star',
		'options' => array(
			'score'       => array( 'type' => 'select', 'label' => __( 'Stars', 'zola' ), 'default' => '5', 'choices' => $scores ),
			'size'        => array( 'type' => 'length', 'label' => __( 'Star size', 'zola' ), 'default' => '20px' ),
			'color'       => array( 'type' => 'color', 'label' => __( 'Star color', 'zola' ) ),
			'empty_color' => array( 'type' => 'color', 'label' => __( 'Empty star color', 'zola' ) ),
			'align'       => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'show_score'  => array( 'type' => 'toggle', 'label' => __( 'Show the score as a number', 'zola' ) ),
			'text'        => array( 'type' => 'text', 'label' => __( 'Text after it, such as "from 120 reviews"', 'zola' ) ),
		),
		'styles'  => array( 'zola-builder-rating' ),
		'render'  => 'zola_builder_render_rating',
	) );
}
add_action( 'init', 'zola_builder_register_rating_element', 9 );

function zola_builder_render_rating( array $atts ): string {
	$score = (float) $atts['score'];
	$stars = str_repeat( zola_icon( 'star-filled' ), 5 );
	/* translators: %s: a score such as 4.5. */
	$label = sprintf( __( 'Rated %s out of 5', 'zola' ), number_format_i18n( $score, floor( $score ) === $score ? 0 : 1 ) );
	$style = zola_builder_style( array(
		'--zb-rating'       => ( $score * 20 ) . '%',
		'--zb-rating-size'  => zola_sanitize_css_length( $atts['size'] ),
		'--zb-rating-color' => zola_builder_color( $atts['color'] ),
		'--zb-rating-empty' => zola_builder_color( $atts['empty_color'] ),
	) );
	$html  = '<div class="zola-el-rating zola-el-rating--' . esc_attr( $atts['align'] ) . '"' . zola_builder_style_attr( $style ) . '>';
	// Five empty stars, and the same five in colour on top, cut to the score.
	$html .= '<span class="zola-el-rating__stars" role="img" aria-label="' . esc_attr( $label ) . '"><span class="zola-el-rating__empty">' . $stars . '</span><span class="zola-el-rating__full">' . $stars . '</span></span>';
	if ( '' !== $atts['show_score'] ) {
		$html .= '<span class="zola-el-rating__score" aria-hidden="true">' . esc_html( number_format_i18n( $score, 1 ) ) . '</span>';
	}
	if ( '' !== $atts['text'] ) {
		$html .= '<span class="zola-el-rating__text">' . esc_html( $atts['text'] ) . '</span>';
	}
	return $html . '</div>';
}
