<?php
/**
 * Zola Builder element: Product Next/Prev — links to the previous and next
 * products, in the same category if wished, with their picture.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Product Next/Prev element. */
function zola_builder_register_product_nav_element(): void {
	zola_builder_register_element( 'zola_product_nav', array(
		'title'   => __( 'Product Next/Prev', 'zola' ),
		'icon'    => 'arrows-horizontal',
		'group'   => 'shop',
		'listed'  => zola_builder_has_shop(),
		'needs'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'options' => array(
			'same'    => array( 'type' => 'toggle', 'label' => __( 'Only within the same category', 'zola' ), 'default' => '1' ),
			'images'  => array( 'type' => 'toggle', 'label' => __( 'Show their pictures', 'zola' ), 'default' => '1' ),
			'names'   => array( 'type' => 'toggle', 'label' => __( 'Show their names', 'zola' ), 'default' => '1' ),
		),
		'render'  => 'zola_builder_render_product_nav',
	) );
}
add_action( 'init', 'zola_builder_register_product_nav_element', 9 );

function zola_builder_render_product_nav( array $atts ): string {
	$product = zola_builder_product();
	if ( ! $product ) {
		return zola_builder_no_product( 'zola-el-product-nav' );
	}
	$links = zola_builder_product_html( $product, static function () use ( $atts ): void {
		$html = '';
		foreach ( array( 'prev' => true, 'next' => false ) as $way => $previous ) {
			$other = get_adjacent_post( '' !== $atts['same'], '', $previous, 'product_cat' );
			if ( ! $other instanceof WP_Post ) {
				continue;
			}
			$item = wc_get_product( $other );
			if ( ! $item || ! $item->is_visible() ) {
				continue;
			}
			$label = 'prev' === $way ? __( 'Previous product', 'zola' ) : __( 'Next product', 'zola' );
			$image = '' !== $atts['images'] && $item->get_image_id() ? wp_get_attachment_image( (int) $item->get_image_id(), 'woocommerce_gallery_thumbnail', false, array( 'class' => 'zola-el-product-nav__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '56px' ) ) : '';
			$name  = '' !== $atts['names'] ? '<span class="zola-el-product-nav__name">' . esc_html( $item->get_name() ) . '</span>' : '<span class="screen-reader-text">' . esc_html( $item->get_name() ) . '</span>';
			$html .= '<a class="zola-el-product-nav__link zola-el-product-nav__link--' . $way . '" href="' . esc_url( $item->get_permalink() ) . '" rel="' . $way . '">' . zola_icon( 'prev' === $way ? 'chevron-left' : 'chevron-right', array( 'class' => 'zola-el-product-nav__arrow' ) ) . $image . '<span class="zola-el-product-nav__text"><span class="zola-el-product-nav__label">' . esc_html( $label ) . '</span>' . $name . '</span></a>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	} );
	if ( '' === $links ) {
		return zola_builder_dynamic_placeholder( 'zola-el-product-nav', __( 'No other products to go to.', 'zola' ) );
	}
	return '<nav class="zola-el-product-nav" aria-label="' . esc_attr__( 'More products', 'zola' ) . '">' . $links . '</nav>';
}
