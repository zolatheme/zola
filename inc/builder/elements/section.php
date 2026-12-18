<?php
/**
 * Zola Builder element: Section.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Section element. */
function zola_builder_register_section_element(): void {
	zola_builder_register_element( 'zola_section', array(
		'title'     => __( 'Section', 'zola' ),
		'icon'      => 'align-wide',
		'group'     => 'layout',
		'container' => true,
		'bundles'   => array( 'background', 'spacing', 'shapes' ),
		'options'   => array(
			'width'   => array( 'type' => 'select', 'label' => __( 'Content width', 'zola' ), 'default' => 'wide', 'choices' => array( 'wide' => __( 'Wide', 'zola' ), 'content' => __( 'Reading width', 'zola' ), 'full' => __( 'Full width', 'zola' ) ) ),
			// The shared field takes all four sides; a section pads the top and bottom only.
			'padding' => array( 'type' => 'length', 'label' => __( 'Vertical padding', 'zola' ), 'default' => '72px' ),
		),
		'parents'   => array( '' ),
		'presets'   => array(
			'plain'  => array( 'label' => __( 'Plain', 'zola' ), 'atts' => array( 'bg' => '', 'color' => '' ) ),
			'light'  => array( 'label' => __( 'Light', 'zola' ), 'atts' => array( 'bg' => '#f5f6f8', 'color' => '' ) ),
			'dark'   => array( 'label' => __( 'Dark', 'zola' ), 'atts' => array( 'bg' => '#111827', 'color' => '#f9fafb' ) ),
			'accent' => array( 'label' => __( 'Accent', 'zola' ), 'atts' => array( 'bg' => '#1d4ed8', 'color' => '#ffffff' ) ),
		),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_row', 'children' => array( array( 'tag' => 'zola_col' ) ) ),
			),
		),
		'render'    => 'zola_builder_render_section',
	) );
}
add_action( 'init', 'zola_builder_register_section_element', 9 );

function zola_builder_render_section( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_section', $atts );
	return sprintf(
		'<section class="zola-el-section%s alignfull"%s>%s<div class="zola-el-section__inner zola-el-section__inner--%s">%s</div></section>',
		$parts['class'],
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		$parts['media'],
		esc_attr( $atts['width'] ),
		$inner
	);
}
