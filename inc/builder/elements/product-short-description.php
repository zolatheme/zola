<?php
/**
 * Zola Builder element: Product Short Description — the few lines the shop
 * shows beside the price.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Short Description element. */
function zola_builder_register_product_short_description_element(): void {
	zola_builder_register_element( 'zola_product_short_description', array(
		'title'   => __( 'Product Short Description', 'zola' ),
		'icon'    => 'align-left',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'bundles' => array( 'typography' ),
		'options' => array(
			'words' => array( 'type' => 'number', 'label' => __( 'Shorten to words (0 keeps it whole)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 100 ),
		),
		'render'  => 'zola_builder_render_product_short_description',
	) );
}
add_action( 'init', 'zola_builder_register_product_short_description_element', 9 );

function zola_builder_render_product_short_description( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-short-description' );
	}
	$text  = (string) $product->get_short_description();
	$words = (int) $atts['words'];
	if ( '' === trim( $text ) ) {
		return zola_builder_dynamic_placeholder( 'zola-el-product-short-description', __( 'This product has no short description.', 'zola' ) );
	}
	$html  = $words > 0 ? '<p>' . esc_html( wp_trim_words( zola_builder_plain_text( $text ), $words ) ) . '</p>' : (string) apply_filters( 'woocommerce_short_description', $text );
	$parts = zola_builder_bundle_parts( 'zola_product_short_description', $atts );
	return '<div class="zola-el-product-short-description woocommerce-product-details__short-description' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . wp_kses_post( $html ) . '</div>';
}
