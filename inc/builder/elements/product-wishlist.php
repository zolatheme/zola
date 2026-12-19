<?php
/**
 * Zola Builder element: Add to Wishlist — a heart that keeps the product in
 * the visitor's wishlist (in their browser), and says whether it is kept.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Add to Wishlist element. */
function zola_builder_register_product_wishlist_element(): void {
	zola_builder_register_element( 'zola_product_wishlist', array(
		'title'   => __( 'Add to Wishlist', 'zola' ),
		'icon'    => 'heart',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'scripts' => array( 'zola-wishlist' ),
		'options' => array(
			'show_text' => array( 'type' => 'toggle', 'label' => __( 'Show the words beside the heart', 'zola' ) ),
			'add'       => array( 'type' => 'text', 'label' => __( 'Words to add', 'zola' ), 'default' => __( 'Add to wishlist', 'zola' ) ),
			'remove'    => array( 'type' => 'text', 'label' => __( 'Words when kept', 'zola' ), 'default' => __( 'Remove from wishlist', 'zola' ) ),
			'corner'    => array( 'type' => 'toggle', 'label' => __( 'Over the picture\'s corner (in a list item)', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_wishlist',
	) );
}
add_action( 'init', 'zola_builder_register_product_wishlist_element', 9 );

function zola_builder_render_product_wishlist( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-wishlist' );
	}
	$add    = '' === trim( $atts['add'] ) ? __( 'Add to wishlist', 'zola' ) : $atts['add'];
	$remove = '' === trim( $atts['remove'] ) ? __( 'Remove from wishlist', 'zola' ) : $atts['remove'];
	$label  = '' !== $atts['show_text'] ? '<span class="zola-el-wishlist__label">' . esc_html( $add ) . '</span>' : '<span class="zola-el-wishlist__label screen-reader-text">' . esc_html( $add ) . '</span>';
	$class  = 'zola-el-wishlist' . ( '' !== $atts['corner'] ? ' zola-el-wishlist--corner' : '' ) . ( '' !== $atts['show_text'] ? ' zola-el-wishlist--text' : '' );
	return '<div class="' . esc_attr( $class ) . '"><button class="zola-el-wishlist__button" type="button" data-zola-wishlist="' . absint( $product->get_id() ) . '" data-text-add="' . esc_attr( $add ) . '" data-text-remove="' . esc_attr( $remove ) . '" title="' . esc_attr( $product->get_name() ) . '">' . zola_icon( 'heart', array( 'class' => 'zola-el-wishlist__off' ) ) . zola_icon( 'heart-filled', array( 'class' => 'zola-el-wishlist__on' ) ) . $label . '</button></div>';
}
