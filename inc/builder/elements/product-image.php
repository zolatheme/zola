<?php
/**
 * Zola Builder element: Product Image — the product's main picture, with the
 * sale badge, linked to the product in a list, and its second picture shown
 * when pointed at.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Image element. */
function zola_builder_register_product_image_element(): void {
	zola_builder_register_element( 'zola_product_image', array(
		'title'   => __( 'Product Image', 'zola' ),
		'icon'    => 'photo',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'options' => array(
			'ratio'  => array( 'type' => 'select', 'label' => __( 'Shape', 'zola' ), 'default' => '1/1', 'choices' => array( '' => __( 'As uploaded', 'zola' ), '1/1' => __( 'Square', 'zola' ), '3/4' => __( 'Portrait', 'zola' ), '4/3' => __( 'Landscape', 'zola' ) ) ),
			'badge'  => array( 'type' => 'toggle', 'label' => __( 'Show the sale badge', 'zola' ), 'default' => '1' ),
			'hover'  => array( 'type' => 'toggle', 'label' => __( 'Show the second picture when pointed at', 'zola' ), 'default' => '1' ),
			'link'   => array( 'type' => 'toggle', 'label' => __( 'Link to the product', 'zola' ), 'default' => '1' ),
			'radius' => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ), 'default' => '8px' ),
		),
		'render'  => 'zola_builder_render_product_image',
	) );
}
add_action( 'init', 'zola_builder_register_product_image_element', 9 );

function zola_builder_render_product_image( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-image' );
	}
	$id    = (int) $product->get_image_id();
	$sizes = zola_builder_image_sizes();
	$name  = $product->get_name();
	$html  = $id ? wp_get_attachment_image( $id, 'woocommerce_single', false, array( 'class' => 'zola-el-product-image__img', 'alt' => $name, 'sizes' => $sizes ) ) : wc_placeholder_img( 'woocommerce_single', array( 'class' => 'zola-el-product-image__img', 'alt' => '' ) );
	$extra = $product->get_gallery_image_ids();
	if ( '' !== $atts['hover'] && $extra && wp_attachment_is_image( (int) $extra[0] ) ) {
		$html .= wp_get_attachment_image( (int) $extra[0], 'woocommerce_single', false, array( 'class' => 'zola-el-product-image__img zola-el-product-image__img--hover', 'alt' => '', 'loading' => 'lazy', 'sizes' => $sizes ) );
	}
	// In a list the title links to the product too, so the picture's link is left out of the keyboard's way.
	$in_list = (bool) zola_builder_item_stack();
	if ( '' !== $atts['link'] && ( $in_list || ! ( function_exists( 'is_product' ) && is_product() ) ) ) {
		$html = '<a class="zola-el-product-image__link" href="' . esc_url( $product->get_permalink() ) . '"' . ( $in_list ? ' tabindex="-1" aria-hidden="true"' : ' aria-label="' . esc_attr( $name ) . '"' ) . '>' . $html . '</a>';
	}
	$badge = '';
	if ( '' !== $atts['badge'] && $product->is_on_sale() ) {
		$badge = (string) apply_filters( 'woocommerce_sale_flash', '<span class="onsale">' . esc_html__( 'Sale!', 'zola' ) . '</span>', get_post( $product->get_id() ), $product );
	}
	$ratio = in_array( $atts['ratio'], array( '1/1', '3/4', '4/3' ), true ) ? $atts['ratio'] : '';
	$style = zola_builder_style( array( '--zb-ratio' => $ratio, '--zb-radius' => $atts['radius'] ) );
	return '<figure class="zola-el-product-image' . ( '' === $ratio ? '' : ' zola-el-product-image--ratio' ) . '"' . zola_builder_style_attr( $style ) . '>' . wp_kses_post( $badge ) . $html . '</figure>';
}
