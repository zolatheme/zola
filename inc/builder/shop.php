<?php
/**
 * Zola Builder: what the shop elements share — the product an element shows,
 * the product page and shop templates built in the builder, and the shop
 * elements' stylesheet.
 *
 * The product an element shows is, in order: the item of a Products Query
 * (or any loop) it sits in, the product page viewed, and in the editor the
 * newest product, so a template being designed always has one to show.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Whether the shop plugin is on. The shop elements are offered only then; content keeps them either way. */
function zola_builder_has_shop(): bool {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
}

/** The product a shop element shows, or null. */
function zola_builder_product(): ?WC_Product {
	if ( ! zola_builder_has_shop() ) {
		return null;
	}
	$post = zola_builder_dynamic_post();
	if ( $post && 'product' === $post->post_type && ! post_password_required( $post ) ) {
		$product = wc_get_product( $post );
		if ( $product instanceof WC_Product && $product->is_visible() ) {
			return $product;
		}
	}
	return zola_builder_is_preview() ? zola_builder_sample_product() : null;
}

/** The newest product, which the editor shows in shop elements placed outside a product. */
function zola_builder_sample_product(): ?WC_Product {
	static $sample = false;
	if ( false === $sample ) {
		$ids    = wc_get_products( array( 'status' => 'publish', 'visibility' => 'visible', 'limit' => 1, 'return' => 'ids' ) );
		$sample = $ids ? wc_get_product( (int) $ids[0] ) : null;
	}
	return $sample instanceof WC_Product ? $sample : null;
}

/**
 * Run the shop plugin's own template code for a product: the global post and
 * product are set to it for the call, and put back after.
 *
 * @param WC_Product $product The product.
 * @param callable   $print   Prints the markup; receives the product.
 */
function zola_builder_product_html( WC_Product $product, callable $print ): string {
	global $post;
	$saved_post    = $post;
	$saved_product = $GLOBALS['product'] ?? null;
	$post          = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back below.
	setup_postdata( $post );
	$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The shop plugin's templates read it; put back below.
	ob_start();
	$print( $product );
	$html = (string) ob_get_clean();
	$post = $saved_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Putting back.
	if ( $post instanceof WP_Post ) {
		setup_postdata( $post );
	}
	$GLOBALS['product'] = $saved_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Putting back.
	return $html;
}

/** What a shop element shows without a product: nothing, or a note in the editor. */
function zola_builder_no_product( string $class ): string {
	if ( ! zola_builder_has_shop() ) {
		return zola_builder_dynamic_placeholder( $class, __( 'Needs WooCommerce.', 'zola' ) );
	}
	return zola_builder_dynamic_placeholder( $class, __( 'Shows the product of the page or the list item.', 'zola' ) );
}

/** The stylesheet the shop elements share. */
function zola_builder_register_shop_assets(): void {
	$style = '/assets/css/builder/elements/shop.css';
	wp_register_style( 'zola-builder-shop', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-builder-shop', 'path', ZOLA_DIR . $style );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_shop_assets', 5 );

/** The product page and the shop's lists can have a template built in the builder too. */
function zola_builder_shop_template_slots( array $slots ): array {
	if ( ! zola_builder_has_shop() ) {
		return $slots;
	}
	$slots['product'] = array( 'label' => __( 'Product page', 'zola' ), 'where' => __( 'Each product. Use Product Title, Product Price, Product Gallery, Add to Cart and the other product elements.', 'zola' ), 'terms' => 'product_cat', 'items' => 'product' );
	$slots['shop']    = array( 'label' => __( 'Shop and product categories', 'zola' ), 'where' => __( 'The shop page, product categories and tags. Use Archive Title and a Products Query set to the ones the page is listing.', 'zola' ), 'terms' => 'product_cat' );
	return $slots;
}
add_filter( 'zola_site_template_slots', 'zola_builder_shop_template_slots' );

/** Which shop template the page viewed uses. */
function zola_builder_shop_template_for_request( string $slot ): string {
	if ( ! function_exists( 'is_product' ) ) {
		return $slot;
	}
	if ( is_product() ) {
		return 'product';
	}
	if ( is_shop() || is_product_taxonomy() ) {
		return 'shop';
	}
	return $slot;
}
add_filter( 'zola_site_template_for_request', 'zola_builder_shop_template_for_request' );

/** While a product page template is edited, the builder shows the newest product in it. */
function zola_builder_shop_template_sample_types( array $types ): array {
	$types['product'] = 'product';
	return $types;
}
add_filter( 'zola_site_template_sample_types', 'zola_builder_shop_template_sample_types' );

/**
 * A product page template keeps what the shop's own page has around it: the
 * notices (such as "added to your cart"), the product's classes, which the
 * shop's scripts look for, and the product's data for search engines.
 */
function zola_builder_shop_template_html( string $html, string $slot ): string {
	if ( ! function_exists( 'woocommerce_output_all_notices' ) || ! in_array( $slot, array( 'product', 'shop' ), true ) ) {
		return $html;
	}
	ob_start();
	woocommerce_output_all_notices();
	$notices = (string) ob_get_clean();
	if ( 'shop' === $slot ) {
		return $notices . $html;
	}
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product ) {
		return $notices . $html;
	}
	if ( isset( WC()->structured_data ) ) {
		WC()->structured_data->generate_product_data( $product ); // Printed in the footer by the shop plugin.
	}
	return $notices . '<div id="product-' . absint( $product->get_id() ) . '" class="' . esc_attr( implode( ' ', wc_get_product_class( 'zola-product-template', $product ) ) ) . '">' . $html . '</div>';
}
add_filter( 'zola_site_template_html', 'zola_builder_shop_template_html', 10, 2 );

/**
 * The product's data tabs, as the shop and its plugins give them: key =>
 * title and printed content.
 *
 * @return array<string, array{title: string, html: string}>
 */
function zola_builder_product_tabs( WC_Product $product ): array {
	$tabs = array();
	zola_builder_product_html( $product, static function () use ( &$tabs ): void {
		if ( zola_builder_is_preview() ) {
			$GLOBALS['withcomments'] = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Lets the reviews show outside the product page while editing.
		}
		foreach ( (array) apply_filters( 'woocommerce_product_tabs', array() ) as $key => $tab ) {
			if ( empty( $tab['callback'] ) || ! is_callable( $tab['callback'] ) ) {
				continue;
			}
			ob_start();
			call_user_func( $tab['callback'], $key, $tab );
			$html = (string) ob_get_clean();
			if ( '' === trim( $html ) ) {
				continue;
			}
			$title = wp_strip_all_tags( (string) apply_filters( 'woocommerce_product_' . $key . '_tab_title', $tab['title'] ?? $key, $key ) );
			$tabs[ sanitize_key( (string) $key ) ] = array( 'title' => $title, 'html' => $html );
		}
	} );
	return $tabs;
}
