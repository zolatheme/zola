<?php
/**
 * Zola Builder element: Site Logo — the logo set in Customizer > Site
 * Identity, or the site's name when there is none, linked to the home page.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Site Logo element. */
function zola_builder_register_site_logo_element(): void {
	zola_builder_register_element( 'zola_site_logo', array(
		'title'   => __( 'Site Logo', 'zola' ),
		'icon'    => 'home',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(
			'height'  => array( 'type' => 'length', 'label' => __( 'Logo height', 'zola' ), 'default' => '40px', 'responsive' => true ),
			'tagline' => array( 'type' => 'toggle', 'label' => __( 'Show the tagline', 'zola' ) ),
			'name'    => array( 'type' => 'toggle', 'label' => __( 'Show the site name beside the logo', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_site_logo',
	) );
}
add_action( 'init', 'zola_builder_register_site_logo_element', 9 );

function zola_builder_render_site_logo( array $atts ): string {
	$name    = get_bloginfo( 'name' );
	$logo_id = absint( get_theme_mod( 'custom_logo', 0 ) );
	$logo    = $logo_id && wp_attachment_is_image( $logo_id ) ? (string) wp_get_attachment_image( $logo_id, 'medium', false, array(
		'class'         => 'zola-el-site-logo__image',
		// The link is named by the site's name, so the picture adds nothing for screen readers.
		'alt'           => '',
		'loading'       => false,
		'fetchpriority' => 'high',
		'sizes'         => '240px',
	) ) : '';
	$text = '' === $logo || '' !== $atts['name'] ? '<span class="zola-el-site-logo__name">' . esc_html( $name ) . '</span>' : '';
	$link = '<a class="zola-el-site-logo__link" href="' . esc_url( zola_get_language_home_url() ) . '" rel="home"' . ( '' === $text ? ' aria-label="' . esc_attr( $name ) . '"' : '' ) . '>' . $logo . $text . '</a>';
	$line = '' !== $atts['tagline'] && '' !== get_bloginfo( 'description' ) ? '<span class="zola-el-site-logo__tagline">' . esc_html( get_bloginfo( 'description' ) ) . '</span>' : '';
	$style = zola_builder_style( zola_builder_device_vars( 'logo-h', $atts, 'height' ) );
	return '<div class="zola-el-site-logo"' . zola_builder_style_attr( $style ) . '>' . $link . $line . '</div>';
}
