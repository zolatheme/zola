<?php
/**
 * Catalog mode: the shop shows its products but takes no orders. The buy
 * buttons go (and the prices too, if asked), the header cart goes, the cart
 * and checkout send visitors back to the shop, and the product page can show
 * a button of the owner's choosing instead ("Ask about this product", to a
 * contact page). It can apply only to visitors who are not signed in, so
 * customers with an account still buy and see prices.
 *
 * Customizer > WooCommerce: zola_catalog_mode (off, buy, price),
 * zola_catalog_guests_only, zola_catalog_button_text, zola_catalog_button_url.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** off, buy (no buying) or price (no buying and no prices). */
function zola_catalog_setting(): string {
	$mode = (string) get_theme_mod( 'zola_catalog_mode', 'off' );
	return in_array( $mode, array( 'buy', 'price' ), true ) ? $mode : 'off';
}

/** What catalog mode means for this visitor: off, buy or price. The dashboard and signed-in customers (when asked) see the shop as usual. */
function zola_catalog_mode(): string {
	$mode = zola_catalog_setting();
	if ( 'off' === $mode || ( is_admin() && ! wp_doing_ajax() ) || ( get_theme_mod( 'zola_catalog_guests_only', false ) && is_user_logged_in() ) ) {
		return 'off';
	}
	return $mode;
}

/** Nothing can be bought. */
function zola_catalog_purchasable( bool $purchasable ): bool {
	return 'off' === zola_catalog_mode() ? $purchasable : false;
}
add_filter( 'woocommerce_is_purchasable', 'zola_catalog_purchasable', 20 );
add_filter( 'woocommerce_variation_is_purchasable', 'zola_catalog_purchasable', 20 );

/**
 * No price, when asked.
 *
 * @param string $html The price.
 */
function zola_catalog_price( $html ): string {
	return 'price' === zola_catalog_mode() ? '' : (string) $html;
}
add_filter( 'woocommerce_get_price_html', 'zola_catalog_price', 20 );
add_filter( 'woocommerce_variable_price_html', 'zola_catalog_price', 20 );
add_filter( 'woocommerce_cart_item_price', 'zola_catalog_price', 20 );

/** Take the buy buttons out of lists and product pages, and add the owner's button. */
function zola_catalog_templates(): void {
	if ( 'off' === zola_catalog_mode() ) {
		return;
	}
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
	add_action( 'woocommerce_single_product_summary', 'zola_catalog_button', 30 );
	if ( 'price' === zola_catalog_mode() ) {
		remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
	}
}
add_action( 'wp', 'zola_catalog_templates' );

/** The button the owner chose, on the product page: its words, and an address where {product} becomes the product's name. */
function zola_catalog_button_html( WC_Product $product ): string {
	$url  = trim( (string) get_theme_mod( 'zola_catalog_button_url', '' ) );
	$text = trim( (string) get_theme_mod( 'zola_catalog_button_text', '' ) );
	if ( '' === $url ) {
		return '';
	}
	$url = str_replace( '{product}', rawurlencode( $product->get_name() ), $url );
	return sprintf(
		'<p class="zola-catalog-button"><a class="button alt" href="%1$s">%2$s</a></p>',
		esc_url( $url ),
		esc_html( '' === $text ? __( 'Ask about this product', 'zola' ) : $text )
	);
}

/** Print it. */
function zola_catalog_button(): void {
	global $product;
	if ( $product instanceof WC_Product ) {
		echo zola_catalog_button_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
	}
}

/** With nothing to buy, the cart and checkout lead back to the shop (an order already placed still shows). */
function zola_catalog_redirect(): void {
	if ( 'off' === zola_catalog_mode() || ! ( is_cart() || is_checkout() ) || is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
		return;
	}
	if ( WC()->cart && ! WC()->cart->is_empty() ) {
		return;
	}
	wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
	exit;
}
add_action( 'template_redirect', 'zola_catalog_redirect' );

/**
 * Customizer > WooCommerce.
 *
 * @param WP_Customize_Manager $wp_customize The Customizer.
 */
function zola_catalog_customize( WP_Customize_Manager $wp_customize ): void {
	zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_catalog_mode', array(
		'label'       => esc_html__( 'Catalog mode', 'zola' ),
		'description' => esc_html__( 'Show the products without taking orders: no buy buttons, no cart.', 'zola' ),
		'type'        => 'select',
		'default'     => 'off',
		'sanitize'    => static fn( $value ): string => in_array( $value, array( 'buy', 'price' ), true ) ? $value : 'off',
		'choices'     => array(
			'off'   => esc_html__( 'Off: a shop', 'zola' ),
			'buy'   => esc_html__( 'Prices shown, nothing to buy', 'zola' ),
			'price' => esc_html__( 'No prices and nothing to buy', 'zola' ),
		),
	) );
	zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_catalog_guests_only', array(
		'label'       => esc_html__( 'Only for visitors who are not signed in', 'zola' ),
		'description' => esc_html__( 'Customers with an account still see prices and buy.', 'zola' ),
		'type'        => 'checkbox',
		'default'     => false,
		'sanitize'    => 'wp_validate_boolean',
	) );
	zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_catalog_button_text', array(
		'label'    => esc_html__( 'Button on the product page instead', 'zola' ),
		'type'     => 'text',
		'default'  => '',
		'sanitize' => 'sanitize_text_field',
		'input_attrs' => array( 'placeholder' => __( 'Ask about this product', 'zola' ) ),
	) );
	zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_catalog_button_url', array(
		'label'       => esc_html__( 'The button’s address', 'zola' ),
		'description' => esc_html__( 'Such as your contact page. {product} becomes the product’s name. Leave empty for no button.', 'zola' ),
		'type'        => 'text',
		'default'     => '',
		'sanitize'    => static fn( $value ): string => esc_url_raw( str_replace( '{product}', 'ZOLAPRODUCT', (string) $value ) ) ? str_replace( 'ZOLAPRODUCT', '{product}', esc_url_raw( str_replace( '{product}', 'ZOLAPRODUCT', (string) $value ) ) ) : '',
	) );
}
add_action( 'customize_register', 'zola_catalog_customize', 25 );
