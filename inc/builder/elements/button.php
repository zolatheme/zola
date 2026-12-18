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
		'icon'    => 'button',
		'options' => array(
			'link'    => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'style'   => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'default' => 'primary', 'choices' => array( 'primary' => __( 'Primary', 'zola' ), 'secondary' => __( 'Secondary', 'zola' ) ) ),
			'size'    => array( 'type' => 'select', 'label' => __( 'Size', 'zola' ), 'choices' => array( '' => __( 'Default', 'zola' ), 'small' => __( 'Small', 'zola' ), 'large' => __( 'Large', 'zola' ) ) ),
			'align'   => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'choices' => array( '' => __( 'In line with other buttons', 'zola' ) ) + zola_builder_choices( 'align' ) + array( 'full' => __( 'Full width', 'zola' ) ) ),
			'new_tab' => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ), 'target' => 'zola-el-button' ),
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
	$button = sprintf(
		'<a class="zola-el-button zola-el-button--%s%s" href="%s"%s>%s</a>',
		esc_attr( $atts['style'] ),
		'' === $atts['size'] ? '' : ' zola-el-button--' . esc_attr( $atts['size'] ),
		$url,
		'' === $atts['new_tab'] ? '' : ' target="_blank" rel="noopener noreferrer"',
		$inner
	);
	return '' === $atts['align'] ? $button : '<div class="zola-el-button-line zola-el-button-line--' . esc_attr( $atts['align'] ) . '">' . $button . '</div>';
}
