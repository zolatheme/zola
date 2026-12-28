<?php
/**
 * Zola Builder: site templates. A saved Block, edited in the builder, can stand
 * in for a part of the site: the header, the footer, single posts, the blog and
 * its archives, search results or the page-not-found page. The Block of each is
 * the theme mod zola_template_<slot> (the footer's is zola_footer_block), made
 * and chosen in the editor's document menu or in Zola > Site Builder.
 *
 * Some parts can have a template of their own for a category, or for one post or
 * product: the theme mod zola_template_rules, slot => target => Block, where a
 * target is "term-12" or "item-45". The closest one wins: the item itself, then
 * its deepest category, then the categories above it, then the part's template.
 *
 * Inside a template the dynamic elements show what the page is about: Post
 * Title the post viewed, Archive Title the list's name, a Posts Query set to
 * "the ones the page is listing" the list itself.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts of the site a Block can stand in for. The shop adds its own
 * (product, shop) through the filter. "terms" names the taxonomy whose terms,
 * and "items" the post type whose posts, can have a template of their own.
 *
 * @return array<string, array{label: string, where: string, terms?: string, items?: string}>
 */
function zola_site_template_slots(): array {
	return (array) apply_filters( 'zola_site_template_slots', array(
		'header'  => array( 'label' => __( 'Header', 'zola' ), 'where' => __( 'The top of every page.', 'zola' ) ),
		'footer'  => array( 'label' => __( 'Footer', 'zola' ), 'where' => __( 'The end of every page.', 'zola' ) ),
		'single'  => array( 'label' => __( 'Single post', 'zola' ), 'where' => __( 'Each blog post. Use Post Title, Post Content and the other post elements.', 'zola' ), 'terms' => 'category', 'items' => 'post' ),
		'archive' => array( 'label' => __( 'Blog and archives', 'zola' ), 'where' => __( 'The blog, categories, tags, authors and dates. Use Archive Title and a Posts Query set to the ones the page is listing.', 'zola' ), 'terms' => 'category' ),
		'search'  => array( 'label' => __( 'Search results', 'zola' ), 'where' => __( 'The search results page.', 'zola' ) ),
		'404'     => array( 'label' => __( 'Page not found', 'zola' ), 'where' => __( 'The page shown for an address that does not exist.', 'zola' ) ),
	) );
}

/** The theme mod that holds a part's Block. */
function zola_site_template_setting( string $slot ): string {
	return 'footer' === $slot ? 'zola_footer_block' : 'zola_template_' . $slot;
}

/** A Block chosen as a template, in the visitor's language, or 0 when it cannot be shown. */
function zola_site_template_block( int $id ): int {
	$id    = $id ? zola_get_translated_post_id( $id ) : 0;
	$block = $id ? get_post( $id ) : null;
	return $block && 'wp_block' === $block->post_type && 'publish' === $block->post_status ? $id : 0;
}

/** The templates a part has for a category or an item only: target => Block. */
function zola_site_template_rules( string $slot ): array {
	$stored = get_theme_mod( 'zola_template_rules', array() );
	$rules  = is_array( $stored ) && is_array( $stored[ $slot ] ?? null ) ? $stored[ $slot ] : array();
	return array_filter( array_map( 'absint', $rules ), static fn( int $id, $target ): bool => $id && preg_match( '~^(term|item)-\d+$~', (string) $target ), ARRAY_FILTER_USE_BOTH );
}

/**
 * What the page viewed could have a template of its own for, the closest first:
 * the item itself, its deepest category, then the ones above. With Polylang, a
 * rule made for one language counts for the translations too.
 */
function zola_site_template_targets( string $slot ): array {
	$object = get_queried_object();
	$info   = zola_site_template_slots()[ $slot ];
	$ids    = static fn( string $kind, int $id ): array => array_map( static fn( int $one ): string => $kind . '-' . $one, zola_with_translations( 'item' === $kind ? 'post' : 'term', array( $id ) ) );
	$targets = array();
	$terms   = array();
	if ( $object instanceof WP_Post && ( $info['items'] ?? '' ) === $object->post_type ) {
		$targets = $ids( 'item', $object->ID );
		$terms   = get_the_terms( $object, $info['terms'] ?? '' );
	} elseif ( $object instanceof WP_Term && ( $info['terms'] ?? '' ) === $object->taxonomy ) {
		$terms = array( $object );
	}
	$depths = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$above = get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' );
		foreach ( array( $term->term_id, ...$above ) as $step => $id ) {
			$depths[ $id ] = count( $above ) - $step;
		}
	}
	arsort( $depths );
	foreach ( array_keys( $depths ) as $id ) {
		$targets = array_merge( $targets, $ids( 'term', $id ) );
	}
	return $targets;
}

