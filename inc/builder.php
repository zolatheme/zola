<?php
/**
 * Zola Builder — a shortcode-based page builder (Flatsome UX Builder style).
 *
 * Phase 1: the element engine. Each element registers a render callback and an
 * options schema; builder content is stored as nested shortcodes in
 * post_content and rendered on the front end through do_shortcode().
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The element registry, returned by reference so register can mutate it. */
function &zola_builder_elements_store(): array {
	static $elements = array();
	return $elements;
}

/**
 * Register one builder element.
 *
 * @param string $tag  Shortcode tag, e.g. "zola_section".
 * @param array  $args title, icon, container (bool), render (callable), options (schema).
 */
function zola_builder_register_element( string $tag, array $args ): void {
	$store =& zola_builder_elements_store();
	$store[ $tag ] = wp_parse_args( $args, array(
		'title'     => $tag,
		'icon'      => 'block-default',
		'container' => false,
		'render'    => '__return_empty_string',
		'options'   => array(),
	) );
}

/** All registered elements. */
function zola_builder_get_elements(): array {
	return zola_builder_elements_store();
}

/** One element definition, or null. */
function zola_builder_get_element( string $tag ): ?array {
	$store = zola_builder_elements_store();
	return $store[ $tag ] ?? null;
}

/** Fill defaults from the schema and keep only known keys. */
function zola_builder_parse_atts( array $options, $atts ): array {
	$defaults = array();
	foreach ( $options as $key => $field ) {
		$defaults[ $key ] = is_array( $field ) ? ( $field['default'] ?? '' ) : '';
	}
	return shortcode_atts( $defaults, is_array( $atts ) ? $atts : array() );
}

/** Render a registered element from its shortcode. */
function zola_builder_render_element( $atts, $content, $tag ): string {
	$element = zola_builder_get_element( (string) $tag );
	if ( ! $element || ! is_callable( $element['render'] ) ) {
		return '';
	}
	$parsed = zola_builder_parse_atts( $element['options'], $atts );
	$inner  = $element['container'] ? do_shortcode( (string) $content ) : (string) $content;
	return (string) call_user_func( $element['render'], $parsed, $inner, (string) $tag );
}

/** Bind every registered element to its shortcode. */
function zola_builder_register_shortcodes(): void {
	foreach ( array_keys( zola_builder_get_elements() ) as $tag ) {
		add_shortcode( $tag, 'zola_builder_render_element' );
	}
}
add_action( 'init', 'zola_builder_register_shortcodes', 20 );

/** Load the front-end styles for builder elements. */
function zola_builder_enqueue_styles(): void {
	$file = '/assets/css/builder.css';
	wp_enqueue_style( 'zola-builder', ZOLA_URI . $file, array( 'zola-components' ), (string) filemtime( ZOLA_DIR . $file ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_enqueue_styles' );

/** Build an inline style string from "prop => value" pairs, skipping empties. */
function zola_builder_style( array $pairs ): string {
	$style = '';
	foreach ( $pairs as $prop => $value ) {
		if ( '' !== $value && null !== $value ) {
			$style .= $prop . ':' . $value . ';';
		}
	}
	return $style;
}

/** Wrap an inline style string as an attribute, or return nothing. */
function zola_builder_style_attr( string $style ): string {
	return '' === $style ? '' : ' style="' . esc_attr( $style ) . '"';
}

require_once ZOLA_DIR . '/inc/builder-elements.php';
require_once ZOLA_DIR . '/inc/builder-admin.php';
