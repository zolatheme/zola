<?php
/**
 * Zola Builder elements: the cart page, laid out in the builder.
 *
 * **Cart** holds the shop's own cart (WooCommerce's classic cart: its form, its
 * script and its hooks); the parts go inside it in any rows and columns:
 * **Cart Items** (the products, quantities, coupon and Update cart), **Cart
 * Totals** (with the shipping calculator and the Proceed to checkout button) and
 * **Cross-sells**. The shop's script finds the parts by their own classes, so a
 * changed quantity or a removed product updates them in place, wherever they are.
 * An empty cart shows the shop's own message. Ready-made layouts are listed under
 * "Cart page" in the Sections tab.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Cart element and its parts. */
function zola_builder_register_cart_elements(): void {
	$shop = array(
		'group'  => 'shop',
		'listed' => zola_builder_has_shop(),
		'needs'  => 'shop',
		'styles' => array( 'zola-builder-shop' ),
	);
	zola_builder_register_element( 'zola_cart', $shop + array(
		'title'     => __( 'Cart', 'zola' ),
		'icon'      => 'basket',
		'container' => true,
		'help'      => __( 'For the cart page (WooCommerce > Settings > Advanced). Put Cart Items, Cart Totals and Cross-sells inside it, in any rows and columns, and remove the shop’s own Cart block from the page.', 'zola' ),
		'options'   => array(),
		'render'    => 'zola_builder_render_cart',
	) );
	zola_builder_register_element( 'zola_cart_items', $shop + array(
		'title'  => __( 'Cart Items', 'zola' ),
		'icon'   => 'list-details',
		'help'   => __( 'Goes inside a Cart element: the products with their quantities, the coupon field and the Update cart button.', 'zola' ),
		'render' => 'zola_builder_render_cart_items',
	) );
	zola_builder_register_element( 'zola_cart_totals', $shop + array(
		'title'  => __( 'Cart Totals', 'zola' ),
		'icon'   => 'calculator',
		'help'   => __( 'Goes inside a Cart element: the subtotal, shipping (with its calculator), the total and the Proceed to checkout button.', 'zola' ),
		'render' => 'zola_builder_render_cart_totals',
	) );
	zola_builder_register_element( 'zola_cart_cross_sells', $shop + array(
		'title'   => __( 'Cross-sells', 'zola' ),
		'icon'    => 'sparkles',
		'help'    => __( 'The products chosen under Linked Products > Cross-sells of what is in the cart. Shows nothing when there are none.', 'zola' ),
		'options' => array(
			'count'   => array( 'type' => 'number', 'label' => __( 'Products', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 8, 'control' => 'range' ),
			'columns' => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 4 ),
		),
		'render'  => 'zola_builder_render_cart_cross_sells',
	) );
}
add_action( 'init', 'zola_builder_register_cart_elements', 9 );

