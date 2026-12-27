<?php
/**
 * Zola Builder element: Image Comparer — two pictures of the same thing,
 * before and after, with a slider that uncovers one over the other.
 *
 * The slider is a real range input, so it works with the keyboard and a
 * screen reader; a few lines of script move the picture with it.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Image Comparer element. */
function zola_builder_register_image_comparer_element(): void {
	zola_builder_register_element( 'zola_compare', array(
		'title'   => __( 'Image Comparer', 'zola' ),
		'icon'    => 'arrows-diff',
		'group'   => 'media',
		'options' => array(
			'before'       => array( 'type' => 'image', 'label' => __( 'Before', 'zola' ) ),
			'after'        => array( 'type' => 'image', 'label' => __( 'After', 'zola' ) ),
			'before_label' => array( 'type' => 'text', 'label' => __( 'Label on the first picture', 'zola' ), 'default' => __( 'Before', 'zola' ) ),
			'after_label'  => array( 'type' => 'text', 'label' => __( 'Label on the second picture', 'zola' ), 'default' => __( 'After', 'zola' ) ),
			'start'        => array( 'type' => 'number', 'label' => __( 'Where the slider starts (%)', 'zola' ), 'default' => '50', 'min' => 0, 'max' => 100, 'control' => 'range' ),
			'alt'          => array( 'type' => 'text', 'label' => __( 'What the pictures show, for screen readers', 'zola' ) ),
		),
		'styles'  => array( 'zola-builder-compare' ),
		'scripts' => array( 'zola-builder-interactive' ),
		'render'  => 'zola_builder_render_compare',
	) );
}
add_action( 'init', 'zola_builder_register_image_comparer_element', 9 );

function zola_builder_render_compare( array $atts ): string {
	$before = absint( $atts['before'] );
	$after  = absint( $atts['after'] );
	if ( ! $before || ! $after || ! wp_attachment_is_image( $before ) || ! wp_attachment_is_image( $after ) ) {
		return zola_builder_is_preview() ? '<div class="zola-el-compare zola-el-compare--empty"><p>' . esc_html( zola_builder_note( __( 'Choose the two pictures in the options.', 'zola' ) ) ) . '</p></div>' : '';
	}
	$start = (int) $atts['start'];
	$alt   = $atts['alt'];
	$sizes = zola_builder_image_sizes();
	// No loading attribute: WordPress lazy-loads pictures itself, except the first ones on the page.
	$first  = wp_get_attachment_image( $before, 'large', false, array( 'class' => 'zola-el-compare__image', 'alt' => '' === $alt ? $atts['before_label'] : sprintf( '%1$s (%2$s)', $alt, $atts['before_label'] ), 'sizes' => $sizes ) );
	$second = wp_get_attachment_image( $after, 'large', false, array( 'class' => 'zola-el-compare__image', 'alt' => '' === $alt ? $atts['after_label'] : sprintf( '%1$s (%2$s)', $alt, $atts['after_label'] ), 'sizes' => $sizes ) );
	$labels = ( '' === $atts['before_label'] ? '' : '<span class="zola-el-compare__label zola-el-compare__label--before" aria-hidden="true">' . esc_html( $atts['before_label'] ) . '</span>' )
		. ( '' === $atts['after_label'] ? '' : '<span class="zola-el-compare__label zola-el-compare__label--after" aria-hidden="true">' . esc_html( $atts['after_label'] ) . '</span>' );
	return sprintf(
		'<div class="zola-el-compare" style="--zb-compare:%1$d%%">%2$s<div class="zola-el-compare__before">%3$s</div>%4$s<span class="zola-el-compare__handle" aria-hidden="true">%5$s</span><input class="zola-el-compare__range" type="range" min="0" max="100" value="%1$d" aria-label="%6$s"></div>',
		$start,
		$second,
		$first,
		$labels,
		zola_icon( 'arrows-horizontal' ),
		esc_attr__( 'Slide to compare the two pictures', 'zola' )
	);
}
