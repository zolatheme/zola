<?php
/**
 * Zola Builder — the stored form of the elements.
 *
 * They are kept in post_content the way WordPress writes blocks: a comment
 * with the element's name and options, and its words as HTML inside it.
 *
 *   <!-- wp:zola/col {"span":{"lg":4,"sm":12}} -->
 *   	<!-- wp:zola/heading {"level":3} -->
 *   	<h3>Title</h3>
 *   	<!-- /wp:zola/heading -->
 *   <!-- /wp:zola/col -->
 *
 * This is a way of writing only: no blocks are registered, and the elements
 * stay out of the block editor's inserter. In PHP, in the editor and in the
 * node tree they keep their own tags ("zola_col").
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How the value for each screen is named in the stored options, and the end of its option key. */
const ZOLA_BUILDER_SCREENS = array( 'lg' => '', 'md' => '_t', 'sm' => '_m' );

/* ---------- names ---------- */

/** The name an element is stored by: "zola_accordion_item" is "zola/accordion-item". */
function zola_builder_block_name( string $tag ): string {
	return 'zola/' . str_replace( '_', '-', (string) preg_replace( '/^zola_/', '', $tag ) );
}

/** The element stored by this block name, or '' when it is not one. */
function zola_builder_block_tag( string $name ): string {
	static $tags = array();
	$elements = zola_builder_get_elements();
	if ( count( $tags ) !== count( $elements ) ) {
		$tags = array();
		foreach ( array_keys( $elements ) as $tag ) {
			$tags[ zola_builder_block_name( $tag ) ] = $tag;
		}
	}
	return $tags[ $name ] ?? '';
}

/** The tag of every element in some stored content and the Blocks it shows, once for each time it is used, in either form. */
function zola_builder_used_elements( string $content ): array {
	$used    = array();
	$content = zola_builder_with_synced( $content );
	foreach ( zola_builder_tokenize( $content ) as $token ) {
		if ( ! $token['close'] ) {
			$used[] = $token['tag'];
		}
	}
	preg_match_all( '~<!--\s+wp:(zola/[a-z0-9-]+)\s~', $content, $found );
	return array_merge( $used, array_values( array_filter( array_map( 'zola_builder_block_tag', $found[1] ) ) ) );
}

/* ---------- options ---------- */

/** The name an option is stored by: "bg_image" is "bgImage". */
function zola_builder_option_name( string $key ): string {
	return lcfirst( str_replace( '_', '', ucwords( $key, '_' ) ) );
}

/** The screens an option can have a value for, each with the end of its key. */
function zola_builder_option_screens( array $field ): array {
	return empty( $field['responsive'] ) ? array( 'lg' => '' ) : ZOLA_BUILDER_SCREENS;
}

/** One clean value as it is stored: a switch as true or false, a number as a number. */
function zola_builder_write_value( array $field, string $value ) {
	switch ( $field['type'] ?? 'text' ) {
		case 'toggle':
			return '1' === $value;
		case 'images':
			return array_map( static fn( string $one ) => ctype_digit( $one ) ? (int) $one : $one, zola_builder_picture_list( $value ) );
		case 'image':
		case 'block':
		case 'number':
		case 'select':
			return (string) (int) $value === $value ? (int) $value : $value;
	}
	// WordPress cleans the options of people who may not post any HTML and leaves entities behind, so entities are
	// read back as characters. Text that would change on the way is stored with entities of its own.
	$changes = strpbrk( $value, '<\\' ) || html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) !== $value;
	return $changes ? strtr( $value, array( '&' => '&amp;', '<' => '&lt;', '\\' => '&#92;' ) ) : $value;
}

