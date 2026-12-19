<?php
/**
 * Zola Builder element: Post Author — who wrote the post shown, with their
 * picture and a link to their posts if wanted.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Post Author element. */
function zola_builder_register_post_author_element(): void {
	zola_builder_register_element( 'zola_post_author', array(
		'title'   => __( 'Post Author', 'zola' ),
		'icon'    => 'user-circle',
		'group'   => 'dynamic',
		'bundles' => array( 'typography' ),
		'styles'  => array( 'zola-builder-loop' ),
		'options' => array(
			'avatar' => array( 'type' => 'toggle', 'label' => __( 'Show their picture', 'zola' ), 'default' => '1' ),
			'size'   => array( 'type' => 'number', 'label' => __( 'Picture size (px)', 'zola' ), 'default' => '32', 'min' => 24, 'max' => 96 ),
			'before' => array( 'type' => 'text', 'label' => __( 'Text before the name', 'zola' ), 'default' => __( 'By', 'zola' ) ),
			'link'   => array( 'type' => 'toggle', 'label' => __( 'Link to their posts', 'zola' ), 'default' => '1' ),
		),
		'render'  => 'zola_builder_render_post_author',
	) );
}
add_action( 'init', 'zola_builder_register_post_author_element', 9 );

function zola_builder_render_post_author( array $atts ): string {
	$post = zola_builder_dynamic_post();
	$user = $post ? get_userdata( (int) $post->post_author ) : false;
	if ( ! $user ) {
		return zola_builder_dynamic_placeholder( 'zola-el-post-author', __( 'Post author', 'zola' ) );
	}
	$name = esc_html( $user->display_name );
	if ( '' !== $atts['link'] ) {
		$name = '<a href="' . esc_url( get_author_posts_url( $user->ID ) ) . '">' . $name . '</a>';
	}
	$size   = max( 24, min( 96, (int) $atts['size'] ) );
	$avatar = '' === $atts['avatar'] ? '' : (string) get_avatar( $user->ID, $size, '', '', array( 'class' => 'zola-el-post-author__avatar', 'loading' => 'lazy' ) );
	$before = '' === $atts['before'] ? '' : '<span class="zola-el-post-author__before">' . esc_html( $atts['before'] ) . '</span> ';
	$parts  = zola_builder_bundle_parts( 'zola_post_author', $atts );
	return '<p class="zola-el-dyn zola-el-post-author' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $avatar . '<span>' . $before . $name . '</span></p>';
}
