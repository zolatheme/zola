<?php
/**
 * Zola Builder element: Product Hook — prints what the shop and its plugins
 * hang on one of the product page's hooks (share buttons, size guides,
 * payment messages …), so a product page template keeps them.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The product page hooks a Product Hook can print. */
function zola_builder_product_hook_choices(): array {
	return array(
		'woocommerce_before_single_product'         => __( 'Before the product', 'zola' ),
		'woocommerce_before_single_product_summary' => __( 'Before the summary (pictures)', 'zola' ),
		'woocommerce_single_product_summary'        => __( 'The summary (title, price, cart, meta …)', 'zola' ),
		'woocommerce_before_add_to_cart_form'       => __( 'Before the add to cart form', 'zola' ),
		'woocommerce_after_add_to_cart_form'        => __( 'After the add to cart form', 'zola' ),
		'woocommerce_product_meta_start'            => __( 'Start of the product meta', 'zola' ),
		'woocommerce_product_meta_end'              => __( 'End of the product meta', 'zola' ),
		'woocommerce_share'                         => __( 'Share', 'zola' ),
		'woocommerce_after_single_product_summary'  => __( 'After the summary (tabs, up-sells, related)', 'zola' ),
		'woocommerce_after_single_product'          => __( 'After the product', 'zola' ),
	);
}

/** Register the Product Hook element. */
function zola_builder_register_product_hook_element(): void {
	zola_builder_register_element( 'zola_product_hook', array(
		'title'   => __( 'Product Hook', 'zola' ),
		'icon'    => 'plug',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'help'    => __( 'For plugins that add to the product page: choose the place they add to.', 'zola' ),
		'options' => array(
			'hook' => array( 'type' => 'select', 'label' => __( 'Hook', 'zola' ), 'default' => 'woocommerce_share', 'choices' => zola_builder_product_hook_choices() ),
		),
		'render'  => 'zola_builder_render_product_hook',
	) );
}
add_action( 'init', 'zola_builder_register_product_hook_element', 9 );

function zola_builder_render_product_hook( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-hook' );
	}
	$hook = array_key_exists( $atts['hook'], zola_builder_product_hook_choices() ) ? $atts['hook'] : 'woocommerce_share';
	$html = zola_builder_product_html( $product, static function () use ( $hook ): void {
		do_action( $hook ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- One of the shop's own hooks, from the list above.
	} );
	if ( '' === trim( $html ) ) {
		/* translators: %s: where on the product page (a hook's name). */
		return zola_builder_dynamic_placeholder( 'zola-el-product-hook', sprintf( zola_builder_note( __( 'Nothing is added at “%s” yet.', 'zola' ) ), zola_builder_note( zola_builder_product_hook_choices()[ $hook ] ) ) );
	}
	return '<div class="zola-el-product-hook">' . $html . '</div>'; // Printed by the shop and its plugins.
}
