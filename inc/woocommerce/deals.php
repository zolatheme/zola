<?php
/**
 * Quantity deals: a product can cost less each when more are bought ("3 or
 * more: 10% off"). The tiers are set on the product (Product data > General)
 * and applied in the cart, so the price paid is always the shop's own
 * calculation. Products with choices count every choice together.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A product's deal tiers, quantity => percent off, smallest quantity first.
 * A product choice (variation) uses its product's tiers.
 *
 * @return array<int, float>
 */
function zola_deal_tiers( WC_Product $product ): array {
	$owner = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
	$tiers = $owner ? $owner->get_meta( '_zola_deal_tiers' ) : array();
	return is_array( $tiers ) ? zola_deal_clean_tiers( $tiers ) : array();
}

/** Keep only sensible tiers: 2 to 999 pieces, more than 0 and less than 100 percent off. */
function zola_deal_clean_tiers( array $tiers ): array {
	$clean = array();
	foreach ( $tiers as $quantity => $percent ) {
		$quantity = (int) $quantity;
		$percent  = round( (float) $percent, 2 );
		if ( $quantity >= 2 && $quantity <= 999 && $percent > 0 && $percent < 100 ) {
			$clean[ $quantity ] = $percent;
		}
	}
	ksort( $clean );
	return $clean;
}

/** Tiers from the lines typed on the product: "3 = 10" means 10% off each from 3 pieces. */
function zola_deal_parse_tiers( string $text ): array {
	$tiers = array();
	foreach ( preg_split( '/\R/', $text ) as $line ) {
		if ( preg_match( '/^\s*(\d+)\s*[=:]\s*(\d+(?:[.,]\d+)?)\s*%?\s*$/', $line, $match ) ) {
			$tiers[ (int) $match[1] ] = (float) str_replace( ',', '.', $match[2] );
		}
	}
	return zola_deal_clean_tiers( $tiers );
}

/** The percent off for a quantity: the best tier reached, or 0. */
function zola_deal_percent( array $tiers, int $quantity ): float {
	$percent = 0.0;
	foreach ( $tiers as $from => $off ) {
		if ( $quantity >= $from ) {
			$percent = $off;
		}
	}
	return $percent;
}

/** The next tier above a quantity: array( quantity, percent ), or null at the top. */
function zola_deal_next( array $tiers, int $quantity ): ?array {
	foreach ( $tiers as $from => $off ) {
		if ( $quantity < $from ) {
			return array( $from, $off );
		}
	}
	return null;
}

/** How many of a product (all its choices together) are in the cart. */
function zola_deal_quantity_in_cart( int $product_id ): int {
	if ( ! WC()->cart ) {
		return 0;
	}
	$count = 0;
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( (int) $item['product_id'] === $product_id ) {
			$count += (int) $item['quantity'];
		}
	}
	return $count;
}

/** The field on the product: Product data > General. */
function zola_deal_product_field(): void {
	global $product_object;
	$tiers = $product_object instanceof WC_Product ? zola_deal_tiers( $product_object ) : array();
	$lines = array();
	foreach ( $tiers as $quantity => $percent ) {
		$lines[] = $quantity . ' = ' . wc_format_localized_decimal( $percent );
	}
	echo '<div class="options_group show_if_simple show_if_variable">';
	woocommerce_wp_textarea_input( array(
		'id'          => '_zola_deal_tiers_text',
		'label'       => __( 'Quantity deals', 'zola' ),
		'placeholder' => "3 = 10\n6 = 15",
		'description' => __( 'One per line: how many, then the percent off each. "3 = 10" takes 10 percent off every piece when 3 or more are bought.', 'zola' ),
		'desc_tip'    => true,
		'value'       => implode( "\n", $lines ),
		'rows'        => 3,
	) );
	echo '</div>';
}
add_action( 'woocommerce_product_options_pricing', 'zola_deal_product_field' );

/** Save the field with the product. WooCommerce checks the nonce and the right to edit before this runs. */
function zola_deal_save_product( WC_Product $product ): void {
	if ( ! isset( $_POST['_zola_deal_tiers_text'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by WooCommerce before woocommerce_admin_process_product_object.
		return;
	}
	$tiers = zola_deal_parse_tiers( sanitize_textarea_field( wp_unslash( $_POST['_zola_deal_tiers_text'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- As above.
	if ( $tiers ) {
		$product->update_meta_data( '_zola_deal_tiers', $tiers );
	} else {
		$product->delete_meta_data( '_zola_deal_tiers' );
	}
}
add_action( 'woocommerce_admin_process_product_object', 'zola_deal_save_product' );

/**
 * Apply the deals in the cart. The price comes fresh from the product every
 * time, so a cart calculated twice is never discounted twice.
 */
function zola_deal_apply_to_cart( WC_Cart $cart ): void {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}
	foreach ( $cart->get_cart() as $key => $item ) {
		$product = $item['data'] ?? null;
		if ( ! $product instanceof WC_Product ) {
			continue;
		}
		$tiers = zola_deal_tiers( $product );
		if ( ! $tiers ) {
			continue;
		}
		$fresh   = wc_get_product( $product->get_id() );
		$base    = $fresh ? (float) $fresh->get_price() : (float) $product->get_price();
		$percent = zola_deal_percent( $tiers, zola_deal_quantity_in_cart( (int) $item['product_id'] ) );
		$cart->cart_contents[ $key ]['zola_deal'] = $percent ? array( 'base' => $base, 'percent' => $percent ) : null;
		$product->set_price( $percent ? wc_format_decimal( $base * ( 1 - $percent / 100 ), wc_get_price_decimals() ) : $base );
	}
}
add_action( 'woocommerce_before_calculate_totals', 'zola_deal_apply_to_cart', 20 );

/** In the cart, a line with a deal shows the price before it struck through. */
function zola_deal_cart_item_price( string $price, array $item ): string {
	if ( empty( $item['zola_deal']['percent'] ) || ! ( $item['data'] ?? null ) instanceof WC_Product ) {
		return $price;
	}
	$before = wc_get_price_to_display( $item['data'], array( 'price' => $item['zola_deal']['base'] ) );
	return wc_format_sale_price( $before, wc_get_price_to_display( $item['data'] ) );
}
add_filter( 'woocommerce_cart_item_price', 'zola_deal_cart_item_price', 10, 2 );

/** The deal is worked out again on every request: never keep it in the visitor's session. */
function zola_deal_session_item( array $item ): array {
	unset( $item['zola_deal'] );
	return $item;
}
add_filter( 'woocommerce_get_cart_item_from_session', 'zola_deal_session_item' );

/** The price of one piece at a quantity, as the shop displays prices (with or without tax). */
function zola_deal_display_price( WC_Product $product, float $percent ): float {
	return (float) wc_get_price_to_display( $product, array( 'price' => (float) $product->get_price() * ( 1 - $percent / 100 ) ) );
}
