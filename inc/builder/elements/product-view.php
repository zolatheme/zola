<?php
/**
 * Zola Builder element: View Product — a button to the product's page, named
 * after the product for screen readers.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the View Product element. */
function zola_builder_register_product_view_element(): void {
	zola_builder_register_element( 'zola_product_view', array(
		'title'   => __( 'View Product', 'zola' ),
		'icon'    => 'eye',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'options' => array(
			'text' => array( 'type' => 'text', 'label' => __( 'Button text', 'zola' ), 'default' => __( 'View product', 'zola' ) ),
			'look' => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'outline', 'choices' => array( 'solid' => _x( 'Solid', 'look of a button', 'zola' ), 'outline' => __( 'Outline', 'zola' ), 'link' => __( 'Link', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'solid' => 'bucket-droplet', 'outline' => 'rectangle', 'link' => 'link' ) ),
			'full' => array( 'type' => 'toggle', 'label' => __( 'As wide as the space', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_view',
	) );
}
add_action( 'init', 'zola_builder_register_product_view_element', 9 );

function zola_builder_render_product_view( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-view' );
	}
	$text = '' === trim( $atts['text'] ) ? __( 'View product', 'zola' ) : $atts['text'];
	$look = in_array( $atts['look'], array( 'solid', 'outline', 'link' ), true ) ? $atts['look'] : 'outline';
	return '<div class="zola-el-product-view"><a class="zola-el-product-button zola-el-product-button--' . esc_attr( $look ) . ( '' === $atts['full'] ? '' : ' zola-el-product-button--full' ) . '" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $text ) . '<span class="screen-reader-text">: ' . esc_html( $product->get_name() ) . '</span></a></div>';
}
