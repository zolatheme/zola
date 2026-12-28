<?php
/**
 * Zola Builder — display conditions: when an element is shown.
 *
 * Every element has the option "show_if", a sentence of checks joined by "and"
 * and "or":
 *
 *   visitor in and role is customer or price less 500
 *
 * Each check names what is looked at, how, and the value it is held against
 * when it needs one. "and" binds first, so the sentence is a list of groups of
 * which one has to be met as a whole. An element whose sentence is not met is
 * left out of the page, so nothing of it reaches the visitor; the editor always
 * shows it.
 *
 * The checks about a product look at the one shown: the page's own, or each
 * card's in a list. Without a product they are not met.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What can be checked: name => label, ways (name => label), value and met.
 *
 * "value" is an option field that says what the check is held against, or null
 * when a way needs none. "met" gets the way and the value and answers. "item"
 * marks checks about what is shown, which the editor can answer as well.
 */
function zola_builder_condition_kinds(): array {
	// Kept for each language: the page and the editor around it can have one of their own.
	static $made = array();
	$locale      = determine_locale();
	if ( isset( $made[ $locale ] ) ) {
		return $made[ $locale ];
	}
	$is    = array( 'is' => __( 'is', 'zola' ), 'not' => __( 'is not', 'zola' ) );
	$there = array( 'some' => __( 'are there', 'zola' ), 'none' => __( 'are not there', 'zola' ) );
	$one   = static fn( string $way, bool $same ): bool => ( 'is' === $way ) === $same;
	$pick  = static fn( array $choices ): array => array( 'type' => 'select', 'choices' => $choices, 'default' => (string) array_key_first( $choices ) );

	$roles = array();
	foreach ( wp_roles()->get_names() as $role => $name ) {
		$roles[ $role ] = translate_user_role( $name );
	}
	$kinds = array(
		'visitor' => array(
			'label' => __( 'Visitor', 'zola' ),
			'ways'  => array( 'in' => __( 'is signed in', 'zola' ), 'out' => __( 'is not signed in', 'zola' ) ),
			'met'   => static fn( string $way ): bool => ( 'in' === $way ) === is_user_logged_in(),
		),
		'role'    => array(
			'label' => __( 'Role', 'zola' ),
			'ways'  => $is,
			'value' => $pick( $roles ),
			'met'   => static fn( string $way, string $value ): bool => $one( $way, in_array( $value, (array) wp_get_current_user()->roles, true ) ),
		),
		// The site's time, compared as written (YYYY-MM-DDTHH:MM).
		'date'    => array(
			'label' => __( 'Date', 'zola' ),
			'ways'  => array( 'from' => __( 'is on or after', 'zola' ), 'until' => __( 'is before', 'zola' ) ),
			'value' => array( 'type' => 'datetime' ),
			'met'   => static fn( string $way, string $value ): bool => ( 'from' === $way ) === ( current_datetime()->format( 'Y-m-d\TH:i' ) >= $value ),
		),
	);

	if ( function_exists( 'pll_languages_list' ) ) {
		$codes = (array) pll_languages_list( array( 'fields' => 'slug' ) );
		$names = (array) pll_languages_list( array( 'fields' => 'name' ) );
		if ( $codes && count( $codes ) === count( $names ) ) {
			$kinds['language'] = array(
				'label' => __( 'Language', 'zola' ),
				'ways'  => $is,
				'value' => $pick( array_combine( array_map( 'strval', $codes ), array_map( 'strval', $names ) ) ),
				'met'   => static fn( string $way, string $value ): bool => $one( $way, pll_current_language( 'slug' ) === $value ),
			);
		}
	}

	if ( zola_builder_has_shop() ) {
		$kinds += array_map( static fn( array $kind ): array => $kind + array( 'item' => true ), zola_builder_product_conditions( $is, $there, $one, $pick ) );
	}

	/**
	 * Filters what display conditions can check.
	 *
	 * @param array $kinds Name => label, ways, value, met and item.
	 */
	$made[ $locale ] = (array) apply_filters( 'zola_builder_condition_kinds', $kinds );
	return $made[ $locale ];
}

