<?php
/**
 * Zola Builder element: Badge — a word or two in a small box, such as "New"
 * over a heading or laid over a picture.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Badge element. */
function zola_builder_register_badge_element(): void {
	zola_builder_register_element( 'zola_badge', array(
		'title'   => __( 'Badge', 'zola' ),
		'icon'    => 'tag',
		'bundles' => array( 'letters' ),
		'styles'  => array( 'zola-builder-badge' ),
		'help'    => __( 'To lay it over a picture or a card, open Position and choose "Over what is around it".', 'zola' ),
		'options' => array(
			'look'   => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'choices' => array( '' => __( 'Filled', 'zola' ), 'soft' => __( 'Soft', 'zola' ), 'outline' => __( 'Outline', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'bucket-droplet', 'soft' => 'square-half', 'outline' => 'rectangle' ) ),
			'shape'  => array( 'type' => 'select', 'label' => __( 'Shape', 'zola' ), 'choices' => array( '' => __( 'Pill', 'zola' ), 'round' => __( 'Round corners', 'zola' ), 'square' => __( 'Square corners', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'capsule-horizontal', 'round' => 'square-rounded', 'square' => 'square' ) ),
			'size'   => array( 'type' => 'select', 'label' => __( 'Size', 'zola' ), 'choices' => array( 'small' => __( 'Small', 'zola' ), '' => __( 'Medium', 'zola' ), 'large' => __( 'Large', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'small' => 'letter-s', '' => 'letter-m', 'large' => 'letter-l' ) ),
			'bg'     => array( 'type' => 'color', 'label' => __( 'Color', 'zola' ) ),
			'color'  => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
			'icon'   => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ) ),
			'link'   => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'align'  => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'choices' => zola_builder_choices( 'align_or_default' ), 'control' => 'buttons' ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-el-badge__text' ),
		'preset'  => array( 'content' => __( 'New', 'zola' ) ),
		'render'  => 'zola_builder_render_badge',
	) );
}
add_action( 'init', 'zola_builder_register_badge_element', 9 );

function zola_builder_render_badge( array $atts, string $inner ): string {
	$icon = zola_icon( $atts['icon'], array( 'class' => 'zola-el-badge__icon' ) );
	if ( '' === $inner . $icon ) {
		return '';
	}
	$parts = zola_builder_bundle_parts( 'zola_badge', $atts );
	$class = 'zola-el-badge' . ( '' === $atts['align'] ? '' : ' zola-el-at-' . $atts['align'] );
	foreach ( array( $atts['look'], $atts['shape'], $atts['size'] ) as $part ) {
		$class .= '' === $part ? '' : ' zola-el-badge--' . $part;
	}
	$text  = zola_builder_color( $atts['color'] );
	$style = zola_builder_style( array(
		'--zb-badge'      => zola_builder_color( $atts['bg'] ),
		'--zb-badge-text' => '' === $text && '' === $atts['look'] ? zola_builder_letters_on( $atts['bg'] ) : $text,
	) + $parts['style'] );
	$url   = esc_url( $atts['link'] );
	$tag   = '' === $url ? 'p' : 'a';
	return '<' . $tag . ( '' === $url ? '' : ' href="' . $url . '"' ) . ' class="' . esc_attr( $class . $parts['class'] ) . '"' . zola_builder_style_attr( $style ) . '>' . $icon . ( '' === $inner ? '' : '<span class="zola-el-badge__text">' . $inner . '</span>' ) . '</' . $tag . '>';
}
