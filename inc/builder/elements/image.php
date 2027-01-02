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
	$own     = array( 'source' => array( '' ) );
	$caption = array( 'caption' => array( 'below', 'over', 'hover' ) );
	zola_builder_register_element( 'zola_image', array(
		'title'   => __( 'Image', 'zola' ),
		'icon'    => 'photo',
		'group'   => 'media',
		'styles'  => array( 'zola-builder-image' ),
		'options' => array(
			'source'       => array( 'type' => 'select', 'label' => __( 'Picture', 'zola' ), 'default' => '', 'choices' => array( '' => __( 'The one chosen here', 'zola' ), 'featured' => __( 'The featured image of the post shown', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'photo', 'featured' => 'photo-star' ) ),
			'id'           => array( 'type' => 'image', 'label' => __( 'Image', 'zola' ), 'responsive' => true, 'needs' => $own ),
			'src'          => array( 'type' => 'url', 'label' => __( 'Or image URL', 'zola' ), 'needs' => $own ),
			'alt'          => array( 'type' => 'text', 'label' => __( 'Alt text', 'zola' ), 'needs' => $own ),
			'link'         => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'link_item'    => array( 'type' => 'toggle', 'label' => __( 'Link to the post shown', 'zola' ), 'needs' => array( 'source' => array( 'featured' ) ) ),
			'lightbox'     => array( 'type' => 'toggle', 'label' => __( 'Show it larger on click (when there is no link)', 'zola' ) ),
			'ratio'        => array( 'type' => 'select', 'label' => __( 'Shape', 'zola' ), 'default' => '', 'choices' => array( '' => __( 'As uploaded', 'zola' ), '1/1' => __( 'Square', 'zola' ), '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9', '21/9' => '21:9', '3/4' => __( 'Portrait', 'zola' ), '9/16' => '9:16' ) ),
			'focus'        => array( 'type' => 'select', 'label' => __( 'The part to keep in sight', 'zola' ), 'default' => 'middle-center', 'choices' => zola_builder_spots(), 'control' => 'spots', 'needs' => array( 'ratio' => array( '1/1', '4/3', '3/2', '16/9', '21/9', '3/4', '9/16' ) ) ),
			'width'        => array( 'type' => 'length', 'label' => __( 'Max width', 'zola' ), 'responsive' => true ),
			'outset'       => array( 'type' => 'length', 'label' => __( 'Reach past the column on both sides', 'zola' ), 'placeholder' => '0px', 'responsive' => true ),
			'align'        => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'radius'       => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
			'shadow'       => array( 'type' => 'select', 'label' => __( 'Shadow', 'zola' ), 'choices' => zola_builder_shadow_choices(), 'control' => 'buttons' ),
			'caption'      => array( 'type' => 'select', 'label' => __( 'Caption', 'zola' ), 'choices' => array( '' => __( 'None', 'zola' ), 'below' => __( 'Below the picture', 'zola' ), 'over' => __( 'On the picture', 'zola' ), 'hover' => __( 'On the picture, with the pointer on it', 'zola' ) ) ),
			'caption_text' => array( 'type' => 'textarea', 'label' => __( 'Text of the caption (the one in the media library if empty)', 'zola' ), 'needs' => $caption ),
			'effect'       => array( 'type' => 'select', 'label' => __( 'The picture, with the pointer on it', 'zola' ), 'choices' => zola_builder_image_effects(), 'group' => 'hover' ),
			'swap'         => array( 'type' => 'image', 'label' => __( 'The other picture', 'zola' ), 'group' => 'hover', 'needs' => array( 'effect' => array( 'swap' ) ) ),
		),
		'render'  => 'zola_builder_render_image',
	) );
}
add_action( 'init', 'zola_builder_register_image_element', 9 );

/** What a picture can do when the pointer is on it, each a class in image.css. */
function zola_builder_image_effects(): array {
	return array(
		''         => __( 'Nothing', 'zola' ),
		'zoom'     => __( 'Comes closer', 'zola' ),
		'back'     => __( 'Moves back', 'zola' ),
		'gray'     => __( 'Turns gray', 'zola' ),
		'color'    => __( 'From gray to its colors', 'zola' ),
		'sharpen'  => __( 'From blurred to sharp', 'zola' ),
		'fade'     => __( 'Fades', 'zola' ),
		'brighten' => __( 'Gets brighter', 'zola' ),
		'darken'   => __( 'Gets darker', 'zola' ),
		'shine'    => __( 'A light passes over it', 'zola' ),
		'swap'     => __( 'Another picture', 'zola' ),
	);
}

