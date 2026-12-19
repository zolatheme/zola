<?php
/**
 * Zola Builder element: Product Rating — the product's average rating in
 * stars, and the number of reviews beside it if wished.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Rating element. */
function zola_builder_register_product_rating_element(): void {
	zola_builder_register_element( 'zola_product_rating', array(
		'title'   => __( 'Product Rating', 'zola' ),
		'icon'    => 'star',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'options' => array(
			'count' => array( 'type' => 'toggle', 'label' => __( 'Show the number of reviews', 'zola' ) ),
			'empty' => array( 'type' => 'toggle', 'label' => __( 'Show empty stars before the first review', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_rating',
	) );
}
add_action( 'init', 'zola_builder_register_product_rating_element', 9 );

function zola_builder_render_product_rating( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-rating' );
	}
	if ( ! wc_review_ratings_enabled() ) {
		return '';
	}
	$average = (float) $product->get_average_rating();
	$reviews = (int) $product->get_review_count();
	if ( ! $reviews && '' === $atts['empty'] ) {
		return zola_builder_dynamic_placeholder( 'zola-el-product-rating', __( 'No reviews yet', 'zola' ) );
	}
	/* translators: %s: the average rating, out of 5. */
	$label = sprintf( __( 'Rated %s out of 5', 'zola' ), wc_format_decimal( $average, 1 ) );
	$stars = '<span class="zola-el-product-rating__stars" role="img" aria-label="' . esc_attr( $label ) . '" style="--zb-rating:' . esc_attr( (string) round( $average / 5 * 100, 1 ) ) . '%"></span>';
	$count = '' !== $atts['count'] ? zola_builder_product_review_link( $product ) : '';
	return '<div class="zola-el-product-rating">' . $stars . $count . '</div>';
}

/** "(3 customer reviews)", linking to the reviews on the product page. */
function zola_builder_product_review_link( WC_Product $product ): string {
	$reviews = (int) $product->get_review_count();
	/* translators: %s: the number of reviews. */
	$text = sprintf( _n( '%s customer review', '%s customer reviews', $reviews, 'zola' ), number_format_i18n( $reviews ) );
	$url  = ( function_exists( 'is_product' ) && is_product() && ! zola_builder_item_stack() ? '' : $product->get_permalink() ) . '#reviews';
	return '<a class="zola-el-product-rating__count woocommerce-review-link" href="' . esc_url( $url ) . '" rel="nofollow">(' . esc_html( $text ) . ')</a>';
}