/** The Block that stands in for a part of the page viewed, in the visitor's language, or 0 for the theme's own. */
function zola_site_template_id( string $slot ): int {
	if ( ! isset( zola_site_template_slots()[ $slot ] ) ) {
		return 0;
	}
	$rules = zola_site_template_rules( $slot );
	if ( $rules && $slot === zola_site_template_for_request() ) {
		foreach ( array_intersect( zola_site_template_targets( $slot ), array_keys( $rules ) ) as $target ) {
			$id = zola_site_template_block( $rules[ $target ] );
			if ( $id ) {
				return $id;
			}
		}
	}
	return zola_site_template_block( absint( get_theme_mod( zola_site_template_setting( $slot ), 0 ) ) );
}

/** Which template the page being viewed uses, besides the header: single, archive, search, 404 or ''. */
function zola_site_template_for_request(): string {
	$slot = '';
	if ( is_404() ) {
		$slot = '404';
	} elseif ( is_search() ) {
		$slot = 'search';
	} elseif ( is_singular( 'post' ) ) {
		$slot = 'single';
	} elseif ( is_home() || is_category() || is_tag() || is_author() || is_date() ) {
		$slot = 'archive';
	}
	return (string) apply_filters( 'zola_site_template_for_request', $slot );
}

/**
 * Every Block that is some part's template, published or not.
 *
 * @return array<int, array{slot: string, target: string, id: int}> The target is '' for a part's own template.
 */
function zola_site_template_uses(): array {
	$uses = array();
	foreach ( array_keys( zola_site_template_slots() ) as $slot ) {
		foreach ( array( '' => absint( get_theme_mod( zola_site_template_setting( $slot ), 0 ) ) ) + zola_site_template_rules( $slot ) as $target => $id ) {
			if ( $id ) {
				$uses[] = array( 'slot' => (string) $slot, 'target' => (string) $target, 'id' => $id );
			}
		}
	}
	return $uses;
}

/** What a Block is the template of, in any language, or null. */
function zola_site_template_use_of( int $block_id ): ?array {
	foreach ( zola_site_template_uses() as $use ) {
		if ( $use['id'] === $block_id || zola_get_translated_post_id( $use['id'] ) === $block_id ) {
			return $use;
		}
		if ( function_exists( 'pll_get_post_translations' ) && in_array( $block_id, array_map( 'intval', (array) pll_get_post_translations( $use['id'] ) ), true ) ) {
			return $use;
		}
	}
	return null;
}

/** The part a Block is the template of ('header', 'single' …), in any language, or ''. */
function zola_site_template_slot_of( int $block_id ): string {
	return zola_site_template_use_of( $block_id )['slot'] ?? '';
}

/**
 * Print a part's template. Returns false when it has none, so the theme
 * prints its own.
 *
 * @param string $slot header, single, archive, search or 404.
 */
