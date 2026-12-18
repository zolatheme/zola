<?php
/**
 * Zola Builder element: Hotspot Image and its points.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Hotspot Image element and its points. */
function zola_builder_register_hotspot_image_element(): void {
	$assets = zola_builder_extra_assets();

	zola_builder_register_element( 'zola_hotspot', array(
		'title'     => __( 'Hotspot Image', 'zola' ),
		'icon'      => 'location',
		'group'     => 'media',
		'container' => true,
		'options'   => array(
			'id'    => array( 'type' => 'image', 'label' => __( 'Image', 'zola' ) ),
			'color' => array( 'type' => 'color', 'label' => __( 'Point color', 'zola' ) ),
		),
		'children'  => array( 'zola_hotspot_point' ),
		'help'      => __( 'Drag a point on the picture to move it. Double-click the picture to add a point there.', 'zola' ),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_hotspot_point', 'atts' => array( 'x' => '30', 'y' => '40', 'title' => __( 'First point', 'zola' ) ), 'content' => '<p>' . esc_html__( 'Say what is here.', 'zola' ) . '</p>' ),
				array( 'tag' => 'zola_hotspot_point', 'atts' => array( 'x' => '70', 'y' => '60', 'title' => __( 'Second point', 'zola' ) ), 'content' => '<p>' . esc_html__( 'Say what is here.', 'zola' ) . '</p>' ),
			),
		),
		'render'    => 'zola_builder_render_hotspot',
	) + $assets );

	zola_builder_register_element( 'zola_hotspot_point', array(
		'title'   => __( 'Point', 'zola' ),
		'icon'    => 'marker',
		'listed'  => false,
		'options' => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
			'x'     => array( 'type' => 'number', 'label' => __( 'From the left (%)', 'zola' ), 'default' => '50', 'min' => 0, 'max' => 100, 'control' => 'range' ),
			'y'     => array( 'type' => 'number', 'label' => __( 'From the top (%)', 'zola' ), 'default' => '50', 'min' => 0, 'max' => 100, 'control' => 'range' ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-el-hotspot__body' ),
		'parents' => array( 'zola_hotspot' ),
		'help'    => __( 'Drag the point on the picture, or move it with the arrow keys (Shift for bigger steps).', 'zola' ),
		'preset'  => array(
			'atts'    => array( 'title' => __( 'New point', 'zola' ) ),
			'content' => '<p>' . esc_html__( 'Say what is here.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_hotspot_point',
	) + $assets );
}
add_action( 'init', 'zola_builder_register_hotspot_image_element', 9 );

function zola_builder_render_hotspot( array $atts, string $inner ): string {
	$id = absint( $atts['id'] );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		// Without an image the points have nothing to sit on; the editor still shows them.
		return zola_builder_is_preview() ? '<div class="zola-el-hotspot zola-el-hotspot--empty">' . $inner . '</div>' : '';
	}
	$image = wp_get_attachment_image( $id, 'large', false, array( 'class' => 'zola-el-hotspot__img', 'sizes' => zola_builder_image_sizes() ) );
	$style = zola_builder_style_attr( zola_builder_style( array( '--zb-point' => zola_builder_color( $atts['color'] ) ) ) );
	return '<div class="zola-el-hotspot"' . $style . '>' . $image . $inner . '</div>';
}

/** A point is a disclosure, so it opens and closes with no script; the script only closes the others. */
function zola_builder_render_hotspot_point( array $atts, string $inner ): string {
	$x     = (int) $atts['x'];
	$y     = (int) $atts['y'];
	$title = '' === $atts['title'] ? __( 'Point', 'zola' ) : $atts['title'];
	// The card opens toward the middle of the image, so it does not run off its edge.
	$class = ( $x > 60 ? ' is-left' : '' ) . ( $y > 60 ? ' is-up' : '' );
	return sprintf(
		'<details class="zola-el-hotspot__point%s" style="--zb-x:%d%%;--zb-y:%d%%"><summary class="zola-el-hotspot__dot"><span class="screen-reader-text">%s</span></summary><div class="zola-el-hotspot__card"><p class="zola-el-hotspot__title">%s</p><div class="zola-el-hotspot__body">%s</div></div></details>',
		$class,
		$x,
		$y,
		esc_html( $title ),
		esc_html( $title ),
		zola_builder_rich( $inner )
	);
}
