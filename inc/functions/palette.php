<?php
/**
 * The site's colors: the theme's own ones, colors and gradients the owner
 * adds, the text color that reads best on each, and their dark values.
 *
 * The theme's colors are theme mods of their own (the Customizer sets them
 * too). The rest is one theme mod, zola_palette:
 *
 *   dark       name => hex, for the colors with a dark value of their own
 *   on         name => hex, the text on a color where it is chosen by hand
 *   custom     list of slug, label, value and dark
 *   gradients  list of slug, label and value
 *
 * How the site chooses between light and dark is the theme mod
 * zola_color_scheme: light, dark, auto (as the visitor's device is set) or
 * switch (the same, with a button to change it).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Dark letters, where white would not read. */
const ZOLA_DARK_LETTERS = '#16181d';

/* ---------- working with colors ---------- */

/** The red, green and blue of a hex color, 0 to 255. */
function zola_color_channels( string $hex ): array {
	$hex = ltrim( $hex, '#' );
	return array_map( 'hexdec', str_split( 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex, 2 ) );
}

/** One color laid over another by so many percent. */
function zola_color_mix( string $over, string $under, int $percent ): string {
	$under = zola_color_channels( $under );
	$mixed = '#';
	foreach ( zola_color_channels( $over ) as $i => $channel ) {
		$mixed .= sprintf( '%02x', (int) round( ( $channel * $percent + $under[ $i ] * ( 100 - $percent ) ) / 100 ) );
	}
	return $mixed;
}

/** How light a hex color is to the eye, from 0 (black) to 1 (white). */
function zola_color_lightness( string $hex ): float {
	$light = 0.0;
	foreach ( zola_color_channels( $hex ) as $i => $channel ) {
		$part   = $channel / 255;
		$light += array( 0.2126, 0.7152, 0.0722 )[ $i ] * ( $part <= 0.04045 ? $part / 12.92 : ( ( $part + 0.055 ) / 1.055 ) ** 2.4 );
	}
	return $light;
}

/** The contrast of two colors, 1 to 21, as the accessibility guidelines count it. */
function zola_color_contrast( string $one, string $other ): float {
	$light = array( zola_color_lightness( $one ), zola_color_lightness( $other ) );
	return ( max( $light ) + 0.05 ) / ( min( $light ) + 0.05 );
}

/** The text that reads best on a color: white while it is clear enough, else whichever of white and dark is clearer. */
function zola_color_on( string $hex ): string {
	$white = zola_color_contrast( '#ffffff', $hex );
	return $white >= 4.5 || $white >= zola_color_contrast( ZOLA_DARK_LETTERS, $hex ) ? '#ffffff' : ZOLA_DARK_LETTERS;
}

/** A color made lighter until it reads on a dark ground. */
function zola_color_lighten( string $hex, string $ground ): string {
	$lighter = $hex;
	for ( $white = 10; $white <= 90 && zola_color_contrast( $lighter, $ground ) < 4.5; $white += 10 ) {
		$lighter = zola_color_mix( '#ffffff', $hex, $white );
	}
	return $lighter;
}

/* ---------- what is set ---------- */

/**
 * The theme's own colors: name => label, theme mod, default, default on a dark
 * page ('' for a lighter one of the same color) and the CSS variables that hold it.
 */
