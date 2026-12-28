<?php
/**
 * Zola Builder element: Product Tabs — the product's description, details and
 * reviews (and any tab a plugin adds) as tabs. Product Accordion shows the
 * same as sections that open and close.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Tabs element. */
function zola_builder_register_product_tabs_element(): void {
	zola_builder_register_element( 'zola_product_tabs', array(
		'title'   => __( 'Product Tabs', 'zola' ),
		'icon'    => 'layout-navbar',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-tabs', 'zola-builder-shop' ),
		'scripts' => array( 'zola-builder-tabs' ),
		'options' => array(
			'align' => array( 'type' => 'select', 'label' => __( 'Tabs', 'zola' ), 'default' => 'left', 'choices' => array( 'left' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ) ), 'control' => 'buttons' ),
		),
		'render'  => 'zola_builder_render_product_tabs',
	) );
}
add_action( 'init', 'zola_builder_register_product_tabs_element', 9 );

function zola_builder_render_product_tabs( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-tabs' );
	}
	$tabs = zola_builder_product_tabs( $product );
	if ( ! $tabs ) {
		return '';
	}
	// The markup of the Tabs element, so the theme's script makes them tabs (and shows every panel without it).
	$buttons = '';
	$panels  = '';
	$index   = 0;
	foreach ( $tabs as $key => $tab ) {
		$buttons .= '<button type="button" class="zola-el-tabs__button' . ( 0 === $index ? ' is-active' : '' ) . '">' . esc_html( $tab['title'] ) . '</button>';
		$panels  .= '<div class="zola-el-tab' . ( 0 === $index ? ' is-active' : '' ) . '" id="tab-' . esc_attr( $key ) . '"><p class="zola-el-tab__title">' . esc_html( $tab['title'] ) . '</p>' . $tab['html'] . '</div>';
		++$index;
	}
	$align = 'center' === $atts['align'] ? 'center' : 'left';
	return '<div class="zola-el-tabs zola-el-product-tabs woocommerce-tabs"><div class="zola-el-tabs__list zola-el-tabs__list--' . $align . '">' . $buttons . '</div>' . $panels . '</div>'; // Tab contents come from the shop plugin's templates, which escape them.
}
