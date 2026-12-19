<?php
/**
 * Zola Builder element: Mini-Cart — a cart icon with the number of items,
 * opening the cart's contents in a panel from the side. Kept up to date by
 * the shop's own cart fragments.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Mini-Cart element. */
function zola_builder_register_mini_cart_element(): void {
	zola_builder_register_element( 'zola_mini_cart', array(
		'title'   => __( 'Mini-Cart', 'zola' ),
		'icon'    => 'shopping-cart',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'help'    => __( 'Needs WooCommerce.', 'zola' ),
		'options' => array(
			'icon'  => array( 'type' => 'select', 'label' => __( 'Icon', 'zola' ), 'default' => 'shopping-cart', 'choices' => array( 'shopping-cart' => __( 'Cart', 'zola' ), 'shopping-bag' => __( 'Bag', 'zola' ), 'basket' => __( 'Basket', 'zola' ) ), 'control' => 'buttons' ),
			'total' => array( 'type' => 'toggle', 'label' => __( 'Show the total beside it', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_mini_cart',
	) );
}
add_action( 'init', 'zola_builder_register_mini_cart_element', 9 );

function zola_builder_render_mini_cart( array $atts ): string {
	if ( ! function_exists( 'WC' ) || ! function_exists( 'wc_get_cart_url' ) ) {
		return zola_builder_dynamic_placeholder( 'zola-el-mini-cart', __( 'Cart (WooCommerce)', 'zola' ) );
	}
	// Catalog mode takes no orders: no cart on the live page (the editor still shows where it sits).
	if ( function_exists( 'zola_catalog_mode' ) && 'off' !== zola_catalog_mode() && ! zola_builder_is_preview() ) {
		return '<div class="zola-el-mini-cart" hidden></div>';
	}
	$count = function_exists( 'zola_cart_count_html' ) && WC()->cart ? zola_cart_count_html() : '<span class="zola-cart__count">0</span>';
	$total = '' !== $atts['total'] && WC()->cart ? '<span class="zola-el-mini-cart__total">' . wp_kses_post( WC()->cart->get_cart_subtotal() ) . '</span>' : '';
	// The cart and checkout pages show the cart already, and the editor has no cart to show.
	if ( zola_builder_is_preview() || ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) ) {
		return '<div class="zola-el-mini-cart"><a class="zola-el-icon-link zola-el-mini-cart__open" href="' . esc_url( wc_get_cart_url() ) . '">' . zola_icon( $atts['icon'] ) . '<span class="screen-reader-text">' . esc_html__( 'Cart', 'zola' ) . '</span>' . $count . $total . '</a></div>';
	}
	ob_start();
	woocommerce_mini_cart();
	$contents = '<p class="zola-el-mini-cart__title">' . esc_html__( 'Cart', 'zola' ) . '</p><div class="widget_shopping_cart_content">' . (string) ob_get_clean() . '</div>';
	// Brings the count and contents up to date on pages served from a cache.
	wp_enqueue_script( 'wc-cart-fragments' );
	$id = wp_unique_id( 'zola-mini-cart-' );
	return '<div class="zola-el-mini-cart">' . zola_builder_panel_button( $id, $atts['icon'], __( 'Cart', 'zola' ), false, 'zola-el-icon-link zola-el-mini-cart__open', $count . $total ) . zola_builder_panel( $id, $contents, __( 'Cart', 'zola' ), 'right' ) . '</div>';
}
