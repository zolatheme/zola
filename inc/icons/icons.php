<?php
/**
 * Icons: a selection from Tabler Icons (MIT, see LICENSE.txt), drawn as
 * inline SVG.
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

/** Whether the set has an icon of this name. */
function zola_icon_exists( string $name ): bool {
	return '' !== $name && isset( zola_icon_set()['icons'][ $name ] );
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

/** The attributes that paint an icon: a 2px line, or a filled shape for names ending in -filled. */
function zola_icon_paint( string $name, string $color = 'currentColor' ): string {
	return str_ends_with( $name, '-filled' )
		? ' fill="' . $color . '"'
		: ' fill="none" stroke="' . $color . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
}

/**
 * One icon as inline SVG, or an empty string for a name the set does not have.
 *
 * @param string $name Icon name, such as 'phone' or 'brand-line'.
 * @param array  $args {
 *     @type string $class Extra classes.
 *     @type string $label What the icon means, when nothing next to it says so. Without one the
 *                         icon is hidden from screen readers, as a decoration.
 * }
 */
function zola_icon( string $name, array $args = array() ): string {
	if ( ! zola_icon_exists( $name ) ) {
		return '';
	}
	$label = (string) ( $args['label'] ?? '' );
	$class = trim( 'zola-icon ' . ( $args['class'] ?? '' ) );
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" width="24" height="24"' . zola_icon_paint( $name )
		. ( '' === $label ? ' aria-hidden="true"' : ' role="img" aria-label="' . esc_attr( $label ) . '"' )
		. ' focusable="false">' . zola_icon_set()['icons'][ $name ] . '</svg>';
}

/**
 * An icon as a CSS image (a data: address), for a mask or a background where
 * markup cannot go. Painted black: a mask only reads its shape.
 */
function zola_icon_css_url( string $name ): string {
	if ( ! zola_icon_exists( $name ) ) {
		return '';
	}
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"' . zola_icon_paint( $name, '#000' ) . '>' . zola_icon_set()['icons'][ $name ] . '</svg>';
	return 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';
}

/**
 * The set for the icon picker in the builder: groups with their names and
 * labels, and the inside of every icon's SVG (the picker wraps it as
 * zola_icon() does, which halves what the editor page carries).
 */
function zola_icon_picker_data(): array {
	$set    = zola_icon_set();
	$groups = array();
	foreach ( zola_icon_groups() as $key => $label ) {
		$groups[] = array( 'key' => $key, 'label' => $label, 'names' => $set['groups'][ $key ] ?? array() );
	}
	return array( 'groups' => $groups, 'svg' => $set['icons'] );
}