/** A stored value back as the text the options work with. */
function zola_builder_read_value( $value ): string {
	if ( is_array( $value ) ) {
		return implode( ',', array_filter( $value, 'is_scalar' ) );
	}
	return is_bool( $value ) ? ( $value ? '1' : '' ) : html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/** An element's options as they are stored. The values for tablets and phones join the one they belong to. */
function zola_builder_write_options( array $element, array $atts ): array {
	$options = array();
	foreach ( $element['options'] as $key => $field ) {
		if ( isset( $field['device'] ) ) {
			continue;
		}
		$values = array();
		foreach ( zola_builder_option_screens( $field ) as $screen => $end ) {
			if ( isset( $atts[ $key . $end ] ) ) {
				$values[ $screen ] = zola_builder_write_value( $field, (string) $atts[ $key . $end ] );
			}
		}
		if ( $values ) {
			$options[ zola_builder_option_name( $key ) ] = array( 'lg' ) === array_keys( $values ) ? $values['lg'] : $values;
		}
	}
	return $options;
}

/** Stored options back as option values. */
function zola_builder_read_options( array $element, array $options ): array {
	$atts = array();
	foreach ( $element['options'] as $key => $field ) {
		$value = $options[ zola_builder_option_name( $key ) ] ?? null;
		if ( null === $value || isset( $field['device'] ) ) {
			continue;
		}
		$screens = zola_builder_option_screens( $field );
		$values  = is_array( $value ) && array_intersect_key( $value, $screens ) ? $value : array( 'lg' => $value );
		foreach ( $screens as $screen => $end ) {
			if ( isset( $values[ $screen ] ) ) {
				$atts[ $key . $end ] = zola_builder_read_value( $values[ $screen ] );
			}
		}
	}
	return $atts;
}

/* ---------- words ---------- */

/** Whether the line breaks and spaces in this content mean something, so it cannot be indented. */
function zola_builder_keeps_lines( array $element, string $content ): bool {
	return 'html' === $element['content']['type'] || preg_match( '/<(?:pre|textarea|script|style)\b/i', $content );
}

/**
 * An element's own words as the HTML they are stored in, each line after $tabs.
 *
 * @param array $atts The element's options. The address a stored link carries is taken out of them.
 */
function zola_builder_write_words( array $element, array &$atts, string $content, string $tabs ): string {
	if ( '' === $content ) {
		return '';
	}
	if ( 'text' !== $element['content']['type'] ) {
		return $tabs . ( zola_builder_keeps_lines( $element, $content )
			// The block editor drops empty lines from what it does not know, so they are not left quite empty.
			? preg_replace( '/\n(?=\n)/', "\n ", $content )
			: preg_replace( '/\n(?!\n)/', "\n" . $tabs, $content ) );
	}

	$name = isset( $element['options']['level'] ) ? 'h' . ( $atts['level'] ?? $element['options']['level']['default'] ) : 'p';
	$href = '';
	if ( isset( $element['content']['link'] ) ) {
		$name = 'a';
		$link = $element['content']['link'];
		if ( isset( $atts[ $link ] ) ) {
			$href = ' href="' . esc_attr( $atts[ $link ] ) . '"';
			unset( $atts[ $link ] );
		}
	}
	// Square brackets in the words are not shortcodes.
	$text = strtr( $content, array( '&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '[' => '&#91;', ']' => '&#93;' ) );
	return "$tabs<$name$href>$text</$name>";
}

/**
 * An element's stored HTML back as its own words.
 *
 * @param array $atts The element's options. The address of a stored link is put back in them.
 */
function zola_builder_read_words( string $tag, array &$atts, string $html, string $tabs ): string {
	$element = zola_builder_get_element( $tag );
	$link    = $element['content']['link'] ?? '';
	if ( '' !== $link && ! isset( $atts[ $link ] ) ) {
		$tags = new WP_HTML_Tag_Processor( $html );
		$href = $tags->next_tag( 'A' ) ? $tags->get_attribute( 'href' ) : null;
		if ( is_string( $href ) ) {
			$atts[ $link ] = $href;
		}
	}

	$content = zola_builder_decode_content( $tag, $html );
	if ( '' === $content || 'text' === $element['content']['type'] ) {
		return $content;
	}
	if ( zola_builder_keeps_lines( $element, $content ) ) {
		return (string) preg_replace( '/^ $/m', '', $content );
	}
	// Written by hand, the lines may not be indented: then they stay as they are.
	return preg_match( '/\n(?!\n|' . $tabs . ')/', $content ) ? $content : str_replace( "\n" . $tabs, "\n", $content );
}

/* ---------- writing and reading ---------- */

/** Write one sanitized node, with everything in it, the way it is stored. */
function zola_builder_write_block( array $node, int $depth = 0 ): string {
	$tabs    = str_repeat( "\t", $depth );
	$element = zola_builder_get_element( $node['tag'] );
	if ( ! $element ) {
		return $tabs . $node['content'];
	}
	$atts    = $node['atts'];
	$inner   = $element['container']
		? implode( "\n", array_map( static fn( array $child ): string => zola_builder_write_block( $child, $depth + 1 ), $node['children'] ) )
		: zola_builder_write_words( $element, $atts, $node['content'], $tabs );
	$name    = zola_builder_block_name( $node['tag'] );
	$options = zola_builder_write_options( $element, $atts );
	$open    = "$tabs<!-- wp:$name" . ( $options ? ' ' . serialize_block_attributes( $options ) : '' );
	return '' === $inner ? "$open /-->" : "$open -->\n$inner\n$tabs<!-- /wp:$name -->";
}

/**
 * Read stored blocks into nodes. Blocks that are not elements stay whole, as
 * verbatim nodes, and so does the HTML between blocks.
 *
 * @param bool $stray Set to true when a closing shortcode has no opening one.
 */
function zola_builder_read_blocks( string $content, bool &$stray = false, int $depth = 0 ): array {
	$nodes = array();
	foreach ( zola_builder_split_blocks( $content ) as $block ) {
		$tag     = zola_builder_block_tag( (string) $block['name'] );
		$element = zola_builder_get_element( $tag );
		if ( $element ) {
			$node = zola_builder_node( $tag, zola_builder_read_options( $element, $block['options'] ) );
			if ( $element['container'] ) {
				$node['children'] = zola_builder_read_blocks( $block['inner'], $stray, $depth + 1 );
			} else {
				$node['content'] = zola_builder_read_words( $tag, $node['atts'], $block['inner'], str_repeat( "\t", $depth ) );
			}
			$nodes[] = $node;
			continue;
		}

		$is_shortcode = 'core/shortcode' === $block['name'];
		if ( null !== $block['name'] && ! $is_shortcode ) {
			$nodes[] = zola_builder_node( '', array(), $block['raw'] );
			continue;
		}
		$parsed = zola_builder_drop_blank_nodes( zola_builder_parse_shortcodes( $block['inner'], $stray ) );
		if ( $is_shortcode && in_array( '', array_column( $parsed, 'tag' ), true ) ) {
			$parsed = array( zola_builder_node( '', array(), $block['raw'] ) );
		} elseif ( ! $is_shortcode ) {
			foreach ( $parsed as $index => $node ) {
				if ( '' === $node['tag'] ) {
					$loose = trim( $node['content'] );
					// Beside blocks, WordPress adds no paragraphs to loose HTML. In an HTML block it stays that way.
					$parsed[ $index ]['content'] = $depth > 0 ? $loose : "<!-- wp:html -->\n$loose\n<!-- /wp:html -->";
				}
			}
		}
		$nodes = array_merge( $nodes, $parsed );
	}
	return $nodes;
}

/**
 * Split content into its outermost blocks and the HTML between them, each
 * exactly as written.
 *
 * parse_blocks() then serialize_block() would write every block's settings
 * out again, and not always the same way (an empty {} comes back as []), so
 * a block made elsewhere is cut out of the content as it is instead. The
 * tokens come from WordPress' own block parser.
 *
 * @return array<int, array{name: ?string, options: array, raw: string, inner: string, closed: bool}> name is null for HTML between blocks.
 */
function zola_builder_split_blocks( string $content ): array {
	$parser           = new WP_Block_Parser();
	$parser->document = $content;
	$parser->offset   = 0;
	$parts            = array();
	$depth            = 0;
	$cursor           = 0;
	$open             = array();
	$cut              = static function ( array $block, int $from, int $to ) use ( $content, &$parts ): void {
		$parts[] = $block + array( 'raw' => substr( $content, $from, $to - $from ), 'closed' => true );
	};
	$html             = static function ( int $from, int $to ) use ( $content, $cut ): void {
		if ( $to > $from ) {
			$cut( array( 'name' => null, 'options' => array(), 'inner' => substr( $content, $from, $to - $from ) ), $from, $to );
		}
	};

	while ( true ) {
		list( $type, $name, $options, $at, $length ) = $parser->next_token();
		if ( 'no-more-tokens' === $type ) {
			break;
		}
		$end            = $at + $length;
		$parser->offset = $end;
		$block          = array( 'name' => $name, 'options' => (array) $options );
		if ( 'void-block' === $type && 0 === $depth ) {
			$html( $cursor, $at );
			$cut( $block + array( 'inner' => '' ), $at, $end );
			$cursor = $end;
		} elseif ( 'block-opener' === $type && 0 === $depth++ ) {
			$html( $cursor, $at );
			$open = array( $block, $at, $end );
		} elseif ( 'block-closer' === $type && $depth > 0 && 0 === --$depth ) {
			$cut( $open[0] + array( 'inner' => substr( $content, $open[2], $at - $open[2] ) ), $open[1], $end );
			$cursor = $end;
		}
	}

	if ( $depth > 0 ) {
		// A block left open runs to the end, as parse_blocks() reads it.
		$cut( $open[0] + array( 'inner' => substr( $content, $open[2] ), 'closed' => false ), $open[1], strlen( $content ) );
	} else {
		$html( $cursor, strlen( $content ) );
	}
	return $parts;
}
