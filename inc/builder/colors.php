<?php
/**
 * Zola Builder — colors and gradients as options hold them.
 *
 * A color is a hex ("#112233") or one of the site's colors by name
 * ("global:accent"), either with its opacity behind it ("#112233/40"). A
 * background can hold a gradient as well: one written out, with colors like
 * those in it ("linear-gradient(135deg, global:accent, #7c3aed/80 60%)"), or
 * one of the site's by name ("gradient:sunset").
 *
 * A name keeps the element tied to the site: changing the color there moves
 * every element that named it, on light and dark pages.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The site's colors every color option may point at instead of a fixed value:
 * the theme's own and those the owner added. The names match the CSS variables
 * the theme prints, so the value never has to be looked up again on the page.
 *
 * @return array<string, array{label: string, value: string, dark: string, on: string, dark_on: string}>
 */
function zola_builder_global_colors(): array {
	return zola_palette_colors();
}

/**
 * A stored color option in its two parts: the color itself (a hex, or "global:"
 * and a color's name) and how opaque it is, in percent. "#112233/40" is that
 * color at 40%; a color with nothing behind it is solid.
 *
 * @return array{0: string, 1: int}
 */
function zola_builder_color_parts( string $value ): array {
	return 1 === preg_match( '#^([^/]+)/(\d{1,3})$#D', $value, $parts )
		? array( $parts[1], min( 100, (int) $parts[2] ) )
		: array( $value, 100 );
}

/** The site color a stored option names, or an empty string when it holds a plain color. */
function zola_builder_global_color_name( string $value ): string {
	list( $color ) = zola_builder_color_parts( $value );
	$name = str_starts_with( $color, 'global:' ) ? substr( $color, 7 ) : '';
	return '' !== $name && isset( zola_builder_global_colors()[ $name ] ) ? $name : '';
}

/**
 * Clean a color option as it is stored: one of the site's colors by name, or a
 * hex color, either with its opacity behind it. Empty when it is neither.
 *
 * @param string $value The option as it was sent.
 * @param bool   $alpha Whether this option may be see-through.
 */
function zola_builder_sanitize_color( string $value, bool $alpha = true ): string {
	list( $color, $opacity ) = zola_builder_color_parts( $value );
	$clean = '' === zola_builder_global_color_name( $color ) ? (string) sanitize_hex_color( $color ) : $color;
	return '' === $clean || 100 === $opacity || ! $alpha ? $clean : $clean . '/' . $opacity;
}

/**
 * A stored color option as a CSS value.
 *
 * A site color becomes its variable, so the page follows it, with the color it
 * holds right now written behind it for anywhere the theme's own variables are
 * not in scope, such as the options panel. Anything else has to be a plain
 * color, here as well as where it was stored, because these values are written
 * straight into a style attribute. A see-through color is mixed with nothing by
 * that much, so a site color stays tied to its variable. Empty for a gradient.
 */
function zola_builder_color( string $value ): string {
	list( $color, $opacity ) = zola_builder_color_parts( $value );
	$name = zola_builder_global_color_name( $color );
	$css  = '' === $name
		? (string) sanitize_hex_color( $color )
		: 'var(--zola-' . $name . ',' . zola_builder_global_colors()[ $name ]['value'] . ')';
	return '' === $css || 100 === $opacity ? $css : 'color-mix(in srgb,' . $css . ' ' . $opacity . '%,transparent)';
}

/**
 * The plain color behind a stored option, for the few places that cannot hold a
 * variable. A see-through one is given as it looks over the page's background.
 */
function zola_builder_color_hex( string $value ): string {
	list( $color, $opacity ) = zola_builder_color_parts( $value );
	$name = zola_builder_global_color_name( $color );
	$hex  = '' === $name ? (string) sanitize_hex_color( $color ) : zola_builder_global_colors()[ $name ]['value'];
	return '' === $hex || 100 === $opacity ? $hex : zola_color_mix( $hex, zola_builder_global_colors()['paper']['value'], $opacity );
}

/* ---------- gradients ---------- */

/**
 * A gradient in its parts: linear or radial, its angle in degrees and its
 * stops, each a clean color and the place it stands at in percent, or null for
 * the browser's own. Null when the value is not a gradient.
 *
 * @return array{type: string, angle: int, stops: array<int, array{0: string, 1: ?int}>}|null
 */
function zola_builder_gradient_parts( string $value ): ?array {
	if ( str_starts_with( $value, 'gradient:' ) ) {
		$value = zola_palette_gradients()[ substr( $value, 9 ) ]['value'] ?? '';
	}
	if ( 1 !== preg_match( '/^(linear|radial)-gradient\(\s*(?:(\d{1,3})deg\s*,)?(.+)\)$/D', $value, $found ) ) {
		return null;
	}
	$stops = array();
	foreach ( explode( ',', $found[3] ) as $stop ) {
		if ( 1 !== preg_match( '/^\s*(\S+)(?:\s+(\d{1,3})%)?\s*$/D', $stop, $part ) ) {
			return null;
		}
		$color = zola_builder_sanitize_color( $part[1] );
		if ( '' === $color ) {
			return null;
		}
		$stops[] = array( $color, isset( $part[2] ) ? min( 100, (int) $part[2] ) : null );
	}
	return count( $stops ) >= 2 && count( $stops ) <= 6
		? array( 'type' => $found[1], 'angle' => '' === $found[2] ? 180 : min( 360, (int) $found[2] ), 'stops' => $stops )
		: null;
}

