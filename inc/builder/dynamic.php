<?php
/**
 * Zola Builder: elements that repeat a design, and the item they are showing.
 *
 * A loop element (Repeater, Posts Query, Terms Query, Products Query …) is
 * registered with 'loop' => true. The engine then leaves its children to it:
 * the renderer calls zola_builder_render_items() once per item, and dynamic
 * elements inside (Post Title, Post Date, Product Price …) ask
 * zola_builder_dynamic_item() what they are showing. Outside any loop that is
 * the page being viewed, so the same elements build a single post or product
 * template.
 *
 * In the editor only the first item can be picked and edited; the others are
 * copies of it, with the builder's marks taken off.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Whether the element being rendered right now is being rendered for the editor (set by the engine). */
function &zola_builder_rendering_preview(): bool {
	static $preview = false;
	return $preview;
}

/** The items being shown, innermost last. Each is array( 'kind' => post|term|row, 'object' => … ). */
function &zola_builder_item_stack(): array {
	static $stack = array();
	return $stack;
}

/**
 * The item a dynamic element shows: the one its loop is on, or else what the
 * page itself is about (the post or page viewed, the term of a category or
 * tag archive, the post being edited in the editor).
 *
 * @return array{kind: string, object: mixed}|null
 */
function zola_builder_dynamic_item(): ?array {
	$stack = zola_builder_item_stack();
	if ( $stack ) {
		return end( $stack );
	}
	$queried = get_queried_object();
	if ( $queried instanceof WP_Post ) {
		return array( 'kind' => 'post', 'object' => $queried );
	}
	if ( $queried instanceof WP_Term ) {
		return array( 'kind' => 'term', 'object' => $queried );
	}
	$post = get_post();
	return $post ? array( 'kind' => 'post', 'object' => $post ) : null;
}

/** The post a dynamic element shows, or null when it shows something else. */
function zola_builder_dynamic_post(): ?WP_Post {
	$item = zola_builder_dynamic_item();
	return $item && 'post' === $item['kind'] ? $item['object'] : null;
}

/**
 * Render a loop element's children once for each item.
 *
 * In the editor the first item is shown as designed, with {1} {2} … where a
 * row's fields go, so editing it on the page keeps the placeholders.
 *
 * @param array    $node    The loop element's node.
 * @param iterable $items   What to repeat for: WP_Post, WP_Term or arrays of fields (a row).
 * @param callable $wrap    Gets each item's HTML and its position, and returns it wrapped (in an <li> …).
 * @param array    $columns How many items share a row on each screen (desktop, tablet, mobile), so pictures
 *                          inside are fetched for the width of one item.
 */
function zola_builder_render_items( array $node, iterable $items, callable $wrap, array $columns = array() ): string {
	$preview = zola_builder_rendering_preview();
	$stack   =& zola_builder_item_stack();
	$share   =& zola_builder_width_share();
	$outer   = $share;
	foreach ( $columns as $device => $count ) {
		if ( isset( $share[ $device ] ) ) {
			$share[ $device ] /= max( 1, (int) $count );
		}
	}
	$html  = '';
	$index = 0;
	foreach ( $items as $item ) {
		$kind = $item instanceof WP_Post ? 'post' : ( $item instanceof WP_Term ? 'term' : 'row' );
		$stack[] = array( 'kind' => $kind, 'object' => $item );
		$saved   = $GLOBALS['post'] ?? null;
		if ( 'post' === $kind ) {
			// So shortcodes and filters inside see the item as the current post, as in any loop.
			$GLOBALS['post'] = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back below.
			setup_postdata( $item );
		}
		$inner = '';
		foreach ( $node['children'] as $child ) {
			$inner .= zola_builder_render_node( $child, $preview && 0 === $index );
		}
		if ( 'row' === $kind && ! ( $preview && 0 === $index ) ) {
			$inner = zola_builder_fill_fields( $inner, (array) $item );
		}
		if ( $preview && $index > 0 ) {
			$inner = zola_builder_unmark( $inner );
		}
		$html .= $wrap( $inner, $index );
		array_pop( $stack );
		if ( 'post' === $kind ) {
			$GLOBALS['post'] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Putting back the post from before the item.
			if ( $saved instanceof WP_Post ) {
				setup_postdata( $saved );
			}
		}
		++$index;
	}
	$share = $outer;
	return $html;
}

