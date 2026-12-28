<?php
/**
 * Icons of the site's own: an SVG file read into plain shapes, kept in the
 * option zola_icons (name => label, box, inside) and drawn inside the page like
 * the theme's own. The file itself is never stored or served: only the shapes
 * and values on the short lists below are taken out of it, so nothing in it
 * can run or load anything.
 *
 * A picture of the media library can be an icon too, named media-<id>.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZOLA_ICONS_OPTION = 'zola_icons';

/** The site's own icons: name => array( label, box, inside ). */
function zola_own_icons(): array {
	$icons = get_option( ZOLA_ICONS_OPTION, array() );
	return is_array( $icons ) ? $icons : array();
}

/** The picture an icon named media-<id> stands for, or 0. */
function zola_icon_picture_id( string $name ): int {
	return preg_match( '/^media-(\d+)$/', $name, $found ) && wp_attachment_is_image( (int) $found[1] ) ? (int) $found[1] : 0;
}

/* ---------- reading a file ---------- */

/** What a shape may carry: attribute => the pattern its value must match. */
function zola_icon_svg_attributes(): array {
	$number = '/^-?[\d.]+(?:e-?\d+)?(?:px|%)?$/i';
	$paint  = '/^(?:none|currentcolor|[a-z]{3,20}|#[0-9a-f]{3,8}|rgba?\([\d.,%\s\/]+\))$/i';
	return array( 'd' => '/^[a-z\d\s.,+-]+$/i', 'points' => '/^[\d\s.,e+-]+$/i', 'transform' => '/^[a-z\d\s.,()+-]+$/i', 'fill' => $paint, 'stroke' => $paint )
		+ array_fill_keys( array( 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'width', 'height', 'x1', 'y1', 'x2', 'y2', 'stroke-width', 'stroke-miterlimit', 'opacity', 'fill-opacity', 'stroke-opacity' ), $number )
		+ array(
			'stroke-linecap'  => '/^(?:butt|round|square)$/',
			'stroke-linejoin' => '/^(?:miter|round|bevel)$/',
			'fill-rule'       => '/^(?:nonzero|evenodd)$/',
		);
}

/** The rules of a <style> that name one class, as drawing programs write them: class => property => value. */
function zola_icon_svg_classes( DOMDocument $file ): array {
	$classes = array();
	foreach ( $file->getElementsByTagName( 'style' ) as $style ) {
		preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $style->textContent, $rules, PREG_SET_ORDER );
		foreach ( $rules as $rule ) {
			foreach ( explode( ',', $rule[1] ) as $selector ) {
				if ( preg_match( '/^\s*\.([\w-]+)\s*$/', $selector, $name ) ) {
					$classes[ $name[1] ] = zola_icon_svg_style( $rule[2] ) + ( $classes[ $name[1] ] ?? array() );
				}
			}
		}
	}
	return $classes;
}

/** The properties of a style attribute. */
function zola_icon_svg_style( string $style ): array {
	$values = array();
	foreach ( explode( ';', $style ) as $line ) {
		$parts = explode( ':', $line, 2 );
		if ( 2 === count( $parts ) ) {
			$values[ strtolower( trim( $parts[0] ) ) ] = trim( $parts[1] );
		}
	}
	return $values;
}

