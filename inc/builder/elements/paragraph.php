<?php
/**
 * Zola Builder element: Paragraph — one paragraph of plain text, typed on
 * the page itself. Rich Text holds formatting, lists and links.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Paragraph element. */
function zola_builder_register_paragraph_element(): void {
	zola_builder_register_element( 'zola_paragraph', array(
		'title'   => __( 'Paragraph', 'zola' ),
		'icon'    => 'pilcrow',
		'bundles' => array( 'typography' ),
		'options' => array(
			'lead'  => array( 'type' => 'toggle', 'label' => __( 'Larger, as an introduction', 'zola' ) ),
			'color' => array( 'gradient' => true ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Text', 'zola' ) ),
		'preset'  => array( 'content' => __( 'Write a short paragraph here.', 'zola' ) ),
		'render'  => 'zola_builder_render_paragraph',
	) );
}
add_action( 'init', 'zola_builder_register_paragraph_element', 9 );

function zola_builder_render_paragraph( array $atts, string $inner ): string {
	if ( '' === $inner ) {
		return '';
	}
	$parts = zola_builder_bundle_parts( 'zola_paragraph', $atts );
	return sprintf(
		'<p class="zola-el-paragraph%s%s"%s>%s</p>',
		'' === $atts['lead'] ? '' : ' zola-el-paragraph--lead',
		$parts['class'],
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		zola_builder_gradient_words( $atts['color'], $inner )
	);
}
