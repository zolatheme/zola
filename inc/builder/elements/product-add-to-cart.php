<?php
/**
 * Zola Builder element: Add to Cart — on a product page the shop's own form
 * (quantity, the choices of a product with choices, the button); in a list
 * the shop's button, which adds without leaving the page.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Add to Cart element. */
function zola_builder_register_product_add_to_cart_element(): void {
	zola_builder_register_element( 'zola_product_add_to_cart', array(
		'title'   => __( 'Add to Cart', 'zola' ),
		'icon'    => 'basket',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'help'    => __( 'The quantity box and the choices of a product show on its page; in a list only the button.', 'zola' ),
		'options' => array(
			'look'     => array( 'type' => 'select', 'label' => __( 'Show', 'zola' ), 'default' => 'auto', 'choices' => array( 'auto' => __( 'The form on the product page, a button in a list', 'zola' ), 'form' => __( 'Always the form', 'zola' ), 'button' => __( 'Always a button', 'zola' ) ) ),
			'quantity' => array( 'type' => 'toggle', 'label' => __( 'Show the quantity box', 'zola' ), 'default' => '1' ),
			'stock'    => array( 'type' => 'toggle', 'label' => __( 'Show the stock', 'zola' ), 'default' => '1' ),
			'full'     => array( 'type' => 'toggle', 'label' => __( 'Button as wide as the space', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_add_to_cart',
	) );
}
add_action( 'init', 'zola_builder_register_product_add_to_cart_element', 9 );

function zola_builder_render_product_add_to_cart( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-add-to-cart' );
	}
	$form = 'form' === $atts['look'] || ( 'auto' === $atts['look'] && ! zola_builder_item_stack() );
	$html = zola_builder_product_html( $product, static function ( WC_Product $product ) use ( $form, $atts ): void {
		if ( ! $form ) {
			woocommerce_template_loop_add_to_cart();
			return;
		}
		if ( '' === $atts['stock'] ) {
			add_filter( 'woocommerce_get_stock_html', '__return_empty_string' );
		}
		woocommerce_template_single_add_to_cart();
		remove_filter( 'woocommerce_get_stock_html', '__return_empty_string' );
	} );
	if ( '' === trim( $html ) ) {
		return '';
	}
	if ( ! $form ) {
		wp_enqueue_script( 'wc-add-to-cart' );
	}
	$class = 'zola-el-add-to-cart zola-el-add-to-cart--' . ( $form ? 'form' : 'button' ) . ( '' === $atts['quantity'] ? ' zola-el-add-to-cart--no-quantity' : '' ) . ( '' === $atts['full'] ? '' : ' zola-el-add-to-cart--full' );
	return '<div class="' . esc_attr( $class ) . '">' . $html . '</div>'; // The shop plugin's own templates escape their output.
}