/** What can be checked about a product. */
function zola_builder_product_conditions( array $is, array $there, callable $one, callable $pick ): array {
	// Answers for the product shown; without one, no check is met.
	$product = static function ( callable $met ): callable {
		return static function ( string $way, string $value = '' ) use ( $met ): bool {
			$shown = zola_builder_product();
			return $shown && $met( $shown, $way, $value );
		};
	};
	$kinds = array(
		'stock'    => array(
			'label' => __( 'Stock', 'zola' ),
			'ways'  => $is,
			'value' => $pick( array( 'instock' => __( 'In stock', 'zola' ), 'outofstock' => __( 'Out of stock', 'zola' ), 'onbackorder' => __( 'On backorder', 'zola' ) ) ),
			'met'   => $product( static fn( WC_Product $shown, string $way, string $value ): bool => $one( $way, $shown->get_stock_status() === $value ) ),
		),
		'price'    => array(
			'label' => __( 'Price', 'zola' ),
			'ways'  => array( 'less' => __( 'is less than', 'zola' ), 'more' => __( 'is more than', 'zola' ) ),
			'value' => array( 'type' => 'amount' ),
			'met'   => $product( static function ( WC_Product $shown, string $way, string $value ): bool {
				$price = (string) $shown->get_price();
				return '' !== $price && ( 'less' === $way ? (float) $price < (float) $value : (float) $price > (float) $value );
			} ),
		),
		'sale'     => array(
			'label' => __( 'Discount', 'zola' ),
			'ways'  => array( 'some' => __( 'is on now', 'zola' ), 'none' => __( 'is not on', 'zola' ) ),
			'met'   => $product( static fn( WC_Product $shown, string $way ): bool => ( 'some' === $way ) === $shown->is_on_sale() ),
		),
		'product'  => array(
			'label' => __( 'Product type', 'zola' ),
			'ways'  => $is,
			'value' => $pick( array_map( 'strval', wc_get_product_types() ) ),
			'met'   => $product( static fn( WC_Product $shown, string $way, string $value ): bool => $one( $way, $shown->get_type() === $value ) ),
		),
	);
	foreach ( array( 'product_cat' => __( 'Product category', 'zola' ), 'product_tag' => __( 'Product tag', 'zola' ), 'product_brand' => __( 'Product brand', 'zola' ) ) as $taxonomy => $label ) {
		$terms = taxonomy_exists( $taxonomy ) ? get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 500, 'fields' => 'id=>name' ) ) : array();
		if ( is_array( $terms ) && $terms ) {
			$kinds[ substr( $taxonomy, 8 ) ] = array(
				'label' => $label,
				'ways'  => $is,
				'value' => $pick( array_map( static fn( string $name ): string => html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $terms ) ),
				// A product in a category below it counts too.
				'met'   => $product( static function ( WC_Product $shown, string $way, string $value ) use ( $one, $taxonomy ): bool {
					$id    = $shown->get_parent_id() ? $shown->get_parent_id() : $shown->get_id();
					$below = is_taxonomy_hierarchical( $taxonomy ) ? (array) get_term_children( (int) $value, $taxonomy ) : array();
					return $one( $way, has_term( array( (int) $value, ...array_map( 'intval', $below ) ), $taxonomy, $id ) );
				} ),
			);
		}
	}
	return $kinds + array(
		'related' => array(
			'label' => __( 'Related products', 'zola' ),
			'ways'  => $there,
			'met'   => $product( static fn( WC_Product $shown, string $way ): bool => ( 'some' === $way ) === (bool) wc_get_related_products( $shown->get_id(), 1, $shown->get_upsell_ids() ) ),
		),
		'upsells' => array(
			'label' => __( 'Up-sells', 'zola' ),
			'ways'  => $there,
			'met'   => $product( static fn( WC_Product $shown, string $way ): bool => ( 'some' === $way ) === (bool) $shown->get_upsell_ids() ),
		),
	);
}

/**
 * The checks in a sentence, as groups of which one has to be met as a whole.
 *
 * A check still without its value is left out. One the site does not know (now),
 * such as a role that was removed or the stock while the shop is off, stays and
 * is not met: dropping it would show the element to everyone.
 *
 * @return array<int, array<int, array{kind: string, way: string, value: string}>>
 */
