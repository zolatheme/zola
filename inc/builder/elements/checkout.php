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
	zola_builder_register_element( 'zola_thankyou', $shop + array(
		'title'     => __( 'Thank-you Page', 'zola' ),
		'icon'      => 'confetti',
		'container' => true,
		// Drawn by the Checkout element after an order, once the shop has checked who may see it.
		'loop'      => true,
		'help'      => __( 'Goes inside a Checkout element. After an order the page shows what you put here instead of the form: Order Message, Order Overview, Order Details and anything else. The editor shows it with the shop’s newest order.', 'zola' ),
		'render'    => 'zola_builder_render_thankyou',
	) );
	zola_builder_register_element( 'zola_order_message', $shop + array(
		'title'   => __( 'Order Message', 'zola' ),
		'icon'    => 'message',
		'help'    => __( 'Goes inside a Thank-you Page element. Leave the text empty for the shop’s own words.', 'zola' ),
		'options' => array(
			'text' => array( 'type' => 'text', 'label' => __( 'Text', 'zola' ), 'default' => '' ),
		),
		'render'  => 'zola_builder_render_order_message',
	) );
	zola_builder_register_element( 'zola_order_overview', $shop + array(
		'title'   => __( 'Order Overview', 'zola' ),
		'icon'    => 'checklist',
		'help'    => __( 'Goes inside a Thank-you Page element: the order number, date, email, total and payment method.', 'zola' ),
		'options' => array(
			'layout' => array(
				'type'    => 'select',
				'label'   => __( 'Layout', 'zola' ),
				'default' => 'row',
				'choices' => array(
					'row'  => __( 'In a row', 'zola' ),
					'list' => __( 'A list, one under another', 'zola' ),
				),
				'control' => 'buttons',
			),
		),
		'render'  => 'zola_builder_render_order_overview',
	) );
	zola_builder_register_element( 'zola_order_details', $shop + array(
		'title'  => __( 'Order Details', 'zola' ),
		'icon'   => 'package',
		'help'   => __( 'Goes inside a Thank-you Page element: what the payment method has to say (such as bank details for a transfer), the products, the totals and the addresses.', 'zola' ),
		'render' => 'zola_builder_render_order_details',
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
function zola_builder_render_checkout( array $atts, string $inner, string $tag = '', array $node = array() ): string {
	if ( ! zola_builder_checkout_ready() ) {
		return zola_builder_no_product( 'zola-el-checkout' );
	}
	$preview = zola_builder_is_preview();
	if ( zola_builder_checkout_endpoint() || ( ! $preview && WC()->cart->is_empty() ) ) {
		// The shop's own pages: the thanks (or the Thank-you Page placed inside), paying for an order, or an empty cart.
		return '<div class="woocommerce zola-el-checkout">' . zola_builder_checkout_shop_page( $node ) . '</div>';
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

/** The shop's own checkout output; after an order, with the Thank-you Page placed in the Checkout element drawn in its template's place. */
function zola_builder_checkout_shop_page( array $node ): string {
	global $wp;
	$thanks = isset( $wp->query_vars['order-received'] ) ? zola_builder_find_node( $node, 'zola_thankyou' ) : null;
	if ( null === $thanks ) {
		return WC_Shortcodes::checkout( array() );
	}
	$state =& zola_builder_thankyou_state();
	$outer = $state;
	$state = array( 'node' => $thanks, 'order' => null, 'details' => false, 'preview' => false );
	add_filter( 'wc_get_template', 'zola_builder_thankyou_template', 10, 3 );
	try {
		$html = WC_Shortcodes::checkout( array() );
	} finally {
		remove_filter( 'wc_get_template', 'zola_builder_thankyou_template', 10 );
		$state = $outer;
	}
	return $html;
}

/** What the Thank-you Page is drawing: its node, the order, and whether the order details (with the payment method's words) are out. */
function &zola_builder_thankyou_state(): ?array {
	static $state = null;
	return $state;
}

/** The order a thank-you part shows, or null outside a Thank-you Page. */
function zola_builder_thankyou_order(): ?WC_Order {
	$state = zola_builder_thankyou_state();
	return ( $state['order'] ?? null ) instanceof WC_Order ? $state['order'] : null;
}

/**
 * The shop's thank-you template is the Thank-you Page's parts, but only for an order the shop has
 * already checked this visitor may see and that went through; anything else keeps the shop's own words.
 */
function zola_builder_thankyou_template( $located, $template_name, $args ) {
	$state = zola_builder_thankyou_state();
	if ( 'checkout/thankyou.php' !== $template_name || empty( $state['node'] ) ) {
		return $located;
	}
	$order = is_array( $args ) ? ( $args['order'] ?? null ) : null;
	return $order instanceof WC_Order && ! $order->has_status( 'failed' ) ? ZOLA_DIR . '/inc/builder/elements/thankyou-parts.php' : $located;
}

/** The newest order, for the editor's sample of the Thank-you Page; only for someone who may see the shop's orders. */
function zola_builder_thankyou_sample(): ?WC_Order {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		return null;
	}
	$orders = wc_get_orders( array( 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order' ) );
	return ( $orders[0] ?? null ) instanceof WC_Order ? $orders[0] : null;
}

/** The Thank-you Page: nothing on the checkout itself; in the editor, its parts with the newest order. */
function zola_builder_render_thankyou( array $atts, string $inner, string $tag, array $node ): string {
	if ( ! zola_builder_is_preview() || ! zola_builder_checkout_ready() ) {
		return '';
	}
	$sample = zola_builder_thankyou_sample();
	$state  =& zola_builder_thankyou_state();
	$outer  = $state;
	$state  = array( 'node' => $node, 'order' => $sample, 'details' => false, 'preview' => true );
	try {
		$parts = zola_builder_render_children( $node, zola_builder_rendering_preview() );
	} finally {
		$state = $outer;
	}
	$note = $sample
		? __( 'After an order, the page shows this instead of the form. Shown here with the shop’s newest order.', 'zola' )
		: __( 'After an order, the page shows this instead of the form. Its parts fill in once the shop has an order.', 'zola' );
	return '<div class="zola-el-thankyou"><p class="zola-el-dyn-empty">' . esc_html( $note ) . '</p><div class="woocommerce-order">' . $parts . '</div></div>';
}

/** Order Message: the shop's thanks, or the editor's own words. */
function zola_builder_render_order_message( array $atts ): string {
	$order = zola_builder_thankyou_order();
	if ( ! $order ) {
		return zola_builder_dynamic_placeholder( 'zola-el-order-message', __( 'The thanks for the order shows here.', 'zola' ) );
	}
	if ( '' !== trim( $atts['text'] ) ) {
		$html = '<p class="woocommerce-notice woocommerce-notice--success woocommerce-thankyou-order-received">' . esc_html( $atts['text'] ) . '</p>';
	} else {
		ob_start();
		wc_get_template( 'checkout/order-received.php', array( 'order' => $order ) );
		$html = (string) ob_get_clean();
	}
	return '<div class="zola-el-order-message">' . $html . '</div>';
}

/** Order Overview: number, date, email (to its own customer only, as the shop does), total and payment method. */
function zola_builder_render_order_overview( array $atts ): string {
	$order = zola_builder_thankyou_order();
	if ( ! $order ) {
		return zola_builder_dynamic_placeholder( 'zola-el-order-overview', __( 'The order number, date, total and payment method show here.', 'zola' ) );
	}
	// phpcs:disable WordPress.WP.I18n.TextDomainMismatch -- The shop's own words.
	$items = array(
		'order' => array( __( 'Order number:', 'woocommerce' ), esc_html( (string) $order->get_order_number() ) ),
		'date'  => array( __( 'Date:', 'woocommerce' ), esc_html( wc_format_datetime( $order->get_date_created() ) ) ),
	);
	if ( is_user_logged_in() && $order->get_user_id() === get_current_user_id() && $order->get_billing_email() ) {
		$items['email'] = array( __( 'Email:', 'woocommerce' ), esc_html( $order->get_billing_email() ) );
	}
	$items['total'] = array( __( 'Total:', 'woocommerce' ), wp_kses_post( $order->get_formatted_order_total() ) );
	if ( $order->get_payment_method_title() ) {
		$items['method'] = array( __( 'Payment method:', 'woocommerce' ), wp_kses_post( $order->get_payment_method_title() ) );
	}
	// phpcs:enable WordPress.WP.I18n.TextDomainMismatch
	$html = '';
	foreach ( $items as $key => $item ) {
		$html .= '<li class="woocommerce-order-overview__' . esc_attr( 'method' === $key ? 'payment-method method' : $key . ' ' . $key ) . '">' . esc_html( $item[0] ) . ' <strong>' . $item[1] . '</strong></li>';
	}
	return '<div class="zola-el-order-overview zola-el-order-overview--' . ( 'list' === $atts['layout'] ? 'list' : 'row' ) . '"><ul class="woocommerce-order-overview woocommerce-thankyou-order-details order_details">' . $html . '</ul></div>';
}

/** Order Details: the payment method's own words, then the shop's table of products, totals and addresses. */
function zola_builder_render_order_details(): string {
	$order = zola_builder_thankyou_order();
	if ( ! $order ) {
		return zola_builder_dynamic_placeholder( 'zola-el-order-details', __( 'The products, totals and addresses of the order show here.', 'zola' ) );
	}
	$state =& zola_builder_thankyou_state();
	ob_start();
	if ( empty( $state['preview'] ) ) {
		do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
		$state['details'] = true;
	} else {
		// A payment method may do more than print on this hook: the editor never runs it.
		echo '<p class="zola-el-dyn-empty">' . esc_html__( 'What the payment method has to say, such as bank details for a transfer, shows here.', 'zola' ) . '</p>';
	}
	woocommerce_order_details_table( $order->get_id() );
	return '<div class="zola-el-order-details">' . ob_get_clean() . '</div>';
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
	// After an order: the thanks, the details beside a summary, and the way back to the shop.
	$thanks = zola_builder_part( 'thankyou', array(), array(
		zola_builder_part( 'order_message', array( 'mb' => '24px' ) ),
		zola_builder_part( 'row', $row, array(
			zola_builder_part( 'col', array( 'span' => '7', 'span_t' => '12' ), array( zola_builder_part( 'order_details' ) ) ),
			zola_builder_part( 'col', array( 'span' => '5', 'span_t' => '12' ), array(
				zola_builder_part( 'card', $box, array(
					zola_builder_part( 'heading', array( 'level' => '2', 'size' => '24px' ), __( 'Your order', 'zola' ) ),
					zola_builder_part( 'order_overview', array( 'layout' => 'list' ) ),
					zola_builder_part( 'button', array( 'link' => (string) wc_get_page_permalink( 'shop' ), 'mt' => '24px' ), __( 'Continue shopping', 'zola' ) ),
				) ),
			) ),
		) ),
	) );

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
				$thanks,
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
				$thanks,
			) ),
		) ),
	);
	$sections['checkout-one'] = array(
		'title' => __( 'One column', 'zola' ),
		'icon'  => 'layout-rows',
		'group' => 'checkout',
		'tree'  => zola_builder_part( 'section', array( 'width' => 'content' ), array(
			zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
			zola_builder_part( 'checkout', array(), array_merge( $details, array( zola_builder_part( 'card', $box + array( 'mt' => '40px' ), $order() ), $thanks ) ) ),
		) ),
	);
	return $sections;
}
add_filter( 'zola_builder_ready_sections', 'zola_builder_checkout_ready_sections', 12 );
