<?php
/**
 * Zola Builder element: Product Offers — the offers a product is part of, as
 * the shop's rules have them now ("Buy 2, get 1 free").
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Offers element. */
function zola_builder_register_product_offers_element(): void {
	zola_builder_register_element( 'zola_product_offers', array(
		'title'   => __( 'Product Offers', 'zola' ),
		'icon'    => 'gift',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'help'    => __( 'Offers such as "Buy 2, get 1 free" are set in Zola > Shop rules > Discounts.', 'zola' ),
		'options' => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
			'look'  => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'boxed', 'choices' => array( 'boxed' => __( 'In a box', 'zola' ), 'plain' => __( 'Plain', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'boxed' => 'article', 'plain' => 'menu-2' ) ),
		),
		'render'  => 'zola_builder_render_product_offers',
	) );
}
add_action( 'init', 'zola_builder_register_product_offers_element', 9 );

function zola_builder_render_product_offers( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-offers' );
	}
	$words = array_map( 'zola_deal_words', zola_deal_offers( $product ) );
	if ( ! $words ) {
		return zola_builder_dynamic_placeholder( 'zola-el-offers', __( 'This product has no offers now.', 'zola' ) );
	}
	$items = implode( '', array_map( static fn( string $text ): string => '<li class="zola-el-offers__item">' . zola_icon( 'gift' ) . '<span>' . esc_html( $text ) . '</span></li>', $words ) );
	$title = trim( $atts['title'] );
	return '<div class="zola-el-offers' . ( 'plain' === $atts['look'] ? '' : ' zola-el-offers--boxed' ) . '">' . ( '' === $title ? '' : '<p class="zola-el-offers__title">' . esc_html( $title ) . '</p>' ) . '<ul role="list">' . $items . '</ul></div>';
}
