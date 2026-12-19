<?php
/**
 * Zola Builder element: Image.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Image element. */
function zola_builder_register_image_element(): void {
	zola_builder_register_element( 'zola_image', array(
		'title'   => __( 'Image', 'zola' ),
		'icon'    => 'format-image',
		'group'   => 'media',
		'options' => array(
			'id'       => array( 'type' => 'image', 'label' => __( 'Image', 'zola' ) ),
			'src'      => array( 'type' => 'url', 'label' => __( 'Or image URL', 'zola' ) ),
			'alt'      => array( 'type' => 'text', 'label' => __( 'Alt text', 'zola' ) ),
			'link'     => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'lightbox' => array( 'type' => 'toggle', 'label' => __( 'Show it larger on click (when there is no link)', 'zola' ) ),
			'width'    => array( 'type' => 'length', 'label' => __( 'Max width', 'zola' ), 'responsive' => true ),
			'align'    => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'radius'   => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_image',
	) );
}
add_action( 'init', 'zola_builder_register_image_element', 9 );

function zola_builder_render_image( array $atts ): string {
	$html = '';
	$id   = absint( $atts['id'] );
	$id   = $id && wp_attachment_is_image( $id ) ? $id : 0;
	// No loading attribute: WordPress lazy-loads images itself, except the first ones on the page.
	if ( $id ) {
		$html = wp_get_attachment_image( $id, 'large', false, array(
			'class' => 'zola-el-image__img',
			'alt'   => $atts['alt'],
			'sizes' => zola_builder_image_sizes(),
		) );
	} elseif ( '' !== $atts['src'] ) {
		$html = '<img class="zola-el-image__img" src="' . esc_url( $atts['src'] ) . '" alt="' . esc_attr( $atts['alt'] ) . '">';
	}
	if ( '' === $html ) {
		return '';
	}
	$url = esc_url( $atts['link'] );
	if ( '' !== $url ) {
		$html = '<a href="' . $url . '">' . $html . '</a>';
	} elseif ( '' !== $atts['lightbox'] ) {
		$label = __( 'Show the picture larger', 'zola' );
		if ( '' !== $atts['alt'] ) {
			/* translators: %s: what the picture shows (its alt text). */
			$label = sprintf( __( 'Show larger: %s', 'zola' ), $atts['alt'] );
		}
		$full = $id ? (string) wp_get_attachment_url( $id ) : $atts['src'];
		$html = '<a href="' . esc_url( $full ) . '" aria-label="' . esc_attr( $label ) . '"' . zola_lightbox_image_attrs( $id, $atts['alt'], $id ? (string) wp_get_attachment_caption( $id ) : '' ) . '>' . $html . '</a>';
	}
	$style = zola_builder_style( zola_builder_device_vars( 'width', $atts, 'width' ) + array( '--zb-radius' => $atts['radius'] ) );
	return '<figure class="zola-el-image zola-el-at-' . esc_attr( $atts['align'] ) . '"' . zola_builder_style_attr( $style ) . '>' . $html . '</figure>';
}
