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
		'options' => array(
			'link'    => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'style'   => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'default' => 'primary', 'choices' => array( 'primary' => __( 'Primary', 'zola' ), 'secondary' => __( 'Secondary', 'zola' ) ) ),
			'size'    => array( 'type' => 'select', 'label' => __( 'Size', 'zola' ), 'choices' => array( '' => __( 'Default', 'zola' ), 'small' => __( 'Small', 'zola' ), 'large' => __( 'Large', 'zola' ) ) ),
			'align'   => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'choices' => array( '' => __( 'In line', 'zola' ) ) + zola_builder_choices( 'align' ) + array( 'full' => __( 'Full width', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'layout-columns', 'full' => 'arrows-horizontal' ) ),
			'new_tab' => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ) ),
			'icon'    => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ) ),
			'icon_at' => array( 'type' => 'select', 'label' => __( 'Icon side', 'zola' ), 'default' => 'before', 'choices' => array( 'before' => __( 'Before the label', 'zola' ), 'after' => __( 'After the label', 'zola' ) ), 'control' => 'buttons' ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ), 'target' => 'zola-el-button', 'link' => 'link' ),
		'preset'  => array( 'atts' => array( 'link' => '#' ), 'content' => __( 'Button', 'zola' ) ),
		'render'  => 'zola_builder_render_button',
	) );
}
add_action( 'init', 'zola_builder_register_button_element', 9 );

function zola_builder_render_button( array $atts, string $inner ): string {
	$url = esc_url( $atts['link'] );
	if ( '' === $inner || '' === $url ) {
		return '';
	}
	// The icon is painted by CSS from a mask, so the link holds only its label, which stays editable on the page.
	$icon   = zola_icon_css_url( $atts['icon'] );
	$button = sprintf(
		'<a class="zola-el-button zola-el-button--%s%s%s" href="%s"%s%s>%s</a>',
		esc_attr( $atts['style'] ),
		'' === $atts['size'] ? '' : ' zola-el-button--' . esc_attr( $atts['size'] ),
		'' === $icon ? '' : ( 'after' === $atts['icon_at'] ? ' zola-el-button--icon-after' : ' zola-el-button--icon' ),
		$url,
		'' === $atts['new_tab'] ? '' : ' target="_blank" rel="noopener noreferrer"',
		zola_builder_style_attr( '' === $icon ? '' : '--zb-icon:' . $icon ),
		$inner
	);
	return '' === $atts['align'] ? $button : '<div class="zola-el-button-line zola-el-button-line--' . esc_attr( $atts['align'] ) . '">' . $button . '</div>';
}
