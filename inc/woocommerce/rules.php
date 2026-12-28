<?php
/**
 * Shop rules: what the owner sets once for many products (Zola > Shop rules):
 * discounts, how many can be ordered, delivery times and badges. This file
 * holds what the four share: where they are kept, which products a rule is for
 * and when it runs. Each kind has a file of its own beside this one.
 *
 * They are data of the shop, so they live in the option zola_shop_rules and not
 * in the theme's settings: kind => list of rules, in the order they are asked.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZOLA_RULES_OPTION = 'zola_shop_rules';

/** The kinds of rules: kind => the function that cleans the parts of its own. */
function zola_rule_kinds(): array {
	return array(
		'deals'      => 'zola_deal_clean',
		'quantities' => 'zola_quantity_clean',
		'delivery'   => 'zola_delivery_clean',
		'badges'     => 'zola_badge_clean',
	);
}

/** What a rule can name: "product", or a taxonomy of products => its label. */
function zola_rule_targets(): array {
	$targets = array( 'product' => __( 'Products', 'zola' ) );
	foreach ( array(
		'product_cat'            => __( 'Categories', 'zola' ),
		'product_tag'            => __( 'Tags', 'zola' ),
		'product_brand'          => __( 'Brands', 'zola' ),
		'product_shipping_class' => __( 'Shipping classes', 'zola' ),
	) as $taxonomy => $label ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			$targets[ $taxonomy ] = $label;
		}
	}
	return $targets;
}

/* ---------- keeping them ---------- */

/** The rules of one kind, on or off, in their order. */
function zola_rules( string $kind ): array {
	$all = get_option( ZOLA_RULES_OPTION, array() );
	return is_array( $all[ $kind ] ?? null ) ? $all[ $kind ] : array();
}

/** Keep the rules of one kind, and let everything that shows prices know. */
function zola_rules_store( string $kind, array $rules ): void {
	$all          = (array) get_option( ZOLA_RULES_OPTION, array() );
	$all[ $kind ] = array_values( $rules );
	update_option( ZOLA_RULES_OPTION, array_filter( $all ), true );
	zola_rules_turned();
}

/**
 * A whole, sensible rule from what was sent or stored.
 *
 * @param string $kind The kind of rule.
 * @param array  $sent Its fields, unslashed.
 */
function zola_rule_clean( string $kind, array $sent ): array {
	$when = static fn( mixed $value ): string => is_string( $value ) && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) && strtotime( $value ) ? $value : '';
	$id   = is_string( $sent['id'] ?? null ) && preg_match( '/^[a-z0-9]{8}$/', $sent['id'] ) ? $sent['id'] : strtolower( wp_generate_password( 8, false ) );
	$days = array_values( array_intersect( range( 0, 6 ), array_map( 'intval', array_filter( (array) ( $sent['days'] ?? array() ), 'is_numeric' ) ) ) );
	return array(
		'id'    => $id,
		'on'    => ! empty( $sent['on'] ),
		'name'  => mb_substr( sanitize_text_field( is_string( $sent['name'] ?? null ) ? $sent['name'] : '' ), 0, 120 ),
		'in'    => zola_rule_clean_targets( $sent['in'] ?? array() ),
		'out'   => zola_rule_clean_targets( $sent['out'] ?? array() ),
		'from'  => $when( $sent['from'] ?? '' ),
		'until' => $when( $sent['until'] ?? '' ),
		'days'  => 7 === count( $days ) ? array() : $days,
	) + ( zola_rule_kinds()[ $kind ] )( $sent );
}

/** Products and terms by their numbers: "product" or taxonomy => ids; what names nothing is left out. */
function zola_rule_clean_targets( mixed $sent ): array {
	$clean = array();
	foreach ( array_keys( zola_rule_targets() ) as $target ) {
		$ids = array_filter( (array) ( is_array( $sent ) ? $sent[ $target ] ?? array() : array() ), 'is_numeric' );
		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 500 );
		if ( $ids ) {
			$clean[ $target ] = $ids;
		}
	}
	return $clean;
}

/* ---------- when a rule runs ---------- */

/** Whether a rule is on now: turned on, between its dates, on one of its weekdays. All in the site's time. */
function zola_rule_live( array $rule, ?DateTimeImmutable $now = null ): bool {
	$now = $now ?? current_datetime();
	$at  = $now->format( 'Y-m-d\TH:i' );
	return $rule['on']
		&& ( '' === $rule['from'] || $at >= $rule['from'] )
		&& ( '' === $rule['until'] || $at < $rule['until'] )
		&& ( ! $rule['days'] || in_array( (int) $now->format( 'w' ), $rule['days'], true ) );
}

/** The rules of a kind that run now. Prices ask often, so the answer is kept until the rules or the minute change. */
function zola_rules_live( string $kind ): array {
	static $kept = array();
	$rules = zola_rules( $kind );
	if ( ! $rules ) {
		return array();
	}
	$minute = intdiv( time(), 60 );
	if ( ( $kept[ $kind ][0] ?? null ) !== $minute || $kept[ $kind ][1] !== $rules ) {
		$kept[ $kind ] = array( $minute, $rules, array_values( array_filter( $rules, 'zola_rule_live' ) ) );
	}
	return $kept[ $kind ][2];
}

