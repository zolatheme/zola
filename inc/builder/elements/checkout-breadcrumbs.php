<?php
/**
 * Zola Builder element: Checkout Breadcrumbs — the steps of buying (cart,
 * checkout, order complete) with the one the visitor is on marked.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Checkout Breadcrumbs element. */
function zola_builder_register_checkout_breadcrumbs_element(): void {
	zola_builder_register_element( 'zola_checkout_breadcrumbs', array(
		'title'   => __( 'Checkout Breadcrumbs', 'zola' ),
		'icon'    => 'chevrons-right',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'options' => array(
			'cart'     => array( 'type' => 'text', 'label' => __( 'First step', 'zola' ), 'default' => __( 'Shopping cart', 'zola' ) ),
			'checkout' => array( 'type' => 'text', 'label' => __( 'Second step', 'zola' ), 'default' => __( 'Checkout', 'zola' ) ),
			'done'     => array( 'type' => 'text', 'label' => __( 'Last step', 'zola' ), 'default' => __( 'Order complete', 'zola' ) ),
			'numbers'  => array( 'type' => 'toggle', 'label' => __( 'Number the steps', 'zola' ), 'default' => '1' ),
		),
		'render'  => 'zola_builder_render_checkout_breadcrumbs',
	) );
}
add_action( 'init', 'zola_builder_register_checkout_breadcrumbs_element', 9 );

function zola_builder_render_checkout_breadcrumbs( array $atts ): string {
	if ( ! zola_builder_has_shop() ) {
		return zola_builder_no_product( 'zola-el-checkout-steps' );
	}
	$step = 0;
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		$step = 2;
	} elseif ( is_checkout() || ( zola_builder_is_preview() && wc_get_page_id( 'cart' ) !== get_the_ID() ) ) {
		// In the editor: the checkout step, unless the page being edited is the cart.
		$step = 1;
	}
	$steps = array(
		array( '' === trim( $atts['cart'] ) ? __( 'Shopping cart', 'zola' ) : $atts['cart'], wc_get_cart_url() ),
		array( '' === trim( $atts['checkout'] ) ? __( 'Checkout', 'zola' ) : $atts['checkout'], wc_get_checkout_url() ),
		array( '' === trim( $atts['done'] ) ? __( 'Order complete', 'zola' ) : $atts['done'], '' ),
	);
	$html = '';
	foreach ( $steps as $index => $item ) {
		$state  = $index < $step ? 'is-done' : ( $index === $step ? 'is-current' : 'is-next' );
		$number = '' !== $atts['numbers'] ? '<span class="zola-el-checkout-steps__number" aria-hidden="true">' . ( $index + 1 ) . '</span>' : '';
		// Only a step behind, and never from the finished order, links back.
		$label  = $index < $step && 2 !== $step && '' !== $item[1] ? '<a href="' . esc_url( $item[1] ) . '">' . $number . esc_html( $item[0] ) . '</a>' : '<span' . ( $index === $step ? ' aria-current="step"' : '' ) . '>' . $number . esc_html( $item[0] ) . '</span>';
		$html  .= '<li class="zola-el-checkout-steps__step ' . $state . '">' . $label . '</li>';
	}
	return '<nav class="zola-el-checkout-steps" aria-label="' . esc_attr__( 'Checkout steps', 'zola' ) . '"><ol role="list">' . $html . '</ol></nav>';
}
