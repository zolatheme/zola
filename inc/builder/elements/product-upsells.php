<?php
/**
 * Zola Builder element: Product Up-sells — The products set as up-sells of the product shown (Product data > Linked products).
 * Its item is designed like a Products Query's.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Up-sells element. */
function zola_builder_register_product_upsells_element(): void {
	zola_builder_register_element( 'zola_product_upsells', array(
		'title'     => __( 'Product Up-sells', 'zola' ),
		'icon'      => 'trending-up',
		'group'     => 'shop',
		'listed'    => zola_builder_has_shop(),
		'needs'     => 'shop',
		'container' => true,
		'loop'      => true,
		'part'      => 'zola-el-query__item',
		'styles'    => array( 'zola-builder-loop', 'zola-builder-shop' ),
		'help'      => __( 'The products set as up-sells of the product shown (Product data > Linked products).', 'zola' ),
		'options'   => array(
			'heading' => array( 'type' => 'text', 'label' => __( 'Heading', 'zola' ), 'default' => __( 'You may also like', 'zola' ) ),
			'count'   => array( 'type' => 'number', 'label' => __( 'How many', 'zola' ), 'default' => '4', 'min' => 1, 'max' => 12, 'control' => 'range' ),
			'order'   => array( 'default' => 'menu' ) + zola_builder_products_order_option(),
		) + zola_builder_products_layout_options(),
		'preset'    => array( 'children' => array( zola_builder_product_card() ) ),
		'render'    => 'zola_builder_render_product_upsells',
	) );
}
add_action( 'init', 'zola_builder_register_product_upsells_element', 9 );

function zola_builder_render_product_upsells( array $atts, string $inner, string $tag, array $node ): string {
	return zola_builder_render_product_list( $atts, $node, 'upsells' );
}
