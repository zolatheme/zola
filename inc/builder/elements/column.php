<?php
/**
 * Zola Builder element: Column.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Column element. */
function zola_builder_register_column_element(): void {
	zola_builder_register_element( 'zola_col', array(
		'title'      => __( 'Column', 'zola' ),
		'icon'       => 'table-col-after',
		'group'      => 'layout',
		'container'  => true,
		'bundles'    => array( 'colors', 'spacing', 'box' ),
		'var_prefix' => 'col',
		'options'    => array(
			'span' => array( 'type' => 'number', 'label' => __( 'Width (1-12)', 'zola' ), 'default' => '12', 'min' => 1, 'max' => 12, 'responsive' => true, 'mobile' => '12' ),
		),
		'parents'    => array( 'zola_row' ),
		'presets'    => array(
			'plain'   => array( 'label' => __( 'Plain', 'zola' ), 'atts' => array( 'bg' => '', 'color' => '', 'padding' => '', 'radius' => '', 'border_width' => '', 'border_color' => '' ) ),
			'card'    => array( 'label' => __( 'Card', 'zola' ), 'atts' => array( 'bg' => '#f5f6f8', 'color' => '', 'padding' => '24px', 'radius' => '12px', 'border_width' => '', 'border_color' => '' ) ),
			'outline' => array( 'label' => __( 'Outlined', 'zola' ), 'atts' => array( 'bg' => '', 'color' => '', 'padding' => '24px', 'radius' => '12px', 'border_width' => '1px', 'border_color' => '#e3e6eb' ) ),
			'dark'    => array( 'label' => __( 'Dark', 'zola' ), 'atts' => array( 'bg' => '#111827', 'color' => '#f9fafb', 'padding' => '24px', 'radius' => '12px', 'border_width' => '', 'border_color' => '' ) ),
		),
		'render'     => 'zola_builder_render_col',
	) );
}
add_action( 'init', 'zola_builder_register_column_element', 9 );

function zola_builder_render_col( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_col', $atts );
	$style = zola_builder_style( zola_builder_device_vars( 'span', $atts, 'span' ) + $parts['style'] );
	return sprintf( '<div class="zola-el-col%s"%s>%s</div>', $parts['class'], zola_builder_style_attr( $style ), $inner );
}
