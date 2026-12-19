<?php
/**
 * Zola Builder elements: the checkout page, laid out in the builder.
 *
 * **Checkout** is the shop's own checkout form (WooCommerce's classic checkout:
 * its fields, its script, its payment methods and its hooks); the parts go inside
 * it in any rows and columns: **Billing Details**, **Shipping and Notes**,
 * **Order Summary** and **Payment** (which holds the Place order button). On the
 * order received and order pay addresses the shop's own pages show instead.
 * Ready-made layouts are listed under "Checkout page" in the Sections tab.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Checkout element and its parts. */
function zola_builder_register_checkout_elements(): void {
	$shop = array(
		'group'  => 'shop',
		'listed' => zola_builder_has_shop(),
		'needs'  => 'shop',
		'styles' => array( 'zola-builder-shop' ),
	);
	zola_builder_register_element( 'zola_checkout', $shop + array(
		'title'     => __( 'Checkout', 'zola' ),
		'icon'      => 'shopping-cart',
		'container' => true,
		'help'      => __( 'For the checkout page (WooCommerce > Settings > Advanced). Put Billing Details, Shipping and Notes, Order Summary and Payment inside it, in any rows and columns, and remove the shop’s own Checkout block from the page.', 'zola' ),
		'options'   => array(
			'prompts' => array( 'type' => 'toggle', 'label' => __( 'Show the coupon and sign-in prompts above the form', 'zola' ), 'default' => '1' ),
		),
		'render'    => 'zola_builder_render_checkout',
	) );
	zola_builder_register_element( 'zola_checkout_billing', $shop + array(
		'title'  => __( 'Billing Details', 'zola' ),
		'icon'   => 'address-book',
		'help'   => __( 'Goes inside a Checkout element.', 'zola' ),
		'render' => 'zola_builder_render_checkout_billing',
	) );
	zola_builder_register_element( 'zola_checkout_shipping', $shop + array(
		'title'  => __( 'Shipping and Notes', 'zola' ),
		'icon'   => 'truck-delivery',
		'help'   => __( 'Goes inside a Checkout element. The shipping address shows when the cart needs one; order notes when the shop asks for them.', 'zola' ),
		'render' => 'zola_builder_render_checkout_shipping',
	) );
	zola_builder_register_element( 'zola_checkout_review', $shop + array(
		'title'  => __( 'Order Summary', 'zola' ),
		'icon'   => 'receipt',
		'help'   => __( 'Goes inside a Checkout element: the products, shipping and totals, updated as the visitor fills in the form.', 'zola' ),
		'render' => 'zola_builder_render_checkout_review',
	) );
	zola_builder_register_element( 'zola_checkout_payment', $shop + array(
		'title'  => __( 'Payment', 'zola' ),
		'icon'   => 'credit-card',
		'help'   => __( 'Goes inside a Checkout element: the payment methods, the terms and the Place order button. A checkout cannot be sent without it.', 'zola' ),
		'render' => 'zola_builder_render_checkout_payment',
	) );
}
add_action( 'init', 'zola_builder_register_checkout_elements', 9 );

/** Make sure the shop's cart and customer are there (the editor renders through the REST API, where the shop does not load them). */
function zola_builder_checkout_ready(): bool {
	if ( ! zola_builder_has_shop() ) {
		return false;
	}
	if ( null === WC()->cart && function_exists( 'wc_load_cart' ) && did_action( 'woocommerce_init' ) ) {
		wc_load_cart();
	}
	return null !== WC()->cart;
}

/** Whether the shop's own page is due instead of the form: a paid order's thanks, or paying for an order. */
function zola_builder_checkout_endpoint(): bool {
	global $wp;
	return ! zola_builder_is_preview() && ( ! empty( $wp->query_vars['order-pay'] ) || isset( $wp->query_vars['order-received'] ) );
}

