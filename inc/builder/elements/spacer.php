<?php
/**
 * Zola Builder element: Spacer.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Spacer element. */
function zola_builder_register_spacer_element(): void {
	zola_builder_register_element( 'zola_spacer', array(
		'title'   => __( 'Spacer', 'zola' ),
		'icon'    => 'image-flip-vertical',
		'group'   => 'layout',
		'options' => array(
			'height' => array( 'type' => 'length', 'label' => __( 'Height', 'zola' ), 'default' => '40px', 'responsive' => true ),
		),
		'render'  => 'zola_builder_render_spacer',
	) );
}
add_action( 'init', 'zola_builder_register_spacer_element', 9 );

function zola_builder_render_spacer( array $atts ): string {
	return '<div class="zola-el-spacer" aria-hidden="true"' . zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'height', $atts, 'height' ) ) ) . '></div>';
}
