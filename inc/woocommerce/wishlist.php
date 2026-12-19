<?php
/**
 * The wishlist: products a visitor keeps for later. The list lives in the
 * visitor's browser (localStorage), so pages stay cacheable and nothing is
 * stored about anyone; the route below only draws the products asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The wishlist's script, loaded by the elements that use it. */
function zola_wishlist_register_assets(): void {
	$file = '/assets/js/extensions/wishlist.js';
	wp_register_script( 'zola-wishlist', ZOLA_URI . $file, array(), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script( 'zola-wishlist', 'zolaWishlist', array(
		'route'   => esc_url_raw( rest_url( 'zola/v1/wishlist' ) ),
		'add'     => __( 'Add to wishlist', 'zola' ),
		'remove'  => __( 'Remove from wishlist', 'zola' ),
		'added'   => __( 'Added to your wishlist', 'zola' ),
		'removed' => __( 'Removed from your wishlist', 'zola' ),
		'empty'   => __( 'Your wishlist is empty.', 'zola' ),
		'failed'  => __( 'The wishlist could not be loaded.', 'zola' ),
	) );
}
add_action( 'wp_enqueue_scripts', 'zola_wishlist_register_assets', 5 );

/** GET zola/v1/wishlist?ids=1,2,3 — public and read-only. */
function zola_wishlist_route(): void {
	register_rest_route( 'zola/v1', '/wishlist', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'zola_wishlist_response',
		'permission_callback' => '__return_true',
		'args'                => array(
			'ids' => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
		),
	) );
}
add_action( 'rest_api_init', 'zola_wishlist_route' );

/** The products of a wishlist, as list items. Only published products the shop shows, at most 50. */
function zola_wishlist_response( WP_REST_Request $request ): WP_REST_Response {
	$ids   = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $request['ids'] ) ) ) ) ), 0, 50 );
	$items = array();
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_visible() || post_password_required( $id ) ) {
			continue;
		}
		$items[] = array( 'id' => $id, 'html' => zola_wishlist_item_html( $product ) );
	}
	return new WP_REST_Response( array( 'items' => $items ), 200 );
}

/** One product of the wishlist: picture, name, price and a button to take it off. */
function zola_wishlist_item_html( WC_Product $product ): string {
	$url   = esc_url( $product->get_permalink() );
	$image = $product->get_image_id() ? wp_get_attachment_image( (int) $product->get_image_id(), 'woocommerce_gallery_thumbnail', false, array( 'class' => 'zola-wishlist__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '64px' ) ) : '';
	return '<li class="zola-wishlist__item" data-id="' . absint( $product->get_id() ) . '"><a class="zola-wishlist__thumb" href="' . $url . '" tabindex="-1" aria-hidden="true">' . $image . '</a><span class="zola-wishlist__text"><a class="zola-wishlist__name" href="' . $url . '">' . esc_html( $product->get_name() ) . '</a><span class="zola-wishlist__price">' . wp_kses_post( (string) $product->get_price_html() ) . '</span></span><button class="zola-wishlist__remove" type="button" data-zola-wishlist-remove="' . absint( $product->get_id() ) . '">' . zola_icon( 'x' ) . '<span class="screen-reader-text">' . esc_html( sprintf( /* translators: %s: the product's name. */ __( 'Remove %s from the wishlist', 'zola' ), $product->get_name() ) ) . '</span></button></li>';
}
