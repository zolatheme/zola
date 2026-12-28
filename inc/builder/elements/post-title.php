<?php
/**
 * Zola Builder element: Post Title — the title of the post a Posts Query is on
 * (or a term's name in a Terms Query), or of the page viewed outside a loop.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Post Title element. */
function zola_builder_register_post_title_element(): void {
	zola_builder_register_element( 'zola_post_title', array(
		'title'   => __( 'Post Title', 'zola' ),
		'icon'    => 'heading',
		'group'   => 'dynamic',
		'bundles' => array( 'typography' ),
		'styles'  => array( 'zola-builder-loop' ),
		'options' => array(
			'level' => array( 'type' => 'select', 'label' => __( 'Level', 'zola' ), 'default' => '2', 'choices' => array( '1' => 'H1' ) + zola_builder_choices( 'level' ) + array( 'p' => __( 'Plain text', 'zola' ) ) ),
			'link'  => array( 'type' => 'toggle', 'label' => __( 'Link to the post', 'zola' ), 'default' => '1' ),
			'color' => array( 'gradient' => true ),
		),
		'render'  => 'zola_builder_render_post_title',
	) );
}
add_action( 'init', 'zola_builder_register_post_title_element', 9 );

function zola_builder_render_post_title( array $atts ): string {
	$title = zola_builder_item_title();
	if ( '' === $title ) {
		return zola_builder_dynamic_placeholder( 'zola-el-post-title', __( 'Post title', 'zola' ) );
	}
	$text = esc_html( $title );
	$link = '' === $atts['link'] ? '' : zola_builder_item_link();
	if ( '' !== $link ) {
		$text = '<a href="' . esc_url( $link ) . '">' . $text . '</a>';
	}
	$tag   = 'p' === $atts['level'] ? 'p' : 'h' . max( 1, min( 6, (int) $atts['level'] ) );
	$parts = zola_builder_bundle_parts( 'zola_post_title', $atts );
	return '<' . $tag . ' class="zola-el-heading zola-el-post-title' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . zola_builder_gradient_words( $atts['color'], $text ) . '</' . $tag . '>';
}
