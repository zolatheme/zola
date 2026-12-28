<?php
/**
 * Front-end styles and scripts.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The CSS the settings stand for, printed after theme.css.
 *
 * @param bool $editing For Zola Builder, where the page can be shown light and dark.
 */
function zola_inline_css( bool $editing = false ): string {
	$typography_settings = zola_get_typography_settings();
	$inline  = zola_css_variables( $typography_settings ) . zola_colors_css( $editing );
	$inline .= ':root body .site-main :is(h1,h2,h3,h4,h5,h6,.entry-title,.page-title,.section-title,.widget-title){color:var(--zola-headline,var(--zola-text));}';
	$inline .= ':root body :is(.site-main,.site-footer) a:not(.button):not(.wp-block-button__link):not(.page-numbers){color:var(--zola-link-color,var(--zola-accent));}';
	$inline .= ':root body :is(.site-main,.site-footer) a:not(.button):not(.wp-block-button__link):not(.page-numbers):hover,:root body :is(.site-main,.site-footer) a:not(.button):not(.wp-block-button__link):not(.page-numbers):focus-visible{color:var(--zola-link-hover-color,var(--zola-ink));}';
	$inline .= ':root body :is(.site-main,.site-footer) .widget a:not(.button):not(.wp-block-button__link):not(.page-numbers){color:var(--zola-widget-link-color,var(--zola-link-color,var(--zola-accent)));}';
	$inline .= ':root body :is(.site-main,.site-footer) .widget a:not(.button):not(.wp-block-button__link):not(.page-numbers):hover,:root body :is(.site-main,.site-footer) .widget a:not(.button):not(.wp-block-button__link):not(.page-numbers):focus-visible{color:var(--zola-widget-link-hover-color,var(--zola-link-hover-color,var(--zola-ink)));}';
	$inline .= ':is(hr,.wp-block-separator){border-color:var(--zola-divider,var(--zola-border));}';
	$inline .= ':is([role=tooltip],.tooltip,.tooltip-inner,.tippy-box,.tooltipster-box){color:var(--zola-tooltip-color,#fff);background-color:var(--zola-tooltip-background,#111827);}';
	return $inline . zola_typography_inline_css( $typography_settings );
}

/** Load theme styles and the small interaction layer. */
function zola_enqueue_assets(): void {
	wp_enqueue_style( 'zola-components', ZOLA_URI . '/assets/css/theme.css', array(), (string) filemtime( ZOLA_DIR . '/assets/css/theme.css' ) );
	zola_enqueue_fonts( zola_get_typography_settings() );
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

	wp_add_inline_style( 'zola-components', zola_inline_css( zola_builder_is_preview() ) );
}
add_action( 'wp_enqueue_scripts', 'zola_enqueue_assets' );

/**
 * How many bytes of small stylesheets WordPress may print in the page instead of
 * linking them. A header made in the builder and a list of products together are a
 * little more than its own 40,000, and one request less shows the page sooner.
 */
add_filter( 'styles_inline_size_limit', static fn( int $bytes ): int => max( $bytes, 60000 ) );
