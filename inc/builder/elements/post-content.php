<?php
/**
 * Zola Builder element: Post Content — the whole content of the post shown,
 * for a single post template or a list that shows posts in full.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Post Content element. */
function zola_builder_register_post_content_element(): void {
	zola_builder_register_element( 'zola_post_content', array(
		'title'   => __( 'Post Content', 'zola' ),
		'icon'    => 'file-text',
		'group'   => 'dynamic',
		'styles'  => array( 'zola-builder-loop' ),
		'options' => array(),
		'render'  => 'zola_builder_render_post_content',
	) );
}
add_action( 'init', 'zola_builder_register_post_content_element', 9 );

/** The posts whose content is being printed by a Post Content element right now, so none prints itself. */
function &zola_builder_post_content_stack(): array {
	static $stack = array();
	return $stack;
}

function zola_builder_render_post_content(): string {
	$post  = zola_builder_dynamic_post();
	$stack =& zola_builder_post_content_stack();
	// Outside a loop, inside a post's own content, the element would print that
	// content again inside itself.
	$own = ! zola_builder_item_stack() && doing_filter( 'the_content' );
	if ( ! $post || $own || in_array( $post->ID, $stack, true ) ) {
		return zola_builder_dynamic_placeholder( 'zola-el-post-content', __( 'The content of the post shown goes here.', 'zola' ) );
	}
	if ( post_password_required( $post ) ) {
		return '<div class="zola-el-post-content entry-content">' . get_the_password_form( $post ) . '</div>';
	}
	$stack[] = $post->ID;
	$html    = (string) apply_filters( 'the_content', get_the_content( null, false, $post ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress' own filter.
	array_pop( $stack );
	return '<div class="zola-el-post-content entry-content">' . $html . '</div>';
}