/** The Checkout element: the form, its prompts above, and the parts inside. */
function zola_builder_render_checkout( array $atts, string $inner ): string {
	if ( ! zola_builder_checkout_ready() ) {
		return zola_builder_no_product( 'zola-el-checkout' );
	}
	$preview = zola_builder_is_preview();
	if ( zola_builder_checkout_endpoint() || ( ! $preview && WC()->cart->is_empty() ) ) {
		// The shop's own pages: the thanks, paying for an order, or an empty cart.
		return '<div class="woocommerce zola-el-checkout">' . WC_Shortcodes::checkout( array() ) . '</div>';
	}

	ob_start();
	if ( ! $preview ) {
		do_action( 'woocommerce_before_checkout_form_cart_notices' );
		do_action( 'woocommerce_check_cart_items' );
	}
	WC()->cart->calculate_totals();
	$checkout = WC()->checkout();
	if ( '' !== $atts['prompts'] ) {
		// The shop's notices, the sign-in prompt and the coupon form, outside the checkout form.
		do_action( 'woocommerce_before_checkout_form', $checkout );
	}
	if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
		echo '<p>' . esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) ) . '</p>'; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- The shop's own words.
		return '<div class="woocommerce zola-el-checkout">' . ob_get_clean() . '</div>';
	}
	printf( '<form name="checkout" method="post" class="checkout woocommerce-checkout" action="%s" enctype="multipart/form-data" aria-label="%s">', esc_url( wc_get_checkout_url() ), esc_attr__( 'Checkout', 'zola' ) );
	do_action( 'woocommerce_checkout_before_customer_details' );
	echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered elements, each escaped by its own renderer.
	do_action( 'woocommerce_checkout_after_order_review' );
	echo '</form>';
	do_action( 'woocommerce_after_checkout_form', $checkout );
	return '<div class="woocommerce zola-el-checkout">' . ob_get_clean() . '</div>';
}

/** Billing Details: the shop's billing fields (and the account fields for a new customer). */
function zola_builder_render_checkout_billing(): string {
	if ( ! zola_builder_checkout_ready() || zola_builder_checkout_endpoint() ) {
		return zola_builder_no_product( 'zola-el-checkout-billing' );
	}
	WC()->checkout(); // Hooks the shop's billing and shipping forms.
	ob_start();
	do_action( 'woocommerce_checkout_billing' );
	return '<div class="zola-el-checkout-billing">' . ob_get_clean() . '</div>';
}

/** Shipping and Notes: another address when the cart is shipped, and the order notes. */
function zola_builder_render_checkout_shipping(): string {
	if ( ! zola_builder_checkout_ready() || zola_builder_checkout_endpoint() ) {
		return zola_builder_no_product( 'zola-el-checkout-shipping' );
	}
	WC()->checkout();
	ob_start();
	do_action( 'woocommerce_checkout_shipping' );
	return '<div class="zola-el-checkout-shipping">' . ob_get_clean() . '</div>';
}

/** Order Summary: the shop's table of products, shipping and totals, which its script refreshes. */
function zola_builder_render_checkout_review(): string {
	if ( ! zola_builder_checkout_ready() || zola_builder_checkout_endpoint() ) {
		return zola_builder_no_product( 'zola-el-checkout-review' );
	}
	ob_start();
	do_action( 'woocommerce_checkout_before_order_review' );
	if ( zola_builder_is_preview() && WC()->cart->is_empty() ) {
		echo '<p class="zola-el-dyn-empty">' . esc_html__( 'The products in the visitor’s cart and the totals show here.', 'zola' ) . '</p>';
	}
	woocommerce_order_review();
	return '<div class="zola-el-checkout-review woocommerce-checkout-review-order">' . ob_get_clean() . '</div>';
}

