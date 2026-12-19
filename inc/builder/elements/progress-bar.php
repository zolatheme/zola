<?php
/**
 * Zola Builder element: Progress Bar — a label and how far along something
 * is, as a bar that fills as it scrolls into view.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Progress Bar element. */
function zola_builder_register_progress_bar_element(): void {
	zola_builder_register_element( 'zola_progress', array(
		'title'   => __( 'Progress Bar', 'zola' ),
		'icon'    => 'progress',
		'options' => array(
			'label'      => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ) ),
			'value'      => array( 'type' => 'number', 'label' => __( 'Percent', 'zola' ), 'default' => '75', 'min' => 0, 'max' => 100, 'control' => 'range' ),
			'show_value' => array( 'type' => 'toggle', 'label' => __( 'Show the percent', 'zola' ), 'default' => '1' ),
			'height'     => array( 'type' => 'length', 'label' => __( 'Bar height', 'zola' ), 'default' => '10px' ),
			'color'      => array( 'type' => 'color', 'label' => __( 'Bar color', 'zola' ) ),
			'track'      => array( 'type' => 'color', 'label' => __( 'Track color', 'zola' ) ),
			'animate'    => array( 'type' => 'toggle', 'label' => __( 'Fill up when it scrolls into view', 'zola' ), 'default' => '1' ),
		),
		'styles'  => array( 'zola-builder-progress' ),
		'preset'  => array( 'atts' => array( 'label' => __( 'Design', 'zola' ) ) ),
		'render'  => 'zola_builder_render_progress',
	) );
}
add_action( 'init', 'zola_builder_register_progress_bar_element', 9 );

function zola_builder_render_progress( array $atts ): string {
	$value = (int) $atts['value'];
	$label = $atts['label'];
	/* translators: %d: a number from 0 to 100. */
	$shown = sprintf( __( '%d%%', 'zola' ), $value );
	$style = zola_builder_style( array(
		'--zb-progress'        => $value . '%',
		'--zb-progress-height' => zola_sanitize_css_length( $atts['height'] ),
		'--zb-progress-color'  => zola_builder_color( $atts['color'] ),
		'--zb-progress-track'  => zola_builder_color( $atts['track'] ),
	) );
	// theme.js marks the bar once it is in view; without it, or with less motion asked for, the bar is simply full.
	$html = '<div class="zola-el-progress' . ( '' === $atts['animate'] ? '' : ' zola-el-progress--animate' ) . '"' . zola_builder_style_attr( $style ) . '>';
	if ( '' !== $label || '' !== $atts['show_value'] ) {
		$html .= '<div class="zola-el-progress__head" aria-hidden="true"><span class="zola-el-progress__label">' . esc_html( $label ) . '</span>'
			. ( '' === $atts['show_value'] ? '' : '<span class="zola-el-progress__value">' . esc_html( $shown ) . '</span>' ) . '</div>';
	}
	$name = '' === $label ? __( 'Progress', 'zola' ) : $label;
	return $html . '<div class="zola-el-progress__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $value . '" aria-label="' . esc_attr( $name ) . '"><span class="zola-el-progress__fill"></span></div></div>';
}
