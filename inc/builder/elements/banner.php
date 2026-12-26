<?php
/**
 * Zola Builder element: Banner — a picture with elements laid over it, placed
 * in one of nine spots, with a colour over the picture, a height per screen,
 * a zoom when pointed at and, if wanted, one link over the whole banner.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Banner element. */
function zola_builder_register_banner_element(): void {
	$text = static fn( string $tag, string $content, array $atts = array() ): array => array( 'tag' => $tag, 'atts' => $atts, 'content' => $content );
	zola_builder_register_element( 'zola_banner', array(
		'title'      => __( 'Banner', 'zola' ),
		'icon'       => 'photo-scan',
		'group'      => 'media',
		'container'  => true,
		'bundles'    => array( 'colors', 'box' ),
		'var_prefix' => 'banner',
		'styles'     => array( 'zola-builder-banner' ),
		'options'    => array(
			'image'           => array( 'type' => 'image', 'label' => __( 'Picture', 'zola' ) ),
			'alt'             => array( 'type' => 'text', 'label' => __( 'What the picture shows (empty if it only decorates)', 'zola' ) ),
			'focus'           => array( 'type' => 'select', 'label' => __( 'Keep in view when cropped', 'zola' ), 'default' => 'center', 'choices' => array( 'center' => __( 'The middle', 'zola' ), 'top' => __( 'The top', 'zola' ), 'bottom' => __( 'The bottom', 'zola' ), 'left' => __( 'The left', 'zola' ), 'right' => __( 'The right', 'zola' ) ) ),
			'overlay'         => array( 'type' => 'color', 'alpha' => false, 'label' => __( 'Overlay color', 'zola' ) ),
			'overlay_opacity' => array( 'type' => 'number', 'label' => __( 'Overlay opacity (0-100)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 100, 'control' => 'range' ),
			'height'          => array( 'type' => 'length', 'label' => __( 'Height', 'zola' ), 'default' => '420px', 'responsive' => true ),
			'position'        => array( 'type' => 'select', 'label' => __( 'Where the text sits', 'zola' ), 'default' => 'middle-center', 'choices' => zola_builder_banner_positions(), 'responsive' => true ),
			'width'           => array( 'type' => 'length', 'label' => __( 'Width of the text', 'zola' ), 'default' => '560px' ),
			'padding'         => array( 'type' => 'sides', 'label' => __( 'Padding', 'zola' ), 'default' => '32px', 'responsive' => true ),
			'hover'           => array( 'type' => 'select', 'label' => __( 'On hover', 'zola' ), 'default' => '', 'choices' => array( '' => __( 'Stay still', 'zola' ), 'zoom' => __( 'Zoom the picture', 'zola' ), 'darken' => __( 'Darken the picture', 'zola' ) ), 'control' => 'buttons' ),
			'link'            => array( 'type' => 'url', 'label' => __( 'Link for the whole banner', 'zola' ) ),
			'link_label'      => array( 'type' => 'text', 'label' => __( 'Where the link goes, for screen readers (the banner\'s heading if empty)', 'zola' ) ),
		),
		'preset'     => array(
			'atts'     => array( 'bg' => '#1f2937', 'color' => '#ffffff', 'radius' => '12px' ),
			'children' => array(
				$text( 'zola_heading', __( 'New season, new colours', 'zola' ), array( 'level' => '2' ) ),
				$text( 'zola_paragraph', __( 'Fresh pieces for every day, in stores and online now.', 'zola' ) ),
				$text( 'zola_button', __( 'See the new collection', 'zola' ), array( 'link' => '#' ) ),
			),
		),
		'render'     => 'zola_builder_render_banner',
	) );
}
add_action( 'init', 'zola_builder_register_banner_element', 9 );

/** The nine places a banner's text can sit, as "vertical-horizontal". */
function zola_builder_banner_positions(): array {
	return array(
		'top-left'      => __( 'Top left', 'zola' ),
		'top-center'    => __( 'Top middle', 'zola' ),
		'top-right'     => __( 'Top right', 'zola' ),
		'middle-left'   => __( 'Middle left', 'zola' ),
		'middle-center' => __( 'Middle', 'zola' ),
		'middle-right'  => __( 'Middle right', 'zola' ),
		'bottom-left'   => __( 'Bottom left', 'zola' ),
		'bottom-center' => __( 'Bottom middle', 'zola' ),
		'bottom-right'  => __( 'Bottom right', 'zola' ),
	);
}

/** The CSS variables that put a banner's text in its place on each screen. */
function zola_builder_banner_place_vars( array $atts ): array {
	$axis = array(
		'top'    => 'flex-start',
		'middle' => 'center',
		'bottom' => 'flex-end',
		'left'   => 'flex-start',
		'center' => 'center',
		'right'  => 'flex-end',
	);
	$vars = array();
	foreach ( array( '' => '', '_t' => '-t', '_m' => '-m' ) as $suffix => $css ) {
		$value = (string) ( $atts[ 'position' . $suffix ] ?? '' );
		if ( '' === $value || ! str_contains( $value, '-' ) ) {
			continue;
		}
		[ $y, $x ] = explode( '-', $value, 2 );
		$vars[ '--zb-banner-y' . $css ]     = $axis[ $y ] ?? '';
		$vars[ '--zb-banner-x' . $css ]     = $axis[ $x ] ?? '';
		$vars[ '--zb-banner-align' . $css ] = in_array( $x, array( 'left', 'center', 'right' ), true ) ? $x : '';
	}
	return $vars;
}

function zola_builder_render_banner( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_banner', $atts );
	$class = 'zola-el-banner' . $parts['class'];
	$class .= '' === $atts['hover'] ? '' : ' zola-el-banner--' . $atts['hover'];

	$media = '';
	$id    = absint( $atts['image'] );
	if ( $id && wp_attachment_is_image( $id ) ) {
		$media = (string) wp_get_attachment_image( $id, 'full', false, array(
			'class' => 'zola-el-banner__image',
			'alt'   => $atts['alt'],
			'sizes' => zola_builder_image_sizes(),
			'style' => 'object-position:' . $atts['focus'],
		) );
	}
	$opacity = min( 100, max( 0, (int) $atts['overlay_opacity'] ) );
	if ( $opacity ) {
		$color  = zola_builder_color( $atts['overlay'] );
		$media .= '<span class="zola-el-banner__overlay" aria-hidden="true"' . zola_builder_style_attr( zola_builder_style( array(
			'background-color' => '' === $color ? '#000000' : $color,
			'opacity'          => (string) ( $opacity / 100 ),
		) ) ) . '></span>';
	}
	if ( '' !== $media ) {
		$media = '<div class="zola-el-banner__media">' . $media . '</div>';
	}

	$link = '';
	$url  = esc_url( $atts['link'] );
	if ( '' !== $url && ! zola_builder_is_preview() ) {
		$label = '' !== $atts['link_label'] ? $atts['link_label'] : zola_builder_card_label( $inner );
		$link  = '<a class="zola-el-banner__link" href="' . $url . '"' . ( '' === $label ? '' : ' aria-label="' . esc_attr( $label ) . '"' ) . '></a>';
		$class .= ' zola-el-banner--linked';
	}

	$style = zola_builder_style(
		$parts['style']
		+ zola_builder_device_vars( 'banner-h', $atts, 'height' )
		+ zola_builder_device_vars( 'banner-pad', $atts, 'padding' )
		+ zola_builder_banner_place_vars( $atts )
		+ array( '--zb-banner-w' => $atts['width'] )
	);
	return sprintf(
		'<div class="%s"%s>%s<div class="zola-el-banner__content">%s</div>%s</div>',
		esc_attr( $class ),
		zola_builder_style_attr( $style ),
		$media,
		$inner,
		$link
	);
}
