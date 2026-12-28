<?php
/**
 * Zola Builder — content layer.
 *
 * Reads post_content into the node tree the builder edits, cleans the tree,
 * writes it back and renders it. How elements are stored is in markup.php; the
 * shortcodes read here ([zola_row] …) are the older form, which still works
 * everywhere and is kept in posts without blocks. A node is an array with:
 *   id       string  Editor-only identifier (never stored).
 *   tag      string  Element tag, or '' for existing content kept verbatim.
 *   atts     array   Option values, unescaped.
 *   content  string  Inner content of a leaf element, or the verbatim content.
 *   children array   Child nodes of a container element.
 *
 * WordPress' own shortcode regex cannot nest a tag inside itself (a row inside
 * a column inside a row), so the content is tokenized and parsed here instead.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The deepest nesting accepted from the editor. */
const ZOLA_BUILDER_MAX_DEPTH = 30;

/** Create a node. */
function zola_builder_node( string $tag, array $atts = array(), string $content = '', array $children = array() ): array {
	return array(
		'id'       => '',
		'tag'      => $tag,
		'atts'     => zola_builder_former_conditions( $atts ),
		'content'  => $content,
		'children' => $children,
	);
}

/* ---------- parsing ---------- */

/** Find every builder tag in the content, ignoring HTML comments and [[escaped]] tags. */
function zola_builder_tokenize( string $content ): array {
	$tags = array_keys( zola_builder_get_elements() );
	if ( ! $tags || ! str_contains( $content, '[' ) ) {
		return array();
	}
	$names   = implode( '|', array_map( 'preg_quote', $tags ) );
	$pattern = '~<!--.*?-->(*SKIP)(*FAIL)|\[(/?)(' . $names . ')(?![\w-])((?:[^\]/]++|/(?!\]))*+)(/?)\]~s';
	if ( ! preg_match_all( $pattern, $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return array();
	}

	$tokens = array();
	foreach ( $matches as $match ) {
		$start = $match[0][1];
		$end   = $start + strlen( $match[0][0] );
		if ( $start > 0 && '[' === $content[ $start - 1 ] && ']' === ( $content[ $end ] ?? '' ) ) {
			continue;
		}
		$tokens[] = array(
			'start' => $start,
			'end'   => $end,
			'close' => '/' === $match[1][0],
			'tag'   => $match[2][0],
			'atts'  => $match[3][0],
			'self'  => '/' === $match[4][0],
		);
	}
	return $tokens;
}

/** Undo the entity encoding used for attribute values in stored shortcodes. */
function zola_builder_decode_atts( $atts ): array {
	$decoded = array();
	foreach ( is_array( $atts ) ? $atts : array() as $key => $value ) {
		if ( is_string( $key ) && is_scalar( $value ) ) {
			$decoded[ $key ] = html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
	}
	return $decoded;
}

/** Read a leaf element's stored inner content. Plain-text content is unescaped. */
function zola_builder_decode_content( string $tag, string $content ): string {
	$element = zola_builder_get_element( $tag );
	$type    = $element['content']['type'] ?? '';
	if ( 'text' === $type ) {
		return trim( html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
	return in_array( $type, array( 'rich', 'html' ), true ) ? trim( $content ) : '';
}

/**
 * Parse a string of shortcodes into nodes. Text between elements, including
 * whitespace, is returned as verbatim nodes so nothing is lost.
 *
 * @param bool $stray Set to true when a closing tag has no opening tag.
 */
function zola_builder_parse_shortcodes( string $content, bool &$stray = false ): array {
	$tokens = zola_builder_tokenize( $content );
	$index  = 0;
	$offset = 0;
	return zola_builder_parse_level( $content, $tokens, $index, $offset, array(), $stray );
}

/** Parse sibling nodes until a closing tag of an open container, or the end. */
function zola_builder_parse_level( string $content, array $tokens, int &$index, int &$offset, array $open, bool &$stray ): array {
	$nodes = array();
	$total = count( $tokens );

	while ( $index < $total ) {
		$token = $tokens[ $index ];
		if ( $token['start'] > $offset ) {
			$nodes[] = zola_builder_node( '', array(), substr( $content, $offset, $token['start'] - $offset ) );
		}
		$offset = $token['start'];

		if ( $token['close'] ) {
			if ( in_array( $token['tag'], $open, true ) ) {
				return $nodes;
			}
			$stray   = true;
			$nodes[] = zola_builder_node( '', array(), substr( $content, $token['start'], $token['end'] - $token['start'] ) );
			$offset  = $token['end'];
			++$index;
			continue;
		}

		$tag    = $token['tag'];
		$node   = zola_builder_node( $tag, zola_builder_decode_atts( shortcode_parse_atts( $token['atts'] ) ) );
		$offset = $token['end'];
		++$index;

		if ( $token['self'] ) {
			$nodes[] = $node;
			continue;
		}

		if ( empty( zola_builder_get_element( $tag )['container'] ) ) {
			// A leaf owns everything up to its closing tag, if it has one.
			for ( $next = $index; $next < $total && $tokens[ $next ]['tag'] !== $tag; $next++ );
			if ( $next < $total && $tokens[ $next ]['close'] ) {
				$node['content'] = zola_builder_decode_content( $tag, substr( $content, $offset, $tokens[ $next ]['start'] - $offset ) );
				$offset          = $tokens[ $next ]['end'];
				$index           = $next + 1;
			}
			$nodes[] = $node;
			continue;
		}

		$children = zola_builder_parse_level( $content, $tokens, $index, $offset, array_merge( $open, array( $tag ) ), $stray );
		if ( $index < $total && $tokens[ $index ]['close'] && $tokens[ $index ]['tag'] === $tag ) {
			$node['children'] = $children;
			$offset           = $tokens[ $index ]['end'];
			++$index;
			$nodes[] = $node;
		} else {
			// Never closed: like WordPress, treat it as empty and keep what follows beside it.
			$nodes = array_merge( $nodes, array( $node ), $children );
		}
	}

	if ( strlen( $content ) > $offset ) {
		$nodes[] = zola_builder_node( '', array(), substr( $content, $offset ) );
		$offset  = strlen( $content );
	}
	return $nodes;
}

/** Remove whitespace-only verbatim nodes, at every level. */
function zola_builder_drop_blank_nodes( array $nodes ): array {
	$kept = array();
	foreach ( $nodes as $node ) {
		if ( '' === $node['tag'] && '' === trim( $node['content'] ) ) {
			continue;
		}
		$node['children'] = zola_builder_drop_blank_nodes( $node['children'] );
		$kept[]           = $node;
	}
	return $kept;
}

/**
 * Parse a whole post_content into the tree the builder edits.
 *
 * Content whose shortcodes are split across blocks is kept as one verbatim node.
 */
function zola_builder_parse_content( string $content ): array {
	if ( '' === trim( $content ) ) {
		return array();
	}
	$stray = false;
	$nodes = has_blocks( $content ) ? zola_builder_read_blocks( $content, $stray ) : zola_builder_parse_shortcodes( $content, $stray );
	return $stray ? array( zola_builder_node( '', array(), $content ) ) : zola_builder_drop_blank_nodes( $nodes );
}

/* ---------- sanitizing and serializing ---------- */

/** Clean one option value according to its schema field. Invalid values become the default. */
function zola_builder_sanitize_value( array $field, $value ): string {
	$value   = is_scalar( $value ) ? trim( (string) $value ) : '';
	$default = (string) ( $field['default'] ?? '' );

	switch ( $field['type'] ?? 'text' ) {
		case 'color':
		case 'length':
		case 'offset':
		case 'sides':
			if ( '' === $value ) {
				return '';
			}
			if ( 'color' === $field['type'] ) {
				// One of the theme's own colors, by name, or a hex color; either may be see-through.
				$clean = zola_builder_sanitize_color( $value, (bool) ( $field['alpha'] ?? true ) );
				if ( '' === $clean && ! empty( $field['gradient'] ) ) {
					$clean = zola_builder_sanitize_gradient( $value );
				}
			} else {
				$clean = array( 'length' => 'zola_sanitize_css_length', 'offset' => 'zola_sanitize_css_offset', 'sides' => 'zola_sanitize_css_sides' )[ $field['type'] ]( $value );
				// Above and below only: one length for both, or one for each.
				if ( 'block' === ( $field['sides'] ?? '' ) && substr_count( $clean, ' ' ) > 1 ) {
					$clean = '';
				}
			}
			return '' === $clean ? $default : $clean;
		case 'select':
			return array_key_exists( $value, $field['choices'] ?? array() ) ? $value : $default;
		case 'number':
			if ( ! is_numeric( $value ) ) {
				return $default;
			}
			return (string) max( (int) ( $field['min'] ?? 0 ), min( (int) ( $field['max'] ?? PHP_INT_MAX ), (int) $value ) );
		case 'amount':
			return is_numeric( $value ) ? (string) (float) $value : $default;
		case 'conditions':
			return zola_builder_clean_conditions( $value );
		case 'toggle':
			return in_array( strtolower( $value ), array( '1', 'true', 'yes', 'on' ), true ) ? '1' : '';
		case 'image':
			return zola_builder_sanitize_picture( $value );
		case 'images':
			return implode( ',', zola_builder_picture_list( $value ) );
		case 'block':
			$id = absint( $value );
			return $id ? (string) $id : '';
		case 'url':
			return esc_url_raw( $value );
		case 'class':
			return implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', $value ) ) ) );
		case 'email':
			return (string) sanitize_email( $value );
		case 'datetime':
			// Only a real date in exactly this form: 2026-02-30 or a time zone are turned away.
			$date = DateTime::createFromFormat( '!Y-m-d\TH:i', $value );
			return $date && $date->format( 'Y-m-d\TH:i' ) === $value ? $value : $default;
		case 'icon':
			return zola_icon_exists( $value ) ? $value : $default;
		case 'anchor':
			return (string) preg_replace( '/[^\p{L}\p{M}\p{N}_-]+/u', '', str_replace( ' ', '-', $value ) );
		case 'textarea':
			// Plain text on several lines, such as a Repeater's list.
			return html_entity_decode( sanitize_textarea_field( $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		default:
			return html_entity_decode( sanitize_text_field( $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}

/** Clean a leaf element's content according to its type. */
function zola_builder_sanitize_content( string $tag, array $element, $content ): string {
	$content = is_scalar( $content ) ? wp_check_invalid_utf8( (string) $content ) : '';
	$type    = $element['content']['type'] ?? '';
	if ( 'text' === $type ) {
		return trim( (string) preg_replace( '/\s+/u', ' ', $content ) );
	}
	if ( 'html' === $type ) {
		// Markup of one's own, as WordPress allows it: kept for those who may post unfiltered HTML, cleaned for others.
		$content = (string) preg_replace( '/<!--.*?(?:-->|$)/s', '', $content );
		$content = trim( current_user_can( 'unfiltered_html' ) ? $content : wp_kses_post( $content ) );
		return (string) preg_replace( '/\[(?=\/?' . preg_quote( $tag, '/' ) . '(?![\w-]))/', '&#91;', $content );
	}
	if ( 'rich' !== $type ) {
		return '';
	}
	// Comments could be mistaken for block delimiters once stored.
	$content = trim( wp_kses_post( (string) preg_replace( '/<!--.*?(?:-->|$)/s', '', $content ) ) );
	// The element's own tag inside its content would end it early.
	return (string) preg_replace( '/\[(?=\/?' . preg_quote( $tag, '/' ) . '(?![\w-]))/', '&#91;', $content );
}

/** Clean a tree sent by the editor. Unknown elements and options are dropped. */
function zola_builder_sanitize_tree( $nodes, int $depth = 0 ): array {
	$clean = array();
	if ( ! is_array( $nodes ) || $depth > ZOLA_BUILDER_MAX_DEPTH ) {
		return $clean;
	}

	foreach ( $nodes as $node ) {
		if ( ! is_array( $node ) ) {
			continue;
		}
		$tag  = is_string( $node['tag'] ?? null ) ? $node['tag'] : '';
		$id   = is_string( $node['id'] ?? null ) ? (string) preg_replace( '/[^a-zA-Z0-9]/', '', $node['id'] ) : '';
		$text = $node['content'] ?? '';

		if ( '' === $tag ) {
			$raw = is_string( $text ) ? $text : '';
			if ( ! current_user_can( 'unfiltered_html' ) ) {
				$raw = wp_kses_post( $raw );
			}
			$parts = $depth > 0 ? zola_builder_split_blocks( trim( $raw ) ) : array();
			if ( $parts && ( count( $parts ) > 1 || null === $parts[0]['name'] || ! $parts[0]['closed'] ) ) {
				// Inside an element only one whole block may be a comment: any other could end the element early.
				$raw = (string) preg_replace( '/<!--.*?(?:-->|$)/s', '', $raw );
			}
			if ( '' !== trim( $raw ) ) {
				$clean[] = array( 'id' => $id ) + zola_builder_node( '', array(), trim( $raw ) );
			}
			continue;
		}

		$element = zola_builder_get_element( $tag );
		if ( ! $element ) {
			continue;
		}
		$atts = array();
		foreach ( $element['options'] as $key => $field ) {
			if ( ! isset( $node['atts'][ $key ] ) ) {
				continue;
			}
			$value = zola_builder_sanitize_value( $field, $node['atts'][ $key ] );
			if ( $value !== (string) ( $field['default'] ?? '' ) ) {
				$atts[ $key ] = $value;
			}
		}
		$clean[] = array( 'id' => $id ) + zola_builder_node(
			$tag,
			$atts,
			$element['container'] ? '' : zola_builder_sanitize_content( $tag, $element, $text ),
			$element['container'] ? zola_builder_sanitize_tree( $node['children'] ?? array(), $depth + 1 ) : array()
		);
	}
	return $clean;
}

/** Encode a value so it survives inside a double-quoted shortcode attribute. */
function zola_builder_encode_att( string $value ): string {
	return strtr( $value, array(
		'&'  => '&amp;',
		'"'  => '&quot;',
		'<'  => '&lt;',
		'>'  => '&gt;',
		'['  => '&#91;',
		']'  => '&#93;',
		'\\' => '&#92;',
		"\r" => '',
		// A line break stays one (a Repeater's list), written so the shortcode stays on one line.
		"\n" => '&#10;',
	) );
}

/** Write one sanitized node as a shortcode, for posts without blocks. */
function zola_builder_serialize_node( array $node ): string {
	$tag = $node['tag'];
	if ( '' === $tag ) {
		return $node['content'];
	}

	$atts = '';
	foreach ( $node['atts'] as $key => $value ) {
		$atts .= ' ' . $key . '="' . zola_builder_encode_att( (string) $value ) . '"';
	}

	$element = zola_builder_get_element( $tag );
	if ( ! empty( $element['container'] ) ) {
		$inner = implode( '', array_map( 'zola_builder_serialize_node', $node['children'] ) );
	} else {
		$inner = 'text' === ( $element['content']['type'] ?? '' ) ? zola_builder_encode_att( $node['content'] ) : $node['content'];
	}
	return '[' . $tag . $atts . ']' . $inner . '[/' . $tag . ']';
}

/**
 * Write a sanitized tree as post_content.
 *
 * Elements are written as blocks (see markup.php). Posts that still hold
 * classic (block-free) content get shortcodes, because one block would switch
 * off the automatic paragraphs of the whole post.
 */
function zola_builder_serialize_tree( array $tree ): string {
	$use_blocks = true;
	foreach ( $tree as $node ) {
		if ( '' === $node['tag'] && ! has_blocks( $node['content'] ) ) {
			$use_blocks = false;
		}
	}

	return implode( "\n\n", array_map( $use_blocks ? 'zola_builder_write_block' : 'zola_builder_serialize_node', $tree ) );
}

/* ---------- rendering ---------- */

/** The part of the page width, from 0 to 1, given to the element being rendered, per device. */
function &zola_builder_width_share(): array {
	static $share = array(
		'desktop' => 1.0,
		'tablet'  => 1.0,
		'mobile'  => 1.0,
	);
	return $share;
}

/** The "sizes" attribute for an image that fills its place, so no more than needed is downloaded. */
function zola_builder_image_sizes( array $columns = array( 'desktop' => 1, 'tablet' => 1, 'mobile' => 1 ) ): string {
	$size = static fn( string $device ): int => (int) ceil( zola_builder_width_share()[ $device ] / $columns[ $device ] * 100 );
	return sprintf( '(max-width: 600px) %dvw, (max-width: 782px) %dvw, %dvw', $size( 'mobile' ), $size( 'tablet' ), $size( 'desktop' ) );
}

/** Render a node. In the editor preview the markup also carries the node's id. */
function zola_builder_render_node( array $node, bool $preview = false ): string {
	$tag = $node['tag'];
	if ( '' === $tag ) {
		$raw  = $node['content'];
		$html = has_blocks( $raw ) ? do_blocks( $raw ) : shortcode_unautop( wpautop( $raw ) );
		return zola_builder_mark_raw( do_shortcode( $html ), $node, $preview );
	}

	$element = zola_builder_get_element( $tag );
	if ( ! $element || ! is_callable( $element['render'] ) ) {
		return '';
	}

	$atts = zola_builder_parse_atts( $element['options'], $node['atts'] );
	// Left out of the page when its conditions say so; the editor always shows it.
	if ( ! $preview && ! zola_builder_is_preview() && ! zola_builder_conditions_met( $atts ) ) {
		return '';
	}
	if ( $element['container'] ) {
		$share       =& zola_builder_width_share();
		$outer_share = $share;
		if ( 'zola_col' === $tag ) {
			$tablet            = '' === $atts['span_t'] ? $atts['span'] : $atts['span_t'];
			$share['desktop'] *= (int) $atts['span'] / 12;
			$share['tablet']  *= (int) $tablet / 12;
			$share['mobile']  *= '' === $atts['span_m'] ? 1 : (int) $atts['span_m'] / 12;
		}
		if ( is_callable( $element['share'] ) ) {
			foreach ( (array) call_user_func( $element['share'], $atts ) as $device => $count ) {
				if ( isset( $share[ $device ] ) ) {
					$share[ $device ] /= max( 1.0, (float) $count );
				}
			}
		}
		$inner = '';
		if ( ! $element['loop'] ) {
			$text       =& zola_builder_text_around();
			$outer_text = $text;
			$text       = zola_builder_text_inside( $atts );
			foreach ( zola_builder_hand_down( $atts, $node['children'] ) as $child ) {
				$inner .= zola_builder_render_node( $child, $preview );
			}
			$text = $outer_text;
		}
		$share = $outer_share;
	} else {
		$inner = 'text' === ( $element['content']['type'] ?? '' ) ? esc_html( $node['content'] ) : $node['content'];
	}

	zola_builder_enqueue_element( $element );
	$flag       =& zola_builder_rendering_preview();
	$outer_flag = $flag;
	// What a Synced Block holds is part of what the editor shows too.
	$flag       = $preview || $outer_flag;
	$html       = (string) call_user_func( $element['render'], $atts, $inner, $tag, $node );
	$flag       = $outer_flag;
	$html       = zola_builder_apply_common( $html, $atts, $preview, $element, zola_builder_holds( $node['children'] ) );
	return $preview ? zola_builder_mark_element( $html, $node, $element, zola_builder_conditions_met( $atts, true ) ) : $html;
}

/** Render a container's children, for a loop container that draws them itself, later than the engine would. */
function zola_builder_render_children( array $node, bool $preview = false ): string {
	$html = '';
	foreach ( $node['children'] as $child ) {
		$html .= zola_builder_render_node( $child, $preview );
	}
	return $html;
}

/** The first element of a tag inside a node, at any depth, or null. */
function zola_builder_find_node( array $node, string $tag ): ?array {
	foreach ( $node['children'] ?? array() as $child ) {
		if ( $tag === $child['tag'] ) {
			return $child;
		}
		$found = zola_builder_find_node( $child, $tag );
		if ( null !== $found ) {
			return $found;
		}
	}
	return null;
}

/**
 * Put the options every element has (spacing, visibility, movement, position,
 * anchor, classes) on its root tag.
 *
 * @param bool $holds Whether something inside is laid over it.
 */
function zola_builder_apply_common( string $html, array $atts, bool $preview, array $element, bool $holds ): string {
	if ( '' !== $element['part'] && '' !== $atts['animation'] && '' !== $atts['animation_each'] ) {
		$html = zola_builder_animate_parts( $html, $atts, $element['part'] );
	}
	$common = array( 'mt', 'mt_t', 'mt_m', 'mb', 'mb_t', 'mb_m', 'hide_desktop', 'hide_tablet', 'hide_mobile', 'anchor', 'class' );
	$used   = array_filter( array_intersect_key( $atts, array_flip( $common ) ), 'strlen' );
	$motion = zola_builder_motion( $atts );
	$place  = zola_builder_place( $atts );
	$hover  = zola_builder_hover( $atts );
	$class  = array_merge( $motion['class'], $place['class'], $holds ? array( 'zola-holds' ) : array() );
	$tags   = $used || $class || $hover['class'] ? new WP_HTML_Tag_Processor( $html ) : null;
	if ( ! $tags || ! $tags->next_tag() ) {
		return $html;
	}

	array_map( array( $tags, 'add_class' ), $class );
	$style = $motion['style'] . $place['style'];
	foreach ( $used as $key => $value ) {
		if ( 'anchor' === $key ) {
			$tags->set_attribute( 'id', $value );
		} elseif ( 'class' === $key ) {
			foreach ( explode( ' ', $value ) as $class ) {
				$tags->add_class( $class );
			}
		} elseif ( str_starts_with( $key, 'hide_' ) ) {
			// The editor only fades the element, so it can still be selected.
			$tags->add_class( ( $preview ? 'zb-hide-' : 'zola-hide-' ) . substr( $key, 5 ) );
		} else {
			$name   = str_replace( '_', '-', $key );
			$style .= '--zb-' . $name . ':' . $value . ';';
			$tags->add_class( 'zola-' . $name );
		}
	}
	zola_builder_add_style( $tags, $style );
	// The look under the pointer goes on the tag that has the element's own look.
	$skin = $element['skin'];
	if ( $hover['class'] && ( '' === $skin || $tags->has_class( $skin ) || $tags->next_tag( array( 'class_name' => $skin ) ) ) ) {
		array_map( array( $tags, 'add_class' ), $hover['class'] );
		zola_builder_add_style( $tags, $hover['style'] );
	}
	return $tags->get_updated_html();
}

/** Add to the inline style of the tag the processor is at. */
function zola_builder_add_style( WP_HTML_Tag_Processor $tags, string $style ): void {
	if ( '' !== $style ) {
		$own = rtrim( (string) $tags->get_attribute( 'style' ), '; ' );
		$tags->set_attribute( 'style', ( '' === $own ? '' : $own . ';' ) . $style );
	}
}

/** Wrap verbatim content in markers so the editor can tell which nodes it made. */
function zola_builder_mark_raw( string $html, array $node, bool $preview ): string {
	if ( ! $preview ) {
		return $html;
	}
	return '<template data-zb-raw="' . esc_attr( $node['id'] ) . '"></template>' . $html . '<template data-zb-raw-end></template>';
}

/**
 * Put the node id on an element's root tag, or stand in for one that renders nothing.
 *
 * @param bool $met Whether its display conditions let it show for what the page is shown with.
 */
function zola_builder_mark_element( string $html, array $node, array $element, bool $met ): string {
	if ( '' === trim( $html ) ) {
		/* translators: %s: element name, e.g. "Image". */
		$label = sprintf( zola_builder_note( __( '%s: not shown until it is filled in', 'zola' ) ), zola_builder_note( $element['title'] ) );
		$html  = '<div class="zb-placeholder">' . esc_html( $label ) . '</div>';
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag() ) {
		return $html;
	}
	$tags->set_attribute( 'data-zb-id', $node['id'] );
	if ( ! $met ) {
		$tags->set_attribute( 'data-zb-unmet', true );
	}
	if ( $element['container'] && $element['drop_hint'] && ! $node['children'] ) {
		$tags->set_attribute( 'data-zb-empty', zola_builder_note( $element['title'] ) );
	}
	if ( 'DETAILS' === $tags->get_tag() ) {
		// Clicks select elements in the editor, so it could not be opened there.
		$tags->set_attribute( 'open', true );
		$tags->remove_attribute( 'name' );
	}
	$type   = $element['content']['type'] ?? '';
	$target = $element['content']['target'] ?? '';
	// Markup of one's own is edited in the options panel, never on the page.
	if ( '' !== $type && 'html' !== $type && ! $tags->has_class( 'zb-placeholder' ) && ! str_contains( $node['content'], '[' ) ) {
		if ( '' === $target || $tags->has_class( $target ) || $tags->next_tag( array( 'class_name' => $target ) ) ) {
			$tags->set_attribute( 'data-zb-inline', $type );
		}
	}
	return $tags->get_updated_html();
}

/* ---------- plain text, for search engines and summaries ---------- */

/**
 * The words of some content as a reader sees them: the text inside builder
 * elements is kept, their tags and every other shortcode are dropped.
 */
function zola_builder_plain_text( string $content ): string {
	$tags = implode( '|', array_map( static fn( string $tag ): string => preg_quote( $tag, '~' ), array_keys( zola_builder_get_elements() ) ) );
	$text = strip_shortcodes( (string) preg_replace( '~<!--.*?-->|\[/?(?:' . $tags . ')(?![\w-])[^\]]*\]~s', ' ', zola_builder_with_synced( $content ) ) );
	// A space before every tag but those inside a sentence keeps "<h2>Title</h2><p>Text" from running together as "TitleText".
	$text = html_entity_decode( wp_strip_all_tags( preg_replace( '~<(?!/?(?:a|b|i|u|s|em|strong|span|mark|small|sub|sup|code|abbr)\b)~i', ' <', $text ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

/** The first picture builder content shows, in page order, or 0. Used for sharing a page with no featured image. */
function zola_builder_first_image( array $nodes ): int {
	return zola_builder_image_ids( $nodes, 1 )[0] ?? 0;
}

/**
 * Every picture builder content shows, in page order and once each (for an
 * image sitemap, or the first one for sharing).
 *
 * @param array $nodes The parsed content.
 * @param int   $limit Stop after this many; 0 for all.
 * @return int[]
 */
function zola_builder_image_ids( array $nodes, int $limit = 0 ): array {
	$found = array();
	$walk  = static function ( array $nodes ) use ( &$walk, &$found, $limit ): void {
		foreach ( $nodes as $node ) {
			$element = zola_builder_get_element( $node['tag'] );
			foreach ( $element['options'] ?? array() as $key => $field ) {
				if ( isset( $field['device'] ) || ! in_array( $field['type'] ?? '', array( 'image', 'images' ), true ) ) {
					continue;
				}
				foreach ( wp_parse_id_list( (string) ( $node['atts'][ $key ] ?? '' ) ) as $id ) {
					if ( $limit && count( $found ) >= $limit ) {
						return;
					}
					if ( $id && ! in_array( $id, $found, true ) && wp_attachment_is_image( $id ) ) {
						$found[] = $id;
					}
				}
			}
			$walk( $node['children'] );
		}
	};
	$walk( $nodes );
	return $limit ? array_slice( $found, 0, $limit ) : $found;
}

/** Render the elements written as shortcodes, and the text between them. */
function zola_builder_render_shortcodes( string $content ): string {
	$html = '';
	foreach ( zola_builder_drop_blank_nodes( zola_builder_parse_shortcodes( $content ) ) as $node ) {
		$html .= '' === $node['tag'] ? do_shortcode( wpautop( $node['content'] ) ) : zola_builder_render_node( $node );
	}
	return $html;
}

/**
 * Content as the visitor's HTML, for tools that read a page's words,
 * headings, links and pictures, such as an SEO plugin's analysis. The styles
 * and scripts the elements ask for are not left waiting to be printed.
 */
function zola_builder_render_html( string $content ): string {
	$styles  = wp_styles()->queue;
	$scripts = wp_scripts()->queue;
	$html    = has_blocks( $content ) ? do_blocks( $content ) : zola_builder_render_shortcodes( $content );
	wp_styles()->queue  = $styles;
	wp_scripts()->queue = $scripts;
	return $html;
}

/**
 * WordPress makes an excerpt by deleting every shortcode with what is inside
 * it, so a post made with the builder would have none: no summary on cards,
 * in search results or in feeds. Make it from the builder's text instead.
 */
function zola_builder_excerpt( $excerpt, $post = null ) {
	$post = get_post( $post );
	if ( ! $post || '' !== trim( $post->post_excerpt ) || ! zola_builder_used_elements( $post->post_content ) || post_password_required( $post ) ) {
		return $excerpt;
	}
	// The same length and ending as WordPress' own excerpts, in the site's language.
	/** This filter is documented in wp-includes/formatting.php */
	// WordPress' own length, as its translation sets it (read without _x() so it stays out of the theme's strings).
	$length = (int) apply_filters( 'excerpt_length', (int) translate_with_gettext_context( '55', 'excerpt_length', 'default' ) ); // phpcs:ignore WordPress.WP.I18n -- WordPress' own string.
	/** This filter is documented in wp-includes/formatting.php */
	$more = (string) apply_filters( 'excerpt_more', ' [&hellip;]' );
	return wp_trim_words( zola_builder_plain_text( $post->post_content ), $length, $more );
}
add_filter( 'get_the_excerpt', 'zola_builder_excerpt', 11, 2 );

/** Whether a tree is being rendered for the editor right now; see zola_builder_is_preview(). */
function &zola_builder_rendering_for_editor(): bool {
	static $rendering = false;
	return $rendering;
}

/** Render a whole tree for the editor preview. */
function zola_builder_render_preview( array $tree ): string {
	$rendering =& zola_builder_rendering_for_editor();
	$outer     = $rendering;
	$rendering = true;
	try {
		$html = '';
		foreach ( $tree as $node ) {
			if ( '' === $node['tag'] ) {
				$html .= zola_builder_mark_raw( (string) apply_filters( 'the_content', $node['content'] ), $node, true );
			} else {
				$html .= wp_filter_content_tags( zola_builder_render_node( $node, true ), 'the_content' );
			}
		}
		return $html;
	} finally {
		$rendering = $outer;
	}
}

/** Rendered elements waiting to be put back into the_content. */
function &zola_builder_slots(): array {
	static $slots = array();
	return $slots;
}

/** Render an element now and give the placeholder that keeps its place in the_content. */
function zola_builder_hold( array $node ): string {
	$html           = zola_builder_render_node( $node );
	$slot           = '<div id="' . wp_unique_id( 'zola-builder-slot-' ) . '"></div>';
	$slots          =& zola_builder_slots();
	$slots[ $slot ] = $html;
	return $slot;
}

/** Swap the elements stored as blocks for placeholders, also those inside other blocks. */
function zola_builder_extract_blocks( string $content ): string {
	if ( ! str_contains( $content, '<!-- wp:zola/' ) ) {
		return $content;
	}
	$output = '';
	foreach ( zola_builder_split_blocks( $content ) as $block ) {
		if ( '' !== zola_builder_block_tag( (string) $block['name'] ) ) {
			// Still a block, so that WordPress keeps its automatic paragraphs off this post.
			$output .= '<!-- wp:html -->' . zola_builder_hold( zola_builder_read_blocks( $block['raw'] )[0] ) . '<!-- /wp:html -->';
		} else {
			$output .= null === $block['name'] ? $block['raw'] : str_replace( $block['inner'], zola_builder_extract_blocks( $block['inner'] ), $block['raw'] );
		}
	}
	return $output;
}

/**
 * Render builder elements before WordPress formats the content.
 *
 * Automatic paragraphs and smart quotes would otherwise corrupt the nested
 * markup, so each element is swapped for a placeholder until they have run.
 */
function zola_builder_extract_elements( string $content ): string {
	$output = '';
	foreach ( zola_builder_parse_shortcodes( zola_builder_extract_blocks( $content ) ) as $node ) {
		$output .= '' === $node['tag'] ? $node['content'] : zola_builder_hold( $node );
	}
	return $output;
}
add_filter( 'the_content', 'zola_builder_extract_elements', 1 );

/**
 * Render builder elements outside page content, such as in a saved Block used
 * as the footer. WordPress would print the words of one stored as a block
 * without the element around them, and add paragraphs to a Shortcode block.
 */
function zola_builder_render_stored( $output, array $block ) {
	if ( null !== $output ) {
		return $output;
	}
	if ( '' !== zola_builder_block_tag( (string) $block['blockName'] ) ) {
		return zola_builder_render_node( zola_builder_read_blocks( serialize_block( $block ) )[0] );
	}
	$shortcodes = 'core/shortcode' === $block['blockName'] && zola_builder_tokenize( (string) $block['innerHTML'] );
	return $shortcodes ? zola_builder_render_shortcodes( (string) $block['innerHTML'] ) : $output;
}
add_filter( 'pre_render_block', 'zola_builder_render_stored', 10, 2 );

/** Put the rendered elements back, once paragraphs and shortcodes are done. */
function zola_builder_restore_elements( string $content ): string {
	$slots =& zola_builder_slots();
	foreach ( $slots as $slot => $html ) {
		if ( str_contains( $content, $slot ) ) {
			$content = str_replace( array( '<p>' . $slot . '</p>', $slot ), $html, $content );
			unset( $slots[ $slot ] );
		}
	}
	return $content;
}
add_filter( 'the_content', 'zola_builder_restore_elements', 11 );
