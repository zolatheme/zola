<?php
/**
 * Zola Builder element: Post Excerpt — the summary of the post shown (its own
 * excerpt or the start of its text), or a term's description.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Post Excerpt element. */
function zola_builder_register_post_excerpt_element(): void {
	zola_builder_register_element( 'zola_post_excerpt', array(
		'title'   => __( 'Post Excerpt', 'zola' ),
		'icon'    => 'align-left',
		'group'   => 'dynamic',
		'bundles' => array( 'typography' ),
		'styles'  => array( 'zola-builder-loop' ),
		'options' => array(
			'words' => array( 'type' => 'number', 'label' => __( 'At most this many words (0 for all)', 'zola' ), 'default' => '20', 'min' => 0, 'max' => 120 ),
		),
		'render'  => 'zola_builder_render_post_excerpt',
	) );
}
add_action( 'init', 'zola_builder_register_post_excerpt_element', 9 );

function zola_builder_render_post_excerpt( array $atts ): string {
	$text = zola_builder_item_excerpt( max( 0, (int) $atts['words'] ) );
	if ( '' === $text ) {
		return zola_builder_dynamic_placeholder( 'zola-el-post-excerpt', __( 'The summary of the post goes here.', 'zola' ) );
	}
	$parts = zola_builder_bundle_parts( 'zola_post_excerpt', $atts );
	return '<p class="zola-el-text zola-el-post-excerpt' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . esc_html( $text ) . '</p>';
}
