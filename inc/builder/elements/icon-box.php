<?php
/**
 * Zola Builder element: Icon Box.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Icon Box element. */
function zola_builder_register_icon_box_element(): void {
	zola_builder_register_element( 'zola_icon_box', array(
		'title'   => __( 'Icon Box', 'zola' ),
		'icon'    => 'star-empty',
		'options' => array(
			'icon'         => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ) ),
			'icon_color'   => array( 'type' => 'color', 'label' => __( 'Icon color', 'zola' ) ),
			'id'           => array( 'type' => 'image', 'label' => __( 'Or a picture of your own', 'zola' ) ),
			'icon_width'   => array( 'type' => 'length', 'label' => __( 'Icon width', 'zola' ), 'default' => '72px' ),
			'layout'       => array( 'type' => 'select', 'label' => __( 'Icon position', 'zola' ), 'default' => 'top', 'choices' => array( 'top' => __( 'Top', 'zola' ), 'left' => __( 'Left', 'zola' ), 'right' => __( 'Right', 'zola' ) ) ),
			'align'        => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'circle'       => array( 'type' => 'toggle', 'label' => __( 'Circle behind the icon', 'zola' ) ),
			'circle_color' => array( 'type' => 'color', 'label' => __( 'Circle color', 'zola' ) ),
			'title'        => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
			'level'        => array( 'type' => 'select', 'label' => __( 'Title level', 'zola' ), 'default' => '3', 'choices' => zola_builder_choices( 'level' ) ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-icon-box__text' ),
		'styles'  => array( 'zola-builder-icon-box' ),
		'preset'  => array(
			'atts'    => array( 'icon' => 'sparkles', 'icon_width' => '48px', 'title' => __( 'A good reason', 'zola' ) ),
			'content' => '<p>' . esc_html__( 'Explain it in one or two sentences.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_icon_box',
	) );
}
add_action( 'init', 'zola_builder_register_icon_box_element', 9 );

function zola_builder_render_icon_box( array $atts, string $inner ): string {
	$width = zola_sanitize_css_length( $atts['icon_width'] );
	$title = esc_html( $atts['title'] );
	$text  = trim( wp_kses_post( $inner ) );
	$icon  = zola_builder_attachment_image( $atts['id'], 'medium', array(
		'class'    => 'zola-icon-box__img',
		'alt'      => '',
		'loading'  => 'lazy',
		'decoding' => 'async',
		// The picture shows at the icon's width (72px unless set), so the browser picks a file near that size.
		'sizes'    => preg_match( '/^\d+(\.\d+)?(px|r?em|vw)$/', $width ) ? $width : ( '' === $width ? '72px' : '100vw' ),
	) );
	if ( '' === $icon ) {
		// A picture of the editor's own wins over an icon from the set.
		$icon = zola_icon( $atts['icon'], array( 'class' => 'zola-icon-box__svg' ) );
	}
	if ( '' === $icon . $title . $text ) {
		return '';
	}

	$circle = '' !== $atts['circle'];
	$class  = 'zola-icon-box zola-icon-box--' . $atts['layout'] . ' zola-icon-box--align-' . $atts['align'] . ( $circle ? ' zola-icon-box--circle' : '' );
	$style  = zola_builder_style( array(
		'--zola-icon-w'     => $width,
		'--zola-icon-bg'    => $circle ? zola_builder_color( $atts['circle_color'] ) : '',
		'--zola-icon-color' => zola_builder_color( $atts['icon_color'] ),
	) );

	$html = '<div class="' . esc_attr( $class ) . '"' . zola_builder_style_attr( $style ) . '>';
	if ( '' !== $icon ) {
		$html .= '<div class="zola-icon-box__icon">' . $icon . '</div>';
	}
	if ( '' !== $title . $text ) {
		$html .= '<div class="zola-icon-box__content">';
		if ( '' !== $title ) {
			$html .= sprintf( '<h%1$d class="zola-icon-box__title">%2$s</h%1$d>', (int) $atts['level'], $title );
		}
		if ( '' !== $text ) {
			$html .= zola_builder_text_wrap( $text, 'zola-icon-box__text' );
		}
		$html .= '</div>';
	}
	return $html . '</div>';
}
