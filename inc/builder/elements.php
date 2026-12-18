<?php
/**
 * Zola Builder elements: what they share, and the loader for their files.
 *
 * Each element has a file of its own in inc/builder/elements/ with its
 * options and its renderer. The files load in the order the editor lists
 * the elements.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Option choices used by more than one element. */
function zola_builder_choices( string $name ): array {
	switch ( $name ) {
		case 'align':
			return array( 'left' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ), 'right' => __( 'Right', 'zola' ) );
		case 'align_or_default':
			return array( '' => __( 'Default', 'zola' ) ) + zola_builder_choices( 'align' );
		default: // Heading levels.
			return array( '2' => 'H2', '3' => 'H3', '4' => 'H4', '5' => 'H5', '6' => 'H6' );
	}
}

/** Wrap an element's text: a paragraph, or a div when the text has paragraphs or lists of its own. */
function zola_builder_text_wrap( string $html, string $class ): string {
	$tag = preg_match( '/<(?:p|ul|ol|div|h[1-6]|blockquote|figure|table|pre)\b/i', $html ) ? 'div' : 'p';
	return '<' . $tag . ' class="' . esc_attr( $class ) . '">' . $html . '</' . $tag . '>';
}

/** A picture from the media library, or nothing when the id is not an image. */
function zola_builder_attachment_image( string $id, string $size, array $attr ): string {
	$id = absint( $id );
	return $id && wp_attachment_is_image( $id ) ? (string) wp_get_attachment_image( $id, $size, false, $attr ) : '';
}

/** Rich text the way the Text element prints it. */
function zola_builder_rich( string $inner ): string {
	return do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $inner ) ) ) );
}

/**
 * The stylesheets of the Icon Box, Testimonial, Counter and Call to Action.
 * Each is small, loads only on pages that use its element, and is printed
 * inline in the head, so it costs no request of its own.
 */
function zola_builder_register_element_styles(): void {
	foreach ( array( 'icon-box', 'testimonial', 'counter', 'cta' ) as $name ) {
		$file = '/assets/css/builder/elements/' . $name . '.css';
		wp_register_style( 'zola-builder-' . $name, ZOLA_URI . $file, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $file ) );
		wp_style_add_data( 'zola-builder-' . $name, 'path', ZOLA_DIR . $file );
	}
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_element_styles', 5 );

/** The stylesheet and script the Price Table, Team Member, Countdown, Map, Hotspot Image and Contact Form share. */
function zola_builder_register_extra_assets(): void {
	$style  = '/assets/css/builder/extra.css';
	$script = '/assets/js/builder/extra.js';
	wp_register_style( 'zola-builder-extra', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_register_script( 'zola-builder-extra', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_extra_assets', 5 );

/** The assets the Price Table, Team Member, Countdown, Map, Hotspot Image and Contact Form name. */
function zola_builder_extra_assets(): array {
	return array(
		'styles'  => array( 'zola-builder-extra' ),
		'scripts' => array( 'zola-builder-extra' ),
	);
}

foreach ( array(
	'section',
	'row',
	'column',
	'spacer',
	'divider',
	'heading',
	'text',
	'button',
	'icon-box',
	'accordion',
	'tabs',
	'testimonial',
	'counter',
	'call-to-action',
	'image',
	'gallery',
	'slider',
	'video',
	'posts',
	'products',
	'price-table',
	'team-member',
	'countdown',
	'map',
	'hotspot-image',
	'form',
) as $zola_element ) {
	require_once ZOLA_DIR . '/inc/builder/elements/' . $zola_element . '.php';
}
