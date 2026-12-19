<?php
/**
 * Zola Builder element: Card — a box that holds any elements, with its own
 * background, border, shadow and, if wanted, one link over the whole card.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Card element. */
function zola_builder_register_card_element(): void {
	$look = static fn( string $bg, string $color, string $border, string $shadow ): array => array(
		'bg'           => $bg,
		'color'        => $color,
		'padding'      => '24px',
		'radius'       => '12px',
		'border_width' => '' === $border ? '' : '1px',
		'border_color' => $border,
		'shadow'       => $shadow,
	);
	zola_builder_register_element( 'zola_card', array(
		'title'      => __( 'Card', 'zola' ),
		'icon'       => 'layout-cards',
		'group'      => 'layout',
		'container'  => true,
		'bundles'    => array( 'colors', 'spacing', 'box' ),
		'var_prefix' => 'card',
		'options'    => array(
			'shadow'     => array( 'type' => 'select', 'label' => __( 'Shadow', 'zola' ), 'choices' => array( '' => __( 'None', 'zola' ), 'soft' => __( 'Soft', 'zola' ), 'strong' => __( 'Strong', 'zola' ) ), 'control' => 'buttons' ),
			'hover'      => array( 'type' => 'select', 'label' => __( 'On hover', 'zola' ), 'choices' => array( '' => __( 'Stay still', 'zola' ), 'lift' => __( 'Lift up', 'zola' ) ), 'control' => 'buttons' ),
			'link'       => array( 'type' => 'url', 'label' => __( 'Link for the whole card', 'zola' ) ),
			'link_label' => array( 'type' => 'text', 'label' => __( 'Where the link goes, for screen readers (the card\'s heading if empty)', 'zola' ) ),
		),
		'preset'     => array( 'atts' => $look( '#ffffff', '', '#e3e6eb', 'soft' ) ),
		'presets'    => array(
			'plain'   => array( 'label' => __( 'Plain', 'zola' ), 'atts' => $look( '', '', '', '' ) ),
			'white'   => array( 'label' => __( 'White', 'zola' ), 'atts' => $look( '#ffffff', '', '#e3e6eb', 'soft' ) ),
			'soft'    => array( 'label' => __( 'Soft', 'zola' ), 'atts' => $look( '#f5f6f8', '', '', '' ) ),
			'dark'    => array( 'label' => __( 'Dark', 'zola' ), 'atts' => $look( '#111827', '#f9fafb', '', 'strong' ) ),
		),
		'render'     => 'zola_builder_render_card',
	) );
}
add_action( 'init', 'zola_builder_register_card_element', 9 );

function zola_builder_render_card( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_card', $atts );
	$class = 'zola-el-card' . $parts['class'];
	$class .= '' === $atts['shadow'] ? '' : ' zola-el-card--shadow-' . $atts['shadow'];
	$class .= '' === $atts['hover'] ? '' : ' zola-el-card--' . $atts['hover'];

	$link = '';
	$url  = esc_url( $atts['link'] );
	if ( '' !== $url && ! zola_builder_is_preview() ) {
		// One link laid over the card; links and buttons inside it stay on top and keep working.
		$label = '' !== $atts['link_label'] ? $atts['link_label'] : zola_builder_card_label( $inner );
		$link  = '<a class="zola-el-card__link" href="' . $url . '"' . ( '' === $label ? '' : ' aria-label="' . esc_attr( $label ) . '"' ) . '></a>';
		$class .= ' zola-el-card--linked';
	}
	return sprintf( '<div class="%s"%s>%s%s</div>', esc_attr( $class ), zola_builder_style_attr( zola_builder_style( $parts['style'] ) ), $inner, $link );
}

/** A name for a card's link: its first heading, or the start of its text. */
function zola_builder_card_label( string $html ): string {
	if ( preg_match( '~<h[1-6][^>]*>(.*?)</h[1-6]>~is', $html, $heading ) ) {
		$text = trim( wp_strip_all_tags( $heading[1] ) );
		if ( '' !== $text ) {
			return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
	}
	return wp_html_excerpt( html_entity_decode( trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $html ) ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 80, '…' );
}
