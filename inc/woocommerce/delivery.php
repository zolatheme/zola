<?php
/**
 * Delivery times: which days the shop sends orders, until what time, and how
 * many working days it takes, set once in Zola > Shop rules
 * (inc/woocommerce/rules.php) with a window for some products of their own.
 * The Estimated Delivery element shows the dates; so does the shop's own
 * product page.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZOLA_DELIVERY_OPTION = 'zola_shop_delivery';

/** The parts of a delivery window: working days, from the day an order leaves. */
function zola_delivery_clean( array $sent ): array {
	$min = min( 365, absint( $sent['min'] ?? 0 ) );
	return array( 'min' => $min, 'max' => max( $min, min( 365, absint( $sent['max'] ?? 0 ) ) ) );
}

/**
 * The days that do not count (0 is Sunday), the shop's holidays (a date, or a
 * month and day for every year), the time after which an order leaves the next
 * day, and whether the shop's own product page shows the dates.
 *
 * @return array{off: int[], holidays: string[], cutoff: string, show: bool}
 */
function zola_delivery_settings(): array {
	return zola_delivery_clean_settings( (array) get_option( ZOLA_DELIVERY_OPTION, array( 'off' => array( 0, 6 ), 'cutoff' => '14:00', 'show' => true ) ) );
}

/** Clean what was sent or stored. A week needs a day that counts. */
function zola_delivery_clean_settings( array $sent ): array {
	$off      = array_values( array_intersect( range( 0, 6 ), array_map( 'intval', array_filter( (array) ( $sent['off'] ?? array() ), 'is_numeric' ) ) ) );
	$holidays = is_array( $sent['holidays'] ?? null ) ? $sent['holidays'] : preg_split( '/[\s,]+/', (string) ( $sent['holidays'] ?? '' ) );
	$holidays = array_filter( array_map( 'strval', $holidays ), static fn( string $day ): bool => (bool) preg_match( '/^(\d{4}-)?(\d{2})-(\d{2})$/', $day, $part ) && checkdate( (int) $part[2], (int) $part[3], '' === $part[1] ? 2024 : (int) $part[1] ) );
	$cutoff   = (string) ( $sent['cutoff'] ?? '' );
	sort( $holidays );
	return array(
		'off'      => count( $off ) < 7 ? $off : array( 0, 6 ),
		'holidays' => array_slice( array_values( array_unique( $holidays ) ), 0, 200 ),
		'cutoff'   => preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $cutoff ) ? $cutoff : '',
		'show'     => ! empty( $sent['show'] ),
	);
}

/** Keep them. */
function zola_delivery_store( array $sent ): void {
	update_option( ZOLA_DELIVERY_OPTION, zola_delivery_clean_settings( $sent ), true );
	zola_rules_turned();
}

/** How long a product takes: the first window for it. Nothing for what is not sent, or cannot be bought now. */
function zola_delivery_window( WC_Product $product ): ?array {
	return $product->is_virtual() || ! $product->is_in_stock() ? null : zola_rule_for( 'delivery', $product );
}
