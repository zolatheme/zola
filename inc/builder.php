<?php
/**
 * Zola Builder — a shortcode-based, live drag-and-drop page builder.
 *
 * The element engine. Each element registers a render callback and an options
 * schema; builder content is stored as nested shortcodes in post_content and
 * rendered on the front end without the editor being loaded.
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
 * @param array  $args {
 *     @type string   $title     Name shown in the editor.
 *     @type string   $icon      Dashicon name without its prefix.
 *     @type bool     $container Whether it holds other elements.
 *     @type callable $render    Receives ( array $atts, string $inner, string $tag ) and escapes its output.
 *     @type array    $options   Option key => field: type, label, default, choices (value => label), min, max.
 *     @type array    $content   For leaf elements with inner content: type ("rich" or "text") and label.
 *     @type array    $parents   Tags it may sit in; '' is the page itself. Empty means anywhere.
 *     @type array    $children  Tags it accepts. Empty means any.
 *     @type array    $preset    Starting atts, content and children for a newly added element.
 * }
 */
function zola_builder_register_element( string $tag, array $args ): void {
	$store =& zola_builder_elements_store();
	$store[ $tag ] = wp_parse_args( $args, array(
		'title'     => $tag,
		'icon'      => 'block-default',
		'container' => false,
		'render'    => '__return_empty_string',
		'options'   => array(),
		'content'   => array(),
		'parents'   => array(),
		'children'  => array(),
		'preset'    => array(),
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

/** Fill defaults from the schema, keep only known keys and clean every value. */
function zola_builder_parse_atts( array $options, $atts ): array {
	$parsed = array();
	foreach ( $options as $key => $field ) {
		$parsed[ $key ] = is_array( $atts ) && isset( $atts[ $key ] )
			? zola_builder_sanitize_value( $field, $atts[ $key ] )
			: (string) ( $field['default'] ?? '' );
	}
	return $parsed;
}

/**
 * Render a registered element from its shortcode.
 *
 * Page content is rendered by zola_builder_extract_elements(); this covers
 * builder shortcodes used anywhere else that runs do_shortcode().
 */
function zola_builder_render_element( $atts, $content, $tag ): string {
	$tag     = (string) $tag;
	$content = (string) $content;
	$element = zola_builder_get_element( $tag );
	if ( ! $element ) {
		return '';
	}
	$node = zola_builder_node( $tag, zola_builder_decode_atts( $atts ) );
	if ( $element['container'] ) {
		$node['children'] = zola_builder_drop_blank_nodes( zola_builder_parse_shortcodes( $content ) );
	} else {
		$node['content'] = zola_builder_decode_content( $tag, $content );
	}
	return zola_builder_render_node( $node );
}

/** Bind every registered element to its shortcode. */
function zola_builder_register_shortcodes(): void {
	foreach ( array_keys( zola_builder_get_elements() ) as $tag ) {
		add_shortcode( $tag, 'zola_builder_render_element' );
	}
}
add_action( 'init', 'zola_builder_register_shortcodes', 20 );

/**
 * Register the front-end styles, and load them in the head on pages that use
 * builder elements. Elements rendered anywhere else load them on demand.
 */
function zola_builder_enqueue_styles(): void {
	$file = '/assets/css/builder.css';
	wp_register_style( 'zola-builder', ZOLA_URI . $file, array( 'zola-components' ), (string) filemtime( ZOLA_DIR . $file ) );
	if ( is_singular() && zola_builder_tokenize( (string) get_queried_object()->post_content ) ) {
		wp_enqueue_style( 'zola-builder' );
	}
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

require_once ZOLA_DIR . '/inc/builder-content.php';
require_once ZOLA_DIR . '/inc/builder-elements.php';
require_once ZOLA_DIR . '/inc/builder-admin.php';
require_once ZOLA_DIR . '/inc/builder-rest.php';
