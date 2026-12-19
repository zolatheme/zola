<?php
/**
 * Zola Builder element: Product Price — the price as the shop shows it: a
 * range for a product with choices, the old price struck through on sale.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Price element. */
function zola_builder_register_product_price_element(): void {
	zola_builder_register_element( 'zola_product_price', array(
		'title'   => __( 'Product Price', 'zola' ),
		'icon'    => 'currency-dollar',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'bundles' => array( 'typography' ),
		'options' => array(
			'saving' => array( 'type' => 'toggle', 'label' => __( 'Say how much is saved on sale', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_price',
	) );
}
add_action( 'init', 'zola_builder_register_product_price_element', 9 );

function zola_builder_render_product_price( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-price' );
	}
	$price = (string) $product->get_price_html();
	if ( '' === $price ) {
		return '';
	}
	$saving = '';
	if ( '' !== $atts['saving'] && $product->is_on_sale() && $product->is_type( 'simple' ) ) {
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
		if ( $regular > $sale && $sale > 0 ) {
			/* translators: %s: how much is saved, in percent. */
			$saving = '<span class="zola-el-product-price__saving">' . esc_html( sprintf( __( 'Save %s', 'zola' ), round( ( $regular - $sale ) / $regular * 100 ) . '%' ) ) . '</span>';
		}
	}
	$parts = zola_builder_bundle_parts( 'zola_product_price', $atts );
	return '<p class="zola-el-product-price price' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . wp_kses_post( $price ) . $saving . '</p>';
}
