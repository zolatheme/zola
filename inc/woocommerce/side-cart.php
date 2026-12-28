<?php
/**
 * The side cart: the cart in a panel at the side of the screen, where the
 * visitor can change how many of each they buy. It opens from the cart in the
 * header and, when asked, by itself when something is added.
 * Zola > Settings > Shop: zola_side_cart, zola_side_cart_open.
 *
 * Adding from a form without leaving the page (assets/js/extensions/cart-forms.js)
 * is for the side cart and the quick view alike: the form is sent as it is, so
 * the shop's own handler adds the product with every check plugins have on it.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Whether the side cart is on. The cart and checkout pages show the cart themselves. */
function zola_side_cart_on(): bool {
	return get_theme_mod( 'zola_side_cart', false ) && 'off' === zola_catalog_mode() && ! is_cart() && ! is_checkout() && ! zola_builder_is_preview();
}

/** Whether it opens by itself when something is added. */
function zola_side_cart_opens(): bool {
	return zola_side_cart_on() && get_theme_mod( 'zola_side_cart_open', true ) && 'yes' !== get_option( 'woocommerce_cart_redirect_after_add' );
}

/** What stands above the products in the side cart: how far free shipping is, and the offers near. */
const ZOLA_SIDE_CART_TOP = '[zola_free_shipping empty=""][zola_cart_deals]';

