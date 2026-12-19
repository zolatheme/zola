<?php
/**
 * Zola Builder element: Header — the bar at the top of a header template:
 * elements side by side, spread across the site's width, and if wanted kept
 * at the top of the screen while the page scrolls.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Header element. */
function zola_builder_register_header_element(): void {
	zola_builder_register_element( 'zola_header', array(
		'title'      => __( 'Header', 'zola' ),
		'icon'       => 'layout-navbar',
		'group'      => 'navigation',
		'container'  => true,
		'bundles'    => array( 'colors', 'spacing' ),
		'var_prefix' => 'header',
		'styles'     => array( 'zola-builder-nav' ),
		'help'       => __( 'Build the header in a Block and choose it in Customizer > Site templates.', 'zola' ),
		'options'    => array(
			'sticky'  => array( 'type' => 'toggle', 'label' => __( 'Stay at the top while scrolling', 'zola' ) ),
			'width'   => array( 'type' => 'select', 'label' => __( 'Width', 'zola' ), 'default' => 'wrap', 'choices' => array( 'wrap' => __( 'The site\'s width', 'zola' ), 'full' => __( 'The whole screen', 'zola' ) ), 'control' => 'buttons' ),
			'justify' => array( 'type' => 'select', 'label' => __( 'Spread', 'zola' ), 'default' => 'space-between', 'choices' => zola_builder_flex_choices( 'justify' ), 'responsive' => true ),
			'gap'     => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '24px', 'responsive' => true ),
			'border'  => array( 'type' => 'toggle', 'label' => __( 'A line under it', 'zola' ), 'default' => '1' ),
			'padding' => array( 'type' => 'sides', 'label' => __( 'Padding', 'zola' ), 'default' => '16px 0px', 'responsive' => true ),
		),
		'preset'     => array(
			'atts'     => array( 'bg' => '#ffffff' ),
			'children' => array(
				array( 'tag' => 'zola_site_logo' ),
				array( 'tag' => 'zola_navigation' ),
				array( 'tag' => 'zola_search' ),
			),
		),
		'render'     => 'zola_builder_render_header',
	) );
}
add_action( 'init', 'zola_builder_register_header_element', 9 );

function zola_builder_render_header( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_header', $atts );
	$class = 'zola-el-header zola-el-header--' . $atts['width'] . $parts['class'];
	$class .= '' === $atts['sticky'] ? '' : ' zola-el-header--sticky';
	$class .= '' === $atts['border'] ? '' : ' zola-el-header--border';
	$style = zola_builder_style( $parts['style'] + zola_builder_device_vars( 'header-justify', $atts, 'justify' ) + zola_builder_device_vars( 'header-gap', $atts, 'gap' ) );
	return '<div class="' . esc_attr( $class ) . '"' . zola_builder_style_attr( $style ) . '><div class="zola-el-header__inner">' . $inner . '</div></div>';
}
