<?php
/**
 * Zola Builder element: Payment Icons — the ways a shop takes payment, as a
 * row of icons named for screen readers.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The payment methods an icon is drawn for: key => icon and name. */
function zola_builder_payment_methods(): array {
	return array(
		'visa'       => array( 'brand-visa', 'Visa' ),
		'mastercard' => array( 'brand-mastercard', 'Mastercard' ),
		'paypal'     => array( 'brand-paypal', 'PayPal' ),
		'apple'      => array( 'brand-apple', 'Apple Pay' ),
		'google'     => array( 'brand-google', 'Google Pay' ),
		'alipay'     => array( 'brand-alipay', 'Alipay' ),
		'wechat'     => array( 'brand-wechat', 'WeChat Pay' ),
		'stripe'     => array( 'brand-stripe', 'Stripe' ),
		'card'       => array( 'credit-card', __( 'Credit and debit cards', 'zola' ) ),
		'qr'         => array( 'qrcode', __( 'QR code payment', 'zola' ) ),
		'bank'       => array( 'building-bank', __( 'Bank transfer', 'zola' ) ),
		'cash'       => array( 'cash', __( 'Cash on delivery', 'zola' ) ),
	);
}

/** Register the Payment Icons element. */
function zola_builder_register_payment_icons_element(): void {
	$options = array();
	foreach ( zola_builder_payment_methods() as $key => $method ) {
		$options[ $key ] = array( 'type' => 'toggle', 'label' => $method[1], 'default' => in_array( $key, array( 'visa', 'mastercard', 'qr', 'bank' ), true ) ? '1' : '' );
	}
	zola_builder_register_element( 'zola_payment_icons', array(
		'title'   => __( 'Payment Icons', 'zola' ),
		'icon'    => 'credit-card',
		'group'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'options' => array(
			'label' => array( 'type' => 'text', 'label' => __( 'Words before them (empty: only for screen readers)', 'zola' ), 'default' => '' ),
			'size'  => array( 'type' => 'length', 'label' => __( 'Icon size', 'zola' ), 'default' => '32px' ),
			'boxed' => array( 'type' => 'toggle', 'label' => __( 'In a box each', 'zola' ), 'default' => '1' ),
			'align' => array( 'type' => 'select', 'label' => __( 'Alignment', 'zola' ), 'default' => 'flex-start', 'choices' => array( 'flex-start' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ), 'flex-end' => __( 'Right', 'zola' ) ), 'control' => 'buttons' ),
		) + $options,
		'render'  => 'zola_builder_render_payment_icons',
	) );
}
add_action( 'init', 'zola_builder_register_payment_icons_element', 9 );

function zola_builder_render_payment_icons( array $atts ): string {
	$items = '';
	foreach ( zola_builder_payment_methods() as $key => $method ) {
		if ( '' !== ( $atts[ $key ] ?? '' ) ) {
			$items .= '<li class="zola-el-payment-icons__item" title="' . esc_attr( $method[1] ) . '">' . zola_icon( $method[0] ) . '<span class="screen-reader-text">' . esc_html( $method[1] ) . '</span></li>';
		}
	}
	if ( '' === $items ) {
		return zola_builder_dynamic_placeholder( 'zola-el-payment-icons', __( 'Choose the ways you take payment.', 'zola' ) );
	}
	$label = trim( $atts['label'] );
	$name  = '' === $label ? __( 'Ways to pay', 'zola' ) : $label;
	$style = zola_builder_style( array( '--zb-pay-size' => $atts['size'], '--zb-pay-align' => in_array( $atts['align'], array( 'flex-start', 'center', 'flex-end' ), true ) ? $atts['align'] : 'flex-start' ) );
	return '<div class="zola-el-payment-icons' . ( '' !== $atts['boxed'] ? ' zola-el-payment-icons--boxed' : '' ) . '"' . zola_builder_style_attr( $style ) . '>' . ( '' === $label ? '' : '<p class="zola-el-payment-icons__label">' . esc_html( $label ) . '</p>' ) . '<ul class="zola-el-payment-icons__list" role="list" aria-label="' . esc_attr( $name ) . '">' . $items . '</ul></div>';
}