function zola_render_site_template( string $slot ): bool {
	$id = zola_site_template_id( $slot );
	if ( ! $id ) {
		return false;
	}
	$html = do_blocks( '<!-- wp:block {"ref":' . $id . '} /-->' );
	if ( 'header' === $slot ) {
		$html = zola_site_header_open() . $html . '</header>';
	} else {
		// Every page keeps one main heading: a template without one gets the page's name as a hidden one.
		if ( ! preg_match( '~<h1[\s>]~i', $html ) ) {
			$html = '<h1 class="screen-reader-text">' . esc_html( zola_site_template_page_name() ) . '</h1>' . $html;
		}
		$html = '<div class="entry-content entry-content--builder zola-site-template zola-site-template--' . esc_attr( $slot ) . '">' . $html . '</div>';
	}
	/**
	 * Filters a part's template as printed: the shop wraps its product page template in the product's own markup.
	 *
	 * @param string $html The template, wrapped.
	 * @param string $slot header, single, archive, search, 404, product or shop.
	 */
	echo apply_filters( 'zola_site_template_html', $html, $slot ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Builder elements escape their own output.
	return true;
}

/**
 * The tag around a header built in Zola Builder. On a page whose header lies
 * over its content it says so, with the text that reads on the first section.
 */
function zola_site_header_open(): string {
	$page = zola_page_header();
	$text = '' === $page['text'] ? ( 'light' === get_theme_mod( 'zola_header_text_mode', 'dark' ) ? 'light' : 'dark' ) : $page['text'];
	return '<header class="zola-site-header' . ( $page['overlay'] ? ' zola-site-header--overlay zola-site-header--over-' . $text : '' ) . '">';
}

/** A header of the builder's stands in the page, not over its top: the room the theme's own fixed header needs is not kept. */
function zola_site_header_body_class( array $classes ): array {
	if ( zola_site_header_in_use() && ! zola_page_header()['overlay'] ) {
		$classes[] = 'zola-header-template';
	}
	return $classes;
}
add_filter( 'body_class', 'zola_site_header_body_class' );

/** Whether the page viewed has a header built in Zola Builder, or is where one is edited. */
function zola_site_header_in_use(): bool {
	return zola_site_header_edited() || zola_site_template_id( 'header' );
}

/** Whether this is the builder's preview of the header template. */
function zola_site_header_edited(): bool {
	return zola_builder_is_preview() && zola_builder_preview_block_id() && 'header' === zola_site_template_slot_of( zola_builder_preview_block_id() );
}

/** The name of the page viewed, as its main heading would say it. */
function zola_site_template_page_name(): string {
	if ( is_404() ) {
		return __( 'Page not found', 'zola' );
	}
	if ( is_search() ) {
		/* translators: %s: the words searched for. */
		return sprintf( __( 'Results for “%s”', 'zola' ), get_search_query( false ) );
	}
	if ( is_home() ) {
		return get_option( 'page_for_posts' ) ? get_the_title( (int) get_option( 'page_for_posts' ) ) : __( 'Latest posts', 'zola' );
	}
	if ( is_archive() ) {
		return wp_strip_all_tags( get_the_archive_title() );
	}
	return wp_strip_all_tags( get_the_title() );
}

/**
 * The header: in the builder's preview of the header template its canvas,
 * else the chosen template, else nothing (the theme's Header Builder runs).
 */
function zola_render_site_header(): bool {
	if ( zola_site_header_edited() ) {
		echo zola_site_header_open() . zola_builder_preview_canvas_markers() . '</header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		return true;
	}
	return zola_render_site_template( 'header' );
}

/** The main content of a page with a template: the template, or false for the theme's own. */
function zola_render_site_main(): bool {
	$slot = zola_site_template_for_request();
	return '' !== $slot && zola_render_site_template( $slot );
}

/** Load the elements' styles and scripts of the templates this page uses, so they are in the head. */
function zola_site_template_assets(): void {
	foreach ( array_unique( array_filter( array( 'header', zola_site_template_for_request() ) ) ) as $slot ) {
		$id = zola_site_template_id( $slot );
		if ( $id ) {
			zola_builder_enqueue_used( (string) get_post_field( 'post_content', $id ) );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'zola_site_template_assets', 11 );

/** The post type a template shows while it is edited ('post', 'product'), or '' when the Block is not such a template. */
function zola_site_template_sample_type( WP_Post $block ): string {
	if ( 'wp_block' !== $block->post_type ) {
		return '';
	}
	$types = (array) apply_filters( 'zola_site_template_sample_types', array( 'single' => 'post' ) );
	$slot  = zola_site_template_slot_of( $block->ID );
	return isset( $types[ $slot ] ) ? (string) $types[ $slot ] : '';
}

/**
 * What a template shows while it is edited in the builder: the one chosen in
 * the editor when it is of the right kind, else the latest post for a single
 * post template (the shop adds a product for its own). Null when the Block is
 * not such a template.
 *
 * @param WP_Post $block  The Block being edited.
 * @param int     $chosen The post the editor asked to show, or 0.
 */
function zola_site_template_sample( WP_Post $block, int $chosen = 0 ): ?WP_Post {
	$type = zola_site_template_sample_type( $block );
	if ( '' === $type ) {
		return null;
	}
	$post = $chosen ? get_post( $chosen ) : null;
	if ( $post && $type === $post->post_type && 'publish' === $post->post_status && ! post_password_required( $post ) ) {
		return $post;
	}
	$find   = array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 1, 'has_password' => false );
	$only   = zola_site_template_sample_args( $block );
	$latest = $only ? get_posts( $only + $find ) : array();
	$latest = $latest ? $latest : get_posts( $find );
	return $latest ? $latest[0] : null;
}

/** Query arguments for the posts a template made for one category or item is about; none for any other. */
function zola_site_template_sample_args( WP_Post $block ): array {
	$use = zola_site_template_use_of( $block->ID );
	if ( ! $use || '' === $use['target'] ) {
		return array();
	}
	list( $kind, $id ) = explode( '-', $use['target'] );
	if ( 'item' === $kind ) {
		return array( 'post__in' => array( (int) $id ) );
	}
	return array( 'tax_query' => array( array( 'taxonomy' => zola_site_template_slots()[ $use['slot'] ]['terms'], 'terms' => (int) $id ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One post, in the editor only.
}

/** Tell the cache plugin that pages look different now: a template shows on many of them. */
function zola_site_templates_changed(): void {
	do_action( 'litespeed_purge_all', 'zola templates' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
}
add_action( 'save_post_wp_block', static function ( int $block_id ): void {
	if ( '' !== zola_site_template_slot_of( $block_id ) ) {
		zola_site_templates_changed();
	}
} );
