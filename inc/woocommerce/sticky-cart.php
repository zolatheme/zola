<?php
/**
 * The sticky Add to cart bar: on a product page, once the product's own form
 * has scrolled out of view, a bar at the bottom of the screen keeps the
 * picture, the name, the price and a button. A product without choices is
 * added from the bar's own form (it works without the script, which only
 * shows and hides the bar); a product with choices takes the visitor back to
 * them. Customizer > WooCommerce > zola_sticky_add_to_cart.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The product the bar is for: the product page's, when it can be bought and the setting is on. */
function zola_sticky_cart_product(): ?WC_Product {
	if ( ! get_theme_mod( 'zola_sticky_add_to_cart', false ) || ! is_product() || ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() ) ) {
		return null;
	}
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() || ! $product->is_visible() || post_password_required( $product->get_id() ) ) {
		return null;
	}
	return $product;
}

/** The bar's markup, or '' when there is none. */
function zola_sticky_cart_html( WC_Product $product ): string {
	$simple = $product->is_type( 'simple' );
	$image  = $product->get_image_id() ? wp_get_attachment_image( (int) $product->get_image_id(), 'woocommerce_gallery_thumbnail', false, array( 'class' => 'zola-sticky-cart__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '48px' ) ) : '';
	if ( $simple ) {
		$action = sprintf(
			'<form class="zola-sticky-cart__form" method="post" action="%1$s" enctype="multipart/form-data"><input type="hidden" name="add-to-cart" value="%2$d"><input type="hidden" name="quantity" value="1"><button type="submit" class="button alt zola-sticky-cart__button">%3$s</button></form>',
			esc_url( $product->get_permalink() ),
			absint( $product->get_id() ),
			esc_html( $product->single_add_to_cart_text() )
		);
	} else {
		$action = sprintf(
			'<a class="button alt zola-sticky-cart__button zola-sticky-cart__choose" href="#product-%1$d">%2$s</a>',
			absint( $product->get_id() ),
			esc_html__( 'Choose options', 'zola' )
		);
	}
	return sprintf(
		'<aside class="zola-sticky-cart" aria-label="%1$s" data-zola-sticky-cart><div class="zola-sticky-cart__inner">%2$s<p class="zola-sticky-cart__text"><span class="zola-sticky-cart__name">%3$s</span><span class="zola-sticky-cart__price">%4$s</span></p>%5$s</div></aside>',
		/* translators: %s: the product's name. */
		esc_attr( sprintf( __( 'Buy %s', 'zola' ), $product->get_name() ) ),
		$image,
		esc_html( $product->get_name() ),
		wp_kses_post( (string) $product->get_price_html() ),
		$action
	);
}

/** Print the bar at the end of a product page, with its script. */
function zola_sticky_cart(): void {
	$product = zola_sticky_cart_product();
	if ( ! $product ) {
		return;
	}
	echo zola_sticky_cart_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
	$file = '/assets/js/extensions/sticky-cart.js';
	wp_enqueue_script( 'zola-sticky-cart', ZOLA_URI . $file, array(), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_footer', 'zola_sticky_cart', 4 );

/**
 * Customizer > WooCommerce.
 *
 * @param WP_Customize_Manager $wp_customize The Customizer.
 */
function zola_sticky_cart_customize( WP_Customize_Manager $wp_customize ): void {
	zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_sticky_add_to_cart', array(
		'label'       => esc_html__( 'Sticky Add to cart bar on product pages', 'zola' ),
		'description' => esc_html__( 'A bar at the bottom of the screen once the product’s own button has scrolled away.', 'zola' ),
		'type'        => 'checkbox',
		'default'     => false,
		'sanitize'    => 'wp_validate_boolean',
	) );
}
add_action( 'customize_register', 'zola_sticky_cart_customize', 25 );