function zola_palette_base(): array {
	return array(
		'accent'    => array( 'label' => __( 'Primary', 'zola' ), 'mod' => 'zola_accent_color', 'default' => '#2563eb', 'dark' => '', 'vars' => array( '--zola-accent' ) ),
		'secondary' => array( 'label' => __( 'Secondary', 'zola' ), 'mod' => 'zola_secondary_color', 'default' => '#202124', 'dark' => '', 'vars' => array( '--zola-secondary' ) ),
		'text'      => array( 'label' => __( 'Text', 'zola' ), 'mod' => 'zola_text_color', 'default' => '#202126', 'dark' => '#d9dce2', 'vars' => array( '--zola-text' ) ),
		'headline'  => array( 'label' => __( 'Headline', 'zola' ), 'mod' => 'zola_headline_color', 'default' => '#202126', 'dark' => '#ffffff', 'vars' => array( '--zola-headline' ) ),
		'ink'       => array( 'label' => __( 'Dark surface', 'zola' ), 'mod' => 'zola_ink_color', 'default' => '#202124', 'dark' => '#262a32', 'vars' => array( '--zola-ink', '--zola-dark-bg' ) ),
		'paper'     => array( 'label' => __( 'Page background', 'zola' ), 'mod' => 'zola_paper_color', 'default' => '#ffffff', 'dark' => '#121419', 'vars' => array( '--zola-paper' ) ),
		'divider'   => array( 'label' => __( 'Divider', 'zola' ), 'mod' => 'zola_divider_color', 'default' => '#dcdcde', 'dark' => '#343943', 'vars' => array( '--zola-divider', '--zola-border' ) ),
		'success'   => array( 'label' => __( 'Success', 'zola' ), 'mod' => 'zola_success_color', 'default' => '#198754', 'dark' => '', 'vars' => array( '--zola-success' ) ),
		'alert'     => array( 'label' => __( 'Alert', 'zola' ), 'mod' => 'zola_alert_color', 'default' => '#dc3545', 'dark' => '', 'vars' => array( '--zola-alert' ) ),
	);
}

/**
 * The colors in a palette, clean: its parts dark, on and custom, with only
 * colors and names in them. The gradients are cleaned apart, because they can
 * name these colors.
 */
function zola_palette_clean( array $palette ): array {
	$base  = zola_palette_base();
	$clean = array( 'dark' => array(), 'on' => array(), 'custom' => array() );
	foreach ( zola_palette_items( $palette, 'custom', '/^custom-[a-z0-9]{1,20}$/D', 'sanitize_hex_color' ) as $slug => $item ) {
		$clean['custom'][ $slug ] = array( 'dark' => (string) sanitize_hex_color( $item['dark'] ?? '' ) ) + $item;
	}
	foreach ( array( 'dark', 'on' ) as $part ) {
		foreach ( (array) ( $palette[ $part ] ?? array() ) as $name => $color ) {
			$color = is_string( $color ) ? (string) sanitize_hex_color( $color ) : '';
			if ( '' !== $color && ( isset( $base[ $name ] ) || ( 'on' === $part && isset( $clean['custom'][ $name ] ) ) ) ) {
				$clean[ $part ][ $name ] = $color;
			}
		}
	}
	return $clean;
}

/** One list of a palette: at most 24 items with a name, a slug of the right form and a value the cleaner accepts, by slug. */
function zola_palette_items( array $palette, string $list, string $slug, callable $cleaner ): array {
	$items = array();
	foreach ( array_slice( (array) ( $palette[ $list ] ?? array() ), 0, 24 ) as $item ) {
		$item  = is_array( $item ) ? array_filter( $item, 'is_string' ) + array( 'slug' => '', 'label' => '', 'value' => '' ) : array( 'slug' => '' );
		$valid = 1 === preg_match( $slug, $item['slug'] ) && ! isset( $items[ $item['slug'] ] );
		$item  = $valid ? array( 'label' => sanitize_text_field( $item['label'] ), 'value' => (string) $cleaner( $item['value'] ) ) + $item : array( 'label' => '' );
		if ( '' !== $item['label'] && '' !== $item['value'] ) {
			$items[ $item['slug'] ] = $item;
		}
	}
	return $items;
}

/** The colors stored in the palette, clean. */
function zola_palette(): array {
	static $raw = null, $clean = array();
	$stored = (array) get_theme_mod( 'zola_palette', array() );
	if ( $raw !== $stored ) {
		$raw   = $stored;
		$clean = zola_palette_clean( $stored );
	}
	return $clean;
}

/** The gradients stored in the palette, clean: slug => slug, label and value. */
function zola_palette_gradients(): array {
	return zola_palette_items(
		(array) get_theme_mod( 'zola_palette', array() ),
		'gradients',
		'/^[a-z0-9]{1,20}$/D',
		static fn( string $value ): string => zola_builder_sanitize_gradient( $value, false )
	);
}

/** A palette as it is stored, clean and without its empty parts. The colors go first: a gradient may name a new one. */
function zola_palette_ready( array $palette ): array {
	$colors = zola_palette_clean( $palette );
	$draft  = array( 'zola_palette' => $colors + array( 'gradients' => $palette['gradients'] ?? array() ) );
	return array_filter( array(
		'custom'    => array_values( $colors['custom'] ),
		'gradients' => zola_with_theme_mods( $draft, static fn(): array => array_values( zola_palette_gradients() ) ),
	) + $colors );
}

