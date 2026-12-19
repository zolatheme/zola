<?php
/**
 * Zola Builder element: Cart Deals — for each product in the cart with
 * quantity deals, the saving reached and how many more reach the next one.
 * Follows the cart without a reload.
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
		'help'    => __( 'Put it on the cart page, in the mini-cart panel or anywhere: it shows only when the cart has products with quantity deals.', 'zola' ),
		'options' => array(),
		'render'  => 'zola_builder_render_cart_deals',
	) );
}
add_action( 'init', 'zola_builder_register_cart_deals_element', 9 );

function zola_builder_render_cart_deals(): string {
	if ( ! zola_builder_has_shop() || ! function_exists( 'zola_deal_tiers' ) ) {
		return zola_builder_no_product( 'zola-el-cart-deals' );
	}
	if ( zola_builder_is_preview() ) {
		/* translators: 1: how many more, 2: a product's name, 3: percent off. */
		$sample = sprintf( __( 'Add %1$s more %2$s to save %3$s%% on each.', 'zola' ), '1', __( 'of a product', 'zola' ), '10' );
		return '<div class="zola-el-cart-deals"><ul class="zola-el-cart-deals__list" role="list"><li class="zola-el-cart-deals__item">' . zola_icon( 'gift' ) . '<span>' . esc_html( $sample ) . '</span></li></ul></div>';
	}
	wp_enqueue_script( 'wc-cart-fragments' );
	return zola_builder_cart_deals_html();
}

/** The cart's deals, as the element and its fragment show them. */
function zola_builder_cart_deals_html(): string {
	$lines = array();
	$seen  = array();
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
		$product = $item['data'] ?? null;
		$owner   = (int) $item['product_id'];
		if ( ! $product instanceof WC_Product || isset( $seen[ $owner ] ) ) {
			continue;
		}
		$seen[ $owner ] = true;
		$tiers          = zola_deal_tiers( $product );
		if ( ! $tiers ) {
			continue;
		}
		$name     = wc_get_product( $owner ) ? wc_get_product( $owner )->get_name() : $product->get_name();
		$quantity = zola_deal_quantity_in_cart( $owner );
		$percent  = zola_deal_percent( $tiers, $quantity );
		$next     = zola_deal_next( $tiers, $quantity );
		$words    = array();
		if ( $percent > 0 ) {
			/* translators: 1: percent off, 2: a product's name. */
			$words[] = sprintf( __( 'You save %1$s%% on each %2$s.', 'zola' ), wc_format_localized_decimal( $percent ), $name );
		}
		if ( $next ) {
			/* translators: 1: how many more, 2: a product's name, 3: percent off. */
			$words[] = sprintf( __( 'Add %1$s more %2$s to save %3$s%% on each.', 'zola' ), number_format_i18n( $next[0] - $quantity ), $name, wc_format_localized_decimal( $next[1] ) );
		}
		$lines[] = '<li class="zola-el-cart-deals__item' . ( $next ? '' : ' is-best' ) . '">' . zola_icon( $next ? 'gift' : 'circle-check' ) . '<span>' . esc_html( implode( ' ', $words ) ) . '</span></li>';
	}
	return '<div class="zola-el-cart-deals">' . ( $lines ? '<ul class="zola-el-cart-deals__list" role="list" aria-live="polite">' . implode( '', $lines ) . '</ul>' : '' ) . '</div>';
}

/** The cart fragments carry the deals, so they follow the cart without a reload. */
function zola_builder_cart_deals_fragment( array $fragments ): array {
	if ( function_exists( 'zola_deal_tiers' ) ) {
		$fragments['div.zola-el-cart-deals'] = zola_builder_cart_deals_html();
	}
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'zola_builder_cart_deals_fragment' );
