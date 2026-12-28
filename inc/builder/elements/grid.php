<?php
/**
 * Zola Builder element: Grid — elements in equal columns, as many per line
 * as set for each screen size.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Grid element. */
function zola_builder_register_grid_element(): void {
	zola_builder_register_element( 'zola_grid', array(
		'title'      => __( 'Grid', 'zola' ),
		'icon'       => 'layout-board',
		'group'      => 'layout',
		'container'  => true,
		'bundles'    => array( 'background', 'spacing', 'box' ),
		'var_prefix' => 'grid',
		'options'    => array(
			'columns' => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 12, 'responsive' => true, 'mobile' => '1' ),
			'gap'     => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '24px', 'responsive' => true ),
			'align'   => array( 'type' => 'select', 'label' => __( 'Line up', 'zola' ), 'default' => 'stretch', 'choices' => zola_builder_flex_choices( 'align' ) ),
		),
		'render'     => 'zola_builder_render_grid',
	) );
}
add_action( 'init', 'zola_builder_register_grid_element', 9 );

function zola_builder_render_grid( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_grid', $atts );
	$style = zola_builder_style(
		zola_builder_device_vars( 'grid-cols', $atts, 'columns' )
		+ zola_builder_device_vars( 'grid-gap', $atts, 'gap' )
		+ array( '--zb-grid-align' => 'stretch' === $atts['align'] ? '' : $atts['align'] )
		+ $parts['style']
	);
	return sprintf( '<div class="zola-el-grid%s"%s>%s%s</div>', $parts['class'], zola_builder_style_attr( $style ), $parts['media'], $inner );
}
