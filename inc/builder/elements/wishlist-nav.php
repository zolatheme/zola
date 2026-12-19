<?php
/**
 * Zola Builder element: Wishlist Nav Item — a heart with the number of
 * products kept, opening the wishlist in a panel from the side.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Wishlist Nav Item element. */
function zola_builder_register_wishlist_nav_element(): void {
	zola_builder_register_element( 'zola_wishlist_nav', array(
		'title'   => __( 'Wishlist Nav Item', 'zola' ),
		'icon'    => 'heart',
		'group'   => 'navigation',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-nav', 'zola-builder-shop' ),
		'scripts' => array( 'zola-wishlist' ),
		'help'    => __( 'Needs WooCommerce. The wishlist is kept in the visitor\'s browser.', 'zola' ),
		'options' => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Panel title', 'zola' ), 'default' => __( 'Wishlist', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_wishlist_nav',
	) );
}
add_action( 'init', 'zola_builder_register_wishlist_nav_element', 9 );

function zola_builder_render_wishlist_nav( array $atts ): string {
	if ( ! zola_builder_has_shop() ) {
		return zola_builder_dynamic_placeholder( 'zola-el-wishlist-nav', __( 'Wishlist (WooCommerce)', 'zola' ) );
	}
	$title = '' === trim( $atts['title'] ) ? __( 'Wishlist', 'zola' ) : $atts['title'];
	$count = '<span class="zola-wishlist-count" hidden>0</span>';
	$shop  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	$list  = '<p class="zola-el-mini-cart__title">' . esc_html( $title ) . '</p><div class="zola-wishlist" data-zola-wishlist-list><ul class="zola-wishlist__items" role="list"></ul><p class="zola-wishlist__empty">' . esc_html__( 'Your wishlist is empty.', 'zola' ) . ' <a href="' . esc_url( $shop ) . '">' . esc_html__( 'Browse the shop', 'zola' ) . '</a></p></div>';
	if ( zola_builder_is_preview() ) {
		return '<div class="zola-el-wishlist-nav"><span class="zola-el-icon-link">' . zola_icon( 'heart' ) . '<span class="screen-reader-text">' . esc_html( $title ) . '</span>' . $count . '</span></div>';
	}
	$id = wp_unique_id( 'zola-wishlist-' );
	return '<div class="zola-el-wishlist-nav">' . zola_builder_panel_button( $id, 'heart', $title, false, 'zola-el-icon-link zola-el-wishlist-nav__open', $count ) . zola_builder_panel( $id, $list, $title, 'right' ) . '</div>';
}
