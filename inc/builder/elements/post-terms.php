<?php
/**
 * Zola Builder element: Post Terms — the categories, tags or other terms of
 * the post shown, as links or badges.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Post Terms element. */
function zola_builder_register_post_terms_element(): void {
	zola_builder_register_element( 'zola_post_terms', array(
		'title'   => __( 'Post Terms', 'zola' ),
		'icon'    => 'tag',
		'group'   => 'dynamic',
		'bundles' => array( 'typography' ),
		'styles'  => array( 'zola-builder-loop' ),
		'options' => array(
			'taxonomy' => array( 'type' => 'select', 'label' => __( 'Which kind', 'zola' ), 'default' => 'category', 'choices' => zola_builder_taxonomy_choices() ),
			'look'     => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'badges', 'choices' => array( 'badges' => __( 'Badges', 'zola' ), 'plain' => __( 'Plain text', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'badges' => 'tags', 'plain' => 'letter-t' ) ),
			'limit'    => array( 'type' => 'number', 'label' => __( 'At most (0 for all)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 20 ),
			'link'     => array( 'type' => 'toggle', 'label' => __( 'Link to each one\'s page', 'zola' ), 'default' => '1' ),
		),
		'render'  => 'zola_builder_render_post_terms',
	) );
}
add_action( 'init', 'zola_builder_register_post_terms_element', 9 );

function zola_builder_render_post_terms( array $atts ): string {
	$post  = zola_builder_dynamic_post();
	$terms = $post && taxonomy_exists( $atts['taxonomy'] ) ? get_the_terms( $post, $atts['taxonomy'] ) : false;
	if ( ! is_array( $terms ) || ! $terms ) {
		return zola_builder_dynamic_placeholder( 'zola-el-post-terms', __( 'Post categories', 'zola' ) );
	}
	$limit = max( 0, (int) $atts['limit'] );
	$terms = $limit ? array_slice( $terms, 0, $limit ) : $terms;
	$items = array();
	foreach ( $terms as $term ) {
		$link    = '' === $atts['link'] ? '' : get_term_link( $term );
		$name    = esc_html( $term->name );
		$items[] = is_string( $link ) && '' !== $link ? '<a class="zola-el-post-terms__term" href="' . esc_url( $link ) . '">' . $name . '</a>' : '<span class="zola-el-post-terms__term">' . $name . '</span>';
	}
	$parts = zola_builder_bundle_parts( 'zola_post_terms', $atts );
	$glue  = 'plain' === $atts['look'] ? '<span class="zola-el-post-terms__sep">, </span>' : ' ';
	return '<p class="zola-el-dyn zola-el-post-terms zola-el-post-terms--' . esc_attr( $atts['look'] . $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . implode( $glue, $items ) . '</p>';
}