/** When the next rule starts or ends, as a timestamp, or 0. A rule with weekdays may turn at any midnight. */
function zola_rules_next_turn(): int {
	$zone  = wp_timezone();
	$now   = time();
	$turns = array();
	foreach ( array_keys( zola_rule_kinds() ) as $kind ) {
		foreach ( zola_rules( $kind ) as $rule ) {
			if ( ! $rule['on'] ) {
				continue;
			}
			foreach ( array_filter( array( $rule['from'], $rule['until'] ) ) as $date ) {
				$turns[] = ( new DateTimeImmutable( $date, $zone ) )->getTimestamp();
			}
			if ( $rule['days'] ) {
				$turns[] = ( new DateTimeImmutable( 'tomorrow', $zone ) )->getTimestamp();
			}
		}
	}
	$turns = array_filter( $turns, static fn( int $turn ): bool => $turn > $now );
	return $turns ? min( $turns ) : 0;
}

/** Prices and badges look different now: empty the page cache, and come back when the next rule starts or ends. */
function zola_rules_turned(): void {
	do_action( 'litespeed_purge_all', 'zola shop rules' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
	wp_clear_scheduled_hook( 'zola_rules_turn' );
	$next = zola_rules_next_turn();
	if ( $next ) {
		wp_schedule_single_event( $next, 'zola_rules_turn' );
	}
}
add_action( 'zola_rules_turn', 'zola_rules_turned' );

/* ---------- which products it is for ---------- */

/** Whether a rule is for a product: one it names (every product when it names none), and none it leaves out. */
function zola_rule_fits( array $rule, WC_Product $product ): bool {
	return ( ! $rule['in'] || zola_rule_names( $rule['in'], $product ) ) && ! ( $rule['out'] && zola_rule_names( $rule['out'], $product ) );
}

/** Whether products and terms name a product: itself, the product it is a choice of, or a term it is in (or under). */
function zola_rule_names( array $targets, WC_Product $product ): bool {
	$owner = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	foreach ( $targets as $target => $ids ) {
		if ( 'product' === $target ) {
			if ( array_intersect( array( $owner, $product->get_id() ), zola_with_translations( 'post', $ids ) ) ) {
				return true;
			}
			continue;
		}
		$terms = 'product_shipping_class' === $target ? array_filter( array( $product->get_shipping_class_id() ) ) : wc_get_product_term_ids( $owner, $target );
		if ( is_taxonomy_hierarchical( $target ) ) {
			foreach ( $terms as $term ) {
				$terms = array_merge( $terms, get_ancestors( $term, $target, 'taxonomy' ) );
			}
		}
		if ( $terms && array_intersect( $terms, zola_with_translations( 'term', $ids ) ) ) {
			return true;
		}
	}
	return false;
}

/** The first rule of a kind that runs now and is for a product, or null. */
function zola_rule_for( string $kind, WC_Product $product ): ?array {
	foreach ( zola_rules_live( $kind ) as $rule ) {
		if ( zola_rule_fits( $rule, $product ) ) {
			return $rule;
		}
	}
	return null;
}

/**
 * Products a rule is for that visitors can see, newest first.
 *
 * @return int[]
 */
function zola_rule_products( array $rule, int $limit ): array {
	$args  = array( 'status' => 'publish', 'visibility' => 'catalog', 'limit' => $limit, 'return' => 'ids', 'orderby' => 'date', 'order' => 'DESC' );
	$found = $rule['in'] ? array() : wc_get_products( $args );
	foreach ( $rule['in'] as $target => $ids ) {
		if ( 'product' === $target ) {
			$found = array_merge( $found, wc_get_products( array( 'include' => $ids ) + $args ) );
			continue;
		}
		$found = array_merge( $found, wc_get_products( array( 'tax_query' => array( array( 'taxonomy' => $target, 'terms' => zola_with_translations( 'term', $ids ) ) ) ) + $args ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- The terms a rule names; a short list.
	}
	$found = array_values( array_unique( $found ) );
	if ( $rule['out'] ) {
		$found = array_values( array_filter( $found, static function ( int $id ) use ( $rule ): bool {
			$product = wc_get_product( $id );
			return $product && ! zola_rule_names( $rule['out'], $product );
		} ) );
	}
	return array_slice( $found, 0, $limit );
}

/* ---------- on the shop's own product page ---------- */

/**
 * What the rules add to the shop's own product page, as elements: the offers
 * and quantity prices above the buy button, the delivery dates below it. A
 * product page made in Zola Builder has those elements where its maker put them.
 *
 * @param string $place above or below.
 */
function zola_rules_on_product( WC_Product $product, string $place ): string {
	if ( 'off' !== zola_catalog_mode() ) {
		return '';
	}
	if ( 'above' === $place ) {
		return ( zola_deal_offers( $product ) ? '[zola_product_offers]' : '' ) . ( zola_deal_shows_tiers( $product ) ? '[zola_product_deal_tiers pick="1"]' : '' );
	}
	return zola_delivery_settings()['show'] && zola_delivery_window( $product ) ? '[zola_estimated_delivery source="shop"]' : '';
}

/** Print them. */
function zola_rules_print_on_product( string $place ): void {
	global $product;
	if ( $product instanceof WC_Product && is_product() ) {
		echo zola_builder_render_html( zola_rules_on_product( $product, $place ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elements escape their own output.
	}
}
add_action( 'woocommerce_single_product_summary', static fn() => zola_rules_print_on_product( 'above' ), 25 );
add_action( 'woocommerce_single_product_summary', static fn() => zola_rules_print_on_product( 'below' ), 35 );

/** Their styles and scripts, in the head. */
function zola_rules_product_assets(): void {
	$product = is_product() && ! zola_site_template_id( 'product' ) ? wc_get_product( get_queried_object_id() ) : null;
	$content = $product ? zola_rules_on_product( $product, 'above' ) . zola_rules_on_product( $product, 'below' ) : '';
	if ( '' !== $content ) {
		zola_builder_enqueue_used( $content );
	}
}
add_action( 'wp_enqueue_scripts', 'zola_rules_product_assets', 11 );
