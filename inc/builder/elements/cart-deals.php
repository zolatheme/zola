<?php
/**
 * Zola Builder element: Cart Deals — the offers and quantity deals the cart
 * has reached, and what is still missing for the next one. Follows the cart
 * without a reload.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Cart Deals element. */
function zola_builder_register_cart_deals_element(): void {
	zola_builder_register_element( 'zola_cart_deals', array(
		'title'   => __( 'Cart Deals', 'zola' ),
		'icon'    => 'gift',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'help'    => __( 'Put it on the cart page, in the mini-cart panel or anywhere: it shows only when the cart has products with offers or quantity deals.', 'zola' ),
		'options' => array(),
		'render'  => 'zola_builder_render_cart_deals',
	) );
}
add_action( 'init', 'zola_builder_register_cart_deals_element', 9 );

function zola_builder_render_cart_deals(): string {
	if ( ! zola_builder_has_shop() ) {
		return zola_builder_no_product( 'zola-el-cart-deals' );
	}
	if ( zola_builder_is_preview() ) {
		return zola_builder_cart_deals_html( array( array( 'text' => __( 'Buy 2, get 1 free: add 1 more.', 'zola' ), 'done' => false ) ) );
	}
	wp_enqueue_script( 'wc-cart-fragments' );
	return zola_builder_cart_deals_html();
}

/** The cart's deals, as the element and its fragment show them. */
function zola_builder_cart_deals_html( ?array $notes = null ): string {
	$lines = array_map( static fn( array $note ): string => '<li class="zola-el-cart-deals__item' . ( $note['done'] ? ' is-best' : '' ) . '">' . zola_icon( $note['done'] ? 'circle-check' : 'gift' ) . '<span>' . esc_html( $note['text'] ) . '</span></li>', $notes ?? zola_deal_notes() );
	return '<div class="zola-el-cart-deals">' . ( $lines ? '<ul class="zola-el-cart-deals__list" role="list" aria-live="polite">' . implode( '', $lines ) . '</ul>' : '' ) . '</div>';
}

/** The cart fragments carry the deals, so they follow the cart without a reload. */
function zola_builder_cart_deals_fragment( array $fragments ): array {
	return array( 'div.zola-el-cart-deals' => zola_builder_cart_deals_html() ) + $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'zola_builder_cart_deals_fragment' );
