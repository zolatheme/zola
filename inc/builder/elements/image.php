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
		'icon'    => 'photo',
		'group'   => 'media',
		'options' => array(
			'source'    => array( 'type' => 'select', 'label' => __( 'Picture', 'zola' ), 'default' => '', 'choices' => array( '' => __( 'The one chosen here', 'zola' ), 'featured' => __( 'The featured image of the post shown', 'zola' ) ), 'control' => 'buttons' ),
			'id'       => array( 'type' => 'image', 'label' => __( 'Image', 'zola' ) ),
			'src'      => array( 'type' => 'url', 'label' => __( 'Or image URL', 'zola' ) ),
			'alt'      => array( 'type' => 'text', 'label' => __( 'Alt text', 'zola' ) ),
			'link'     => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'link_item' => array( 'type' => 'toggle', 'label' => __( 'Link to the post shown (with the featured image)', 'zola' ) ),
			'ratio'    => array( 'type' => 'select', 'label' => __( 'Shape', 'zola' ), 'default' => '', 'choices' => array( '' => __( 'As uploaded', 'zola' ), '1/1' => __( 'Square', 'zola' ), '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9', '3/4' => __( 'Portrait', 'zola' ) ) ),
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
	$html     = '';
	$featured = 'featured' === $atts['source'];
	if ( $featured ) {
		// The picture of the post (or term) a Posts Query is on, or of the page viewed.
		$id = zola_builder_item_image();
		if ( ! $id && zola_builder_is_preview() ) {
			return '<figure class="zola-el-image zola-el-image--empty"><span>' . esc_html( zola_builder_note( __( 'Featured image', 'zola' ) ) ) . '</span></figure>';
		}
		$atts['src']  = '';
		$atts['alt']  = $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
		$atts['link'] = '' === $atts['link_item'] ? $atts['link'] : zola_builder_item_link();
	} else {
		$id = absint( $atts['id'] );
		$id = $id && wp_attachment_is_image( $id ) ? $id : 0;
	}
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
		// A picture with no words of its own is named by where it leads.
		$name = $featured && '' === $atts['alt'] ? zola_builder_item_title() : '';
		$html = '<a href="' . $url . '"' . ( '' === $name ? '' : ' aria-label="' . esc_attr( $name ) . '"' ) . '>' . $html . '</a>';
	} elseif ( '' !== $atts['lightbox'] ) {
		$label = __( 'Show the picture larger', 'zola' );
		if ( '' !== $atts['alt'] ) {
			/* translators: %s: what the picture shows (its alt text). */
			$label = sprintf( __( 'Show larger: %s', 'zola' ), $atts['alt'] );
		}
		$full = $id ? (string) wp_get_attachment_url( $id ) : $atts['src'];
		$html = '<a href="' . esc_url( $full ) . '" aria-label="' . esc_attr( $label ) . '"' . zola_lightbox_image_attrs( $id, $atts['alt'], $id ? (string) wp_get_attachment_caption( $id ) : '' ) . '>' . $html . '</a>';
	}
	$ratio = in_array( $atts['ratio'], array( '1/1', '4/3', '3/2', '16/9', '3/4' ), true ) ? $atts['ratio'] : '';
	$style = zola_builder_style( zola_builder_device_vars( 'width', $atts, 'width' ) + array( '--zb-radius' => $atts['radius'], '--zb-ratio' => $ratio ) );
	return '<figure class="zola-el-image zola-el-at-' . esc_attr( $atts['align'] ) . ( '' === $ratio ? '' : ' zola-el-image--ratio' ) . '"' . zola_builder_style_attr( $style ) . '>' . $html . '</figure>';
}
