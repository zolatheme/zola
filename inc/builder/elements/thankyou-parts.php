<?php
/**
 * Stands in for the shop's `checkout/thankyou.php` while a Checkout element shows
 * its Thank-you Page: the parts placed inside it, between the hooks the shop's own
 * template runs, so payment methods and tracking plugins still hear about the order.
 * Loaded only through zola_builder_thankyou_template(), with `$order` set by the shop.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$zola_thanks =& zola_builder_thankyou_state();
if ( null === $zola_thanks || ! isset( $order ) || ! $order instanceof WC_Order ) {
	return;
}
$zola_thanks['order'] = $order;
echo '<div class="woocommerce-order zola-el-thankyou">';
do_action( 'woocommerce_before_thankyou', $order->get_id() );
echo zola_builder_render_children( $zola_thanks['node'], false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered elements, each escaped by its own renderer.
// Without an Order Details part, the payment method's words still show, and the shop's table with them.
if ( empty( $zola_thanks['details'] ) ) {
	do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
}
$zola_table = has_action( 'woocommerce_thankyou', 'woocommerce_order_details_table' );
if ( ! empty( $zola_thanks['details'] ) && false !== $zola_table ) {
	remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', $zola_table );
}
do_action( 'woocommerce_thankyou', $order->get_id() );
if ( ! empty( $zola_thanks['details'] ) && false !== $zola_table ) {
	add_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', $zola_table );
}
echo '</div>';
