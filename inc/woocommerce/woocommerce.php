<?php
/**
 * WooCommerce: shop styles, the header mini cart, quick view and sale badges.
 * Loaded only when WooCommerce is active.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classes for the layout of the shop's own product page, from the theme mod zola_product_layout.
 * Left out when a product page template from Site templates draws the page.
 *
 * @param array $classes The body classes.
 */
function zola_product_layout_body_class( array $classes ): array {
	if ( ! is_product() || ( function_exists( 'zola_site_template_id' ) && zola_site_template_id( 'product' ) ) ) {
		return $classes;
	}
	$layout = zola_sanitize_product_layout( get_theme_mod( 'zola_product_layout', 'left' ) );
	if ( 'left' !== $layout ) {
		$classes[] = 'zola-product-layout--' . $layout;
	}
	if ( get_theme_mod( 'zola_product_sticky', false ) ) {
		$classes[] = 'zola-product-sticky';
	}
	return $classes;
}
add_filter( 'body_class', 'zola_product_layout_body_class' );

/** Load the shop styles after WooCommerce's own. */
function zola_woocommerce_styles(): void {
	$file = '/assets/css/woocommerce.css';
	$deps = array( 'zola-components' );
	if ( wp_style_is( 'woocommerce-general', 'registered' ) ) {
		$deps[] = 'woocommerce-general';
	}
	wp_enqueue_style( 'zola-woocommerce', ZOLA_URI . $file, $deps, (string) filemtime( ZOLA_DIR . $file ) );
}
add_action( 'wp_enqueue_scripts', 'zola_woocommerce_styles', 20 );

/**
 * The shop's Coming soon mode shows the store only to shop managers. Zola Builder's preview
 * (which needs the right to edit the page shown) still shows the page, so an editor can lay
 * out the cart, checkout or account page before the store opens. Visitors still get the notice.
 */
function zola_woocommerce_coming_soon_preview( $excluded ): bool {
	return (bool) $excluded || ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() );
}
add_filter( 'woocommerce_coming_soon_exclude', 'zola_woocommerce_coming_soon_preview' );

/**
 * Keep the header's cart count right on the cart page: the shop leaves out the script that
 * refreshes it there, and its cart script does not ask for a refresh when the cart empties.
 */
function zola_woocommerce_cart_emptied_script(): void {
	if ( wp_script_is( 'wc-cart', 'enqueued' ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
		wp_add_inline_script( 'wc-cart', "jQuery( document.body ).on( 'wc_cart_emptied', function () { jQuery( document.body ).trigger( 'wc_fragment_refresh' ); } );" );
	}
}
add_action( 'wp_enqueue_scripts', 'zola_woocommerce_cart_emptied_script', 30 );

/* ---------- header mini cart ---------- */

/** The count shown on the header cart. */
function zola_cart_count_html(): string {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	/* translators: %d: number of items in the cart. */
	$label = sprintf( _n( '%d item in the cart', '%d items in the cart', $count, 'zola' ), $count );
	return '<span class="zola-cart__count" aria-label="' . esc_attr( $label ) . '">' . esc_html( (string) $count ) . '</span>';
}

/** The header cart: a link to the cart page with the cart's contents below it. */
function zola_header_cart(): void {
	// Catalog mode takes no orders: no cart to show (inc/woocommerce/catalog.php).
	if ( function_exists( 'zola_catalog_mode' ) && 'off' !== zola_catalog_mode() ) {
		return;
	}
	echo '<div class="zola-cart"><a class="site-header__cart" href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'Cart', 'zola' ) . ' ' . zola_cart_count_html() . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in zola_cart_count_html().
	// The cart and checkout pages already show the cart.
	if ( get_theme_mod( 'zola_shop_mini_cart', true ) && ! is_cart() && ! is_checkout() ) {
		echo '<div class="zola-cart__panel"><div class="widget_shopping_cart_content">';
		woocommerce_mini_cart();
		echo '</div></div>';
		// Brings the count and contents up to date on pages served from a cache.
		wp_enqueue_script( 'wc-cart-fragments' );
	}
	echo '</div>';
}

/** Update the header count whenever WooCommerce refreshes the cart. */
function zola_cart_fragments( array $fragments ): array {
	$fragments['span.zola-cart__count'] = zola_cart_count_html();
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'zola_cart_fragments' );

/* ---------- sale badge ---------- */

/** Show how much is saved, such as "-20%", instead of "Sale!". */
function zola_sale_flash( string $html, $post, WC_Product $product ): string {
	if ( 'percent' !== get_theme_mod( 'zola_shop_sale_badge', 'percent' ) ) {
		return $html;
	}
	$prices = array();
	foreach ( $product->is_type( 'variable' ) ? $product->get_available_variations( 'objects' ) : array( $product ) as $item ) {
		$regular = (float) $item->get_regular_price();
		$sale    = (float) $item->get_sale_price();
		if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
			$prices[] = ( $regular - $sale ) / $regular;
		}
	}
	if ( ! $prices ) {
		return $html;
	}
	$percent = (int) round( max( $prices ) * 100 );
	/* translators: %d: discount in percent. Variable products show the largest one. */
	$label = sprintf( $product->is_type( 'variable' ) && count( $prices ) > 1 ? __( 'Up to -%d%%', 'zola' ) : __( '-%d%%', 'zola' ), $percent );
	/* translators: %d: discount in percent. */
	return '<span class="onsale"><span aria-hidden="true">' . esc_html( $label ) . '</span><span class="screen-reader-text">' . esc_html( sprintf( __( 'On sale, %d%% off', 'zola' ), $percent ) ) . '</span></span>';
}
add_filter( 'woocommerce_sale_flash', 'zola_sale_flash', 10, 3 );