function zola_builder_render_image( array $atts ): string {
	$featured = 'featured' === $atts['source'];
	$ratio    = $atts['ratio'];
	if ( $featured ) {
		// The picture of the post (or term) a Posts Query is on, or of the page viewed.
		$id = zola_builder_item_image();
		if ( ! $id && zola_builder_is_preview() ) {
			return '<figure class="zola-el-image zola-el-image--empty"><span>' . esc_html( zola_builder_note( __( 'Featured image', 'zola' ) ) ) . '</span></figure>';
		}
		$atts['src']  = '';
		$atts['alt']  = $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
		$atts['link'] = '' === $atts['link_item'] ? $atts['link'] : zola_builder_item_link();
		$atts['id']   = (string) $id;
	} else {
		$id = zola_builder_is_picture( $atts['id'] ) ? absint( $atts['id'] ) : 0;
	}
	// No loading attribute: WordPress lazy-loads images itself, except the first ones on the page.
	$html = zola_builder_picture( $atts['id'], 'large', array(
		'class' => 'zola-el-image__img',
		'alt'   => $atts['alt'],
		'sizes' => zola_builder_image_sizes(),
	) );
	if ( '' === $html &&  '' !== $atts['src'] ) {
		$html = '<img class="zola-el-image__img" src="' . esc_url( $atts['src'] ) . '" alt="' . esc_attr( $atts['alt'] ) . '">';
	}
	if ( '' === $html ) {
		return '';
	}
	if ( ! $featured ) {
		$html = zola_builder_image_per_screen( $html, $atts );
	}

	// What lies on the picture and what it does need a box around it that cuts off what goes past its corners.
	$swap    = 'swap' === $atts['effect'] ? zola_builder_picture( $atts['swap'], 'large', array( 'class' => 'zola-el-image__other', 'alt' => '', 'sizes' => zola_builder_image_sizes() ) ) : '';
	$effect  = 'swap' === $atts['effect'] && '' === $swap ? '' : $atts['effect'];
	$caption = '' === $atts['caption'] ? '' : ( '' === $atts['caption_text'] ? ( $id ? (string) wp_get_attachment_caption( $id ) : '' ) : $atts['caption_text'] );
	$caption = '' === trim( $caption ) ? '' : '<figcaption class="zola-el-image__caption">' . nl2br( esc_html( $caption ), false ) . '</figcaption>';
	$on_it   = '' !== $caption && 'below' !== $atts['caption'];
	$boxed   = '' !== $effect . $atts['shadow'] || $on_it;
	$inside  = $html . $swap;

	$url = esc_url( $atts['link'] );
	if ( '' !== $url ) {
		// A picture with no words of its own is named by where it leads.
		$name   = $featured && '' === $atts['alt'] ? zola_builder_item_title() : '';
		$inside = '<a href="' . $url . '"' . ( '' === $name ? '' : ' aria-label="' . esc_attr( $name ) . '"' ) . '>' . $inside . '</a>';
	} elseif ( '' !== $atts['lightbox'] ) {
		$label = __( 'Show the picture larger', 'zola' );
		if ( '' !== $atts['alt'] ) {
			/* translators: %s: what the picture shows (its alt text). */
			$label = sprintf( __( 'Show larger: %s', 'zola' ), $atts['alt'] );
		}
		$full   = $id ? (string) wp_get_attachment_url( $id ) : ( zola_builder_picture_url( $atts['id'] ) ?: $atts['src'] );
		$inside = '<a href="' . esc_url( $full ) . '" aria-label="' . esc_attr( $label ) . '"' . zola_lightbox_image_attrs( $id, $atts['alt'], $id ? (string) wp_get_attachment_caption( $id ) : '' ) . '>' . $inside . '</a>';
	}
	if ( $boxed ) {
		$inside = '<div class="zola-el-image__box' . ( '' === $atts['shadow'] ? '' : ' zola-shadow-' . esc_attr( $atts['shadow'] ) ) . '">' . $inside . ( $on_it ? $caption : '' ) . '</div>';
	}

	$class  = 'zola-el-image zola-el-at-' . $atts['align'];
	$class .= '' === $ratio ? '' : ' zola-el-image--ratio';
	$class .= '' === $effect ? '' : ' zola-el-image--' . $effect;
	$class .= $on_it ? ' zola-el-image--caption-' . $atts['caption'] : '';
	$class .= '' === $atts['outset'] . $atts['outset_t'] . $atts['outset_m'] ? '' : ' zola-el-image--outset';
	$style  = zola_builder_style( zola_builder_device_vars( 'width', $atts, 'width' ) + zola_builder_device_vars( 'outset', $atts, 'outset' ) + array(
		'--zb-radius' => $atts['radius'],
		'--zb-ratio'  => $ratio,
		'--zb-focus'  => '' === $ratio || 'middle-center' === $atts['focus'] ? '' : zola_builder_spot_position( $atts['focus'] ),
	) );
	return '<figure class="' . esc_attr( $class ) . '"' . zola_builder_style_attr( $style ) . '>' . $inside . ( $on_it ? '' : $caption ) . '</figure>';
}

/** A spot as object-position reads it: "bottom-left" is "left bottom". */
function zola_builder_spot_position( string $spot ): string {
	list( $y, $x ) = explode( '-', $spot );
	return $x . ' ' . ( 'middle' === $y ? 'center' : $y );
}

/** The picture, with another one on tablets or phones where one was chosen. The browser fetches only the one it shows. */
function zola_builder_image_per_screen( string $img, array $atts ): string {
	$sources = '';
	foreach ( array( 'id_m' => 600, 'id_t' => 782 ) as $key => $width ) {
		$src = zola_builder_picture_source( $atts[ $key ], 'large' );
		if ( $src ) {
			$set      = (string) wp_get_attachment_image_srcset( absint( $atts[ $key ] ), 'large' );
			$sources .= sprintf(
				'<source media="(max-width: %dpx)" srcset="%s" sizes="%s" width="%d" height="%d">',
				$width,
				esc_attr( '' === $set ? $src[0] : $set ),
				esc_attr( zola_builder_image_sizes() ),
				$src[1],
				$src[2]
			);
		}
	}
	return '' === $sources ? $img : '<picture>' . $sources . $img . '</picture>';
}