/** Clean a gradient as it is stored. Empty when it is not one. $named: whether it may be one of the site's by name. */
function zola_builder_sanitize_gradient( string $value, bool $named = true ): string {
	if ( str_starts_with( $value, 'gradient:' ) ) {
		return $named && isset( zola_palette_gradients()[ substr( $value, 9 ) ] ) ? $value : '';
	}
	$parts = zola_builder_gradient_parts( $value );
	if ( ! $parts ) {
		return '';
	}
	$stops = array_map( static fn( array $stop ): string => $stop[0] . ( null === $stop[1] ? '' : ' ' . $stop[1] . '%' ), $parts['stops'] );
	return $parts['type'] . '-gradient(' . ( 'linear' === $parts['type'] ? $parts['angle'] . 'deg, ' : '' ) . implode( ', ', $stops ) . ')';
}

/** A stored gradient as a CSS image, or an empty string when the option holds none. */
function zola_builder_gradient( string $value ): string {
	$parts = zola_builder_gradient_parts( $value );
	if ( ! $parts ) {
		return '';
	}
	$stops = implode( ',', array_map( static fn( array $stop ): string => zola_builder_color( $stop[0] ) . ( null === $stop[1] ? '' : ' ' . $stop[1] . '%' ), $parts['stops'] ) );
	$css   = $parts['type'] . '-gradient(' . ( 'linear' === $parts['type'] ? $parts['angle'] . 'deg' : 'circle' ) . ',' . $stops . ')';
	return str_starts_with( $value, 'gradient:' ) ? 'var(--zola-gradient-' . substr( $value, 9 ) . ',' . $css . ')' : $css;
}

/* ---------- text on a color ---------- */

/**
 * The text of an element that sets a background and no text color: light or
 * dark, whichever reads on it. A site color brings its own answer, so it holds
 * on a dark page too. Nothing for a background one mostly sees through.
 *
 * @return array{color: string, class: string}
 */
function zola_builder_text_on( string $background ): array {
	$none  = array( 'color' => '', 'class' => '' );
	$stops = zola_builder_gradient_parts( $background )['stops'] ?? array( array( $background ) );
	$name  = 1 === count( $stops ) ? zola_builder_global_color_name( $background ) : '';
	list( , $opacity ) = zola_builder_color_parts( $background );
	if ( '' === $background || $opacity < 50 ) {
		return $none;
	}
	if ( in_array( $name, array( 'paper', 'divider' ), true ) ) {
		return array( 'color' => '', 'class' => ' zola-on-page' );
	}
	if ( '' !== $name && 100 === $opacity ) {
		return array( 'color' => 'var(--zola-on-' . $name . ',' . zola_builder_global_colors()[ $name ]['on'] . ')', 'class' => ' zola-el-colored' );
	}
	$worst = array( '#ffffff' => 21.0, ZOLA_DARK_LETTERS => 21.0 );
	foreach ( $stops as $stop ) {
		$hex = zola_builder_color_hex( $stop[0] );
		if ( '' === $hex ) {
			return $none;
		}
		foreach ( $worst as $letters => $contrast ) {
			$worst[ $letters ] = min( $contrast, zola_color_contrast( $letters, $hex ) );
		}
	}
	return $worst['#ffffff'] >= 4.5 || $worst['#ffffff'] >= $worst[ ZOLA_DARK_LETTERS ]
		? array( 'color' => '#ffffff', 'class' => ' zola-el-colored' )
		: array( 'color' => '', 'class' => ' zola-on-light' );
}

/** The letters that read on a background, for an element that writes them on its own part, such as a Button. Empty without one. */
function zola_builder_letters_on( string $background ): string {
	$text = zola_builder_text_on( $background );
	return ' zola-on-light' === $text['class'] ? ZOLA_DARK_LETTERS : ( ' zola-on-page' === $text['class'] ? 'var(--zola-text)' : $text['color'] );
}

/** The text color, as a hex, that the containers around the element being rendered give it; '' for the page's own. */
function &zola_builder_text_around(): string {
	static $around = '';
	return $around;
}

/** The text color a container hands to what it holds: its own, or the one that reads on its background. */
function zola_builder_text_inside( array $atts ): string {
	$color = (string) ( $atts['color'] ?? '' );
	if ( '' !== $color && null === zola_builder_gradient_parts( $color ) ) {
		return zola_builder_color_hex( $color );
	}
	$text = zola_builder_text_here( (string) ( $atts['bg'] ?? '' ) );
	if ( '' === $text['class'] ) {
		return zola_builder_text_around();
	}
	$name = zola_builder_global_color_name( (string) $atts['bg'] );
	return ' zola-el-colored' !== $text['class'] ? '' : ( '' === $name ? '#ffffff' : zola_builder_global_colors()[ $name ]['on'] );
}

/**
 * The same as zola_builder_text_on(), for where the element stands: nothing
 * while the text it gets from around it reads on its background.
 */
function zola_builder_text_here( string $background ): array {
	$text = zola_builder_text_on( $background );
	if ( '' === $text['class'] || ' zola-el-colored' === $text['class'] ) {
		return $text;
	}
	// A light background: the page's own text reads on it, unless something around it changed the color or the page can be dark.
	$around = zola_builder_text_around();
	$ground = zola_builder_color_hex( zola_builder_gradient_parts( $background )['stops'][0][0] ?? $background );
	return ( '' === $around && 'light' === zola_color_scheme() ) || ( '' !== $around && zola_color_contrast( $around, $ground ) >= 3 )
		? array( 'color' => '', 'class' => '' )
		: $text;
}
