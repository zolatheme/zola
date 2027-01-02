<?php
/**
 * Zola Builder element: Buy Now — puts the product in the cart and goes
 * straight to the checkout. A form, so it works without a script and is never
 * followed by a search engine. A product with choices links to its page,
 * where the choices are made.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Buy Now element. */
function zola_builder_register_product_buy_now_element(): void {
	zola_builder_register_element( 'zola_product_buy_now', array(
		'title'   => __( 'Buy Now', 'zola' ),
		'icon'    => 'bolt',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'scripts' => array( 'zola-builder-shop' ),
		'options' => array(
			'text' => array( 'type' => 'text', 'label' => __( 'Button text', 'zola' ), 'default' => __( 'Buy now', 'zola' ) ),
			'look' => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'solid', 'choices' => array( 'solid' => _x( 'Solid', 'look of a button', 'zola' ), 'outline' => __( 'Outline', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'solid' => 'bucket-droplet', 'outline' => 'rectangle' ) ),
			'full' => array( 'type' => 'toggle', 'label' => __( 'As wide as the space', 'zola' ), 'default' => '1' ),
		),
		'render'  => 'zola_builder_render_product_buy_now',
	) );
}
add_action( 'init', 'zola_builder_register_product_buy_now_element', 9 );

function zola_builder_render_product_buy_now( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-buy-now' );
	}
	if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return '';
	}
	$text  = '' === trim( $atts['text'] ) ? __( 'Buy now', 'zola' ) : $atts['text'];
	$look  = 'outline' === $atts['look'] ? 'outline' : 'solid';
	$class = 'zola-el-product-button zola-el-product-button--' . $look . ( '' === $atts['full'] ? '' : ' zola-el-product-button--full' );
	$name  = '<span class="screen-reader-text">: ' . esc_html( $product->get_name() ) . '</span>';
	if ( ! $product->is_type( 'simple' ) ) {
		return '<div class="zola-el-buy-now"><a class="' . esc_attr( $class ) . '" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $text ) . $name . '</a></div>';
	}
	// On the product page the quantity chosen in the cart form is sent with it.
	return '<form class="zola-el-buy-now" method="post" action="' . esc_url( wc_get_checkout_url() ) . '" data-zola-buy-now><input type="hidden" name="add-to-cart" value="' . absint( $product->get_id() ) . '"><input type="hidden" name="quantity" value="' . esc_attr( (string) $product->get_min_purchase_quantity() ) . '"><button class="' . esc_attr( $class ) . '" type="submit">' . esc_html( $text ) . $name . '</button></form>';
}
