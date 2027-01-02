<?php
/**
 * Zola Builder element: Quick View — a button that shows the product in a
 * window over the page, so a visitor can look at it, choose and buy without
 * leaving a list. What the window shows is made in Zola > Site Builder.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Quick View element. */
function zola_builder_register_product_quick_view_element(): void {
	zola_builder_register_element( 'zola_product_quick_view', array(
		'title'   => __( 'Quick View', 'zola' ),
		'icon'    => 'eye',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'help'    => __( 'What the window shows can be made in Zola Builder too: Zola > Site Builder > Quick view.', 'zola' ),
		'options' => array(
			'show'  => array( 'type' => 'select', 'label' => __( 'Show', 'zola' ), 'default' => 'text', 'choices' => array( 'text' => __( 'Words', 'zola' ), 'icon' => __( 'Icon', 'zola' ), 'both' => __( 'Both', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'text' => 'letter-t', 'icon' => 'icons', 'both' => 'text-caption' ) ),
			'text'  => array( 'type' => 'text', 'label' => __( 'Button text', 'zola' ), 'default' => __( 'Quick view', 'zola' ), 'needs' => array( 'show' => array( 'text', 'both' ) ) ),
			'icon'  => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ), 'default' => 'eye', 'needs' => array( 'show' => array( 'icon', 'both' ) ) ),
			'look'  => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'outline', 'choices' => array( 'solid' => _x( 'Solid', 'look of a button', 'zola' ), 'outline' => __( 'Outline', 'zola' ), 'link' => __( 'Link', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'solid' => 'bucket-droplet', 'outline' => 'rectangle', 'link' => 'link' ) ),
			'full'  => array( 'type' => 'toggle', 'label' => __( 'As wide as the space', 'zola' ) ),
			'hover' => array( 'type' => 'toggle', 'label' => __( 'Show it only when the product is pointed at', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_product_quick_view',
	) );
}
add_action( 'init', 'zola_builder_register_product_quick_view_element', 9 );

function zola_builder_render_product_quick_view( array $atts ): string {
	$product = zola_builder_product();
	// Inside the window itself there is nothing to open.
	if ( ! $product || zola_quick_view_drawing() ) {
		return zola_builder_no_product( 'zola-el-quick-view' );
	}
	$text  = '' === trim( $atts['text'] ) ? __( 'Quick view', 'zola' ) : $atts['text'];
	$look  = in_array( $atts['look'], array( 'solid', 'outline', 'link' ), true ) ? $atts['look'] : 'outline';
	$icon  = 'text' === $atts['show'] ? '' : zola_icon( '' === $atts['icon'] ? 'eye' : $atts['icon'] );
	$label = 'icon' === $atts['show'] ? '' : '<span>' . esc_html( $text ) . '</span>';
	$class = 'zola-el-product-button zola-el-product-button--' . $look . ( '' === $label ? ' zola-el-product-button--icon' : '' ) . ( '' === $atts['full'] ? '' : ' zola-el-product-button--full' );
	return '<div class="zola-el-quick-view' . ( '' === $atts['hover'] ? '' : ' zola-el-quick-view--hover' ) . '">' . zola_quick_view_button_html( $product, $class, $icon . $label ) . '</div>';
}
