<?php
/**
 * Zola Builder element: Free Shipping — how much more the cart needs for free
 * shipping, with a bar that fills up. The amount comes from the shop's own
 * free shipping method (or is typed in), and follows the cart without a
 * reload.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Free Shipping element. */
function zola_builder_register_free_shipping_element(): void {
	zola_builder_register_element( 'zola_free_shipping', array(
		'title'   => __( 'Free Shipping', 'zola' ),
		'icon'    => 'truck-delivery',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'scripts' => array( 'zola-builder-shop' ),
		'help'    => __( 'The amount is the minimum order of the shop\'s Free shipping method, for the visitor\'s shipping zone.', 'zola' ),
		'options' => array(
			'amount' => array( 'type' => 'number', 'label' => __( 'Amount (empty uses the shop\'s free shipping method)', 'zola' ), 'default' => '', 'min' => 0, 'max' => 1000000 ),
			'left'   => array( 'type' => 'text', 'label' => __( 'Words before it is reached ({amount} is what is left)', 'zola' ), 'default' => __( 'Add {amount} more for free shipping', 'zola' ) ),
			'done'   => array( 'type' => 'text', 'label' => __( 'Words once it is reached', 'zola' ), 'default' => __( 'Your order ships free!', 'zola' ) ),
			'bar'    => array( 'type' => 'toggle', 'label' => __( 'Show the bar', 'zola' ), 'default' => '1' ),
			'empty'  => array( 'type' => 'toggle', 'label' => __( 'Show it while the cart is empty', 'zola' ), 'default' => '1' ),
		),
		'render'  => 'zola_builder_render_free_shipping',
	) );
}
add_action( 'init', 'zola_builder_register_free_shipping_element', 9 );

/** The order amount for free shipping, for the visitor's zone, or 0 when the shop has none. */
function zola_builder_free_shipping_minimum(): float {
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return 0.0;
	}
	$zones = array();
	if ( WC()->cart && WC()->customer && WC()->customer->get_shipping_country() ) {
		$packages = WC()->cart->get_shipping_packages();
		if ( $packages ) {
			$zones[] = WC_Shipping_Zones::get_zone_matching_package( reset( $packages ) );
		}
	}
	if ( ! $zones ) {
		foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
			$zones[] = new WC_Shipping_Zone( (int) $zone['id'] );
		}
		$zones[] = new WC_Shipping_Zone( 0 );
	}
	foreach ( $zones as $zone ) {
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( 'free_shipping' === $method->id && in_array( $method->get_option( 'requires' ), array( 'min_amount', 'either', 'both' ), true ) ) {
				return max( 0.0, (float) $method->get_option( 'min_amount' ) );
			}
		}
	}
	return 0.0;
}

/** What counts towards free shipping: the cart's subtotal, after its coupons, as the free shipping method counts it. */
function zola_builder_free_shipping_total(): float {
	if ( ! WC()->cart ) {
		return 0.0;
	}
	$total = (float) WC()->cart->get_displayed_subtotal();
	if ( WC()->cart->display_prices_including_tax() ) {
		$total -= (float) WC()->cart->get_discount_tax();
	}
	return max( 0.0, $total - (float) WC()->cart->get_discount_total() );
}

function zola_builder_render_free_shipping( array $atts ): string {
	if ( ! zola_builder_has_shop() ) {
		return zola_builder_no_product( 'zola-el-free-shipping' );
	}
	$minimum = '' !== $atts['amount'] ? (float) $atts['amount'] : zola_builder_free_shipping_minimum();
	if ( $minimum <= 0 ) {
		return zola_builder_dynamic_placeholder( 'zola-el-free-shipping', __( 'Set a minimum order on the shop\'s Free shipping method, or type an amount.', 'zola' ) );
	}
	$total = zola_builder_is_preview() ? $minimum * 0.6 : zola_builder_free_shipping_total();
	$left  = '' === trim( $atts['left'] ) ? __( 'Add {amount} more for free shipping', 'zola' ) : $atts['left'];
	$done  = '' === trim( $atts['done'] ) ? __( 'Your order ships free!', 'zola' ) : $atts['done'];
	zola_builder_free_shipping_use();
	return '<div class="zola-el-free-shipping' . ( '' === $atts['empty'] ? ' zola-el-free-shipping--hide-empty' : '' ) . '" data-zola-free-shipping data-min="' . esc_attr( (string) $minimum ) . '" data-left="' . esc_attr( $left ) . '" data-done="' . esc_attr( $done ) . '">' . zola_builder_free_shipping_inner( $total, $minimum, $left, $done, '' !== $atts['bar'] ) . '</div>';
}

/** The words and the bar for a cart total. */
function zola_builder_free_shipping_inner( float $total, float $minimum, string $left, string $done, bool $bar ): string {
	$reached = $total >= $minimum;
	$percent = $minimum > 0 ? min( 100, round( $total / $minimum * 100 ) ) : 100;
	$words   = $reached ? esc_html( $done ) : str_replace( '{amount}', '<strong>' . wc_price( $minimum - $total ) . '</strong>', esc_html( $left ) );
	$html    = '<p class="zola-el-free-shipping__text" aria-live="polite">' . zola_icon( $reached ? 'circle-check' : 'truck-delivery', array( 'class' => 'zola-el-free-shipping__icon' ) ) . '<span>' . wp_kses_post( $words ) . '</span></p>';
	if ( $bar ) {
		$html .= '<div class="zola-el-free-shipping__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) $percent ) . '" aria-label="' . esc_attr__( 'Towards free shipping', 'zola' ) . '"><span style="width:' . esc_attr( (string) $percent ) . '%"></span></div>';
	}
	return '<div class="zola-el-free-shipping__inner' . ( $reached ? ' is-reached' : '' ) . ( $total <= 0 ? ' is-empty' : '' ) . '">' . $html . '</div>';
}

/** Once per page: the cart's total, kept up to date by the shop's cart fragments, which the script reads. */
function zola_builder_free_shipping_use(): void {
	if ( ! has_action( 'wp_footer', 'zola_builder_free_shipping_state' ) ) {
		add_action( 'wp_footer', 'zola_builder_free_shipping_state' );
		wp_enqueue_script( 'wc-cart-fragments' );
	}
}

/** The cart's total for the free shipping bars, printed in the footer and sent with the cart fragments. */
function zola_builder_free_shipping_state(): void {
	echo zola_builder_free_shipping_state_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
}

function zola_builder_free_shipping_state_html(): string {
	$total = zola_builder_free_shipping_total();
	$format = sprintf( get_woocommerce_price_format(), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ), '{n}' );
	return '<div class="zola-cart-state" hidden data-total="' . esc_attr( (string) $total ) . '" data-format="' . esc_attr( $format ) . '" data-th="' . esc_attr( wc_get_price_thousand_separator() ) . '" data-dec="' . esc_attr( wc_get_price_decimal_separator() ) . '" data-decimals="' . absint( wc_get_price_decimals() ) . '"></div>';
}

/** The cart fragments carry the state, so the bars follow an item added without a reload. */
function zola_builder_free_shipping_fragment( array $fragments ): array {
	$fragments['div.zola-cart-state'] = zola_builder_free_shipping_state_html();
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'zola_builder_free_shipping_fragment' );
