<?php
/**
 * Zola Builder element: Site Logo — the logo set in Customizer > Site
 * Identity, or the site's name when there is none, linked to the home page.
 * Where the text around it is light, over a dark section or by choice, the
 * light version of the logo takes its place when the site has one.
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
			'tone'    => array( 'type' => 'select', 'label' => __( 'Logo', 'zola' ), 'choices' => array( '' => __( 'Whichever suits', 'zola' ), 'light' => __( 'Light, for a dark background', 'zola' ), 'dark' => __( 'The usual one', 'zola' ) ) ),
		),
		'render'  => 'zola_builder_render_site_logo',
	) );
}
add_action( 'init', 'zola_builder_register_site_logo_element', 9 );

function zola_builder_render_site_logo( array $atts ): string {
	$name    = get_bloginfo( 'name' );
	$picture = static fn( string $setting, string $class, bool $first ): string => zola_builder_picture( (string) absint( get_theme_mod( $setting, 0 ) ), 'medium', array(
		'class' => 'zola-el-site-logo__image' . $class,
		// The link is named by the site's name, so the picture adds nothing for screen readers.
		'alt'   => '',
		'sizes' => '240px',
	) + ( $first ? array( 'loading' => false, 'fetchpriority' => 'high' ) : array( 'loading' => 'lazy' ) ) );
	$around = zola_builder_text_around();
	$over   = zola_page_header();
	$light  = 'light' === $atts['tone'] || ( '' === $atts['tone'] && '' !== $around && zola_color_lightness( $around ) > 0.6 );
	$logo   = '';
	if ( 'dark' !== $atts['tone'] ) {
		$logo = $picture( 'zola_logo_light_image', $light ? '' : ' zola-el-site-logo__image--light', $light || ( $over['overlay'] && 'light' === $over['text'] ) );
	}
	if ( '' === $logo || ! $light ) {
		$logo = $picture( 'custom_logo', '' === $logo ? '' : ' zola-el-site-logo__image--usual', true ) . $logo;
	}
	$text = '' === $logo || '' !== $atts['name'] ? '<span class="zola-el-site-logo__name">' . esc_html( $name ) . '</span>' : '';
	$link = '<a class="zola-el-site-logo__link" href="' . esc_url( zola_get_language_home_url() ) . '" rel="home"' . ( '' === $text ? ' aria-label="' . esc_attr( $name ) . '"' : '' ) . '>' . $logo . $text . '</a>';
	$line = '' !== $atts['tagline'] && '' !== get_bloginfo( 'description' ) ? '<span class="zola-el-site-logo__tagline">' . esc_html( get_bloginfo( 'description' ) ) . '</span>' : '';
	$style = zola_builder_style( zola_builder_device_vars( 'logo-h', $atts, 'height' ) );
	return '<div class="zola-el-site-logo"' . zola_builder_style_attr( $style ) . '>' . $link . $line . '</div>';
}
