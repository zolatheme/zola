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
		'icon'    => 'library-photo',
		'group'   => 'media',
		'options' => array(
			'ids'      => array( 'type' => 'images', 'label' => __( 'Images', 'zola' ) ),
			'columns'  => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 8, 'responsive' => true, 'mobile' => '2' ),
			'gap'      => array( 'type' => 'length', 'label' => __( 'Space between images', 'zola' ), 'default' => '12px' ),
			'ratio'    => array( 'type' => 'select', 'label' => __( 'Image shape', 'zola' ), 'default' => '1/1', 'choices' => array( '1/1' => __( 'Square', 'zola' ), '4/3' => __( 'Landscape', 'zola' ), '3/4' => __( 'Portrait', 'zola' ), '' => __( 'Original', 'zola' ) ) ),
			'radius'   => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
			'link'     => array( 'type' => 'toggle', 'label' => __( 'Open the full image on click', 'zola' ) ),
			'lightbox' => array( 'type' => 'toggle', 'label' => __( 'Show the images larger, one after another, on click', 'zola' ) ),
		) + zola_builder_slides_options(),
		'part'    => 'zola-el-gallery__img',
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

	// The lightbox needs a link to open, so it turns the links on too.
	$lightbox = '' !== $atts['lightbox'];
	$items    = '';
	foreach ( zola_builder_picture_list( $atts['ids'] ) as $picture ) {
		$id    = absint( $picture );
		$image = zola_builder_picture( $picture, 'medium_large', array( 'class' => 'zola-el-gallery__img', 'sizes' => $sizes ) );
		if ( $id && '' !== $image && ( '' !== $atts['link'] || $lightbox ) ) {
			/* translators: %s: image title. */
			$label = sprintf( __( 'Open image: %s', 'zola' ), get_the_title( $id ) );
			$extra = $lightbox ? zola_lightbox_image_attrs( $id, (string) get_post_meta( $id, '_wp_attachment_image_alt', true ), (string) wp_get_attachment_caption( $id ) ) : '';
			$image = '<a href="' . esc_url( (string) wp_get_attachment_url( $id ) ) . '" aria-label="' . esc_attr( $label ) . '"' . $extra . '>' . $image . '</a>';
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
	return zola_builder_list_slider( '<div class="zola-el-gallery"' . ( $lightbox ? ' data-zola-lightbox-group' : '' ) . zola_builder_style_attr( $style ) . '>' . $items . '</div>', 'zola-el-gallery__img', $atts, $atts['gap'], '2' );
}