/** The Cart element: the shop's notices and hooks around the parts inside, or its own message for an empty cart. */
function zola_builder_render_cart( array $atts, string $inner ): string {
	if ( ! zola_builder_checkout_ready() ) {
		return zola_builder_no_product( 'zola-el-cart' );
	}
	$preview = zola_builder_is_preview();
	ob_start();
	if ( ! $preview ) {
		// What the shop's own cart does first: the shipping calculator's address, then a check of the products.
		wc_maybe_define_constant( 'WOOCOMMERCE_CART', true );
		$nonce = wc_get_var( $_REQUEST['woocommerce-shipping-calculator-nonce'], wc_get_var( $_REQUEST['_wpnonce'], '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification.Recommended -- Checked just below, as the shop does.
		if ( ! empty( $_POST['calc_shipping'] ) && ( wp_verify_nonce( $nonce, 'woocommerce-shipping-calculator' ) || wp_verify_nonce( $nonce, 'woocommerce-cart' ) ) ) {
			WC_Shortcode_Cart::calculate_shipping();
			WC()->cart->calculate_totals();
		}
		do_action( 'woocommerce_check_cart_items' );
	}
	WC()->cart->calculate_totals();
	if ( ! $preview && WC()->cart->is_empty() ) {
		wc_get_template( 'cart/cart-empty.php' );
	} else {
		do_action( 'woocommerce_before_cart' );
		echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered elements, each escaped by its own renderer.
		do_action( 'woocommerce_after_cart' );
	}
	return '<div class="woocommerce zola-el-cart">' . ob_get_clean() . '</div>';
}

/**
 * Print one of the shop's templates with some of its hooks left out for that moment: the Cart
 * element runs those itself, once, so a plugin hooked on them is not shown twice.
 */
function zola_builder_template_without_hooks( string $template, array $hooks ): string {
	global $wp_filter;
	$kept = array();
	foreach ( $hooks as $hook ) {
		if ( isset( $wp_filter[ $hook ] ) ) {
			$kept[ $hook ] = $wp_filter[ $hook ];
			unset( $wp_filter[ $hook ] );
		}
	}
	ob_start();
	try {
		wc_get_template( $template );
	} finally {
		foreach ( $kept as $hook => $callbacks ) {
			$wp_filter[ $hook ] = $callbacks; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back as it was.
		}
	}
	return (string) ob_get_clean();
}

/** Whether a cart part has a cart to show, and is not on a page the shop draws itself. */
function zola_builder_cart_part_ready(): bool {
	return zola_builder_checkout_ready() && ! zola_builder_checkout_endpoint();
}

/** Cart Items: the shop's cart form (products, quantities, coupon, Update cart), without the totals it would add below. */
function zola_builder_render_cart_items(): string {
	if ( ! zola_builder_cart_part_ready() ) {
		return zola_builder_no_product( 'zola-el-cart-items' );
	}
	$html = zola_builder_template_without_hooks( 'cart/cart.php', array( 'woocommerce_before_cart', 'woocommerce_after_cart', 'woocommerce_cart_collaterals' ) );
	// The totals and cross-sells are parts of their own here.
	$html = (string) preg_replace( '#<div class="cart-collaterals">\s*</div>#', '', $html );
	if ( zola_builder_is_preview() && WC()->cart->is_empty() ) {
		$html = '<p class="zola-el-dyn-empty">' . esc_html( zola_builder_note( __( 'The products in the visitor’s cart show here, with their quantities.', 'zola' ) ) ) . '</p>' . $html;
	}
	return '<div class="zola-el-cart-items">' . $html . '</div>';
}

/** Cart Totals: the shop's totals box, which its script refreshes when the cart changes. */
function zola_builder_render_cart_totals(): string {
	if ( ! zola_builder_cart_part_ready() ) {
		return zola_builder_no_product( 'zola-el-cart-totals' );
	}
	ob_start();
	woocommerce_cart_totals();
	return '<div class="zola-el-cart-totals">' . ob_get_clean() . '</div>';
}

/** Cross-sells: the shop's own list of products suggested for what is in the cart. */
function zola_builder_render_cart_cross_sells( array $atts ): string {
	if ( ! zola_builder_cart_part_ready() ) {
		return zola_builder_no_product( 'zola-el-cart-cross-sells' );
	}
	$columns = max( 1, min( 4, (int) $atts['columns'] ) );
	ob_start();
	woocommerce_cross_sell_display( max( 1, min( 8, (int) $atts['count'] ) ), $columns );
	$html = trim( (string) ob_get_clean() );
	if ( '' === $html ) {
		return zola_builder_dynamic_placeholder( 'zola-el-cart-cross-sells', __( 'Products chosen as cross-sells of what is in the cart show here.', 'zola' ) );
	}
	return '<div class="zola-el-cart-cross-sells" style="--zola-shop-columns:' . $columns . '">' . $html . '</div>';
}

/** Ready-made cart pages, under "Cart page" in the Sections tab. */
function zola_builder_cart_ready_sections( array $sections ): array {
	if ( ! zola_builder_has_shop() ) {
		return $sections;
	}
	$row   = array( 'gap' => '56px', 'gap_t' => '32px', 'gap_m' => '24px' );
	$box   = array( 'bg' => '#f5f6f8', 'radius' => '12px', 'padding' => '32px', 'padding_m' => '20px' );
	$items = static fn( array $extra = array() ): array => array_merge(
		array( zola_builder_part( 'cart_items' ) ),
		$extra,
		array( zola_builder_part( 'cart_cross_sells', array( 'mt' => '48px' ) ) )
	);
	$side = static fn( array $before = array(), array $after = array() ): array => array(
		zola_builder_part( 'card', $box, array_merge( $before, array( zola_builder_part( 'cart_totals' ) ), $after ) ),
	);
	$two = static fn( array $items_list, array $side_list ): array => zola_builder_part( 'section', array(), array(
		zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
		zola_builder_part( 'cart', array(), array(
			zola_builder_part( 'row', $row, array(
				zola_builder_part( 'col', array( 'span' => '8', 'span_t' => '12' ), $items_list ),
				zola_builder_part( 'col', array( 'span' => '4', 'span_t' => '12', 'sticky' => '1' ), $side_list ),
			) ),
		) ),
	) );

	$sections['cart-two'] = array(
		'title' => __( 'Products beside the totals', 'zola' ),
		'icon'  => 'layout-sidebar-right',
		'group' => 'cart',
		'tree'  => $two( $items(), $side() ),
	);
	$sections['cart-trust'] = array(
		'title' => __( 'Totals with free shipping, deals and payment icons', 'zola' ),
		'icon'  => 'layout-sidebar-right',
		'group' => 'cart',
		'tree'  => $two(
			$items( array( zola_builder_part( 'cart_deals', array( 'mt' => '24px' ) ) ) ),
			$side( array( zola_builder_part( 'free_shipping', array( 'mb' => '24px' ) ) ), array( zola_builder_part( 'payment_icons', array( 'mt' => '16px' ) ) ) )
		),
	);
	$sections['cart-one'] = array(
		'title' => __( 'One column', 'zola' ),
		'icon'  => 'layout-rows',
		'group' => 'cart',
		'tree'  => zola_builder_part( 'section', array( 'width' => 'content' ), array(
			zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
			zola_builder_part( 'cart', array(), array(
				zola_builder_part( 'cart_items' ),
				zola_builder_part( 'card', $box + array( 'mt' => '40px' ), array( zola_builder_part( 'cart_totals' ) ) ),
				zola_builder_part( 'cart_cross_sells', array( 'mt' => '48px' ) ),
			) ),
		) ),
	);
	return $sections;
}
add_filter( 'zola_builder_ready_sections', 'zola_builder_cart_ready_sections', 12 );
