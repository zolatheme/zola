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
 *     @type string   $group     Heading it is listed under in the editor: layout, content or media.
 *     @type bool     $listed    Whether the editor lists it. Off for parts such as a single tab.
 *     @type bool     $container Whether it holds other elements.
 *     @type callable $render    Receives ( array $atts, string $inner, string $tag, array $node ) and escapes its
 *                               output. The values in $atts are already clean. Returns one root tag.
 *     @type array    $options   Option key => field: type, label, default, choices (value => label), min, max, and
 *                               "responsive" for a value per device, stored as key, key_t (tablet) and key_m
 *                               (mobile). "mobile" is the value phones use when none is set.
 *     @type array    $content   For leaf elements with inner content: type ("rich" or "text"), label, and target,
 *                               the class of the tag that holds it when that is not the root tag.
 *     @type array    $styles    Extra stylesheet handles the element needs.
 *     @type array    $parents   Tags it may sit in; '' is the page itself. Empty means anywhere.
 *     @type array    $children  Tags it accepts. Empty means any.
 *     @type array    $preset    Starting atts, content and children for a newly added element.
 * }
 */
function zola_builder_register_element( string $tag, array $args ): void {
	$args = wp_parse_args( $args, array(
		'title'     => $tag,
		'icon'      => 'block-default',
		'group'     => 'content',
		'listed'    => true,
		'container' => false,
		'render'    => '__return_empty_string',
		'options'   => array(),
		'content'   => array(),
		'styles'    => array(),
		'parents'   => array(),
		'children'  => array(),
		'preset'    => array(),
	) );

	$options = array();
	foreach ( $args['options'] + zola_builder_common_options() as $key => $field ) {
		$options[ $key ] = $field;
		if ( ! empty( $field['responsive'] ) ) {
			foreach ( array( '_t', '_m' ) as $suffix ) {
				$options[ $key . $suffix ] = array_diff_key( $field, array( 'responsive' => 1, 'mobile' => 1 ) ) + array( 'device' => $suffix );
				$options[ $key . $suffix ]['default'] = '';
			}
		}
	}
	$args['options'] = $options;

	$store =& zola_builder_elements_store();
	$store[ $tag ] = $args;
}

/** Options every element has. They are applied to its root tag by zola_builder_apply_common(). */
function zola_builder_common_options(): array {
	$common = array(
		'mt'           => array( 'type' => 'length', 'label' => __( 'Space above', 'zola' ), 'responsive' => true ),
		'mb'           => array( 'type' => 'length', 'label' => __( 'Space below', 'zola' ), 'responsive' => true ),
		'hide_desktop' => array( 'type' => 'toggle', 'label' => __( 'Hide on desktop', 'zola' ) ),
		'hide_tablet'  => array( 'type' => 'toggle', 'label' => __( 'Hide on tablet', 'zola' ) ),
		'hide_mobile'  => array( 'type' => 'toggle', 'label' => __( 'Hide on mobile', 'zola' ) ),
		'anchor'       => array( 'type' => 'anchor', 'label' => __( 'Anchor for links (#name)', 'zola' ) ),
		'class'        => array( 'type' => 'class', 'label' => __( 'CSS classes', 'zola' ) ),
	);
	return array_map( static fn( array $field ): array => $field + array( 'default' => '', 'group' => 'advanced' ), $common );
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
	if ( is_singular() ) {
		zola_builder_enqueue_used( (string) get_queried_object()->post_content );
	}
	$footer = function_exists( 'zola_footer_block_id' ) ? zola_footer_block_id() : 0;
	if ( $footer ) {
		zola_builder_enqueue_used( (string) get_post_field( 'post_content', $footer ) );
	}
}
add_action( 'wp_enqueue_scripts', 'zola_builder_enqueue_styles' );

/** Enqueue what the elements in this content need. */
function zola_builder_enqueue_used( string $content ): void {
	foreach ( array_unique( array_column( zola_builder_tokenize( $content ), 'tag' ) ) as $tag ) {
		zola_builder_enqueue_element( zola_builder_get_element( $tag ) );
	}
}

/** Enqueue the styles of one element. */
function zola_builder_enqueue_element( array $element ): void {
	wp_enqueue_style( 'zola-builder' );
	foreach ( $element['styles'] as $handle ) {
		wp_enqueue_style( $handle );
	}
}

/** The "--zb-name" variables for a per-device option, for zola_builder_style(). */
function zola_builder_device_vars( string $name, array $atts, string $key ): array {
	return array(
		'--zb-' . $name        => $atts[ $key ],
		'--zb-' . $name . '-t' => $atts[ $key . '_t' ],
		'--zb-' . $name . '-m' => $atts[ $key . '_m' ],
	);
}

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
require_once ZOLA_DIR . '/inc/builder-templates.php';
require_once ZOLA_DIR . '/inc/builder-admin.php';
require_once ZOLA_DIR . '/inc/builder-rest.php';
