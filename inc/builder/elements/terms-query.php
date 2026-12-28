<?php
/**
 * Zola Builder element: Terms Query — a list of categories, tags or any public
 * taxonomy's terms, each shown with the item designed inside it. Post Title
 * shows a term's name, Post Excerpt its description, Image (featured) its
 * picture, and links lead to its archive.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Terms Query element. */
function zola_builder_register_terms_query_element(): void {
	zola_builder_register_element( 'zola_terms_query', array(
		'title'     => __( 'Terms Query', 'zola' ),
		'icon'      => 'tags',
		'group'     => 'dynamic',
		'container' => true,
		'loop'      => true,
		'part'      => 'zola-el-query__item',
		'styles'    => array( 'zola-builder-loop' ),
		'help'      => __( 'Design the first item: Post Title shows the name, Post Excerpt the description, Image (featured) the picture.', 'zola' ),
		'options'   => array(
			'taxonomy' => array( 'type' => 'select', 'label' => __( 'Which kind', 'zola' ), 'default' => 'category', 'choices' => zola_builder_taxonomy_choices() ),
			'include'  => array( 'type' => 'text', 'label' => __( 'Only these (slugs, separated by commas)', 'zola' ) ),
			'count'    => array( 'type' => 'number', 'label' => __( 'How many', 'zola' ), 'default' => '6', 'min' => 1, 'max' => 48, 'control' => 'range' ),
			'order'    => array( 'type' => 'select', 'label' => __( 'Order', 'zola' ), 'default' => 'name', 'choices' => array( 'name' => __( 'By name', 'zola' ), 'count' => __( 'Most used first', 'zola' ), 'menu' => __( 'The order set in WordPress', 'zola' ) ) ),
			'top'      => array( 'type' => 'toggle', 'label' => __( 'Only the top level', 'zola' ) ),
			'empty_terms' => array( 'type' => 'toggle', 'label' => __( 'Show the ones with nothing in them', 'zola' ) ),
		) + zola_builder_loop_layout_options(),
		'preset'    => array(
			'atts'     => array( 'columns' => '4', 'columns_m' => '2' ),
			'children' => array(
				array(
					'tag'      => 'zola_card',
					'atts'     => array( 'bg' => '#f5f6f8', 'padding' => '20px', 'radius' => '12px' ),
					'children' => array(
						array( 'tag' => 'zola_post_title', 'atts' => array( 'level' => '3' ) ),
						array( 'tag' => 'zola_post_excerpt', 'atts' => array( 'words' => '12' ) ),
					),
				),
			),
		),
		'render'    => 'zola_builder_render_terms_query',
	) );
}
add_action( 'init', 'zola_builder_register_terms_query_element', 9 );

/** The terms a Terms Query shows, from its stored options only. */
function zola_builder_terms_query_items( array $atts, ?int $inside = null ): array {
	$taxonomy = taxonomy_exists( $atts['taxonomy'] ) && is_taxonomy_viewable( $atts['taxonomy'] ) ? $atts['taxonomy'] : 'category';
	$order    = array(
		'name'  => array( 'orderby' => 'name', 'order' => 'ASC' ),
		'count' => array( 'orderby' => 'count', 'order' => 'DESC' ),
		'menu'  => array( 'orderby' => 'term_order', 'order' => 'ASC' ),
	);
	$args     = array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => '' === $atts['empty_terms'],
		'number'     => max( 1, min( 48, (int) $atts['count'] ) ),
	) + ( $order[ $atts['order'] ] ?? $order['name'] );
	// The shop plugin keeps its own drag-and-drop order of categories in term meta, which a new category may not have yet.
	$shop_order = 'menu' === $atts['order'] && 'product_cat' === $taxonomy;
	if ( $shop_order ) {
		$args['orderby'] = 'name';
		unset( $args['number'] );
	}
	if ( '' !== $atts['top'] || null !== $inside ) {
		$args['parent'] = (int) $inside;
	}
	$slugs = array_values( array_filter( array_map( 'sanitize_title', explode( ',', $atts['include'] ) ) ) );
	if ( $slugs ) {
		$args['slug'] = $slugs;
	}
	$terms = get_terms( $args );
	$terms = is_array( $terms ) ? array_values( array_filter( $terms, static fn( $term ): bool => $term instanceof WP_Term ) ) : array();
	if ( $shop_order ) {
		usort( $terms, static fn( WP_Term $a, WP_Term $b ): int => (int) get_term_meta( $a->term_id, 'order', true ) <=> (int) get_term_meta( $b->term_id, 'order', true ) );
		$terms = array_slice( $terms, 0, max( 1, min( 48, (int) $atts['count'] ) ) );
	}
	return $terms;
}

function zola_builder_render_terms_query( array $atts, string $inner, string $tag, array $node ): string {
	$terms = zola_builder_terms_query_items( $atts );
	if ( ! $terms || ! $node['children'] ) {
		return zola_builder_loop_empty( 'zola-el-terms-query', $atts['empty'] );
	}
	$items = zola_builder_render_items( $node, $terms, static fn( string $html ): string => zola_builder_loop_item( $html ), zola_builder_loop_columns( $atts ) );
	return '<div class="zola-el-query zola-el-terms-query">' . zola_builder_loop_list( $atts, $items, 'zola-el-terms-query' ) . '</div>';
}
