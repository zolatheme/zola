<?php
/**
 * How many of a product can be ordered: at least, at most, and in packs of so
 * many. Set in Zola > Shop rules (inc/woocommerce/rules.php); the first rule
 * for a product counts, and a product's choices follow the product's.
 *
 * The shop's own quantity fields, its buttons in lists and its cart and
 * checkout blocks read the limits from the product. What reaches the cart in
 * another way is checked when it is added, changed and paid for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The parts of a quantity rule. Packs decide: the least and the most are whole packs. 0 is no limit. */
function zola_quantity_clean( array $sent ): array {
	$number = static fn( string $key ): int => min( 9999, absint( $sent[ $key ] ?? 0 ) );
	$step   = max( 1, $number( 'step' ) );
	$min    = (int) ceil( $number( 'min' ) / $step ) * $step;
	$max    = intdiv( $number( 'max' ), $step ) * $step;
	return array( 'min' => $min, 'max' => $max && $max < max( $min, $step ) ? max( $min, $step ) : $max, 'step' => $step );
}

/** The limits of a product: min, max (0 for none) and step, or null when no rule is for it. */
function zola_quantity_limits( WC_Product $product ): ?array {
	if ( $product->is_sold_individually() ) {
		return null;
	}
	$rule = zola_rule_for( 'quantities', $product );
	return $rule ? array( 'min' => max( 1, $rule['min'], $rule['step'] ), 'max' => $rule['max'], 'step' => $rule['step'] ) : null;
}

/** The least that can be ordered. A field that may be 0 (in the cart, or for one of a group) stays so. */
function zola_quantity_min( $min, $product ) {
	$limits = $min && $product instanceof WC_Product ? zola_quantity_limits( $product ) : null;
	return $limits ? max( $min, $limits['min'] ) : $min;
}
add_filter( 'woocommerce_quantity_input_min', 'zola_quantity_min', 10, 2 );

/** The most, within what is in stock. */
function zola_quantity_max( $max, $product ) {
	$limits = $product instanceof WC_Product ? zola_quantity_limits( $product ) : null;
	if ( ! $limits ) {
		return $max;
	}
	$most = $max > 0 && $limits['max'] ? min( $max, $limits['max'] ) : ( $limits['max'] ? $limits['max'] : $max );
	return $most > 0 ? max( $limits['step'], intdiv( (int) $most, $limits['step'] ) * $limits['step'] ) : $most;
}
add_filter( 'woocommerce_quantity_input_max', 'zola_quantity_max', 10, 2 );

/** In packs of so many. */
function zola_quantity_step( $step, $product ) {
	$limits = $product instanceof WC_Product ? zola_quantity_limits( $product ) : null;
	return $limits ? $limits['step'] : $step;
}
add_filter( 'woocommerce_quantity_input_step', 'zola_quantity_step', 10, 2 );

/** A button in a list adds the least that can be ordered. */
function zola_quantity_list_button( array $args, WC_Product $product ): array {
	$limits = zola_quantity_limits( $product );
	return $limits ? array( 'quantity' => $limits['min'] ) + $args : $args;
}
add_filter( 'woocommerce_loop_add_to_cart_args', 'zola_quantity_list_button', 10, 2 );

/** And so does its link, for a visitor without the shop's script. */
function zola_quantity_list_link( string $url, WC_Product $product ): string {
	$limits = str_contains( $url, 'add-to-cart=' ) ? zola_quantity_limits( $product ) : null;
	return $limits && $limits['min'] > 1 ? add_query_arg( 'quantity', $limits['min'], $url ) : $url;
}
add_filter( 'woocommerce_product_add_to_cart_url', 'zola_quantity_list_link', 10, 2 );

/**
 * What is wrong with ordering so many, in words, or ''.
 *
 * @param WC_Product $product The product, or the choice of it on the line.
 * @param float      $line    How many of it.
 * @param float      $all     How many with the product's other choices, which the most is counted over.
 */
