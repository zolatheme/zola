<?php
/**
 * Theme setup: translations, theme supports, menus, page templates, sidebars, shop loop settings and body classes.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The translation files there are for a language, as .mo paths (WordPress
 * prefers the .l10n.php beside each).
 *
 * A file in wp-content/languages/themes (from a translation plugin or
 * WordPress.org) comes first, so its strings win. The theme's own file comes
 * after it and fills every string the other file leaves out: an empty or
 * partial file from a plugin no longer hides the bundled one.
 */
function zola_translation_files( string $locale ): array {
	return array_filter(
		array( WP_LANG_DIR . '/themes/zola-' . $locale . '.mo', ZOLA_DIR . '/languages/' . $locale . '.mo' ),
		static fn( string $file ): bool => is_readable( $file ) || is_readable( substr( $file, 0, -3 ) . '.l10n.php' )
	);
}

/**
 * Loads the theme's translations, again whenever the language changes
 * (switch_to_locale(), language plugins).
 *
 * @param string $locale Locale to load. Default: the current one.
 */
function zola_load_textdomain( string $locale = '' ): void {
	global $wp_textdomain_registry;

	$locale = $locale ? $locale : determine_locale();
	$wp_textdomain_registry->set_custom_path( 'zola', ZOLA_DIR . '/languages' );
	unload_textdomain( 'zola', true );
	foreach ( zola_translation_files( $locale ) as $file ) {
		load_textdomain( 'zola', $file, $locale );
	}
}
add_action( 'change_locale', 'zola_load_textdomain' );

/** Theme supports and navigation locations. */
function zola_setup(): void {
	zola_load_textdomain();

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'custom-logo', array(
		'height'      => 96,
		'width'       => 280,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array(
		'product_grid' => array(
			'default_rows'    => 3,
			'min_rows'        => 1,
			'max_rows'        => 8,
			'default_columns' => 3,
			'min_columns'     => 1,
			'max_columns'     => 4,
		),
	) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( array(
		'primary'   => esc_html__( 'Primary navigation', 'zola' ),
		'secondary' => esc_html__( 'Secondary navigation', 'zola' ),
		'top_bar'   => esc_html__( 'Top Bar navigation', 'zola' ),
		'footer'    => esc_html__( 'Footer navigation', 'zola' ),
	) );
}
add_action( 'after_setup_theme', 'zola_setup' );

/**
 * Translated names for the theme's page templates. WordPress reads them from
 * the file headers, which the translation tools do not collect.
 *
 * @param array<string, string> $templates Template file => name.
 * @return array<string, string>
 */
function zola_page_template_names( array $templates ): array {
	$names = array(
		'templates/template-full-width.php' => __( 'Zola Full Width', 'zola' ),
		'templates/template-canvas.php'     => __( 'Zola Canvas (no header/footer)', 'zola' ),
	);
	foreach ( $names as $file => $name ) {
		if ( isset( $templates[ $file ] ) ) {
			$templates[ $file ] = $name;
		}
	}
	return $templates;
}
add_filter( 'theme_page_templates', 'zola_page_template_names' );

/**
 * The page templates moved into templates/. Pages saved before still name the old
 * files in `_wp_page_template`: read those as the new ones, so they keep their template.
 *
 * @param mixed  $value     Null, or a value another filter gave.
 * @param int    $object_id The post.
 * @param string $meta_key  The meta key read.
 */
function zola_moved_page_template( $value, $object_id, $meta_key ) {
	static $reading = false;
	if ( '_wp_page_template' !== $meta_key || null !== $value || $reading ) {
		return $value;
	}
	$moved = array(
		'template-full-width.php' => 'templates/template-full-width.php',
		'template-canvas.php'     => 'templates/template-canvas.php',
	);
	$reading = true;
	$stored  = get_post_meta( (int) $object_id, '_wp_page_template', true );
	$reading = false;
	return isset( $moved[ $stored ] ) ? array( $moved[ $stored ] ) : $value;
}
add_filter( 'get_post_metadata', 'zola_moved_page_template', 10, 3 );

/** Register the optional blog sidebar displayed by the theme layouts. */
function zola_register_sidebars(): void {
	register_sidebar( array(
		'name'          => esc_html__( 'Blog sidebar', 'zola' ),
		'id'            => 'zola-blog-sidebar',
		'description'   => esc_html__( 'Widgets shown beside blog archives and single posts when enabled in the Blog Customizer section.', 'zola' ),
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget__title">',
		'after_title'   => '</h2>',
	) );
}
add_action( 'widgets_init', 'zola_register_sidebars' );

/** Keep the WooCommerce loop settings available to site owners from the Customizer. */
function zola_woocommerce_columns(): int {
	return min( 4, max( 2, absint( get_theme_mod( 'zola_shop_columns', 3 ) ) ) );
}
add_filter( 'loop_shop_columns', 'zola_woocommerce_columns' );

function zola_woocommerce_products_per_page(): int {
	$per_page = absint( get_theme_mod( 'zola_shop_per_page', 12 ) );
	return in_array( $per_page, array( 6, 9, 12, 18, 24 ), true ) ? $per_page : 12;
}
add_filter( 'loop_shop_per_page', 'zola_woocommerce_products_per_page', 20 );

/** Set the default width for embeds and large images. */
function zola_content_width(): void {
	$GLOBALS['content_width'] = apply_filters( 'zola_content_width', 1240 );
}
add_action( 'after_setup_theme', 'zola_content_width', 0 );

/** Add the body classes used by the theme header and dropdown styles. */
function zola_body_classes( array $classes ): array {
	if ( is_front_page() ) {
		$classes[] = 'zola-home';
	}
	if ( ! zola_is_sticky_header_enabled() ) {
		$classes[] = 'zola-nonsticky-header';
	}
	$dropdown_link_style = zola_sanitize_dropdown_link_style( get_theme_mod( 'zola_dropdown_link_style', 'divider' ) );
	$classes[] = 'zola-dropdown-link-style--' . sanitize_html_class( $dropdown_link_style );
	$dropdown_text_style = zola_sanitize_dropdown_text_style( get_theme_mod( 'zola_dropdown_text_style', 'simple' ) );
	if ( 'uppercase' === $dropdown_text_style ) {
		$classes[] = 'zola-dropdown-text--uppercase';
	}
	if ( wp_validate_boolean( get_theme_mod( 'zola_dropdown_add_arrow', true ) ) ) {
		$classes[] = 'zola-dropdown-has-arrow';
	}
	if ( zola_is_boxed_layout() ) {
		$classes[] = 'zola-boxed';
	}
	return $classes;
}
add_filter( 'body_class', 'zola_body_classes' );

/** Whether the site sits in a box of the site width on a background colour (Customizer > Layout). */
function zola_is_boxed_layout(): bool {
	return 'boxed' === get_theme_mod( 'zola_layout_style', 'full' );
}

/**
 * The floating button that takes the visitor back to the top, shown once they have scrolled
 * (Customizer > Footer). It is a plain link to #top, so it works without the script.
 */
function zola_back_to_top_button(): void {
	if ( ! get_theme_mod( 'zola_back_to_top_button', false ) || ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() ) ) {
		return;
	}
	printf(
		'<a href="#top" class="zola-to-top" aria-label="%1$s">%2$s</a>',
		esc_attr__( 'Back to top', 'zola' ),
		function_exists( 'zola_icon' ) ? zola_icon( 'arrow-up' ) : '<span aria-hidden="true">↑</span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inline SVG from the theme's own set.
	);
}
add_action( 'wp_footer', 'zola_back_to_top_button', 5 );
