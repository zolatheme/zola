<?php
/**
 * Zola Builder element: Row.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Row element. */
function zola_builder_register_row_element(): void {
	zola_builder_register_element( 'zola_row', array(
		'title'     => __( 'Row', 'zola' ),
		'icon'      => 'layout-columns',
		'group'     => 'layout',
		'container' => true,
		'options'   => array(
			'gap'    => array( 'type' => 'length', 'label' => __( 'Column gap', 'zola' ), 'placeholder' => '24px', 'responsive' => true ),
			'valign' => array( 'type' => 'select', 'label' => __( 'Vertical align', 'zola' ), 'default' => 'top', 'choices' => array( 'top' => __( 'Top', 'zola' ), 'center' => __( 'Center', 'zola' ), 'bottom' => __( 'Bottom', 'zola' ) ), 'control' => 'buttons' ),
			// Handed down to its columns (zola_builder_hand_down()).
			'turned' => array( 'type' => 'select', 'label' => __( 'Last column first', 'zola' ), 'choices' => array( '' => __( 'Never', 'zola' ), 'mobile' => __( 'On phones', 'zola' ), 'tablet' => __( 'On phones and tablets', 'zola' ) ) ),
		),
		'children'  => array( 'zola_col' ),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_col', 'atts' => array( 'span' => '6' ) ),
				array( 'tag' => 'zola_col', 'atts' => array( 'span' => '6' ) ),
			),
		),
		'render'    => 'zola_builder_render_row',
	) );
}
add_action( 'init', 'zola_builder_register_row_element', 9 );

function zola_builder_render_row( array $atts, string $inner ): string {
	return sprintf(
		'<div class="zola-el-row zola-el-row--v-%s alignwide"%s>%s</div>',
		esc_attr( $atts['valign'] ),
		zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'gap', $atts, 'gap' ) ) ),
		$inner
	);
}