function zola_builder_read_conditions( string $sentence ): array {
	$kinds  = zola_builder_condition_kinds();
	$groups = array();
	foreach ( preg_split( '/\s+or\s+/', trim( $sentence ) ) as $part ) {
		$group = array();
		foreach ( preg_split( '/\s+and\s+/', $part ) as $check ) {
			if ( ! preg_match( '/^\s*([a-z_]+)\s+([a-z]+)(?:\s+([^\s"\'<>&\\\\]+))?\s*$/u', $check, $words ) ) {
				continue;
			}
			$value = $words[3] ?? '';
			$field = $kinds[ $words[1] ]['value'] ?? null;
			if ( $field && ( '' === $value || ( 'select' !== $field['type'] && '' === zola_builder_sanitize_value( $field, $value ) ) ) ) {
				continue;
			}
			$group[] = array( 'kind' => $words[1], 'way' => $words[2], 'value' => $value );
		}
		if ( $group ) {
			$groups[] = $group;
		}
	}
	return $groups;
}

/** A sentence as it is stored: whole checks, written the one way. */
function zola_builder_clean_conditions( string $sentence ): string {
	return implode( ' or ', array_map(
		static fn( array $group ): string => implode( ' and ', array_map( static fn( array $check ): string => trim( implode( ' ', $check ) ), $group ) ),
		zola_builder_read_conditions( $sentence )
	) );
}

/**
 * Whether an element is shown on this request.
 *
 * @param array $atts   The element's clean options.
 * @param bool  $editor In the editor only the checks about what is shown are answered; the others count as met.
 */
function zola_builder_conditions_met( array $atts, bool $editor = false ): bool {
	$sentence = (string) ( $atts['show_if'] ?? '' );
	$groups   = '' === $sentence ? array() : zola_builder_read_conditions( $sentence );
	$kinds    = $groups ? zola_builder_condition_kinds() : array();
	$met      = ! $groups;
	foreach ( $groups as $group ) {
		$whole = true;
		foreach ( $group as $check ) {
			$kind  = $kinds[ $check['kind'] ] ?? array();
			$whole = $whole && ( $editor && empty( $kind['item'] ) || isset( $kind['ways'][ $check['way'] ] ) && $kind['met']( $check['way'], $check['value'] ) );
		}
		$met = $met || $whole;
	}
	if ( $editor ) {
		return $met;
	}

	/**
	 * Filters whether an element is shown on this request.
	 *
	 * @param bool  $met  Whether the element's own conditions are met.
	 * @param array $atts The element's clean options.
	 */
	return (bool) apply_filters( 'zola_builder_conditions_met', $met, $atts );
}

/** The sentence for the five options that said this before 2026-12-28, which stored pages may still have. */
function zola_builder_former_conditions( array $atts ): array {
	$checks = array(
		'show_to'    => 'visitor %s',
		'show_role'  => 'role is %s',
		'show_from'  => 'date from %s',
		'show_until' => 'date until %s',
		'show_lang'  => 'language is %s',
	);
	$said   = array();
	foreach ( array_intersect_key( $checks, $atts ) as $key => $check ) {
		$said[] = '' === (string) $atts[ $key ] ? '' : sprintf( $check, $atts[ $key ] );
	}
	$said = array_filter( $said );
	return array_diff_key( $atts, $checks ) + ( $said ? array( 'show_if' => implode( ' and ', $said ) ) : array() );
}

/** What can be checked, for the editor: lists keep their order in JavaScript whatever the keys are. */
function zola_builder_conditions_for_ui(): array {
	$list = static function ( array $choices ): array {
		$ui = array();
		foreach ( $choices as $value => $label ) {
			$ui[] = array( 'value' => (string) $value, 'label' => (string) $label );
		}
		return $ui;
	};
	$ui   = array();
	foreach ( zola_builder_condition_kinds() as $name => $kind ) {
		$value = $kind['value'] ?? null;
		$ui[]  = array(
			'name'  => $name,
			'label' => $kind['label'],
			'ways'  => $list( $kind['ways'] ),
			'type'  => $value['type'] ?? '',
			'values' => $list( $value['choices'] ?? array() ),
		);
	}
	return $ui;
}
