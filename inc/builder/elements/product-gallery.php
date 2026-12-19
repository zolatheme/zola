<?php
/**
 * Zola Builder element: Product Gallery — every picture of the product in a
 * strip that swipes (no script), thumbnails that jump to each, and a larger
 * view in the theme's lightbox. A product with choices shows the picture of
 * the choice made.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Gallery element. */
function zola_builder_register_product_gallery_element(): void {
	zola_builder_register_element( 'zola_product_gallery', array(
		'title'   => __( 'Product Gallery', 'zola' ),
		'icon'    => 'photo-scan',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'scripts' => array( 'zola-builder-shop' ),
		'options' => array(
			'thumbs'   => array( 'type' => 'select', 'label' => __( 'Thumbnails', 'zola' ), 'default' => 'below', 'choices' => array( 'below' => __( 'Below', 'zola' ), 'left' => __( 'On the left', 'zola' ), 'none' => __( 'None (dots)', 'zola' ) ), 'control' => 'buttons' ),
			'ratio'    => array( 'type' => 'select', 'label' => __( 'Shape', 'zola' ), 'default' => '1/1', 'choices' => array( '' => __( 'As uploaded', 'zola' ), '1/1' => __( 'Square', 'zola' ), '3/4' => __( 'Portrait', 'zola' ), '4/3' => __( 'Landscape', 'zola' ) ) ),
			'lightbox' => array( 'type' => 'toggle', 'label' => __( 'Open larger in a lightbox', 'zola' ), 'default' => '1' ),
			'badge'    => array( 'type' => 'toggle', 'label' => __( 'Show the sale badge', 'zola' ), 'default' => '1' ),
			'radius'   => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ), 'default' => '8px' ),
		),
		'render'  => 'zola_builder_render_product_gallery',
	) );
}
add_action( 'init', 'zola_builder_register_product_gallery_element', 9 );

/** The small script of the shop elements: the gallery's thumbnails and the picture of the choice made. */
function zola_builder_register_shop_script(): void {
	$file = '/assets/js/builder/shop.js';
	wp_register_script( 'zola-builder-shop', ZOLA_URI . $file, array(), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_shop_script', 5 );

function zola_builder_render_product_gallery( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-gallery' );
	}
	$ids = array_values( array_filter( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ), static fn( int $id ): bool => $id > 0 && wp_attachment_is_image( $id ) ) );
	$ids = array_values( array_unique( $ids ) );
	$id  = wp_unique_id( 'zola-gallery-' );

	$slides = '';
	$thumbs = '';
	$name   = $product->get_name();
	foreach ( $ids as $index => $image ) {
		$alt = trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) );
		$alt = '' === $alt ? ( 0 === $index ? $name : '' ) : $alt;
		$img = wp_get_attachment_image( $image, 'woocommerce_single', false, array( 'class' => 'zola-el-product-gallery__img', 'alt' => $alt, 'sizes' => zola_builder_image_sizes() ) + ( 0 === $index ? array() : array( 'loading' => 'lazy' ) ) );
		if ( '' !== $atts['lightbox'] && ! zola_builder_is_preview() ) {
			/* translators: 1: the picture's number, 2: how many there are. */
			$label = sprintf( __( 'Show picture %1$d of %2$d larger', 'zola' ), $index + 1, count( $ids ) );
			$img   = '<a href="' . esc_url( (string) wp_get_attachment_url( $image ) ) . '" aria-label="' . esc_attr( $label ) . '"' . zola_lightbox_image_attrs( $image, $alt, (string) wp_get_attachment_caption( $image ) ) . '>' . $img . '</a>';
		}
		$slides .= '<li class="zola-el-product-gallery__slide" id="' . esc_attr( $id . '-' . ( $index + 1 ) ) . '">' . $img . '</li>';
		/* translators: %d: the picture's number. */
		$thumbs .= '<li><a class="zola-el-product-gallery__thumb' . ( 0 === $index ? ' is-active' : '' ) . '" href="#' . esc_attr( $id . '-' . ( $index + 1 ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Picture %d', 'zola' ), $index + 1 ) ) . '"' . ( 0 === $index ? ' aria-current="true"' : '' ) . '>' . ( 'none' === $atts['thumbs'] ? '' : wp_get_attachment_image( $image, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '100px' ) ) ) . '</a></li>';
	}
	if ( ! $slides ) {
		$slides = '<li class="zola-el-product-gallery__slide">' . wc_placeholder_img( 'woocommerce_single', array( 'class' => 'zola-el-product-gallery__img' ) ) . '</li>';
		$thumbs = '';
	}
	$badge = '';
	if ( '' !== $atts['badge'] && $product->is_on_sale() ) {
		$badge = (string) apply_filters( 'woocommerce_sale_flash', '<span class="onsale">' . esc_html__( 'Sale!', 'zola' ) . '</span>', get_post( $product->get_id() ), $product );
	}
	$ratio  = in_array( $atts['ratio'], array( '1/1', '3/4', '4/3' ), true ) ? $atts['ratio'] : '';
	$style  = zola_builder_style( array( '--zb-ratio' => $ratio, '--zb-radius' => $atts['radius'] ) );
	$nav    = count( $ids ) > 1 ? '<ul class="zola-el-product-gallery__thumbs" role="list">' . $thumbs . '</ul>' : '';
	$thumbs = in_array( $atts['thumbs'], array( 'below', 'left', 'none' ), true ) ? $atts['thumbs'] : 'below';
	return '<div class="zola-el-product-gallery zola-el-product-gallery--' . esc_attr( $thumbs ) . ( '' === $ratio ? '' : ' zola-el-product-gallery--ratio' ) . '"' . zola_builder_style_attr( $style ) . ' data-zola-gallery>'
		. '<div class="zola-el-product-gallery__stage">' . wp_kses_post( $badge ) . '<ul class="zola-el-product-gallery__slides" role="list" tabindex="0" aria-label="' . esc_attr( sprintf( /* translators: %s: the product's name. */ __( 'Pictures of %s', 'zola' ), $name ) ) . '">' . $slides . '</ul></div>' . $nav . '</div>';
}