/** How many items a loop puts in a row on each screen, from its responsive Columns option. */
function zola_builder_loop_columns( array $atts ): array {
	$desktop = max( 1, (int) ( $atts['columns'] ?? 1 ) );
	$tablet  = max( 1, (int) ( '' === ( $atts['columns_t'] ?? '' ) ? $desktop : $atts['columns_t'] ) );
	$mobile  = max( 1, (int) ( '' === ( $atts['columns_m'] ?? '' ) ? 1 : $atts['columns_m'] ) );
	return array( 'desktop' => $desktop, 'tablet' => $tablet, 'mobile' => $mobile );
}

/** Put a row's fields where its design says {1}, {2} …, as text. */
function zola_builder_fill_fields( string $html, array $fields ): string {
	return (string) preg_replace_callback(
		'/\{([1-9])\}/',
		static fn( array $found ): string => esc_html( trim( (string) ( $fields[ (int) $found[1] - 1 ] ?? '' ) ) ),
		$html
	);
}

/** Take the editor's marks off a copy, so only the first item can be picked. */
function zola_builder_unmark( string $html ): string {
	$html = (string) preg_replace( '~<template data-zb-raw(?:-end)?(?:="[^"]*")?></template>~', '', $html );
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		foreach ( array( 'data-zb-id', 'data-zb-inline', 'data-zb-empty' ) as $name ) {
			$tags->remove_attribute( $name );
		}
	}
	return $tags->get_updated_html();
}

/**
 * The page number a loop shows, read from its own address parameter.
 *
 * @param string $var The parameter, such as zb-query-1.
 */
