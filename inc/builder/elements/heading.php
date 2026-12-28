<?php
/**
 * Zola Builder element: Heading.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Heading element. */
function zola_builder_register_heading_element(): void {
	zola_builder_register_element( 'zola_heading', array(
		'title'   => __( 'Heading', 'zola' ),
		'icon'    => 'heading',
		'bundles' => array( 'typography' ),
		'options' => array(
			'level' => array( 'type' => 'select', 'label' => __( 'Level', 'zola' ), 'default' => '2', 'choices' => array( '1' => 'H1' ) + zola_builder_choices( 'level' ) ),
			'color' => array( 'gradient' => true ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Heading', 'zola' ) ),
		'preset'  => array( 'content' => __( 'Your heading', 'zola' ) ),
		'render'  => 'zola_builder_render_heading',
	) );
}
add_action( 'init', 'zola_builder_register_heading_element', 9 );

function zola_builder_render_heading( array $atts, string $inner ): string {
	if ( '' === $inner ) {
		return '';
	}
	$parts = zola_builder_bundle_parts( 'zola_heading', $atts );
	return sprintf(
		'<h%1$d class="zola-el-heading%2$s"%3$s>%4$s</h%1$d>',
		(int) $atts['level'],
		$parts['class'],
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		zola_builder_gradient_words( $atts['color'], $inner )
	);
}