/* ---------- quick view ---------- */

/** The quick view button on a product in a list. */
function zola_quick_view_button(): void {
	global $product;
	if ( ! get_theme_mod( 'zola_shop_quick_view', true ) || ! $product instanceof WC_Product ) {
		return;
	}
	/* translators: %s: product name. */
	$label = sprintf( __( 'Quick view: %s', 'zola' ), $product->get_name() );
	printf(
		'<button type="button" class="zola-quick-view-button" data-product="%1$d" aria-label="%2$s" title="%3$s" aria-haspopup="dialog"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 5C6.5 5 2.7 9.4 1.5 12c1.2 2.6 5 7 10.5 7s9.3-4.4 10.5-7C21.3 9.4 17.5 5 12 5Zm0 11.5a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9Zm0-2.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg></button>',
		(int) $product->get_id(),
		esc_attr( $label ),
		esc_attr__( 'Quick view', 'zola' )
	);
	if ( ! wp_script_is( 'zola-quick-view' ) ) {
		$file = '/assets/js/extensions/quick-view.js';
		wp_enqueue_script( 'zola-quick-view', ZOLA_URI . $file, array(), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_add_inline_script( 'zola-quick-view', 'window.zolaQuickView = ' . wp_json_encode( array(
			'url'     => rest_url( 'zola/v1/quick-view/' ),
			'close'   => __( 'Close', 'zola' ),
			'loading' => __( 'Loading…', 'zola' ),
			'error'   => __( 'The product could not be loaded.', 'zola' ),
		) ) . ';', 'before' );
	}
}
add_action( 'woocommerce_after_shop_loop_item', 'zola_quick_view_button', 15 );

/** The route the quick view loads a product from. */
function zola_quick_view_route(): void {
	register_rest_route( 'zola/v1', '/quick-view/(?P<id>\d+)', array(
		'methods'             => WP_REST_Server::READABLE,
		'permission_callback' => '__return_true',
		'callback'            => 'zola_quick_view_response',
	) );
}
add_action( 'rest_api_init', 'zola_quick_view_route' );

/** A product's summary for the quick view. Only products anyone may see are shown. */
function zola_quick_view_response( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	global $post, $product;
	$found = wc_get_product( (int) $request['id'] );
	if ( ! $found || 'publish' !== get_post_status( $found->get_id() ) || post_password_required( $found->get_id() ) || ! $found->is_visible() ) {
		return new WP_Error( 'zola_quick_view', __( 'Product not found.', 'zola' ), array( 'status' => 404 ) );
	}
	$post    = get_post( $found->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce templates read the current post.
	$product = $found; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	setup_postdata( $post );

	ob_start();
	echo '<div class="zola-quick-view__image">' . ( $product->get_image_id() ? wp_get_attachment_image( $product->get_image_id(), 'woocommerce_single', false, array( 'sizes' => '(max-width: 700px) 100vw, 460px' ) ) : wc_placeholder_img( 'woocommerce_single' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image markup from WordPress.
	echo '<div class="zola-quick-view__summary woocommerce"><div class="product">';
	echo '<h2 class="product_title">' . esc_html( $product->get_name() ) . '</h2>';
	woocommerce_template_single_price();
	woocommerce_template_single_rating();
	woocommerce_template_single_excerpt();
	if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
		woocommerce_template_single_add_to_cart();
	}
	echo '<a class="zola-quick-view__more" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $product->is_type( 'simple' ) ? __( 'View full details', 'zola' ) : __( 'Choose options', 'zola' ) ) . '</a>';
	echo '</div></div>';
	$html = (string) ob_get_clean();
	wp_reset_postdata();

	$response = new WP_REST_Response( array( 'title' => $product->get_name(), 'html' => $html ) );
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}
