<?php
/**
 * Zola Builder element: Divider — a line across, or an upright one between
 * things that lie side by side, as in a header.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Divider element. */
function zola_builder_register_divider_element(): void {
	$across = array( 'direction' => array( '' ) );
	zola_builder_register_element( 'zola_divider', array(
		'title'   => __( 'Divider', 'zola' ),
		'icon'    => 'separator-horizontal',
		'group'   => 'layout',
		'options' => array(
			'direction' => array( 'type' => 'select', 'label' => __( 'Direction', 'zola' ), 'choices' => array( '' => __( 'Across', 'zola' ), 'upright' => __( 'Upright', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'separator-horizontal', 'upright' => 'separator-vertical' ) ),
			'style'     => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'default' => 'solid', 'choices' => array( 'solid' => __( 'Solid', 'zola' ), 'dashed' => __( 'Dashed', 'zola' ), 'dotted' => __( 'Dotted', 'zola' ) ) ),
			'color'     => array( 'type' => 'color', 'label' => __( 'Color', 'zola' ) ),
			'thickness' => array( 'type' => 'length', 'label' => __( 'Thickness', 'zola' ), 'default' => '1px' ),
			'width'     => array( 'type' => 'length', 'label' => __( 'Width', 'zola' ), 'default' => '100%', 'needs' => $across ),
			'align'     => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons', 'needs' => $across ),
			'height'    => array( 'type' => 'length', 'label' => __( 'Height', 'zola' ), 'default' => '24px', 'needs' => array( 'direction' => array( 'upright' ) ) ),
		),
		'render'  => 'zola_builder_render_divider',
	) );
}
add_action( 'init', 'zola_builder_register_divider_element', 9 );

function zola_builder_render_divider( array $atts ): string {
	$upright = 'upright' === $atts['direction'];
	$own     = $upright ? 'color-mix(in srgb, currentColor 25%, transparent)' : 'var(--zola-line, #d9dce3)';
	$line    = ( '' === $atts['thickness'] ? '1px' : $atts['thickness'] ) . ' ' . $atts['style'] . ' ' . ( '' === $atts['color'] ? $own : zola_builder_color( $atts['color'] ) );
	if ( $upright ) {
		return '<div class="zola-el-divider zola-el-divider--upright" role="separator" aria-orientation="vertical"' . zola_builder_style_attr( zola_builder_style( array( 'border-inline-start' => $line, 'height' => $atts['height'] ) ) ) . '></div>';
	}
	return '<hr class="zola-el-divider zola-el-at-' . esc_attr( $atts['align'] ) . '"' . zola_builder_style_attr( zola_builder_style( array( 'border-top' => $line, 'width' => $atts['width'] ) ) ) . '>';
}