function zola_quantity_wrong( WC_Product $product, float $line, float $all ): string {
	$limits = zola_quantity_limits( $product );
	$name   = wp_strip_all_tags( $product->get_name() );
	if ( ! $limits || $line <= 0 ) {
		return '';
	}
	if ( $limits['max'] && $all > $limits['max'] ) {
		/* translators: 1: a product's name, 2: how many. */
		return sprintf( __( 'You can order at most %2$s of %1$s.', 'zola' ), $name, number_format_i18n( $limits['max'] ) );
	}
	if ( $line < $limits['min'] ) {
		/* translators: 1: a product's name, 2: how many. */
		return sprintf( __( 'You need to order at least %2$s of %1$s.', 'zola' ), $name, number_format_i18n( $limits['min'] ) );
	}
	if ( $limits['step'] > 1 && fmod( $line, $limits['step'] ) > 0 ) {
		/* translators: 1: a product's name, 2: how many. */
		return sprintf( __( '%1$s is sold in packs of %2$s.', 'zola' ), $name, number_format_i18n( $limits['step'] ) );
	}
	return '';
}

/** How many of a product, and of one choice of it, the cart holds; a line can be left out. */
function zola_quantity_in_cart( int $product_id, int $variation_id, string $except = '' ): array {
	$line = 0.0;
	$all  = 0.0;
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $key => $item ) {
		if ( $key === $except || (int) $item['product_id'] !== $product_id || ! empty( $item['zola_gift'] ) ) {
			continue;
		}
		$all  += (float) $item['quantity'];
		$line += (int) $item['variation_id'] === $variation_id ? (float) $item['quantity'] : 0;
	}
	return array( $line, $all );
}

/** Adding to the cart: with what is there already, it has to be an amount that can be ordered. */
function zola_quantity_check_add( bool $fine, int $product_id, $quantity, $variation_id = 0 ): bool {
	$product = $fine ? wc_get_product( $variation_id ? $variation_id : $product_id ) : null;
	if ( ! $product ) {
		return $fine;
	}
	// A list's button sends the number of a choice as if it were the product.
	$owner = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$wrong = zola_quantity_wrong( $product, ...array_map( static fn( float $there ): float => $there + (float) $quantity, zola_quantity_in_cart( $owner, $product->get_parent_id() ? $product->get_id() : 0 ) ) );
	if ( '' !== $wrong ) {
		wc_add_notice( esc_html( $wrong ), 'error' );
	}
	return '' === $wrong;
}
add_filter( 'woocommerce_add_to_cart_validation', 'zola_quantity_check_add', 10, 4 );

/** Changing a line of the cart. */
function zola_quantity_check_change( bool $fine, string $key, array $item, $quantity ): bool {
	if ( ! $fine || $quantity <= 0 || ! empty( $item['zola_gift'] ) ) {
		return $fine;
	}
	$others = zola_quantity_in_cart( (int) $item['product_id'], (int) $item['variation_id'], $key )[1];
	$wrong  = zola_quantity_wrong( $item['data'], (float) $quantity, $others + (float) $quantity );
	if ( '' !== $wrong ) {
		wc_add_notice( esc_html( $wrong ), 'error' );
	}
	return '' === $wrong;
}
add_filter( 'woocommerce_update_cart_validation', 'zola_quantity_check_change', 10, 4 );

/** What is wrong with the cart as it is, one line for each product. */
function zola_quantity_cart_errors(): array {
	$errors = array();
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
		if ( empty( $item['zola_gift'] ) && $item['data'] instanceof WC_Product ) {
			$errors[] = zola_quantity_wrong( $item['data'], (float) $item['quantity'], zola_quantity_in_cart( (int) $item['product_id'], (int) $item['variation_id'] )[1] );
		}
	}
	return array_values( array_unique( array_filter( $errors ) ) );
}

/** The cart and checkout pages say it, and no order is taken until it is right. */
function zola_quantity_check_cart(): void {
	foreach ( zola_quantity_cart_errors() as $error ) {
		if ( ! wc_has_notice( esc_html( $error ), 'error' ) ) {
			wc_add_notice( esc_html( $error ), 'error' );
		}
	}
}
add_action( 'woocommerce_check_cart_items', 'zola_quantity_check_cart' );

/** The same for the cart and checkout blocks. */
function zola_quantity_check_blocks( WP_Error $errors ): void {
	foreach ( zola_quantity_cart_errors() as $index => $error ) {
		$errors->add( 'zola_quantity_' . $index, esc_html( $error ) );
	}
}
add_action( 'woocommerce_store_api_cart_errors', 'zola_quantity_check_blocks' );
