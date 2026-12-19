<?php
/**
 * Zola Builder element: Divider.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Divider element. */
function zola_builder_register_divider_element(): void {
	zola_builder_register_element( 'zola_divider', array(
		'title'   => __( 'Divider', 'zola' ),
		'icon'    => 'separator-horizontal',
		'group'   => 'layout',
		'options' => array(
			'style'     => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'default' => 'solid', 'choices' => array( 'solid' => __( 'Solid', 'zola' ), 'dashed' => __( 'Dashed', 'zola' ), 'dotted' => __( 'Dotted', 'zola' ) ) ),
			'color'     => array( 'type' => 'color', 'label' => __( 'Color', 'zola' ) ),
			'thickness' => array( 'type' => 'length', 'label' => __( 'Thickness', 'zola' ), 'default' => '1px' ),
			'width'     => array( 'type' => 'length', 'label' => __( 'Width', 'zola' ), 'default' => '100%' ),
			'align'     => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
		),
		'render'  => 'zola_builder_render_divider',
	) );
}
add_action( 'init', 'zola_builder_register_divider_element', 9 );

function zola_builder_render_divider( array $atts ): string {
	$style = zola_builder_style( array(
		'border-top' => ( '' === $atts['thickness'] ? '1px' : $atts['thickness'] ) . ' ' . $atts['style'] . ' ' . ( '' === $atts['color'] ? 'var(--zola-line, #d9dce3)' : zola_builder_color( $atts['color'] ) ),
		'width'      => $atts['width'],
	) );
	return '<hr class="zola-el-divider zola-el-at-' . esc_attr( $atts['align'] ) . '"' . zola_builder_style_attr( $style ) . '>';
}
