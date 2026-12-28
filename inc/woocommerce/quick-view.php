<?php
/**
 * Quick view: a product in a window over the list, without leaving it. What the
 * window shows is the theme's own, or a Block made in Zola Builder (the site
 * template "Quick view"), drawn for the product asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Whether a quick view is being drawn: its pictures do not open in a second window, and nothing links to a file. */
function &zola_quick_view_drawing(): bool {
	static $drawing = false;
	return $drawing;
}

/**
 * The button that opens it: a list's eye, or the builder's element.
 *
 * @param WC_Product $product The product.
 * @param string     $class   Its class.
 * @param string     $inside  Its icon and words; empty for the eye alone.
 */
function zola_quick_view_button_html( WC_Product $product, string $class, string $inside = '' ): string {
	zola_quick_view_use( $product );
	return sprintf(
		'<button type="button" class="%1$s" data-zola-quick-view="%2$d" aria-label="%3$s"%4$s aria-haspopup="dialog">%5$s</button>',
		esc_attr( $class ),
		(int) $product->get_id(),
		/* translators: %s: product name. */
		esc_attr( sprintf( __( 'Quick view: %s', 'zola' ), $product->get_name() ) ),
		'' === $inside ? ' title="' . esc_attr__( 'Quick view', 'zola' ) . '"' : '',
		'' === $inside ? '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 5C6.5 5 2.7 9.4 1.5 12c1.2 2.6 5 7 10.5 7s9.3-4.4 10.5-7C21.3 9.4 17.5 5 12 5Zm0 11.5a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9Zm0-2.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg>' : $inside
	);
}

/** The eye on a product in the shop's lists. */
function zola_quick_view_button(): void {
	global $product;
	if ( get_theme_mod( 'zola_shop_quick_view', true ) && $product instanceof WC_Product ) {
		echo zola_quick_view_button_html( $product, 'zola-quick-view-button' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
	}
}
add_action( 'woocommerce_after_shop_loop_item', 'zola_quick_view_button', 15 );

/** Load what the window needs: its script, the one its form is sent with, and the files of the elements it is made of. */
function zola_quick_view_use( WC_Product $product ): void {
	if ( ! wp_script_is( 'zola-quick-view' ) ) {
		$file  = '/assets/js/extensions/quick-view.js';
		$block = zola_site_template_id( 'quickview' );
		wp_enqueue_script( 'zola-quick-view', ZOLA_URI . $file, array(), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_add_inline_script( 'zola-quick-view', 'window.zolaQuickView = ' . wp_json_encode( array(
			'url'     => rest_url( 'zola/v1/quick-view/' ),
			// Another address when the window is designed again or a rule starts: browsers keep what they got for a while.
			'version' => substr( md5( ( $block ? get_post_modified_time( 'U', true, $block ) : '' ) . wp_json_encode( array_map( 'zola_rules_live', array_keys( zola_rule_kinds() ) ) ) ), 0, 8 ),
			'close'   => __( 'Close', 'zola' ),
			'loading' => __( 'Loading…', 'zola' ),
			'error'   => __( 'The product could not be loaded.', 'zola' ),
		) ) . ';', 'before' );
		zola_cart_forms_use();
		if ( $block ) {
			zola_builder_enqueue_used( (string) get_post_field( 'post_content', $block ) );
		}
	}
	// The choices of a product with choices are the shop's script's work.
	if ( $product->is_type( 'variable' ) ) {
		wp_enqueue_script( 'wc-add-to-cart-variation' );
		if ( 'off' !== zola_swatches_mode() ) {
			zola_swatches_use();
		}
	}
}

/** The route the quick view loads a product from. */
function zola_quick_view_route(): void {
	register_rest_route( 'zola/v1', '/quick-view/(?P<id>\d+)', array(
		'methods'             => WP_REST_Server::READABLE,
		'permission_callback' => '__return_true',
		'callback'            => 'zola_quick_view_response',
	) );
}
add_action( 'rest_api_init', 'zola_quick_view_route' );

/** A product for the quick view. Only products anyone may see are shown. */
function zola_quick_view_response( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$found = wc_get_product( (int) $request['id'] );
	if ( ! $found || 'publish' !== get_post_status( $found->get_id() ) || post_password_required( $found->get_id() ) || ! $found->is_visible() ) {
		return new WP_Error( 'zola_quick_view', __( 'Product not found.', 'zola' ), array( 'status' => 404 ) );
	}
	$drawing  =& zola_quick_view_drawing();
	$drawing  = true;
	$html     = zola_builder_product_html( $found, 'zola_quick_view_print' );
	$drawing  = false;
	$response = new WP_REST_Response( array( 'title' => $found->get_name(), 'html' => $html, 'own' => (bool) zola_site_template_id( 'quickview' ) ) );
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}

/** What the window shows: the site's own Block, or the picture and the summary. */
function zola_quick_view_print( WC_Product $product ): void {
	$block = zola_site_template_id( 'quickview' );
	if ( $block ) {
		$html = do_blocks( '<!-- wp:block {"ref":' . $block . '} /-->' );
		echo '<div class="woocommerce entry-content entry-content--builder"><div class="' . esc_attr( implode( ' ', wc_get_product_class( '', $product ) ) ) . '">' . $html . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Builder elements escape their own output.
		return;
	}
	echo '<div class="zola-quick-view__image">' . zola_product_badges_html( $product ) . ( $product->get_image_id() ? wp_get_attachment_image( $product->get_image_id(), 'woocommerce_single', false, array( 'sizes' => '(max-width: 700px) 100vw, 460px' ) ) : wc_placeholder_img( 'woocommerce_single' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built; image markup from WordPress.
	echo '<div class="zola-quick-view__summary woocommerce"><div class="product">';
	echo '<h2 class="product_title">' . esc_html( $product->get_name() ) . '</h2>';
	woocommerce_template_single_price();
	woocommerce_template_single_rating();
	woocommerce_template_single_excerpt();
	if ( $product->is_type( array( 'simple', 'variable' ) ) && 'off' === zola_catalog_mode() ) {
		woocommerce_template_single_add_to_cart();
	}
	echo '<a class="zola-quick-view__more" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'View full details', 'zola' ) . '</a>';
	echo '</div></div>';
}

/** The window as a part of the site that can be made in Zola Builder, shown there with a product. */
add_filter( 'zola_site_template_slots', static fn( array $slots ): array => $slots + array(
	'quickview' => array( 'label' => __( 'Quick view', 'zola' ), 'where' => __( 'The window that shows a product over a list. Use the product elements.', 'zola' ) ),
), 20 );
add_filter( 'zola_site_template_sample_types', static fn( array $types ): array => $types + array( 'quickview' => 'product' ) );

/** In the editor it stands in a box of its own size, as it opens over the page. */
function zola_quick_view_canvas( array $around, int $block_id ): array {
	return 'quickview' === zola_site_template_slot_of( $block_id ) ? array( '<div class="zola-quick-view zola-quick-view--preview"><div class="zola-quick-view__body zola-quick-view__body--own"><div class="woocommerce entry-content entry-content--builder"><div class="product">', '</div></div></div></div>' ) : $around;
}
add_filter( 'zola_builder_canvas_around', 'zola_quick_view_canvas', 10, 2 );
