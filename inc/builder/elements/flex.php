<?php
/**
 * Zola Builder element: Flex — elements side by side or stacked, with the
 * space between them and their alignment set per screen size.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Flex element. */
function zola_builder_register_flex_element(): void {
	zola_builder_register_element( 'zola_flex', array(
		'title'      => __( 'Flex', 'zola' ),
		'icon'       => 'layout-distribute-horizontal',
		'group'      => 'layout',
		'container'  => true,
		'bundles'    => array( 'background', 'spacing', 'box' ),
		'var_prefix' => 'flex',
		'options'    => array(
			'direction' => array( 'type' => 'select', 'label' => __( 'Direction', 'zola' ), 'default' => 'row', 'choices' => array( 'row' => __( 'Side by side', 'zola' ), 'column' => __( 'Stacked', 'zola' ) ), 'responsive' => true, 'control' => 'buttons', 'choice_icons' => array( 'row' => 'layout-columns', 'column' => 'layout-rows' ) ),
			'justify'   => array( 'type' => 'select', 'label' => __( 'Spread', 'zola' ), 'default' => 'flex-start', 'choices' => zola_builder_flex_choices( 'justify' ), 'responsive' => true ),
			'align'     => array( 'type' => 'select', 'label' => __( 'Line up', 'zola' ), 'default' => 'center', 'choices' => zola_builder_flex_choices( 'align' ), 'responsive' => true ),
			'gap'       => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '16px', 'responsive' => true ),
			'wrap'      => array( 'type' => 'toggle', 'label' => __( 'Move to a new line when there is no room', 'zola' ), 'default' => '1' ),
		),
		'render'     => 'zola_builder_render_flex',
	) );
}
add_action( 'init', 'zola_builder_register_flex_element', 9 );

/** Choices Flex and Grid share, as CSS writes them. */
function zola_builder_flex_choices( string $set ): array {
	if ( 'justify' === $set ) {
		return array(
			'flex-start'    => __( 'From the start', 'zola' ),
			'center'        => __( 'In the middle', 'zola' ),
			'flex-end'      => __( 'To the end', 'zola' ),
			'space-between' => __( 'Spread to both edges', 'zola' ),
			'space-around'  => __( 'Spread evenly', 'zola' ),
		);
	}
	return array(
		// Across the direction: up and down when side by side, left and right when stacked.
		'stretch'    => __( 'Fill the line', 'zola' ),
		'flex-start' => __( 'At the start', 'zola' ),
		'center'     => __( 'In the middle', 'zola' ),
		'flex-end'   => __( 'At the end', 'zola' ),
	);
}

function zola_builder_render_flex( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_flex', $atts );
	$style = zola_builder_style(
		zola_builder_device_vars( 'flex-dir', $atts, 'direction' )
		+ zola_builder_device_vars( 'flex-justify', $atts, 'justify' )
		+ zola_builder_device_vars( 'flex-align', $atts, 'align' )
		+ zola_builder_device_vars( 'flex-gap', $atts, 'gap' )
		+ $parts['style']
	);
	return sprintf(
		'<div class="zola-el-flex%s%s"%s>%s%s</div>',
		'' === $atts['wrap'] ? '' : ' zola-el-flex--wrap',
		$parts['class'],
		zola_builder_style_attr( $style ),
		$parts['media'],
		$inner
	);
}
