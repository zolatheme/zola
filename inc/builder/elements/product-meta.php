<?php
/**
 * Zola Builder element: Product Meta — the product's code (SKU), categories,
 * tags and stock, each line chosen.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Meta element. */
function zola_builder_register_product_meta_element(): void {
	zola_builder_register_element( 'zola_product_meta', array(
		'title'   => __( 'Product Meta', 'zola' ),
		'icon'    => 'list-details',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'bundles' => array( 'typography' ),
		'options' => array(
			'sku'        => array( 'type' => 'toggle', 'label' => __( 'Product code (SKU)', 'zola' ), 'default' => '1' ),
			'categories' => array( 'type' => 'toggle', 'label' => __( 'Categories', 'zola' ), 'default' => '1' ),
			'tags'       => array( 'type' => 'toggle', 'label' => __( 'Tags', 'zola' ), 'default' => '1' ),
			'stock'      => array( 'type' => 'toggle', 'label' => __( 'Stock', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_meta',
	) );
}
add_action( 'init', 'zola_builder_register_product_meta_element', 9 );

function zola_builder_render_product_meta( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-meta' );
	}
	$rows = array();
	if ( '' !== $atts['sku'] && wc_product_sku_enabled() && $product->get_sku() ) {
		$rows[] = array( __( 'SKU:', 'zola' ), '<span class="sku">' . esc_html( $product->get_sku() ) . '</span>' );
	}
	if ( '' !== $atts['categories'] ) {
		$list = wc_get_product_category_list( $product->get_id(), ', ' );
		if ( $list ) {
			$rows[] = array( _n( 'Category:', 'Categories:', count( $product->get_category_ids() ), 'zola' ), $list );
		}
	}
	if ( '' !== $atts['tags'] ) {
		$list = wc_get_product_tag_list( $product->get_id(), ', ' );
		if ( $list ) {
			$rows[] = array( _n( 'Tag:', 'Tags:', count( $product->get_tag_ids() ), 'zola' ), $list );
		}
	}
	if ( '' !== $atts['stock'] ) {
		$stock = wc_get_stock_html( $product );
		if ( '' !== trim( wp_strip_all_tags( $stock ) ) ) {
			$rows[] = array( __( 'Availability:', 'zola' ), $stock );
		}
	}
	if ( ! $rows ) {
		return zola_builder_dynamic_placeholder( 'zola-el-product-meta', __( 'Nothing to show for this product.', 'zola' ) );
	}
	$html = '';
	foreach ( $rows as $row ) {
		$html .= '<div class="zola-el-product-meta__row"><dt>' . esc_html( $row[0] ) . '</dt><dd>' . wp_kses_post( $row[1] ) . '</dd></div>';
	}
	$parts = zola_builder_bundle_parts( 'zola_product_meta', $atts );
	return '<dl class="zola-el-product-meta product_meta' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $html . '</dl>';
}
