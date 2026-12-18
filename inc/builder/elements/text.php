<?php
/**
 * Zola Builder element: Text.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Text element. */
function zola_builder_register_text_element(): void {
	zola_builder_register_element( 'zola_text', array(
		'title'   => __( 'Text', 'zola' ),
		'icon'    => 'editor-paragraph',
		'bundles' => array( 'typography' ),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ) ),
		'preset'  => array( 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ),
		'render'  => 'zola_builder_render_text',
	) );
}
add_action( 'init', 'zola_builder_register_text_element', 9 );

function zola_builder_render_text( array $atts, string $inner ): string {
	$html  = do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $inner ) ) ) );
	$parts = zola_builder_bundle_parts( 'zola_text', $atts );
	return '<div class="zola-el-text' . $parts['class'] . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $html . '</div>';
}
