<?php
/**
 * Zola Builder element: Product Categories Query — the shop's categories,
 * each one designed once in the builder (its picture, name and description
 * through Image, Post Title and Post Excerpt).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Categories Query element. */
function zola_builder_register_product_categories_element(): void {
	zola_builder_register_element( 'zola_product_categories', array(
		'title'     => __( 'Product Categories Query', 'zola' ),
		'icon'      => 'tags',
		'group'     => 'shop',
		'listed'    => zola_builder_has_shop(),
		'needs'     => 'shop',
		'container' => true,
		'loop'      => true,
		'styles'    => array( 'zola-builder-loop', 'zola-builder-shop' ),
		'help'      => __( 'Design the first item: Image (featured) shows the category\'s picture, Post Title its name, Post Excerpt its description.', 'zola' ),
		'options'   => array(
			'include'     => array( 'type' => 'text', 'label' => __( 'Only these (slugs, separated by commas)', 'zola' ) ),
			'count'       => array( 'type' => 'number', 'label' => __( 'How many', 'zola' ), 'default' => '4', 'min' => 1, 'max' => 48, 'control' => 'range' ),
			'order'       => array( 'type' => 'select', 'label' => __( 'Order', 'zola' ), 'default' => 'menu', 'choices' => array( 'menu' => __( 'The order set in the shop', 'zola' ), 'name' => __( 'By name', 'zola' ), 'count' => __( 'Most products first', 'zola' ) ) ),
			'top'         => array( 'type' => 'toggle', 'label' => __( 'Only the top level', 'zola' ), 'default' => '1' ),
			'empty_terms' => array( 'type' => 'toggle', 'label' => __( 'Show the ones with no products', 'zola' ) ),
		) + zola_builder_products_layout_options(),
		'preset'    => array(
			'children' => array(
				array(
					'tag'      => 'zola_flex',
					'atts'     => array( 'direction' => 'column', 'align' => 'stretch', 'gap' => '10px' ),
					'children' => array(
						array( 'tag' => 'zola_image', 'atts' => array( 'source' => 'featured', 'link_item' => '1', 'ratio' => '1/1', 'radius' => '12px' ) ),
						array( 'tag' => 'zola_post_title', 'atts' => array( 'level' => '3' ) ),
					),
				),
			),
		),
		'render'    => 'zola_builder_render_product_categories',
	) );
}
add_action( 'init', 'zola_builder_register_product_categories_element', 9 );

function zola_builder_render_product_categories( array $atts, string $inner, string $tag, array $node ): string {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return zola_builder_no_product( 'zola-el-product-categories' );
	}
	$terms = array_values( array_filter( zola_builder_terms_query_items( array( 'taxonomy' => 'product_cat' ) + $atts ), static fn( WP_Term $term ): bool => 'uncategorized' !== $term->slug || '' !== $atts['empty_terms'] ) );
	if ( ! $terms || ! $node['children'] ) {
		return zola_builder_loop_empty( 'zola-el-product-categories', $atts['empty'] );
	}
	$items = zola_builder_render_items( $node, $terms, static fn( string $html ): string => zola_builder_loop_item( $html ), zola_builder_loop_columns( $atts ) );
	return '<div class="zola-el-query zola-el-product-categories">' . zola_builder_loop_list( $atts, $items, 'zola-el-product-categories' ) . '</div>';
}
