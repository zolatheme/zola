<?php
/**
 * Zola Builder element: Counter.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Counter element. */
function zola_builder_register_counter_element(): void {
	zola_builder_register_element( 'zola_counter', array(
		'title'   => __( 'Counter', 'zola' ),
		'icon'    => 'chart-bar',
		'options' => array(
			'number' => array( 'type' => 'text', 'label' => __( 'Number', 'zola' ) ),
			'prefix' => array( 'type' => 'text', 'label' => __( 'Before the number', 'zola' ) ),
			'suffix' => array( 'type' => 'text', 'label' => __( 'After the number', 'zola' ) ),
			'align'  => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ), 'target' => 'zola-counter__label' ),
		'styles'  => array( 'zola-builder-counter' ),
		'preset'  => array( 'atts' => array( 'number' => '100', 'suffix' => '+' ), 'content' => __( 'What is counted', 'zola' ) ),
		'render'  => 'zola_builder_render_counter',
	) );
}
add_action( 'init', 'zola_builder_register_counter_element', 9 );

/** A number that counts up when it scrolls into view (theme.js); it shows as written without script. */
function zola_builder_render_counter( array $atts, string $inner ): string {
	$number = $atts['number'];
	$label  = trim( wp_kses_post( $inner ) );
	if ( '' === $number . $label ) {
		return '';
	}

	$html = '<div class="zola-counter zola-counter--align-' . esc_attr( $atts['align'] ) . '">';
	if ( '' !== $number ) {
		$count = (string) preg_replace( '/[^0-9.]/', '', $number );
		$data  = is_numeric( $count ) ? ' data-count="' . esc_attr( $count ) . '" data-display="' . esc_attr( $number ) . '"' : '';
		$html .= '<div class="zola-counter__value">';
		$html .= '' !== $atts['prefix'] ? '<span class="zola-counter__prefix">' . esc_html( $atts['prefix'] ) . '</span>' : '';
		$html .= '<span class="zola-counter__number"' . $data . '>' . esc_html( $number ) . '</span>';
		$html .= '' !== $atts['suffix'] ? '<span class="zola-counter__suffix">' . esc_html( $atts['suffix'] ) . '</span>' : '';
		$html .= '</div>';
	}
	if ( '' !== $label ) {
		$html .= '<div class="zola-counter__label">' . $label . '</div>';
	}
	return $html . '</div>';
}
