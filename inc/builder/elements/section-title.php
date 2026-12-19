<?php
/**
 * Zola Builder element: Section Title — the heading of a part of a page,
 * with a line beside or under it and an optional link at its end.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Section Title element. */
function zola_builder_register_section_title_element(): void {
	zola_builder_register_element( 'zola_section_title', array(
		'title'   => __( 'Section Title', 'zola' ),
		'icon'    => 'letter-t',
		'options' => array(
			'style'      => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'default' => 'line', 'choices' => array( 'line' => __( 'Line after it', 'zola' ), 'center' => __( 'Lines on both sides', 'zola' ), 'underline' => __( 'Short line under it', 'zola' ), 'plain' => __( 'No line', 'zola' ) ) ),
			'level'      => array( 'type' => 'select', 'label' => __( 'Level', 'zola' ), 'default' => '2', 'choices' => zola_builder_choices( 'level' ) ),
			'size'       => array( 'type' => 'length', 'label' => __( 'Text size', 'zola' ), 'responsive' => true ),
			'color'      => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
			'line_color' => array( 'type' => 'color', 'label' => __( 'Line color', 'zola' ) ),
			'link'       => array( 'type' => 'url', 'label' => __( 'Link at the end', 'zola' ) ),
			'link_text'  => array( 'type' => 'text', 'label' => __( 'Link text (say where it leads, such as "See all shoes")', 'zola' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ), 'target' => 'zola-el-section-title__text' ),
		'styles'  => array( 'zola-builder-section-title' ),
		'preset'  => array( 'content' => __( 'New arrivals', 'zola' ) ),
		'render'  => 'zola_builder_render_section_title',
	) );
}
add_action( 'init', 'zola_builder_register_section_title_element', 9 );

function zola_builder_render_section_title( array $atts, string $inner ): string {
	if ( '' === $inner ) {
		return '';
	}
	$link = '';
	$url  = esc_url( $atts['link'] );
	if ( '' !== $url && '' !== $atts['link_text'] ) {
		$link = '<a class="zola-el-section-title__link" href="' . $url . '">' . esc_html( $atts['link_text'] ) . zola_icon( 'arrow-narrow-right', array( 'class' => 'zola-el-section-title__arrow' ) ) . '</a>';
	}
	$style = zola_builder_style( zola_builder_device_vars( 'size', $atts, 'size' ) + array(
		'color'         => zola_builder_color( $atts['color'] ),
		'--zb-st-line'  => zola_builder_color( $atts['line_color'] ),
	) );
	$size = '';
	foreach ( array( '', '_t', '_m' ) as $suffix ) {
		$size .= '' === $atts[ 'size' . $suffix ] ? '' : ' zola-size' . str_replace( '_', '-', $suffix );
	}
	return sprintf(
		'<div class="zola-el-section-title zola-el-section-title--%1$s%2$s"%3$s><h%4$d class="zola-el-section-title__heading"><span class="zola-el-section-title__text">%5$s</span></h%4$d>%6$s</div>',
		esc_attr( $atts['style'] ),
		$size,
		zola_builder_style_attr( $style ),
		(int) $atts['level'],
		$inner,
		$link
	);
}
