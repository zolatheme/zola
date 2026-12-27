<?php
/**
 * Zola Builder element: Logo — any logo picture, as tall as set, with a link
 * if wanted (a brand, a partner, a certificate …).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Logo element. */
function zola_builder_register_logo_element(): void {
	zola_builder_register_element( 'zola_logo', array(
		'title'   => __( 'Logo', 'zola' ),
		'icon'    => 'crown',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(
			'image'  => array( 'type' => 'image', 'label' => __( 'Logo', 'zola' ) ),
			'name'   => array( 'type' => 'text', 'label' => __( 'Whose logo it is (for screen readers)', 'zola' ) ),
			'link'   => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'height' => array( 'type' => 'length', 'label' => __( 'Logo height', 'zola' ), 'default' => '40px', 'responsive' => true ),
			'gray'   => array( 'type' => 'toggle', 'label' => __( 'Gray until pointed at', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_logo',
	) );
}
add_action( 'init', 'zola_builder_register_logo_element', 9 );

function zola_builder_render_logo( array $atts ): string {
	$id = absint( $atts['image'] );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return zola_builder_is_preview() ? '<div class="zola-el-logo zola-el-dyn-empty">' . esc_html( zola_builder_note( __( 'Choose a logo', 'zola' ) ) ) . '</div>' : '';
	}
	$image = (string) wp_get_attachment_image( $id, 'medium', false, array( 'class' => 'zola-el-logo__image', 'alt' => $atts['name'], 'sizes' => '240px' ) );
	$url   = esc_url( $atts['link'] );
	if ( '' !== $url ) {
		$image = '<a href="' . $url . '">' . $image . '</a>';
	}
	$style = zola_builder_style( zola_builder_device_vars( 'logo-h', $atts, 'height' ) );
	return '<div class="zola-el-logo' . ( '' === $atts['gray'] ? '' : ' zola-el-logo--gray' ) . '"' . zola_builder_style_attr( $style ) . '>' . $image . '</div>';
}
