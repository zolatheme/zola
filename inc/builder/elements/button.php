<?php
/**
 * Zola Builder element: Button.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Button element. */
function zola_builder_register_button_element(): void {
	zola_builder_register_element( 'zola_button', array(
		'title'   => __( 'Button', 'zola' ),
		'icon'    => 'hand-click',
		'bundles' => array( 'letters', 'box' ),
		'skin'    => 'zola-el-button',
		'options' => array(
			'link'    => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'style'   => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'default' => 'primary', 'choices' => zola_builder_button_styles() ),
			'size'    => array( 'type' => 'select', 'label' => __( 'Size', 'zola' ), 'choices' => array( '' => __( 'Default', 'zola' ), 'small' => __( 'Small', 'zola' ), 'large' => __( 'Large', 'zola' ), 'xlarge' => __( 'Extra large', 'zola' ) ) ),
			'bg'      => array( 'type' => 'color', 'gradient' => true, 'label' => __( 'Button color', 'zola' ) ),
			'color'   => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
			'align'   => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'choices' => array( '' => __( 'In line', 'zola' ) ) + zola_builder_choices( 'align' ) + array( 'full' => __( 'Full width', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'layout-columns', 'full' => 'arrows-horizontal' ) ),
			'new_tab' => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ) ),
			'icon'    => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ) ),
			'icon_at' => array( 'type' => 'select', 'label' => __( 'Icon side', 'zola' ), 'default' => 'before', 'choices' => array( 'before' => __( 'Before the label', 'zola' ), 'after' => __( 'After the label', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'before' => 'arrow-bar-to-left', 'after' => 'arrow-bar-to-right' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ), 'target' => 'zola-el-button', 'link' => 'link' ),
		'preset'  => array( 'atts' => array( 'link' => '#' ), 'content' => __( 'Button', 'zola' ) ),
		'render'  => 'zola_builder_render_button',
	) );
}
add_action( 'init', 'zola_builder_register_button_element', 9 );

/** The kinds of button, each a class in content.css. */
function zola_builder_button_styles(): array {
	return array(
		'primary'   => __( 'Filled', 'zola' ),
		'secondary' => __( 'Outline', 'zola' ),
		'soft'      => __( 'Soft', 'zola' ),
		'underline' => __( 'Underlined', 'zola' ),
		'link'      => __( 'Plain link', 'zola' ),
	);
}

/**
 * The colors of a button as its styles read them. One that is filled takes the
 * color behind its letters, which then turn light or dark to read on it; a soft
 * or underlined one takes it as a tint or a line, a plain link as its letters.
 */
function zola_builder_button_colors( string $style, string $bg, string $color ): array {
	$filled = in_array( $style, array( 'primary', 'secondary' ), true );
	$base   = zola_builder_color( zola_builder_gradient_parts( $bg )['stops'][0][0] ?? $bg );
	$text   = zola_builder_color( $color );
	if ( '' === $text ) {
		$text = $filled ? zola_builder_letters_on( $bg ) : ( 'link' === $style ? $base : '' );
	}
	return array(
		'--zb-btn-bg'    => $filled ? ( zola_builder_gradient( $bg ) ?: $base ) : '',
		'--zb-btn-base'  => in_array( $style, array( 'soft', 'underline' ), true ) ? $base : '',
		'--zb-btn-color' => $text,
	);
}

function zola_builder_render_button( array $atts, string $inner ): string {
	$url = esc_url( $atts['link'] );
	if ( '' === $inner || '' === $url ) {
		return '';
	}
	// The icon is painted by CSS from a mask, so the link holds only its label, which stays editable on the page.
	$icon   = zola_icon_css_url( $atts['icon'] );
	$parts  = zola_builder_bundle_parts( 'zola_button', $atts );
	if ( in_array( $atts['style'], array( 'underline', 'link' ), true ) ) {
		// Only words: there is no box to round or to put a shadow under.
		$parts['style'] = array_diff_key( $parts['style'], array( 'border-radius' => '' ) );
		$parts['class'] = '';
	}
	$style  = zola_builder_style( zola_builder_button_colors( $atts['style'], $atts['bg'], $atts['color'] ) + $parts['style'] + array( '--zb-icon' => $icon ) );
	$button = sprintf(
		'<a class="zola-el-button zola-el-button--%s%s%s%s" href="%s"%s%s>%s</a>',
		esc_attr( $atts['style'] ),
		'' === $atts['size'] ? '' : ' zola-el-button--' . esc_attr( $atts['size'] ),
		'' === $icon ? '' : ( 'after' === $atts['icon_at'] ? ' zola-el-button--icon-after' : ' zola-el-button--icon' ),
		$parts['class'],
		$url,
		'' === $atts['new_tab'] ? '' : ' target="_blank" rel="noopener noreferrer"',
		zola_builder_style_attr( $style ),
		$inner
	);
	return '' === $atts['align'] ? $button : '<div class="zola-el-button-line zola-el-button-line--' . esc_attr( $atts['align'] ) . '">' . $button . '</div>';
}
