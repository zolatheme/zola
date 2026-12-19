<?php
/**
 * Zola Builder element: Product Review Count — how many reviews the product
 * has, linking to them.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Review Count element. */
function zola_builder_register_product_review_count_element(): void {
	zola_builder_register_element( 'zola_product_review_count', array(
		'title'   => __( 'Product Review Count', 'zola' ),
		'icon'    => 'message',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'bundles' => array( 'typography' ),
		'options' => array(
			'empty' => array( 'type' => 'toggle', 'label' => __( 'Show it before the first review', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_review_count',
	) );
}
add_action( 'init', 'zola_builder_register_product_review_count_element', 9 );

function zola_builder_render_product_review_count( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-review-count' );
	}
	if ( ! wc_review_ratings_enabled() || ( ! $product->get_review_count() && '' === $atts['empty'] ) ) {
		return zola_builder_dynamic_placeholder( 'zola-el-product-review-count', __( 'No reviews yet', 'zola' ) );
	}
	$parts = zola_builder_bundle_parts( 'zola_product_review_count', $atts );
	return '<div class="zola-el-product-review-count' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . zola_builder_product_review_link( $product ) . '</div>';
}