function zola_builder_loop_page( string $var ): int {
	return isset( $_GET[ $var ] ) ? max( 1, absint( wp_unslash( $_GET[ $var ] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A page number on a public list.
}

/**
 * Newer / older links or page numbers for a loop, with its own address parameter.
 *
 * @param string $kind  numbers or prev_next.
 * @param string $var   The address parameter.
 * @param int    $page  The page shown.
 * @param int    $pages How many there are.
 */
function zola_builder_loop_nav( string $kind, string $var, int $page, int $pages ): string {
	if ( $pages < 2 || ! in_array( $kind, array( 'numbers', 'prev_next' ), true ) ) {
		return '';
	}
	$link = static fn( int $number ): string => esc_url( 1 === $number ? remove_query_arg( $var ) : add_query_arg( $var, $number ) );
	$html = '';
	if ( 'numbers' === $kind ) {
		for ( $number = 1; $number <= $pages; $number++ ) {
			$html .= $number === $page
				? '<span class="zola-el-query__page is-current" aria-current="page">' . (int) $number . '</span>'
				: '<a class="zola-el-query__page" href="' . $link( $number ) . '">' . (int) $number . '</a>';
		}
	} else {
		if ( $page > 1 ) {
			$html .= '<a class="zola-el-query__page zola-el-query__page--prev" href="' . $link( $page - 1 ) . '">' . esc_html__( 'Newer', 'zola' ) . '</a>';
		}
		if ( $page < $pages ) {
			$html .= '<a class="zola-el-query__page zola-el-query__page--next" href="' . $link( $page + 1 ) . '">' . esc_html__( 'Older', 'zola' ) . '</a>';
		}
	}
	return '<nav class="zola-el-query__nav" aria-label="' . esc_attr__( 'More pages of this list', 'zola' ) . '">' . $html . '</nav>';
}

/**
 * The columns and gap a loop lays its items out in, as an <ul> list, or as a slider.
 *
 * @param array  $atts  The loop's options: columns (responsive) and gap.
 * @param string $items The items' HTML, each an <li>.
 * @param string $class The loop's own class.
 * @param string $phone How many show at a time on a phone when it is a slider and no number was chosen for it.
 */
function zola_builder_loop_list( array $atts, string $items, string $class, string $phone = '1' ): string {
	$style = zola_builder_style( zola_builder_device_vars( 'q-cols', $atts, 'columns' ) + array( '--zb-q-gap' => zola_sanitize_css_length( $atts['gap'] ?? '' ) ) );
	return zola_builder_list_slider( '<ul class="zola-el-query__items ' . esc_attr( $class ) . '__items" role="list"' . zola_builder_style_attr( $style ) . '>' . $items . '</ul>', 'zola-el-query__item', $atts, $atts['gap'] ?? '', $phone );
}

/** One item of a loop, as a list item. */
function zola_builder_loop_item( string $html ): string {
	return '<li class="zola-el-query__item">' . $html . '</li>';
}

/** The options every loop that lays items out in columns shares, those of a slider too. */
function zola_builder_loop_layout_options(): array {
	return array(
		'columns' => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 6, 'responsive' => true, 'mobile' => '1' ),
		'gap'     => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '24px' ),
		'empty'   => array( 'type' => 'text', 'label' => __( 'Text when there is nothing to show', 'zola' ), 'default' => __( 'Nothing to show here yet.', 'zola' ) ),
	) + zola_builder_slides_options();
}

/** The words a loop shows when it has no items; in the editor it says so even when the text is empty. */
function zola_builder_loop_empty( string $class, string $text ): string {
	if ( '' === $text && ! zola_builder_is_preview() ) {
		return '';
	}
	return '<div class="zola-el-query ' . esc_attr( $class ) . ' is-empty"><p class="zola-el-query__empty">' . esc_html( '' === $text ? zola_builder_note( __( 'Nothing to show here yet.', 'zola' ) ) : $text ) . '</p></div>';
}

/** The name of the item shown: a post's title or a term's name, as plain text. */
function zola_builder_item_title( ?array $item = null ): string {
	$item = $item ?? zola_builder_dynamic_item();
	if ( ! $item ) {
		return '';
	}
	if ( 'post' === $item['kind'] ) {
		return html_entity_decode( wp_strip_all_tags( get_the_title( $item['object'] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
	return 'term' === $item['kind'] ? html_entity_decode( $item['object']->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
}

/** Where the item shown lives: a post's permalink or a term's archive. Empty when it has no page. */
function zola_builder_item_link( ?array $item = null ): string {
	$item = $item ?? zola_builder_dynamic_item();
	if ( ! $item ) {
		return '';
	}
	if ( 'post' === $item['kind'] ) {
		return (string) get_permalink( $item['object'] );
	}
	if ( 'term' === $item['kind'] ) {
		$link = get_term_link( $item['object'] );
		return is_wp_error( $link ) ? '' : $link;
	}
	return '';
}

/**
 * A short summary of the item, as plain text: a post's own excerpt or the start
 * of its text, a term's description.
 *
 * @param int $words At most this many words; 0 for all of a written excerpt.
 */
function zola_builder_item_excerpt( int $words, ?array $item = null ): string {
	$item = $item ?? zola_builder_dynamic_item();
	if ( ! $item ) {
		return '';
	}
	if ( 'term' === $item['kind'] ) {
		$text = wp_strip_all_tags( term_description( $item['object'] ) );
	} elseif ( 'post' === $item['kind'] ) {
		$post = $item['object'];
		if ( post_password_required( $post ) ) {
			return '';
		}
		// Builder content is read as text, never rendered, so a post listing itself cannot loop.
		$text = has_excerpt( $post ) ? $post->post_excerpt : zola_builder_plain_text( $post->post_content );
		if ( '' === trim( $text ) && ! has_excerpt( $post ) ) {
			return '';
		}
		$text = wp_strip_all_tags( $text );
		if ( ! has_excerpt( $post ) && 0 === $words ) {
			$words = 55;
		}
	} else {
		return '';
	}
	$text = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	return $words > 0 ? wp_trim_words( $text, $words, '…' ) : $text;
}

/** The picture that stands for the item: a post's featured image, a term's thumbnail (product categories …). */
function zola_builder_item_image( ?array $item = null ): int {
	$item = $item ?? zola_builder_dynamic_item();
	if ( ! $item ) {
		return 0;
	}
	if ( 'post' === $item['kind'] ) {
		$id = post_password_required( $item['object'] ) ? 0 : (int) get_post_thumbnail_id( $item['object'] );
	} elseif ( 'term' === $item['kind'] ) {
		$id = (int) get_term_meta( $item['object']->term_id, 'thumbnail_id', true );
	} else {
		$id = 0;
	}
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/** The text a dynamic element shows in the editor when the item has nothing for it. */
function zola_builder_dynamic_placeholder( string $class, string $text ): string {
	return zola_builder_is_preview() ? '<div class="' . esc_attr( $class ) . ' zola-el-dyn-empty">' . esc_html( zola_builder_note( $text ) ) . '</div>' : '';
}

/** The public taxonomies, name => label, for the Post Terms and Terms Query elements. */
function zola_builder_taxonomy_choices(): array {
	$choices = array();
	foreach ( get_taxonomies( array( 'public' => true, 'show_ui' => true ), 'objects' ) as $taxonomy ) {
		if ( 'post_format' !== $taxonomy->name ) {
			$choices[ $taxonomy->name ] = $taxonomy->labels->name;
		}
	}
	return $choices ? $choices : array( 'category' => __( 'Categories', 'zola' ) );
}

