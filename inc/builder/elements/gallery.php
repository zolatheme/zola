<?php
/**
 * Zola Builder element: Gallery.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Gallery element. */
function zola_builder_register_gallery_element(): void {
	zola_builder_register_element( 'zola_gallery', array(
		'title'   => __( 'Gallery', 'zola' ),
		'icon'    => 'format-gallery',
		'group'   => 'media',
		'options' => array(
			'ids'     => array( 'type' => 'images', 'label' => __( 'Images', 'zola' ) ),
			'columns' => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 8, 'responsive' => true, 'mobile' => '2' ),
			'gap'     => array( 'type' => 'length', 'label' => __( 'Space between images', 'zola' ), 'default' => '12px' ),
			'ratio'   => array( 'type' => 'select', 'label' => __( 'Image shape', 'zola' ), 'default' => '1/1', 'choices' => array( '1/1' => __( 'Square', 'zola' ), '4/3' => __( 'Landscape', 'zola' ), '3/4' => __( 'Portrait', 'zola' ), '' => __( 'Original', 'zola' ) ) ),
			'radius'  => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
			'link'    => array( 'type' => 'toggle', 'label' => __( 'Open the full image on click', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_gallery',
	) );
}
add_action( 'init', 'zola_builder_register_gallery_element', 9 );

function zola_builder_render_gallery( array $atts ): string {
	$tablet = '' === $atts['columns_t'] ? $atts['columns'] : $atts['columns_t'];
	$sizes  = zola_builder_image_sizes( array(
		'desktop' => (int) $atts['columns'],
		'tablet'  => (int) $tablet,
		'mobile'  => '' === $atts['columns_m'] ? 2 : (int) $atts['columns_m'],
	) );

	$items = '';
	foreach ( wp_parse_id_list( $atts['ids'] ) as $id ) {
		$image = wp_attachment_is_image( $id ) ? wp_get_attachment_image( $id, 'medium_large', false, array( 'class' => 'zola-el-gallery__img', 'sizes' => $sizes ) ) : '';
		if ( '' !== $image && '' !== $atts['link'] ) {
			/* translators: %s: image title. */
			$label = sprintf( __( 'Open image: %s', 'zola' ), get_the_title( $id ) );
			$image = '<a href="' . esc_url( (string) wp_get_attachment_url( $id ) ) . '" aria-label="' . esc_attr( $label ) . '">' . $image . '</a>';
		}
		$items .= $image;
	}
	if ( '' === $items ) {
		return '';
	}
	$style = zola_builder_style( zola_builder_device_vars( 'columns', $atts, 'columns' ) + array(
		'--zb-gallery-gap' => $atts['gap'],
		'--zb-ratio'       => $atts['ratio'],
		'--zb-radius'      => $atts['radius'],
	) );
	return '<div class="zola-el-gallery"' . zola_builder_style_attr( $style ) . '>' . $items . '</div>';
}
