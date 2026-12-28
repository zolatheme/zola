<?php
/**
 * Zola Builder element: Product Deals — a list of the products that have
 * offers or quantity deals, its item designed like a Products Query's.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Deals element. */
function zola_builder_register_product_deals_element(): void {
	$card                = zola_builder_product_card();
	$card['children'][3] = array( 'tag' => 'zola_product_deal_price' );
	zola_builder_register_element( 'zola_product_deals', array(
		'title'     => __( 'Product Deals', 'zola' ),
		'icon'      => 'rosette-discount-check',
		'group'     => 'shop',
		'listed'    => zola_builder_has_shop(),
		'needs'     => 'shop',
		'container' => true,
		'loop'      => true,
		'part'      => 'zola-el-query__item',
		'styles'    => array( 'zola-builder-loop', 'zola-builder-shop' ),
		'help'      => __( 'The products with offers or quantity deals: those of Zola > Shop rules, and the ones with quantity deals of their own.', 'zola' ),
		'options'   => array(
			'heading' => array( 'type' => 'text', 'label' => __( 'Heading', 'zola' ), 'default' => __( 'Buy more, save more', 'zola' ) ),
			'count'   => array( 'type' => 'number', 'label' => __( 'How many', 'zola' ), 'default' => '4', 'min' => 1, 'max' => 24, 'control' => 'range' ),
			'order'   => zola_builder_products_order_option(),
		) + zola_builder_products_layout_options(),
		'preset'    => array( 'children' => array( $card ) ),
		'render'    => 'zola_builder_render_product_deals',
	) );
}
add_action( 'init', 'zola_builder_register_product_deals_element', 9 );

function zola_builder_render_product_deals( array $atts, string $inner, string $tag, array $node ): string {
	return zola_builder_render_product_list( $atts, $node, 'deals' );
}
