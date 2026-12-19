<?php
/**
 * Zola Builder element: Search Form — a search box in the page or header.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Search Form element. */
function zola_builder_register_search_form_element(): void {
	zola_builder_register_element( 'zola_search_form', array(
		'title'   => __( 'Search Form', 'zola' ),
		'icon'    => 'search',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(
			'products'    => array( 'type' => 'toggle', 'label' => __( 'Search only products', 'zola' ) ),
			'placeholder' => array( 'type' => 'text', 'label' => __( 'What the box says while empty', 'zola' ) ),
			'button'      => array( 'type' => 'text', 'label' => __( 'Button text (only the icon if empty)', 'zola' ) ),
			'width'       => array( 'type' => 'length', 'label' => __( 'Max width', 'zola' ), 'default' => '420px', 'responsive' => true ),
			'radius'      => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ), 'default' => '999px' ),
		),
		'render'  => 'zola_builder_render_search_form',
	) );
}
add_action( 'init', 'zola_builder_register_search_form_element', 9 );

function zola_builder_render_search_form( array $atts ): string {
	$style = zola_builder_style( zola_builder_device_vars( 'search-w', $atts, 'width' ) + array( '--zb-search-radius' => $atts['radius'] ) );
	return '<div class="zola-el-search-form"' . zola_builder_style_attr( $style ) . '>' . zola_builder_search_form( $atts['placeholder'], '' !== $atts['products'], $atts['button'] ) . '</div>';
}