/** Its files, on every page of the shop's site while it is on. */
function zola_side_cart_assets(): void {
	if ( ! zola_side_cart_on() ) {
		return;
	}
	$style  = '/assets/css/extensions/side-cart.css';
	$script = '/assets/js/extensions/side-cart.js';
	zola_builder_enqueue_used( ZOLA_SIDE_CART_TOP );
	wp_enqueue_style( 'zola-side-cart', ZOLA_URI . $style, array(), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-side-cart', 'path', ZOLA_DIR . $style );
	wp_enqueue_script( 'zola-side-cart', ZOLA_URI . $script, array( 'jquery', 'wc-cart-fragments' ), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	if ( zola_side_cart_opens() && ( is_product() || is_singular() ) ) {
		zola_cart_forms_use();
	}
}
add_action( 'wp_enqueue_scripts', 'zola_side_cart_assets', 25 );

/** Load the script that adds from a form without leaving the page. */
function zola_cart_forms_use(): void {
	if ( wp_script_is( 'zola-cart-forms' ) ) {
		return;
	}
	$file = '/assets/js/extensions/cart-forms.js';
	wp_enqueue_script( 'zola-cart-forms', ZOLA_URI . $file, array( 'jquery' ), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'zola-cart-forms', 'window.zolaCartForms = ' . wp_json_encode( array(
		'url'   => WC_AJAX::get_endpoint( 'zola_add_to_cart' ),
		'page'  => zola_side_cart_opens(),
		'error' => __( 'The product could not be added. Please try again.', 'zola' ),
	) ) . ';', 'before' );
}

/** The panel, at the end of the page. It is open already when this page is the answer to adding something. */
function zola_side_cart(): void {
	if ( ! zola_side_cart_on() ) {
		return;
	}
	ob_start();
	woocommerce_mini_cart();
	$contents = (string) ob_get_clean();
	printf(
		'<dialog class="zola-side-cart" id="zola-side-cart" aria-labelledby="zola-side-cart-title" data-url="%1$s"%2$s%3$s><div class="zola-side-cart__head"><h2 id="zola-side-cart-title">%4$s</h2><button type="button" class="zola-side-cart__close" aria-label="%5$s">%6$s</button></div><div class="zola-side-cart__top">%7$s</div><div class="zola-side-cart__error" role="alert"></div><div class="widget_shopping_cart_content">%8$s</div></dialog>',
		esc_url( WC_AJAX::get_endpoint( 'zola_cart_quantity' ) ),
		zola_side_cart_opens() ? ' data-opens' : '',
		zola_side_cart_opens() && did_action( 'woocommerce_add_to_cart' ) ? ' data-open' : '',
		esc_html__( 'Cart', 'zola' ),
		esc_attr__( 'Close', 'zola' ),
		zola_icon( 'x' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG from the theme's own set.
		zola_builder_render_html( ZOLA_SIDE_CART_TOP ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elements escape their own output.
		$contents // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shop's own template.
	);
}
add_action( 'wp_footer', 'zola_side_cart', 5 );

/**
 * In the small cart, how many can be changed. A gift, and what is sold one at
 * a time, keeps the shop's own words.
 *
 * @param string $html The shop's "2 × ฿100".
 * @param array  $item The line of the cart.
 * @param string $key  Its key.
 */
function zola_side_cart_quantity( string $html, array $item, string $key ): string {
	$product = $item['data'] ?? null;
	if ( ! get_theme_mod( 'zola_side_cart', false ) || ! $product instanceof WC_Product || $product->is_sold_individually() || ! empty( $item['zola_gift'] ) ) {
		return $html;
	}
	$name = wp_strip_all_tags( $product->get_name() );
	$max  = $product->get_max_purchase_quantity();
	$step = $product->get_purchase_quantity_step();
	/** This filter is documented in woocommerce/templates/cart/cart.php */
	$price = apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $product, $item['quantity'] ), $item, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The shop's own.
	return sprintf(
		'<span class="zola-cart-line"><span class="zola-cart-quantity" data-key="%1$s"><button type="button" data-step="-1" aria-label="%2$s">%3$s</button><input type="number" inputmode="numeric" value="%4$s" min="0"%5$s step="%6$s" aria-label="%7$s"><button type="button" data-step="1" aria-label="%8$s"%9$s>%10$s</button></span><span class="zola-cart-line__price">%11$s</span></span>',
		esc_attr( $key ),
		/* translators: %s: a product's name. */
		esc_attr( sprintf( __( 'One less: %s', 'zola' ), $name ) ),
		zola_icon( 'minus' ),
		esc_attr( (string) $item['quantity'] ),
		$max > 0 ? ' max="' . esc_attr( (string) $max ) . '"' : '',
		esc_attr( (string) $step ),
		/* translators: %s: a product's name. */
		esc_attr( sprintf( __( 'Quantity: %s', 'zola' ), $name ) ),
		/* translators: %s: a product's name. */
		esc_attr( sprintf( __( 'One more: %s', 'zola' ), $name ) ),
		$max > 0 && $item['quantity'] + $step > $max ? ' disabled' : '',
		zola_icon( 'plus' ),
		wp_kses_post( $price )
	);
}
add_filter( 'woocommerce_widget_cart_item_quantity', 'zola_side_cart_quantity', 10, 3 );

/** The cart after a change: what went wrong, and the parts of the page that show the cart. */
function zola_cart_answer(): never {
	$errors = array_map( static fn( array $notice ): string => html_entity_decode( wp_strip_all_tags( $notice['notice'] ), ENT_QUOTES, 'UTF-8' ), wc_get_notices( 'error' ) );
	wc_clear_notices();
	ob_start();
	woocommerce_mini_cart();
	/** This filter is documented in woocommerce/includes/class-wc-ajax.php */
	$fragments = apply_filters( 'woocommerce_add_to_cart_fragments', array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . ob_get_clean() . '</div>' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The shop's own.
	wp_send_json( array( 'errors' => $errors, 'fragments' => $fragments, 'cart_hash' => WC()->cart->get_cart_hash() ) );
}

/** A form was sent here instead of to its page: the shop has added the product already, as it does on every address. */
add_action( 'wc_ajax_zola_add_to_cart', 'zola_cart_answer' );

/** And it does not send this request on to another page. */
function zola_cart_forms_no_redirect(): void {
	if ( isset( $_GET['wc-ajax'] ) && 'zola_add_to_cart' === $_GET['wc-ajax'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only which request this is.
		add_filter( 'woocommerce_add_to_cart_redirect', '__return_false', PHP_INT_MAX );
		add_filter( 'pre_option_woocommerce_cart_redirect_after_add', static fn(): string => 'no' );
	}
}
add_action( 'wp_loaded', 'zola_cart_forms_no_redirect', 5 );

/**
 * Another number of a line. Like the shop's own requests for the cart it needs
 * no nonce: it reaches only the visitor's own cart, and pages may be cached.
 */
function zola_side_cart_change(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- See above.
	$key      = isset( $_POST['key'] ) && is_string( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$quantity = isset( $_POST['quantity'] ) && is_numeric( $_POST['quantity'] ) ? max( 0, wc_stock_amount( sanitize_text_field( wp_unslash( $_POST['quantity'] ) ) ) ) : null;
	// phpcs:enable
	$item = $key ? WC()->cart->get_cart_item( $key ) : array();
	if ( $item && null !== $quantity && empty( $item['zola_gift'] ) ) {
		$max      = $item['data']->get_max_purchase_quantity();
		$quantity = $max > 0 ? min( $quantity, $max ) : $quantity;
		/** This filter is documented in woocommerce/includes/class-wc-form-handler.php */
		if ( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $quantity ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The shop's own.
			WC()->cart->set_quantity( $key, $quantity );
		}
	}
	zola_cart_answer();
}
add_action( 'wc_ajax_zola_cart_quantity', 'zola_side_cart_change' );