/**
 * Every color with a name, the theme's and the owner's: name => label, value,
 * dark, on (the text on it) and dark_on.
 */
function zola_palette_colors(): array {
	static $key = null, $colors = array();
	$palette = zola_palette();
	$base    = zola_palette_base();
	$values  = array_map( static fn( array $color ): string => zola_get_theme_mod_color_value( $color['mod'], $color['default'] ), $base );
	$now     = array( $palette, $values, $base['accent']['label'] );
	if ( $now === $key ) {
		return $colors;
	}
	$key    = $now;
	$colors = array();
	$ground = $palette['dark']['paper'] ?? $base['paper']['dark'];
	foreach ( $base as $name => $color ) {
		$dark            = $palette['dark'][ $name ] ?? $color['dark'];
		$colors[ $name ] = array( 'label' => $color['label'], 'value' => $values[ $name ], 'dark' => '' === $dark ? zola_color_lighten( $values[ $name ], $ground ) : $dark );
	}
	foreach ( $palette['custom'] as $slug => $color ) {
		$colors[ $slug ] = array( 'label' => $color['label'], 'value' => $color['value'], 'dark' => '' === $color['dark'] ? $color['value'] : $color['dark'] );
	}
	foreach ( $colors as $name => $color ) {
		$colors[ $name ]['on']      = $palette['on'][ $name ] ?? zola_color_on( $color['value'] );
		$colors[ $name ]['dark_on'] = $palette['on'][ $name ] ?? zola_color_on( $color['dark'] );
	}
	return $colors;
}

/* ---------- light and dark ---------- */

/** How the site chooses between light and dark: light, dark, auto or switch. */
function zola_color_scheme(): string {
	$scheme = (string) get_theme_mod( 'zola_color_scheme', 'light' );
	return in_array( $scheme, array( 'dark', 'auto', 'switch' ), true ) ? $scheme : 'light';
}

/** The variables of a dark page: the palette's dark values, and the greys and surfaces between them. */
function zola_dark_variables(): string {
	$colors = zola_palette_colors();
	$vars   = array( 'color-scheme' => 'dark' );
	$base   = zola_palette_base();
	foreach ( $colors as $name => $color ) {
		foreach ( $base[ $name ]['vars'] ?? array( '--zola-' . $name ) as $var ) {
			$vars[ $var ] = $color['dark'];
		}
		$vars[ '--zola-on-' . $name ] = $color['dark_on'];
	}
	$paper  = $colors['paper']['dark'];
	$mix    = static fn( int $white ): string => zola_color_mix( '#ffffff', $paper, $white );
	$vars  += array(
		'--zola-surface'         => $mix( 5 ),
		'--zola-surface-soft'    => $mix( 8 ),
		'--zola-muted'           => $mix( 62 ),
		'--zola-line'            => 'rgba(255,255,255,.16)',
		'--zola-faint'           => $mix( 22 ),
		'--zola-danger'          => '#ff9b92',
		'--zola-logo-standard'   => 'none',
		'--zola-logo-light'      => 'block',
		'--zola-logo-darken'     => 'none',
		'--zola-black-icon'      => 'invert(1)',
		'--zola-link-color'      => zola_color_lighten( zola_get_theme_mod_color_value( 'zola_link_color', '#2563eb' ), $paper ),
		'--zola-link-hover-color' => $colors['headline']['dark'],
	);
	// A header with a light background becomes a dark one; one that is dark already stays.
	foreach ( array( 'zola_header_background_color' => '--zola-header-background', 'zola_header_bottom_background_color' => '--zola-header-bottom-background', 'zola_dropdown_background_color' => '--zola-dropdown-background' ) as $mod => $var ) {
		$set = zola_get_theme_mod_color_value( $mod, 'zola_header_background_color' === $mod ? '#ffffff' : '' );
		if ( '' !== $set && zola_color_contrast( $set, '#ffffff' ) < 4.5 ) {
			$vars[ $var ] = 'var(--zola-surface)';
		}
	}
	$css = '';
	foreach ( $vars as $var => $value ) {
		$css .= $var . ':' . $value . ';';
	}
	return $css;
}

