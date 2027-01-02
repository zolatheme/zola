<?php
/**
 * Zola Builder element: Product Title — the product's name, as the page's main
 * heading on a product page or a smaller heading in a list, linked or not.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Title element. */
function zola_builder_register_product_title_element(): void {
	zola_builder_register_element( 'zola_product_title', array(
		'title'   => __( 'Product Title', 'zola' ),
		'icon'    => 'heading',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'bundles' => array( 'typography' ),
		'options' => array(
			'level' => array( 'type' => 'select', 'label' => __( 'Level', 'zola' ), 'default' => '1', 'choices' => array( '1' => 'H1', '2' => 'H2', '3' => 'H3', '4' => 'H4', 'p' => __( 'Paragraph', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '1' => 'h-1', '2' => 'h-2', '3' => 'h-3', '4' => 'h-4', 'p' => 'pilcrow' ) ),
			'link'  => array( 'type' => 'select', 'label' => __( 'Link to the product', 'zola' ), 'default' => 'list', 'choices' => array( 'list' => __( 'In a list only', 'zola' ), 'always' => __( 'Always', 'zola' ), 'never' => __( 'Never', 'zola' ) ) ),
		),
		'render'  => 'zola_builder_render_product_title',
	) );
}
add_action( 'init', 'zola_builder_register_product_title_element', 9 );

function zola_builder_render_product_title( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-title' );
	}
	$in_list = (bool) zola_builder_item_stack();
	$name    = esc_html( $product->get_name() );
	if ( 'always' === $atts['link'] || ( 'list' === $atts['link'] && $in_list ) ) {
		$name = '<a href="' . esc_url( $product->get_permalink() ) . '">' . $name . '</a>';
	}
	$parts = zola_builder_bundle_parts( 'zola_product_title', $atts );
	$tag   = 'p' === $atts['level'] ? 'p' : 'h' . max( 1, min( 4, (int) $atts['level'] ) );
	return '<' . $tag . ' class="zola-el-product-title product_title' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $name . '</' . $tag . '>';
}
