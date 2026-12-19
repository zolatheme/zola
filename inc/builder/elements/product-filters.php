<?php
/**
 * Zola Builder element: Product Filters Toggle — a Filter button that opens
 * a panel from the side with the shop's filter widgets (or whatever is put in
 * it). On a wide screen the panel can show in the page instead.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A widget area for the shop's filters, which the toggle shows by default. */
function zola_builder_register_shop_filters_area(): void {
	if ( ! zola_builder_has_shop() ) {
		return;
	}
	register_sidebar( array(
		'name'          => esc_html__( 'Shop filters', 'zola' ),
		'id'            => 'zola-shop-filters',
		'description'   => esc_html__( 'Shown in the panel of a Product Filters Toggle element in Zola Builder. Add the shop\'s filter widgets here.', 'zola' ),
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	) );
}
add_action( 'widgets_init', 'zola_builder_register_shop_filters_area', 11 );

/** Register the Product Filters Toggle element. */
function zola_builder_register_product_filters_element(): void {
	zola_builder_register_element( 'zola_product_filters', array(
		'title'     => __( 'Product Filters Toggle', 'zola' ),
		'icon'      => 'adjustments-horizontal',
		'group'     => 'shop',
		'listed'    => zola_builder_has_shop(),
		'needs'     => 'shop',
		'container' => true,
		'styles'    => array( 'zola-builder-nav', 'zola-builder-shop' ),
		'help'      => __( 'What is put inside shows in the panel: by default the Shop filters widget area (Appearance > Widgets).', 'zola' ),
		'options'   => array(
			'text'   => array( 'type' => 'text', 'label' => __( 'Button text', 'zola' ), 'default' => __( 'Filter', 'zola' ) ),
			'side'   => array( 'type' => 'select', 'label' => __( 'Opens from', 'zola' ), 'default' => 'left', 'choices' => array( 'left' => __( 'Left', 'zola' ), 'right' => __( 'Right', 'zola' ) ), 'control' => 'buttons' ),
			'inline' => array( 'type' => 'select', 'label' => __( 'Shown in the page instead of a button', 'zola' ), 'default' => 'never', 'choices' => array( 'never' => __( 'Never', 'zola' ), 'desktop' => __( 'On wide screens', 'zola' ) ) ),
		),
		'preset'    => array( 'children' => array( array( 'tag' => 'zola_widgets', 'atts' => array( 'area' => 'zola-shop-filters' ) ) ) ),
		'render'    => 'zola_builder_render_product_filters',
	) );
}
add_action( 'init', 'zola_builder_register_product_filters_element', 9 );

function zola_builder_render_product_filters( array $atts, string $inner ): string {
	if ( ! zola_builder_has_shop() ) {
		return zola_builder_no_product( 'zola-el-product-filters' );
	}
	$text = '' === trim( $atts['text'] ) ? __( 'Filter', 'zola' ) : $atts['text'];
	$id   = wp_unique_id( 'zola-filters-' );
	$side = 'right' === $atts['side'] ? 'right' : 'left';
	return '<div class="zola-el-product-filters' . ( 'desktop' === $atts['inline'] ? ' zola-el-product-filters--inline' : '' ) . '">' . zola_builder_panel_button( $id, 'adjustments-horizontal', $text, true, 'zola-el-product-filters__open zola-el-product-button zola-el-product-button--outline' ) . zola_builder_panel( $id, $inner, $text, $side ) . '</div>';
}
