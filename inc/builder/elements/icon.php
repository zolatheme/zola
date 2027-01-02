<?php
/**
 * Zola Builder element: Icon — one icon from the theme's set, at any size and
 * colour, alone or on a round or square shape, and optionally a link.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Icon element. */
function zola_builder_register_icon_element(): void {
	zola_builder_register_element( 'zola_icon', array(
		'title'   => __( 'Icon', 'zola' ),
		'icon'    => 'mood-smile',
		'options' => array(
			'icon'  => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ), 'default' => 'star' ),
			'size'  => array( 'type' => 'length', 'label' => __( 'Size', 'zola' ), 'default' => '48px', 'responsive' => true ),
			'color' => array( 'type' => 'color', 'label' => __( 'Icon color', 'zola' ) ),
			'shape' => array( 'type' => 'select', 'label' => __( 'Shape behind it', 'zola' ), 'choices' => array( '' => __( 'None', 'zola' ), 'circle' => __( 'Circle', 'zola' ), 'square' => __( 'Rounded square', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'x', 'circle' => 'circle', 'square' => 'square-rounded' ) ),
			'bg'    => array( 'type' => 'color', 'label' => __( 'Shape color', 'zola' ) ),
			'align' => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'link'  => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'label' => array( 'type' => 'text', 'label' => __( 'What it means, for screen readers (needed with a link)', 'zola' ) ),
		),
		'styles'  => array( 'zola-builder-icon' ),
		'render'  => 'zola_builder_render_icon',
	) );
}
add_action( 'init', 'zola_builder_register_icon_element', 9 );

function zola_builder_render_icon( array $atts ): string {
	$url   = esc_url( $atts['link'] );
	$label = $atts['label'];
	if ( '' !== $url && '' === $label ) {
		// A link needs a name: the icon's own, in words, when none was given.
		$label = str_replace( '-', ' ', (string) preg_replace( '/^brand-|-filled$/', '', $atts['icon'] ) );
	}
	// The link carries the name, so the icon inside it stays a decoration.
	$svg = zola_icon( $atts['icon'], array( 'label' => '' === $url ? $label : '' ) );
	if ( '' === $svg ) {
		return '';
	}
	$shape = '' === $atts['shape'] ? '' : ' zola-el-icon__shape--' . $atts['shape'];
	$inner = '' === $url
		? '<span class="zola-el-icon__shape' . $shape . '">' . $svg . '</span>'
		: '<a class="zola-el-icon__shape' . $shape . '" href="' . $url . '" aria-label="' . esc_attr( $label ) . '">' . $svg . '</a>';
	$style = zola_builder_style( zola_builder_device_vars( 'icon-size', $atts, 'size' ) + array(
		'--zb-icon-color' => zola_builder_color( $atts['color'] ),
		'--zb-icon-bg'    => '' === $atts['shape'] ? '' : zola_builder_color( $atts['bg'] ),
	) );
	return '<div class="zola-el-icon zola-el-icon--' . esc_attr( $atts['align'] ) . '"' . zola_builder_style_attr( $style ) . '>' . $inner . '</div>';
}
