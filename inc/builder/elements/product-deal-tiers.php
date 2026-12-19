<?php
/**
 * Zola Builder element: Product Deal Tiers — the product's quantity deals as a
 * table: how many, the price of each, and the saving. The tier the cart has
 * reached is marked.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Deal Tiers element. */
function zola_builder_register_product_deal_tiers_element(): void {
	zola_builder_register_element( 'zola_product_deal_tiers', array(
		'title'   => __( 'Product Deal Tiers', 'zola' ),
		'icon'    => 'percentage',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'help'    => __( 'Quantity deals are set on the product: Product data > General > Quantity deals.', 'zola' ),
		'options' => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ), 'default' => __( 'Buy more, save more', 'zola' ) ),
			'one'   => array( 'type' => 'toggle', 'label' => __( 'Show the price of one as the first line', 'zola' ), 'default' => '1' ),
		),
		'render'  => 'zola_builder_render_product_deal_tiers',
	) );
}
add_action( 'init', 'zola_builder_register_product_deal_tiers_element', 9 );

function zola_builder_render_product_deal_tiers( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product || ! function_exists( 'zola_deal_tiers' ) ) {
		return zola_builder_no_product( 'zola-el-deal-tiers' );
	}
	$tiers = zola_deal_tiers( $product );
	if ( ! $tiers || '' === (string) $product->get_price() ) {
		return zola_builder_dynamic_placeholder( 'zola-el-deal-tiers', __( 'This product has no quantity deals.', 'zola' ) );
	}
	$in_cart = zola_builder_is_preview() ? 0 : zola_deal_quantity_in_cart( $product->get_parent_id() ?: $product->get_id() );
	$reached = zola_deal_percent( $tiers, $in_cart );
	$rows    = '';
	if ( '' !== $atts['one'] ) {
		$tiers = array( 1 => 0.0 ) + $tiers;
	}
	$froms = array_keys( $tiers );
	foreach ( array_values( $tiers ) as $index => $percent ) {
		$from  = $froms[ $index ];
		$until = isset( $froms[ $index + 1 ] ) ? $froms[ $index + 1 ] - 1 : 0;
		/* translators: 1: from how many, 2: up to how many. */
		$range = $until > $from ? sprintf( __( '%1$s–%2$s', 'zola' ), number_format_i18n( $from ), number_format_i18n( $until ) ) : ( $until === $from ? number_format_i18n( $from ) : number_format_i18n( $from ) . '+' );
		$here  = $in_cart >= $from && ( ! $until || $in_cart <= $until ) && ( $percent > 0 ? $percent === $reached : 0.0 === $reached && $in_cart > 0 );
		/* translators: %s: percent off. */
		$save  = $percent > 0 ? sprintf( __( '%s%% off', 'zola' ), wc_format_localized_decimal( $percent ) ) : '—';
		$rows .= '<tr' . ( $here ? ' class="is-reached" aria-current="true"' : '' ) . '><th scope="row">' . esc_html( $range ) . '</th><td>' . wp_kses_post( wc_price( zola_deal_display_price( $product, $percent ) ) ) . '</td><td>' . esc_html( $save ) . '</td></tr>';
	}
	$title = trim( $atts['title'] );
	return '<div class="zola-el-deal-tiers"><table class="zola-el-deal-tiers__table">' . ( '' === $title ? '' : '<caption>' . esc_html( $title ) . '</caption>' ) . '<thead><tr><th scope="col">' . esc_html__( 'Quantity', 'zola' ) . '</th><th scope="col">' . esc_html__( 'Price each', 'zola' ) . '</th><th scope="col">' . esc_html__( 'You save', 'zola' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
}
