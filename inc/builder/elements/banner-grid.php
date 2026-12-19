<?php
/**
 * Zola Builder element: Banner Grid — banners laid out as a mosaic: one large
 * beside two small, one wide over three, three or four of a size. On a phone
 * they stack.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Banner Grid element. */
function zola_builder_register_banner_grid_element(): void {
	$banner = static fn( string $bg, string $title ): array => array(
		'tag'      => 'zola_banner',
		'atts'     => array( 'bg' => $bg, 'color' => '#ffffff', 'radius' => '12px', 'position' => 'bottom-left', 'hover' => 'zoom', 'height' => '220px' ),
		'children' => array( array( 'tag' => 'zola_heading', 'atts' => array( 'level' => '3' ), 'content' => $title ) ),
	);
	zola_builder_register_element( 'zola_banner_grid', array(
		'title'     => __( 'Banner Grid', 'zola' ),
		'icon'      => 'layout-board',
		'group'     => 'media',
		'container' => true,
		'children'  => array( 'zola_banner' ),
		'styles'    => array( 'zola-builder-banner' ),
		'share'     => 'zola_builder_banner_grid_share',
		'options'   => array(
			'layout' => array( 'type' => 'select', 'label' => __( 'Layout', 'zola' ), 'default' => '2-1', 'choices' => array(
				'2-1' => __( 'One large on the left, two small', 'zola' ),
				'1-2' => __( 'Two small, one large on the right', 'zola' ),
				'1-3' => __( 'One wide on top, three below', 'zola' ),
				'3'   => __( 'Three of a size', 'zola' ),
				'4'   => __( 'Four of a size', 'zola' ),
			) ),
			'height' => array( 'type' => 'length', 'label' => __( 'Height', 'zola' ), 'default' => '520px', 'responsive' => true ),
			'gap'    => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '16px' ),
		),
		'preset'    => array(
			'children' => array(
				$banner( '#1f2937', __( 'New arrivals', 'zola' ) ),
				$banner( '#7c3aed', __( 'Best sellers', 'zola' ) ),
				$banner( '#0f766e', __( 'On sale this week', 'zola' ) ),
			),
		),
		'render'    => 'zola_builder_render_banner_grid',
	) );
}
add_action( 'init', 'zola_builder_register_banner_grid_element', 9 );

/** About how many banners share the width, so their pictures are fetched for that size. */
function zola_builder_banner_grid_share( array $atts ): array {
	$across = array( '2-1' => 1.5, '1-2' => 1.5, '1-3' => 2, '3' => 3, '4' => 2 );
	$count  = $across[ $atts['layout'] ] ?? 2;
	return array( 'desktop' => $count, 'tablet' => $count, 'mobile' => 1 );
}

function zola_builder_render_banner_grid( array $atts, string $inner ): string {
	$style = zola_builder_style( zola_builder_device_vars( 'bgrid-h', $atts, 'height' ) + array( '--zb-bgrid-gap' => $atts['gap'] ) );
	return '<div class="zola-el-banner-grid zola-el-banner-grid--' . esc_attr( $atts['layout'] ) . '"' . zola_builder_style_attr( $style ) . '>' . $inner . '</div>';
}