/** Payment: the payment methods, the terms and the Place order button (with the form's nonce). */
function zola_builder_render_checkout_payment(): string {
	if ( ! zola_builder_checkout_ready() || zola_builder_checkout_endpoint() ) {
		return zola_builder_no_product( 'zola-el-checkout-payment' );
	}
	ob_start();
	if ( zola_builder_is_preview() && WC()->cart->is_empty() ) {
		// The editor's cart is empty, so the shop would say nothing needs paying, and methods that
		// ask about the cart (cash on delivery wants something shipped) would step aside:
		// for this part only, show every method the shop has turned on.
		$methods = array_filter(
			WC()->payment_gateways()->payment_gateways(),
			static fn( $method ): bool => $method instanceof WC_Payment_Gateway && 'yes' === $method->enabled
		);
		add_filter( 'woocommerce_cart_needs_payment', '__return_true', 99 );
		wc_get_template( 'checkout/payment.php', array(
			'checkout'           => WC()->checkout(),
			'available_gateways' => $methods,
			'order_button_text'  => apply_filters( 'woocommerce_order_button_text', __( 'Place order', 'woocommerce' ) ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- The shop's own words.
		) );
		remove_filter( 'woocommerce_cart_needs_payment', '__return_true', 99 );
	} else {
		woocommerce_checkout_payment();
	}
	return '<div class="zola-el-checkout-payment">' . ob_get_clean() . '</div>';
}

/** The checkout page opened in the builder with an empty cart stays there, instead of going to the cart. */
function zola_builder_checkout_keep_preview( $redirect ) {
	return zola_builder_is_preview() ? false : $redirect;
}
add_filter( 'woocommerce_checkout_redirect_empty_cart', 'zola_builder_checkout_keep_preview' );

/** Ready-made checkout pages, under "Checkout page" in the Sections tab. */
function zola_builder_checkout_ready_sections( array $sections ): array {
	if ( ! zola_builder_has_shop() ) {
		return $sections;
	}
	$details = array(
		zola_builder_part( 'checkout_billing' ),
		zola_builder_part( 'checkout_shipping', array( 'mt' => '32px' ) ),
	);
	$order = static fn( array $extra = array() ): array => array_merge(
		array(
			zola_builder_part( 'heading', array( 'level' => '2', 'size' => '24px' ), __( 'Your order', 'zola' ) ),
			zola_builder_part( 'checkout_review' ),
			zola_builder_part( 'checkout_payment', array( 'mt' => '24px' ) ),
		),
		$extra
	);
	$row = array( 'gap' => '56px', 'gap_t' => '32px', 'gap_m' => '24px' );
	$box = array( 'bg' => '#f5f6f8', 'radius' => '12px', 'padding' => '32px', 'padding_m' => '20px' );

	$sections['checkout-two'] = array(
		'title' => __( 'Details beside the order', 'zola' ),
		'icon'  => 'layout-sidebar-right',
		'group' => 'checkout',
		'tree'  => zola_builder_part( 'section', array(), array(
			zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
			zola_builder_part( 'checkout', array(), array(
				zola_builder_part( 'row', $row, array(
					zola_builder_part( 'col', array( 'span' => '7', 'span_t' => '12' ), $details ),
					zola_builder_part( 'col', array( 'span' => '5', 'span_t' => '12', 'sticky' => '1' ), array(
						zola_builder_part( 'card', $box, $order() ),
					) ),
				) ),
			) ),
		) ),
	);
	$sections['checkout-trust'] = array(
		'title' => __( 'Order with payment icons and free shipping', 'zola' ),
		'icon'  => 'layout-sidebar-right',
		'group' => 'checkout',
		'tree'  => zola_builder_part( 'section', array(), array(
			zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
			zola_builder_part( 'checkout', array(), array(
				zola_builder_part( 'row', $row, array(
					zola_builder_part( 'col', array( 'span' => '7', 'span_t' => '12' ), $details ),
					zola_builder_part( 'col', array( 'span' => '5', 'span_t' => '12', 'sticky' => '1' ), array(
						zola_builder_part( 'card', $box, $order( array(
							zola_builder_part( 'free_shipping', array( 'mt' => '24px' ) ),
							zola_builder_part( 'payment_icons', array( 'mt' => '16px' ) ),
						) ) ),
					) ),
				) ),
			) ),
		) ),
	);
	$sections['checkout-one'] = array(
		'title' => __( 'One column', 'zola' ),
		'icon'  => 'layout-rows',
		'group' => 'checkout',
		'tree'  => zola_builder_part( 'section', array( 'width' => 'content' ), array(
			zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
			zola_builder_part( 'checkout', array(), array_merge( $details, array( zola_builder_part( 'card', $box + array( 'mt' => '40px' ), $order() ) ) ) ),
		) ),
	);
	return $sections;
}
add_filter( 'zola_builder_ready_sections', 'zola_builder_checkout_ready_sections', 12 );