/** The attributes of one element that may stay, as markup. What it is painted with is noted in $paints. */
function zola_icon_svg_attrs( DOMElement $element, array $classes, array &$paints ): string {
	$values = array();
	foreach ( $element->attributes as $attribute ) {
		$values[ $attribute->nodeName ] = trim( $attribute->nodeValue );
	}
	foreach ( preg_split( '/\s+/', $values['class'] ?? '', -1, PREG_SPLIT_NO_EMPTY ) as $class ) {
		$values = ( $classes[ $class ] ?? array() ) + $values;
	}
	$values = zola_icon_svg_style( $values['style'] ?? '' ) + $values;
	$out    = '';
	foreach ( zola_icon_svg_attributes() as $name => $pattern ) {
		$value = $values[ $name ] ?? '';
		// A gradient or pattern lies elsewhere in the file: the shape takes the text's color instead.
		if ( in_array( $name, array( 'fill', 'stroke' ), true ) ) {
			$value = str_starts_with( $value, 'url(' ) ? 'currentColor' : $value;
			if ( '' !== $value && preg_match( $pattern, $value ) && ! in_array( strtolower( $value ), array( 'none', 'currentcolor', 'inherit', 'transparent' ), true ) ) {
				$paints[ strtolower( $value ) ] = true;
			}
		}
		if ( '' !== $value && 'inherit' !== $value && preg_match( $pattern, $value ) ) {
			$out .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
	}
	return $out;
}

/** The shapes inside an element, as markup. */
function zola_icon_svg_shapes( DOMElement $parent, array $classes, array &$paints, int $depth = 0 ): string {
	$out = '';
	foreach ( $depth > 12 ? array() : $parent->childNodes as $child ) {
		if ( ! $child instanceof DOMElement ) {
			continue;
		}
		if ( 'g' === $child->localName ) {
			$inside = zola_icon_svg_shapes( $child, $classes, $paints, $depth + 1 );
			$out   .= '' === $inside ? '' : '<g' . zola_icon_svg_attrs( $child, $classes, $paints ) . '>' . $inside . '</g>';
		} elseif ( in_array( $child->localName, array( 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon' ), true ) ) {
			$out .= '<' . $child->localName . zola_icon_svg_attrs( $child, $classes, $paints ) . '/>';
		}
	}
	return $out;
}

/**
 * An SVG file as an icon. One drawn in a single color takes the color of the
 * text around it, as the theme's icons do; one in several keeps them.
 *
 * @return array{box: string, inside: string}|WP_Error
 */
function zola_icon_from_svg( string $svg ): array|WP_Error {
	$error = static fn( string $words ): WP_Error => new WP_Error( 'zola_icon', $words, array( 'status' => 400 ) );
	if ( strlen( $svg ) > 200 * KB_IN_BYTES ) {
		return $error( __( 'This file is too large for an icon.', 'zola' ) );
	}
	// The line many programs put first names an outside file; a file that declares things of its own is not read.
	$svg  = (string) preg_replace( '/<!DOCTYPE[^>\[]*>/i', '', $svg );
	$file = new DOMDocument();
	$was  = libxml_use_internal_errors( true );
	$read = ! preg_match( '/<!(?:DOCTYPE|ENTITY)/i', $svg ) && '' !== trim( $svg ) && $file->loadXML( trim( $svg ), LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $was );
	$root = $read ? $file->documentElement : null;
	if ( ! $root || 'svg' !== $root->localName ) {
		return $error( __( 'This is not an SVG file that can be read.', 'zola' ) );
	}
	$box = array_map( 'floatval', preg_split( '/[\s,]+/', trim( $root->getAttribute( 'viewBox' ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	if ( 4 !== count( $box ) ) {
		$box = array( 0.0, 0.0, (float) $root->getAttribute( 'width' ), (float) $root->getAttribute( 'height' ) );
	}
	if ( $box[2] <= 0 || $box[3] <= 0 ) {
		return $error( __( 'The file does not say how large its picture is.', 'zola' ) );
	}
	$paints  = array();
	$classes = zola_icon_svg_classes( $file );
	$inside  = zola_icon_svg_shapes( $root, $classes, $paints );
	if ( '' === $inside ) {
		return $error( __( 'No shapes were found in this file. Text has to be turned into shapes first, and pictures inside an SVG cannot be used.', 'zola' ) );
	}
	// What the file's outer tag says holds for all of it; the size of the picture is the box.
	$around = (string) preg_replace( '/ (?:x|y|width|height|transform)="[^"]*"/', '', zola_icon_svg_attrs( $root, $classes, $paints ) );
	$inside = '' === $around ? $inside : '<g' . $around . '>' . $inside . '</g>';
	if ( 1 === count( $paints ) ) {
		$inside = (string) preg_replace( '/ (fill|stroke)="(?!none"|currentColor")[^"]*"/i', ' $1="currentColor"', $inside );
	}
	return array( 'box' => implode( ' ', array_map( static fn( float $side ): string => (string) round( $side, 3 ), $box ) ), 'inside' => $inside );
}

/* ---------- keeping them ---------- */

/** Keep an SVG file as an icon of the site. Answers with its name. */
function zola_own_icon_add( string $label, string $svg ): string|WP_Error {
	$icon = zola_icon_from_svg( $svg );
	if ( is_wp_error( $icon ) ) {
		return $icon;
	}
	$icons = zola_own_icons();
	$label = mb_substr( trim( sanitize_text_field( $label ) ), 0, 60 );
	$label = '' === $label ? __( 'Icon', 'zola' ) : $label;
	$plain = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( $label ) ) ), '-' );
	$plain = 'own-' . ( '' === $plain ? 'icon' : $plain );
	$name  = $plain;
	for ( $number = 2; isset( $icons[ $name ] ); $number++ ) {
		$name = $plain . '-' . $number;
	}
	$icons[ $name ] = array( 'label' => $label ) + $icon;
	update_option( ZOLA_ICONS_OPTION, $icons, true );
	return $name;
}

/** Take one away. What still names it shows no icon. */
function zola_own_icon_remove( string $name ): bool {
	$icons = zola_own_icons();
	if ( ! isset( $icons[ $name ] ) ) {
		return false;
	}
	unset( $icons[ $name ] );
	return $icons ? update_option( ZOLA_ICONS_OPTION, $icons, true ) : delete_option( ZOLA_ICONS_OPTION );
}

/** The routes of the icon picker: the library, and the site's own icons added and removed. */
function zola_icons_register_routes(): void {
	$manage = static fn(): bool => current_user_can( 'edit_theme_options' );
	register_rest_route( 'zola/v1', '/builder/icons', array(
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ),
			'callback'            => static fn(): array => array( 'groups' => zola_icon_library()['groups'], 'svg' => zola_icon_library()['icons'] ),
		),
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => $manage,
			'callback'            => static function ( WP_REST_Request $request ): array|WP_Error {
				$name = zola_own_icon_add( (string) $request['label'], (string) $request['svg'] );
				return is_wp_error( $name ) ? $name : array( 'name' => $name, 'icon' => zola_own_icons()[ $name ] );
			},
			'args'                => array( 'label' => array( 'type' => 'string', 'default' => '' ), 'svg' => array( 'type' => 'string', 'required' => true ) ),
		),
	) );
	register_rest_route( 'zola/v1', '/builder/icons/(?P<name>own-[a-z0-9-]+)', array(
		'methods'             => WP_REST_Server::DELETABLE,
		'permission_callback' => $manage,
		'callback'            => static fn( WP_REST_Request $request ): array => array( 'removed' => zola_own_icon_remove( (string) $request['name'] ) ),
	) );
}
add_action( 'rest_api_init', 'zola_icons_register_routes' );