/**
 * The palette as CSS: the text on each color, the owner's colors and gradients
 * and, when the site has one, the dark page.
 *
 * @param bool $editing In the builder's preview the dark page is always there, to switch to.
 */
function zola_colors_css( bool $editing = false ): string {
	$css  = '';
	$base = zola_palette_base();
	foreach ( zola_palette_colors() as $name => $color ) {
		$css .= ( isset( $base[ $name ] ) ? '' : '--zola-' . $name . ':' . $color['value'] . ';' ) . '--zola-on-' . $name . ':' . $color['on'] . ';';
	}
	foreach ( zola_palette_gradients() as $slug => $gradient ) {
		$css .= '--zola-gradient-' . $slug . ':' . zola_builder_gradient( $gradient['value'] ) . ';';
	}
	$css    = ':root{' . $css . '}';
	$scheme = zola_color_scheme();
	if ( 'light' === $scheme && ! $editing ) {
		return $css;
	}

	// Light parts of a dark page, such as a card with a light color of its own, keep the light page's text.
	$colors = zola_palette_colors();
	$light  = ':root :is(.zola-on-light,.zola-el-message){color-scheme:light;--zola-text:' . $colors['text']['value'] . ';--zola-headline:' . $colors['headline']['value'] . ';--zola-link-color:' . zola_get_theme_mod_color_value( 'zola_link_color', '#2563eb' ) . ';--zola-link-hover-color:' . zola_get_theme_mod_color_value( 'zola_link_hover_color', '#202124' ) . ';--zola-muted:#646970;--zola-border:' . $colors['divider']['value'] . ';--zola-line:rgba(32,33,36,.14);}';
	$dark   = zola_dark_variables();
	$css   .= $light . ':root[data-zola-scheme=dark]{' . $dark . '}';
	if ( ! $editing && in_array( $scheme, array( 'auto', 'switch' ), true ) ) {
		$css .= '@media(prefers-color-scheme:dark){:root:not([data-zola-scheme]){' . $dark . '}}';
	}
	return $css;
}

/** Mark the page dark when the site always is. In the editor's preview it is only looked at. */
function zola_color_scheme_attribute( string $attributes ): string {
	return 'dark' === zola_color_scheme() && ! is_admin() ? $attributes . ' data-zola-scheme="dark"' : $attributes;
}
add_filter( 'language_attributes', 'zola_color_scheme_attribute' );

/** What the visitor chose last time, before anything is painted. */
function zola_color_scheme_head(): void {
	if ( 'switch' === zola_color_scheme() && ! zola_builder_is_preview() ) {
		wp_print_inline_script_tag( 'try{var s=localStorage.getItem("zola-scheme");if("dark"===s||"light"===s){document.documentElement.dataset.zolaScheme=s}}catch(e){}' );
	}
}
add_action( 'wp_head', 'zola_color_scheme_head', 1 );

/** The button that changes between light and dark, for the element and the corner of the page. */
function zola_color_scheme_button( string $class, string $style = '' ): string {
	if ( ! zola_builder_is_preview() ) {
		$file = '/assets/js/extensions/scheme.js';
		wp_enqueue_script( 'zola-scheme', ZOLA_URI . $file, array(), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
	return '<button type="button" class="zola-scheme ' . esc_attr( $class ) . '"' . $style . ' data-zola-scheme-switch aria-label="' . esc_attr__( 'Dark mode', 'zola' ) . '" aria-pressed="false">'
		. zola_icon( 'moon', array( 'class' => 'zola-scheme__moon' ) ) . zola_icon( 'sun', array( 'class' => 'zola-scheme__sun' ) ) . '</button>';
}

/** The button in the corner of every page, unless it is placed elsewhere. */
function zola_color_scheme_corner(): void {
	if ( 'switch' === zola_color_scheme() && wp_validate_boolean( get_theme_mod( 'zola_scheme_corner', true ) ) && ! wp_script_is( 'zola-scheme' ) && ! zola_builder_is_preview() ) {
		echo zola_color_scheme_button( 'zola-scheme--corner' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above.
	}
}
add_action( 'wp_footer', 'zola_color_scheme_corner', 5 );
