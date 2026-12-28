<?php
/**
 * Icons: a selection from Tabler Icons (MIT, see LICENSE.txt), drawn as
 * inline SVG, with a larger library and the site's own beside it.
 *
 * Only the icons a page shows are printed, each one inside the page, so
 * icons cost no extra file, font or request. An icon takes the size of the
 * text around it (1em) and its colour, unless CSS says otherwise.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The icon set: 'groups' (group => names in order) and 'icons' (name => the
 * inside of its SVG). Read from set.php the first time an icon is needed.
 */
function zola_icon_set(): array {
	static $set = null;
	if ( null === $set ) {
		$set = require __DIR__ . '/set.php';
	}
	return $set;
}

/** The icon library: about three thousand more, in the same form. Read only when one of them is shown or the library is opened. */
function zola_icon_library(): array {
	static $library = null;
	if ( null === $library ) {
		$library = require __DIR__ . '/more.php';
	}
	return $library;
}

/**
 * How an icon is drawn: the inside of its SVG, its viewBox and how it is
 * painted. From the theme's set, the site's own icons (own.php) or the library.
 * Null for a name none of them has.
 *
 * @return array{inside: string, box: string, paint: string}|null
 */
function zola_icon_find( string $name ): ?array {
	if ( str_starts_with( $name, 'own-' ) ) {
		$own = zola_own_icons()[ $name ] ?? null;
		return $own ? array( 'inside' => $own['inside'], 'box' => $own['box'], 'paint' => ' fill="currentColor"' ) : null;
	}
	$inside = zola_icon_set()['icons'][ $name ] ?? ( preg_match( '/^[a-z0-9-]+$/', $name ) ? zola_icon_library()['icons'][ $name ] ?? null : null );
	if ( null === $inside ) {
		return null;
	}
	return array(
		'inside' => $inside,
		'box'    => '0 0 24 24',
		// A 2px line, or a filled shape for names ending in -filled.
		'paint'  => str_ends_with( $name, '-filled' ) ? ' fill="currentColor"' : ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"',
	);
}

/** Whether there is an icon of this name. */
function zola_icon_exists( string $name ): bool {
	return '' !== $name && ( null !== zola_icon_find( $name ) || zola_icon_picture_id( $name ) );
}

/** The names of the icon groups, in order, as the icon picker shows them. */
function zola_icon_groups(): array {
	return array(
		'general'  => __( 'General', 'zola' ),
		'arrows'   => __( 'Arrows', 'zola' ),
		'ui'       => __( 'Layout and interface', 'zola' ),
		'contact'  => __( 'Contact', 'zola' ),
		'shop'     => __( 'Shopping', 'zola' ),
		'business' => __( 'Business', 'zola' ),
		'people'   => __( 'People', 'zola' ),
		'tech'     => __( 'Technology', 'zola' ),
		'places'   => __( 'Places and travel', 'zola' ),
		'media'    => __( 'Media and design', 'zola' ),
		'nature'   => __( 'Nature, health and food', 'zola' ),
		'brands'   => __( 'Brands', 'zola' ),
	);
}

/**
 * One icon as inline SVG, or an empty string for a name there is no icon of.
 * A picture of the media library comes as an <img> of the same size.
 *
 * @param string $name Icon name, such as 'phone', 'brand-line' or 'own-logo'.
 * @param array  $args {
 *     @type string $class Extra classes.
 *     @type string $label What the icon means, when nothing next to it says so. Without one the
 *                         icon is hidden from screen readers, as a decoration.
 * }
 */
function zola_icon( string $name, array $args = array() ): string {
	$label   = (string) ( $args['label'] ?? '' );
	$class   = trim( 'zola-icon ' . ( $args['class'] ?? '' ) );
	$picture = zola_icon_picture_id( $name );
	if ( $picture ) {
		return wp_get_attachment_image( $picture, 'thumbnail', false, array( 'class' => $class . ' zola-icon--picture', 'alt' => $label, 'sizes' => '64px' ) );
	}
	$icon = '' === $name ? null : zola_icon_find( $name );
	if ( null === $icon ) {
		return '';
	}
	return '<svg class="' . esc_attr( $class ) . '" viewBox="' . esc_attr( $icon['box'] ) . '" width="24" height="24"' . $icon['paint']
		. ( '' === $label ? ' aria-hidden="true"' : ' role="img" aria-label="' . esc_attr( $label ) . '"' )
		. ' focusable="false">' . $icon['inside'] . '</svg>';
}

/**
 * An icon as a CSS image, for a mask or a background where markup cannot go:
 * a data: address painted black (a mask only reads its shape), or the picture.
 */
function zola_icon_css_url( string $name ): string {
	$picture = zola_icon_picture_id( $name );
	if ( $picture ) {
		return 'url("' . esc_url_raw( (string) wp_get_attachment_image_url( $picture, 'thumbnail' ) ) . '")';
	}
	$icon = '' === $name ? null : zola_icon_find( $name );
	if ( null === $icon ) {
		return '';
	}
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $icon['box'] . '"' . $icon['paint'] . '>' . $icon['inside'] . '</svg>';
	return 'url("data:image/svg+xml,' . rawurlencode( str_replace( 'currentColor', '#000', $svg ) ) . '")';
}

/**
 * The icons for the picker in the builder: the set's groups with their labels
 * and the inside of every icon's SVG (the picker wraps it as zola_icon() does,
 * which halves what the editor page carries), and the site's own icons. The
 * library is fetched when it is opened; of it and of the pictures only what
 * the stored content names comes along.
 */
function zola_icon_picker_data( string $content = '' ): array {
	$set    = zola_icon_set();
	$groups = array();
	foreach ( zola_icon_groups() as $key => $label ) {
		$groups[] = array( 'key' => $key, 'label' => $label, 'names' => $set['groups'][ $key ] ?? array() );
	}
	preg_match_all( '/"([a-z][a-z0-9-]+)"/', $content, $words );
	$named    = array_unique( $words[1] );
	$missing  = array_diff( $named, array_keys( $set['icons'] ) );
	$pictures = array();
	foreach ( preg_grep( '/^media-\d+$/', $named ) as $name ) {
		$pictures[ $name ] = (string) wp_get_attachment_image_url( (int) substr( $name, 6 ), 'thumbnail' );
	}
	return array(
		'groups'   => $groups,
		'svg'      => $set['icons'] + ( $missing ? array_intersect_key( zola_icon_library()['icons'], array_flip( $missing ) ) : array() ),
		'own'      => (object) zola_own_icons(),
		'pictures' => (object) array_filter( $pictures ),
		'url'      => rest_url( 'zola/v1/builder/icons' ),
		'manage'   => current_user_can( 'edit_theme_options' ),
	);
}
