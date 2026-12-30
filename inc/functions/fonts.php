<?php
/**
 * Typography: the font settings, their CSS and the optional Google Fonts.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- fonts on this site ---------- */

/**
 * The fonts installed in WordPress' font library (Appearance > Fonts): slug =>
 * label, the CSS that names the font and its files as wp_print_font_faces() takes them.
 */
function zola_library_fonts(): array {
	$fonts = get_transient( 'zola_library_fonts' );
	if ( is_array( $fonts ) || ! post_type_exists( 'wp_font_family' ) ) {
		return $fonts ?: array();
	}
	$fonts = array();
	$names = array( 'fontFamily' => 'font-family', 'fontStyle' => 'font-style', 'fontWeight' => 'font-weight', 'fontStretch' => 'font-stretch', 'unicodeRange' => 'unicode-range' );
	$all   = array( 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' );
	foreach ( get_posts( array( 'post_type' => 'wp_font_family' ) + $all ) as $family ) {
		$faces = array();
		foreach ( get_posts( array( 'post_type' => 'wp_font_face', 'post_parent' => $family->ID ) + $all ) as $post ) {
			$set  = (array) json_decode( $post->post_content, true );
			$face = array( 'src' => (array) ( $set['src'] ?? array() ), 'font-display' => 'swap' );
			foreach ( $names as $name => $property ) {
				if ( is_string( $set[ $name ] ?? null ) && '' !== $set[ $name ] ) {
					$face[ $property ] = $set[ $name ];
				}
			}
			if ( $face['src'] && isset( $face['font-family'] ) ) {
				$face['font-family'] = trim( explode( ',', $face['font-family'] )[0], " \"'" );
				$faces[]             = $face;
			}
		}
		$css = (string) ( json_decode( $family->post_content, true )['fontFamily'] ?? '' );
		// The name goes into a style element as it is, so it has to be a plain list of names.
		if ( $faces && 1 === preg_match( '/^[\p{L}\p{N}\s"\',_-]+$/uD', $css ) ) {
			$fonts[ $family->post_name ] = array( 'label' => $family->post_title, 'css' => $css, 'faces' => $faces );
		}
	}
	set_transient( 'zola_library_fonts', $fonts );
	return $fonts;
}

/** Read the font library again once something in it changes. */
function zola_library_fonts_changed( int $post_id ): void {
	if ( in_array( get_post_type( $post_id ), array( 'wp_font_family', 'wp_font_face' ), true ) ) {
		delete_transient( 'zola_library_fonts' );
		delete_transient( 'zola_typography_inline_css' );
	}
}
add_action( 'save_post', 'zola_library_fonts_changed' );
add_action( 'delete_post', 'zola_library_fonts_changed' );

/** The keys of the fonts this page uses, and those already printed. */
function &zola_fonts_used(): array {
	static $used = array( 'use' => array(), 'done' => array() );
	return $used;
}

/** Print the files of the installed fonts the page uses, each once. */
function zola_print_used_fonts(): void {
	$used    =& zola_fonts_used();
	$catalog = zola_typography_font_catalog();
	$library = zola_library_fonts();
	$faces   = array();
	foreach ( zola_builder_is_preview() ? array_keys( $catalog ) : array_diff( array_unique( $used['use'] ), $used['done'] ) as $key ) {
		$used['done'][] = $key;
		if ( isset( $catalog[ $key ]['library'] ) ) {
			$faces[] = $library[ $catalog[ $key ]['library'] ]['faces'];
		}
	}
	if ( $faces ) {
		wp_print_font_faces( $faces );
	}
}
add_action( 'wp_head', 'zola_print_used_fonts', 9 );
// Fonts of elements outside the page's own content, such as a popup.
add_action( 'wp_footer', 'zola_print_used_fonts', 20 );

/** The CSS that names a font an element chose: one of the site's by its job, or one from the list. */
function zola_font_css( string $font ): string {
	$jobs = array( 'text' => 'var(--zola-font)', 'heading' => 'var(--zola-headings-font,var(--zola-font))', 'menu' => 'var(--zola-navigation-font,var(--zola-font))', 'alt' => 'var(--zola-alt-font,var(--zola-font))' );
	if ( isset( $jobs[ $font ] ) ) {
		return $jobs[ $font ];
	}
	zola_fonts_used()['use'][] = $font;
	return zola_typography_font_catalog()[ $font ]['css'] ?? '';
}

/** The fonts an element can choose. One whose files are not on this site, nor fetched from Google, is left out. */
function zola_font_choices_for_elements(): array {
	static $choices = array();
	$locale = determine_locale();
	if ( ! isset( $choices[ $locale ] ) ) {
		$google  = wp_validate_boolean( get_theme_mod( 'zola_typography_google_fonts_cdn', false ) );
		$fonts   = array_filter( zola_typography_font_catalog(), static fn( array $font ): bool => $google || '' === $font['google'] );
		$choices[ $locale ] = array(
			''        => __( 'Default', 'zola' ),
			'text'    => __( 'The text font', 'zola' ),
			'heading' => __( 'The heading font', 'zola' ),
			'menu'    => __( 'The menu font', 'zola' ),
			'alt'     => __( 'The alt font', 'zola' ),
		) + array_column( array_map( static fn( string $key, array $font ): array => array( $key, $font['label'] ), array_keys( $fonts ), $fonts ), 1, 0 );
	}
	return $choices[ $locale ];
}

/* ---------- how letters are set ---------- */

/** Weights by name. */
function zola_font_weights(): array {
	return array(
		'100' => __( 'Thin (100)', 'zola' ),
		'300' => __( 'Light (300)', 'zola' ),
		'400' => __( 'Regular (400)', 'zola' ),
		'500' => __( 'Medium (500)', 'zola' ),
		'600' => __( 'Semibold (600)', 'zola' ),
		'700' => __( 'Bold (700)', 'zola' ),
		'800' => __( 'Extra bold (800)', 'zola' ),
		'900' => __( 'Black (900)', 'zola' ),
	);
}

/** Heights of a line, as many times the letters' size. */
function zola_line_heights(): array {
	return array_combine( $heights = array( '1', '1.1', '1.2', '1.3', '1.4', '1.5', '1.6', '1.7', '1.8', '2' ), $heights );
}

/** Space between letters. */
function zola_letter_spacings(): array {
	return array(
		'-0.05em' => __( 'Much closer', 'zola' ),
		'-0.02em' => __( 'Closer', 'zola' ),
		'0em'     => __( 'None', 'zola' ),
		'0.02em'  => __( 'A little', 'zola' ),
		'0.05em'  => __( 'Wide', 'zola' ),
		'0.1em'   => __( 'Wider', 'zola' ),
		'0.2em'   => __( 'Widest', 'zola' ),
	);
}

/** Capital letters. */
function zola_letter_cases(): array {
	return array(
		'none'       => __( 'As typed', 'zola' ),
		'uppercase'  => __( 'ALL CAPITALS', 'zola' ),
		'capitalize' => __( 'First Letters', 'zola' ),
	);
}

/* ---------- the site's typography ---------- */

/** Read and validate the typography settings used by the front end. */
function zola_get_typography_settings(): array {
	return array(
		'disable_fonts'       => wp_validate_boolean( get_theme_mod( 'zola_typography_disable_fonts', false ) ),
		'google_fonts_cdn'    => wp_validate_boolean( get_theme_mod( 'zola_typography_google_fonts_cdn', false ) ),
		'base_family'         => zola_sanitize_typography_font_family( get_theme_mod( 'zola_font_family', 'sans' ) ),
		'base_weight'         => zola_sanitize_typography_font_weight( get_theme_mod( 'zola_typography_base_font_weight', 'regular' ) ),
		'base_size'           => zola_sanitize_typography_scale( get_theme_mod( 'zola_typography_base_font_size', 100 ) ),
		'mobile_base_size'    => zola_sanitize_typography_scale( get_theme_mod( 'zola_typography_mobile_base_font_size', 100 ) ),
		'headings_family'     => zola_sanitize_typography_font_family( get_theme_mod( 'zola_typography_headlines_font_family', 'base' ) ),
		'headings_weight'     => zola_sanitize_typography_font_weight( get_theme_mod( 'zola_typography_headlines_font_weight', 'inherit' ) ),
		'navigation_family'   => zola_sanitize_typography_font_family( get_theme_mod( 'zola_typography_navigation_font_family', 'base' ) ),
		'navigation_weight'   => zola_sanitize_typography_font_weight( get_theme_mod( 'zola_typography_navigation_font_weight', 'inherit' ) ),
		'alt_family'          => zola_sanitize_typography_font_family( get_theme_mod( 'zola_typography_alt_font_family', 'base' ) ),
		'alt_weight'          => zola_sanitize_typography_font_weight( get_theme_mod( 'zola_typography_alt_font_weight', 'inherit' ) ),
		'transform_breadcrumbs' => zola_sanitize_typography_transform( get_theme_mod( 'zola_typography_transform_breadcrumbs', 'normal' ) ),
		'transform_buttons'     => zola_sanitize_typography_transform( get_theme_mod( 'zola_typography_transform_buttons', 'normal' ) ),
		'transform_navigation'  => zola_sanitize_typography_transform( get_theme_mod( 'zola_typography_transform_navigation', 'normal' ) ),
		'transform_sections'    => zola_sanitize_typography_transform( get_theme_mod( 'zola_typography_transform_section_titles', 'normal' ) ),
		'transform_widgets'     => zola_sanitize_typography_transform( get_theme_mod( 'zola_typography_transform_widget_titles', 'normal' ) ),
	);
}

function zola_typography_weight_value( string $weight ): string {
	if ( 'regular' === $weight ) {
		return '400';
	}
	return ctype_digit( $weight ) ? $weight : '';
}

function zola_typography_scale_css( int $scale ): string {
	$size = rtrim( rtrim( number_format( 16 * $scale / 100, 2, '.', '' ), '0' ), '.' );
	return $size . 'px';
}

/** Build the typography CSS variables. */
function zola_typography_css_variables( array $settings ): string {
	$catalog    = zola_typography_font_catalog();
	$base_family = $settings['disable_fonts'] ? $catalog['sans']['css'] : zola_typography_css_family( $settings['base_family'] );
	$heading_family = $settings['disable_fonts'] ? $base_family : zola_typography_css_family( $settings['headings_family'], $settings['base_family'] );
	$navigation_family = $settings['disable_fonts'] ? $base_family : zola_typography_css_family( $settings['navigation_family'], $settings['base_family'] );
	$alt_family = $settings['disable_fonts'] ? $base_family : zola_typography_css_family( $settings['alt_family'], $settings['base_family'] );
	$base_weight = zola_typography_weight_value( $settings['base_weight'] );
	return ':root{--zola-font:' . $base_family . ';--zola-headings-font:' . $heading_family . ';--zola-navigation-font:' . $navigation_family . ';--zola-alt-font:' . $alt_family . ';--zola-base-font-weight:' . ( $base_weight ? $base_weight : '400' ) . ';--zola-base-font-size:' . zola_typography_scale_css( $settings['base_size'] ) . ';--zola-transform-breadcrumbs:' . ( 'uppercase' === $settings['transform_breadcrumbs'] ? 'uppercase' : 'none' ) . ';--zola-transform-buttons:' . ( 'uppercase' === $settings['transform_buttons'] ? 'uppercase' : 'none' ) . ';--zola-transform-navigation:' . ( 'uppercase' === $settings['transform_navigation'] ? 'uppercase' : 'none' ) . ';--zola-transform-sections:' . ( 'uppercase' === $settings['transform_sections'] ? 'uppercase' : 'none' ) . ';--zola-transform-widgets:' . ( 'uppercase' === $settings['transform_widgets'] ? 'uppercase' : 'none' ) . ';}';
}

/** Build cached CSS variables and component rules for typography controls. */
function zola_typography_inline_css( array $settings ): string {
	// Include the file time so cached CSS is rebuilt after a theme update.
	$signature = md5( (string) wp_json_encode( $settings ) . (string) filemtime( __FILE__ ) );
	// Not while settings are only tried out, in the Customizer or in Zola Builder.
	$keep = ! is_customize_preview() && ! wp_is_serving_rest_request();
	if ( $keep ) {
		$cached = get_transient( 'zola_typography_inline_css' );
		if ( is_array( $cached ) && isset( $cached['signature'], $cached['css'] ) && hash_equals( $cached['signature'], $signature ) ) {
			return (string) $cached['css'];
		}
	}

	$css = zola_typography_css_variables( $settings );
	$css .= 'body{font-size:var(--zola-base-font-size,16px);font-weight:var(--zola-base-font-weight,400);}';
	$css .= ':root body :is(h1,h2,h3,h4,h5,h6,.entry-title,.page-title,.section-title,.widget-title){font-family:var(--zola-headings-font,var(--zola-font));}';
	$css .= ':root body :is(.site-header .site-nav,.site-header .site-nav a){font-family:var(--zola-navigation-font,var(--zola-font));}';
	$css .= ':root body .alt-font{font-family:var(--zola-alt-font,var(--zola-font));}';
	$heading_weight = zola_typography_weight_value( $settings['headings_weight'] );
	if ( $heading_weight ) {
		$css .= ':root body :is(h1,h2,h3,h4,h5,h6,.entry-title,.page-title,.section-title,.widget-title){font-weight:' . $heading_weight . ';}';
	}
	$navigation_weight = zola_typography_weight_value( $settings['navigation_weight'] );
	if ( $navigation_weight ) {
		$css .= ':root body :is(.site-header .site-nav,.site-header .site-nav a){font-weight:' . $navigation_weight . ';}';
	}
	$alt_weight = zola_typography_weight_value( $settings['alt_weight'] );
	if ( $alt_weight ) {
		$css .= ':root body .alt-font{font-weight:' . $alt_weight . ';}';
	}
	$css .= ':root body :is(.zola-breadcrumbs,.breadcrumb,.woocommerce-breadcrumb){text-transform:var(--zola-transform-breadcrumbs,none);}';
	$css .= ':root body :is(button,input[type=submit],.button,.wp-block-button__link){text-transform:var(--zola-transform-buttons,none);}';
	$css .= ':root body :is(.site-header .site-nav a,.woocommerce-tabs .tabs a){text-transform:var(--zola-transform-navigation,none);}';
	$css .= ':root body :is(.page-intro h1,.single-article__header h1,.page-title,.entry-title,.section-title,.zola-el-section-title__heading){text-transform:var(--zola-transform-sections,none);}';
	$css .= ':root body :is(.widget-title,.widget__title,.widget_block .wp-block-heading){text-transform:var(--zola-transform-widgets,none);}';
	$css .= '@media(max-width:782px){body{font-size:' . zola_typography_scale_css( $settings['mobile_base_size'] ) . ';}}';

	if ( $keep ) {
		set_transient( 'zola_typography_inline_css', array( 'signature' => $signature, 'css' => $css ), DAY_IN_SECONDS );
	}
	return $css;
}

/** Mark the installed fonts the site uses, and enqueue selected Google Fonts only after the site owner opts in. */
function zola_enqueue_fonts( array $settings ): void {
	if ( $settings['disable_fonts'] ) {
		return;
	}
	$used =& zola_fonts_used();
	array_push( $used['use'], $settings['base_family'], $settings['headings_family'], $settings['navigation_family'], $settings['alt_family'] );
	if ( ! $settings['google_fonts_cdn'] ) {
		return;
	}
	$roles = array(
		array( 'family' => $settings['base_family'], 'weight' => $settings['base_weight'] ),
		array( 'family' => $settings['headings_family'], 'weight' => $settings['headings_weight'] ),
		array( 'family' => $settings['navigation_family'], 'weight' => $settings['navigation_weight'] ),
		array( 'family' => $settings['alt_family'], 'weight' => $settings['alt_weight'] ),
	);
	$google_weights = array();
	foreach ( $roles as $role ) {
		$family = 'base' === $role['family'] ? $settings['base_family'] : $role['family'];
		$google = zola_typography_google_family( $family );
		if ( ! $google ) {
			continue;
		}
		$weight = 'inherit' === $role['weight'] ? $settings['base_weight'] : $role['weight'];
		$weight = zola_typography_weight_value( $weight );
		$font_key = sanitize_key( str_replace( ' ', '-', strtolower( $google ) ) );
		$google_weights[ $font_key ]['family'] = $google;
		$google_weights[ $font_key ]['weights'][] = $weight ? $weight : '400';
	}
	foreach ( $google_weights as $font_key => $font ) {
		$weights = array_values( array_unique( $font['weights'] ) );
		// The fonts service rejects weights that are not in ascending order.
		sort( $weights, SORT_NUMERIC );
		$url = 'https://fonts.googleapis.com/css2?family=' . rawurlencode( $font['family'] ) . ':wght@' . implode( ';', $weights ) . '&display=swap';
		wp_enqueue_style( 'zola-google-font-' . $font_key, $url, array(), null );
	}
}
