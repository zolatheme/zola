<?php
/**
 * Zola Builder element: Product Deal Price — the lowest price a piece can cost
 * with the product's quantity deals ("As low as ฿441 each from 6").
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Deal Price element. */
function zola_builder_register_product_deal_price_element(): void {
	zola_builder_register_element( 'zola_product_deal_price', array(
		'title'   => __( 'Product Deal Price', 'zola' ),
		'icon'    => 'discount',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'bundles' => array( 'typography' ),
		'help'    => __( 'Quantity deals are set on the product: Product data > General > Quantity deals.', 'zola' ),
		'options' => array(
			'text' => array( 'type' => 'text', 'label' => __( 'Words ({price} and {quantity} are filled in)', 'zola' ), 'default' => __( 'As low as {price} each from {quantity}', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_deal_price',
	) );
}
add_action( 'init', 'zola_builder_register_product_deal_price_element', 9 );

function zola_builder_render_product_deal_price( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product || ! function_exists( 'zola_deal_tiers' ) ) {
		return zola_builder_no_product( 'zola-el-deal-price' );
	}
	$tiers = zola_deal_tiers( $product );
	if ( ! $tiers || '' === (string) $product->get_price() ) {
		return zola_builder_dynamic_placeholder( 'zola-el-deal-price', __( 'This product has no quantity deals.', 'zola' ) );
	}
	$quantity = (int) array_key_last( $tiers );
	$price    = wc_price( zola_deal_display_price( $product, (float) end( $tiers ) ) );
	$text     = '' === trim( $atts['text'] ) ? __( 'As low as {price} each from {quantity}', 'zola' ) : $atts['text'];
	$words    = str_replace( array( '{price}', '{quantity}' ), array( '<strong>' . $price . '</strong>', esc_html( number_format_i18n( $quantity ) ) ), esc_html( $text ) );
	$parts    = zola_builder_bundle_parts( 'zola_product_deal_price', $atts );
	return '<p class="zola-el-deal-price' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . zola_icon( 'discount', array( 'class' => 'zola-el-deal-price__icon' ) ) . '<span>' . wp_kses_post( $words ) . '</span></p>';
}
