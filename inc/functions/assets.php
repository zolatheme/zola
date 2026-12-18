<?php
/**
 * Front-end styles and scripts.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Load theme styles and the small interaction layer. */
function zola_enqueue_assets(): void {
	wp_enqueue_style( 'zola-components', ZOLA_URI . '/assets/css/theme.css', array(), (string) filemtime( ZOLA_DIR . '/assets/css/theme.css' ) );
	$typography_settings = zola_get_typography_settings();
	zola_enqueue_google_fonts( $typography_settings );
	if ( get_stylesheet_directory() !== get_template_directory() ) {
		$child_stylesheet = get_stylesheet_directory() . '/style.css';
		if ( is_readable( $child_stylesheet ) ) {
			wp_enqueue_style( 'zola-child-style', get_stylesheet_uri(), array( 'zola-components' ), (string) filemtime( $child_stylesheet ) );
			// Small enough to go into the page itself (WordPress inlines it while the page's inlined styles stay under 20 KB), saving a request that holds up the first paint.
			wp_style_add_data( 'zola-child-style', 'path', $child_stylesheet );
		}
	}
	if ( is_rtl() ) {
		wp_enqueue_style( 'zola-rtl', ZOLA_URI . '/assets/css/rtl.css', array( 'zola-components' ), (string) filemtime( ZOLA_DIR . '/assets/css/rtl.css' ) );
	}
	wp_enqueue_script(
		'zola-interactions',
		ZOLA_URI . '/assets/js/theme.js',
		array(),
		(string) filemtime( ZOLA_DIR . '/assets/js/theme.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script( 'zola-interactions', 'ZolaStrings', array(
		'menuOpen'    => __( 'Open navigation', 'zola' ),
		'menuClose'   => __( 'Close navigation', 'zola' ),
		'submenuOpen' => __( 'Open submenu', 'zola' ),
		'submenuClose' => __( 'Close submenu', 'zola' ),
		'copied'      => __( 'Copied', 'zola' ),
	) );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}

	$inline = zola_css_variables( $typography_settings );
	$inline .= ':root body .site-main :is(h1,h2,h3,h4,h5,h6,.entry-title,.page-title,.section-title,.widget-title){color:var(--zola-headline,var(--zola-text));}';
	$inline .= ':root body :is(.site-main,.site-footer) a:not(.button):not(.wp-block-button__link):not(.page-numbers){color:var(--zola-link-color,var(--zola-accent));}';
	$inline .= ':root body :is(.site-main,.site-footer) a:not(.button):not(.wp-block-button__link):not(.page-numbers):hover,:root body :is(.site-main,.site-footer) a:not(.button):not(.wp-block-button__link):not(.page-numbers):focus-visible{color:var(--zola-link-hover-color,var(--zola-ink));}';
	$inline .= ':root body :is(.site-main,.site-footer) .widget a:not(.button):not(.wp-block-button__link):not(.page-numbers){color:var(--zola-widget-link-color,var(--zola-link-color,var(--zola-accent)));}';
	$inline .= ':root body :is(.site-main,.site-footer) .widget a:not(.button):not(.wp-block-button__link):not(.page-numbers):hover,:root body :is(.site-main,.site-footer) .widget a:not(.button):not(.wp-block-button__link):not(.page-numbers):focus-visible{color:var(--zola-widget-link-hover-color,var(--zola-link-hover-color,var(--zola-ink)));}';
	$inline .= ':is(hr,.wp-block-separator){border-color:var(--zola-divider,var(--zola-border));}';
	$inline .= ':is([role=tooltip],.tooltip,.tooltip-inner,.tippy-box,.tooltipster-box){color:var(--zola-tooltip-color,#fff);background-color:var(--zola-tooltip-background,#111827);}';
	$inline .= zola_typography_inline_css( $typography_settings );
	$custom_css        = zola_sanitize_custom_css( get_theme_mod( 'zola_custom_css', '' ) );
	$tablet_custom_css = zola_sanitize_custom_css( get_theme_mod( 'zola_custom_tablet_css', '' ) );
	$mobile_custom_css = zola_sanitize_custom_css( get_theme_mod( 'zola_custom_mobile_css', '' ) );
	$inline .= $custom_css;
	if ( '' !== $tablet_custom_css ) {
		$inline .= '@media (min-width:783px) and (max-width:1024px){' . $tablet_custom_css . '}';
	}
	if ( '' !== $mobile_custom_css ) {
		$inline .= '@media (max-width:782px){' . $mobile_custom_css . '}';
	}
	wp_add_inline_style( 'zola-components', $inline );
}
add_action( 'wp_enqueue_scripts', 'zola_enqueue_assets' );
