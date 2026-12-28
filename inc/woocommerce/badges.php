<?php
/**
 * Badges on products: the shop's sale badge, "New" for so many days, "Sold out",
 * and the owner's own words for the products a rule names (Zola > Shop rules,
 * inc/woocommerce/rules.php). New and Sold out are in Zola > Settings > Shop.
 *
 * They stand together in the corner of the picture: in the shop's lists, on
 * its product page, and in the builder's Product Image and Product Gallery.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The parts of a badge rule: its words are the rule's text, its color one of the theme's own by name or a hex. */
function zola_badge_clean( array $sent ): array {
	return array(
		'text'  => mb_substr( sanitize_text_field( is_string( $sent['text'] ?? null ) ? $sent['text'] : '' ), 0, 40 ),
		'color' => zola_builder_sanitize_color( is_string( $sent['color'] ?? null ) ? $sent['color'] : '' ),
	);
}

/** A sale is said by the shop's own badge; these are the others: list of text, color and kind. */
function zola_product_badges( WC_Product $product ): array {
	$badges = array();
	if ( get_theme_mod( 'zola_badge_sold_out', false ) && ! $product->is_in_stock() ) {
		$badges[] = array( 'text' => __( 'Sold out', 'zola' ), 'color' => '', 'kind' => 'sold-out' );
	}
	$days = get_theme_mod( 'zola_badge_new', false ) ? max( 1, (int) get_theme_mod( 'zola_badge_new_days', 30 ) ) : 0;
	$made = $days ? $product->get_date_created() : null;
	if ( $made && $made->getTimestamp() > time() - $days * DAY_IN_SECONDS ) {
		$badges[] = array( 'text' => __( 'New', 'zola' ), 'color' => '', 'kind' => 'new' );
	}
	foreach ( zola_rules_live( 'badges' ) as $rule ) {
		if ( '' !== $rule['text'] && zola_rule_fits( $rule, $product ) ) {
			$badges[] = array( 'text' => $rule['text'], 'color' => $rule['color'], 'kind' => 'own' );
		}
	}

	/**
	 * Filters the badges on a product, besides the shop's sale badge.
	 *
	 * @param array      $badges  List of text, color ('' for the usual one) and kind (sold-out, new, own).
	 * @param WC_Product $product The product.
	 */
	return (array) apply_filters( 'zola_product_badges', $badges, $product );
}

/** All of a product's badges, the shop's sale badge first. '' when it has none. */
function zola_product_badges_html( WC_Product $product ): string {
	$html = '';
	if ( $product->is_on_sale() ) {
		/** This filter is documented in woocommerce/templates/loop/sale-flash.php */
		$html = wp_kses_post( (string) apply_filters( 'woocommerce_sale_flash', '<span class="onsale">' . esc_html__( 'Sale!', 'zola' ) . '</span>', get_post( $product->get_id() ), $product ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The shop's own.
	}
	foreach ( zola_product_badges( $product ) as $badge ) {
		$color = zola_builder_color( $badge['color'] );
		$style = '' === $color ? '' : zola_builder_style_attr( zola_builder_style( array( 'background-color' => $color, 'color' => zola_builder_letters_on( $badge['color'] ) ) ) );
		$html .= '<span class="zola-badge zola-badge--' . esc_attr( $badge['kind'] ) . '"' . $style . '>' . esc_html( $badge['text'] ) . '</span>';
	}
	return '' === $html ? '' : '<span class="zola-badges">' . $html . '</span>';
}

/** Print them where the shop prints its sale badge. */
function zola_print_product_badges(): void {
	global $product;
	if ( $product instanceof WC_Product ) {
		echo zola_product_badges_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
	}
}
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
add_action( 'woocommerce_before_shop_loop_item_title', 'zola_print_product_badges', 10 );
add_action( 'woocommerce_before_single_product_summary', 'zola_print_product_badges', 10 );
