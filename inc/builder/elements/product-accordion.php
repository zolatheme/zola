<?php
/**
 * Zola Builder element: Product Accordion — the product's description,
 * details and reviews as sections that open and close (no script).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Accordion element. */
function zola_builder_register_product_accordion_element(): void {
	zola_builder_register_element( 'zola_product_accordion', array(
		'title'   => __( 'Product Accordion', 'zola' ),
		'icon'    => 'layout-list',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'options' => array(
			'first' => array( 'type' => 'toggle', 'label' => __( 'The first one starts open', 'zola' ), 'default' => '1' ),
			'one'   => array( 'type' => 'toggle', 'label' => __( 'Only one open at a time', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_accordion',
	) );
}
add_action( 'init', 'zola_builder_register_product_accordion_element', 9 );

function zola_builder_render_product_accordion( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-accordion' );
	}
	$tabs = zola_builder_product_tabs( $product );
	if ( ! $tabs ) {
		return '';
	}
	$group = '' !== $atts['one'] ? ' name="' . esc_attr( wp_unique_id( 'zola-product-accordion-' ) ) . '"' : '';
	$html  = '';
	$index = 0;
	foreach ( $tabs as $key => $tab ) {
		$open  = ( 0 === $index && '' !== $atts['first'] ) || zola_builder_is_preview() ? ' open' : '';
		$html .= '<details class="zola-el-product-accordion__item" id="tab-' . esc_attr( $key ) . '"' . $group . $open . '><summary class="zola-el-product-accordion__title">' . esc_html( $tab['title'] ) . zola_icon( 'chevron-down', array( 'class' => 'zola-el-product-accordion__icon' ) ) . '</summary><div class="zola-el-product-accordion__body">' . $tab['html'] . '</div></details>';
		++$index;
	}
	return '<div class="zola-el-product-accordion">' . $html . '</div>'; // Tab contents come from the shop plugin's templates, which escape them.
}
