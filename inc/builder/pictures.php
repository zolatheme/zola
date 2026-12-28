<?php
/**
 * Zola Builder: the pictures an option can name. One from the media library, by
 * its number, or one of the theme's sample pictures, as "art:hills": drawings
 * made for this theme (assets/img/samples/) that stand in the designs until the
 * site has pictures of its own. Elements print both through the functions here.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The sample pictures: name => width and height. */
const ZOLA_BUILDER_SAMPLES = array(
	'hills'    => array( 1600, 1000 ),
	'sea'      => array( 1600, 1000 ),
	'city'     => array( 1600, 1000 ),
	'room'     => array( 1200, 900 ),
	'desk'     => array( 1200, 900 ),
	'cafe'     => array( 1200, 900 ),
	'food'     => array( 1200, 900 ),
	'plants'   => array( 1200, 900 ),
	'workshop' => array( 1200, 900 ),
	'screen'   => array( 1400, 860 ),
	'phone'    => array( 900, 1100 ),
	'shapes'   => array( 1200, 900 ),
	'person-1' => array( 600, 600 ),
	'person-2' => array( 600, 600 ),
	'person-3' => array( 600, 600 ),
	'person-4' => array( 600, 600 ),
	'bag'      => array( 800, 800 ),
	'lamp'     => array( 800, 800 ),
	'bottle'   => array( 800, 800 ),
	'chair'    => array( 800, 800 ),
	'mug'      => array( 800, 800 ),
	'clock'    => array( 800, 800 ),
	'cushion'  => array( 800, 800 ),
	'basket'   => array( 800, 800 ),
	'mark-1'   => array( 320, 96 ),
	'mark-2'   => array( 320, 96 ),
	'mark-3'   => array( 320, 96 ),
	'mark-4'   => array( 320, 96 ),
	'mark-5'   => array( 320, 96 ),
);

/** The name of the sample picture an option holds, or ''. */
function zola_builder_sample_name( string $value ): string {
	$name = str_starts_with( $value, 'art:' ) ? substr( $value, 4 ) : '';
	return isset( ZOLA_BUILDER_SAMPLES[ $name ] ) ? $name : '';
}

/** Clean a picture option: the number of a picture, the name of a sample one, or ''. */
function zola_builder_sanitize_picture( string $value ): string {
	$id = absint( $value );
	return '' !== zola_builder_sample_name( $value ) ? $value : ( $id ? (string) $id : '' );
}

/** The pictures of an option that holds several, cleaned. */
function zola_builder_picture_list( string $value ): array {
	return array_values( array_unique( array_filter( array_map( 'zola_builder_sanitize_picture', array_map( 'trim', explode( ',', $value ) ) ) ) ) );
}

/** Whether an option holds a picture that is there. */
function zola_builder_is_picture( string $value ): bool {
	return '' !== zola_builder_sample_name( $value ) || ( absint( $value ) && wp_attachment_is_image( absint( $value ) ) );
}

/**
 * A picture's address, width and height, or null when it is not there.
 *
 * @param string $value The option.
 * @param string $size  Which of the picture's sizes. A sample has one, for every size.
 * @return array{0: string, 1: int, 2: int}|null
 */
function zola_builder_picture_source( string $value, string $size = 'full' ): ?array {
	$name = zola_builder_sample_name( $value );
	if ( '' !== $name ) {
		return array( ZOLA_URI . '/assets/img/samples/' . $name . '.svg', ...ZOLA_BUILDER_SAMPLES[ $name ] );
	}
	$source = zola_builder_is_picture( $value ) ? wp_get_attachment_image_src( absint( $value ), $size ) : false;
	return $source ? array_slice( $source, 0, 3 ) : null;
}

/** A picture's address, or ''. */
function zola_builder_picture_url( string $value, string $size = 'full' ): string {
	return zola_builder_picture_source( $value, $size )[0] ?? '';
}

/**
 * A picture as an <img>, or nothing when it is not there.
 *
 * @param string $value The option.
 * @param string $size  Which of the picture's sizes.
 * @param array  $attr  The attributes, as wp_get_attachment_image() takes them.
 */
function zola_builder_picture( string $value, string $size, array $attr ): string {
	if ( '' === zola_builder_sample_name( $value ) ) {
		return zola_builder_is_picture( $value ) ? (string) wp_get_attachment_image( absint( $value ), $size, false, $attr ) : '';
	}
	list( $url, $width, $height ) = zola_builder_picture_source( $value );
	// A drawing has one file for every size, so there is nothing to choose from.
	$attr = array( 'src' => $url, 'width' => $width, 'height' => $height ) + array_diff_key( $attr, array( 'sizes' => '' ) ) + array( 'alt' => '' );
	$attr = array_merge( $attr, wp_get_loading_optimization_attributes( 'img', $attr, 'wp_get_attachment_image' ) );
	$html = '';
	foreach ( array_filter( $attr, static fn( $text ): bool => false !== $text ) as $name => $text ) {
		$html .= ' ' . $name . '="' . ( 'src' === $name ? esc_url( $text ) : esc_attr( (string) $text ) ) . '"';
	}
	return '<img' . $html . '>';
}
