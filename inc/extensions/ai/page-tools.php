<?php
/**
 * What an AI app can do with pages: read them, build them from elements and
 * designs, change parts of them.
 *
 * A page an app writes goes through the same cleaning as one saved in the
 * builder, in the page's own language. What was turned away is told to the app.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The kinds of content an app may work on: the word for it => its post type. */
const ZOLA_AI_TYPES = array( 'page' => 'page', 'post' => 'post', 'block' => 'wp_block', 'popup' => 'zola_popup' );

/** The tools for pages. See zola_ai_tools(). */
function zola_ai_page_tools(): array {
	$id       = array( 'type' => 'integer', 'minimum' => 1, 'description' => 'The number of the page, post, Block or popup, from list_content.' );
	$elements = array(
		'type'        => 'array',
		'items'       => array( 'type' => 'object' ),
		'description' => 'Elements in order. Each is {"element": name, "options": {…}, "text": "…", "children": […]}, {"design": name} for the elements of a design, or {"html": "…"} for markup outside any element. An option that can differ per device takes one value or {"desktop": …, "tablet": …, "mobile": …}. A page is made of sections: section > row > column > the rest.',
	);
	$fields   = array(
		'slug'           => array( 'type' => 'string', 'maxLength' => 200, 'description' => 'The last part of its address.' ),
		'excerpt'        => array( 'type' => 'string', 'maxLength' => 1000, 'description' => 'A short summary, used in lists and as the description for search engines.' ),
		'featured_image' => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'The number of a picture from list_media; 0 for none.' ),
		'categories'     => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'For posts: names of categories. Ones that do not exist are made. Replaces the ones it has.' ),
		'tags'           => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'For posts: names of tags. Replaces the ones it has.' ),
		'template'       => array( 'type' => 'string', 'description' => 'For pages: default (with a title band) or templates/template-full-width.php (the builder has the whole page; what new pages get).' ),
		'header'         => array( 'type' => 'string', 'enum' => array( 'auto', 'overlay', 'solid' ), 'description' => 'For pages and posts: overlay lays the site’s header over the first section.' ),
		'popup'          => array( 'type' => 'object', 'description' => 'For popups, any of: trigger (load, scroll, exit, click), delay (seconds), scroll (percent), where (all, front, posts, pages, shop), pages (list of ids, with where: pages), exclude (list of ids), who (all, guests, members), frequency (days, session, always), days, size (small, medium, large, full), position (center, corner, bar).' ),
	);
	$status   = array( 'type' => 'string', 'enum' => array( 'draft', 'publish', 'private' ) );

	return array(
		'list_content'   => array(
			'scope' => 'read',
			'title' => __( 'Find pages and posts', 'zola' ),
			'text'  => 'Pages, posts, saved Blocks (parts used on several pages, headers, footers, mega menus), popups and, with the shop on, products: number, title, status, language and address. The newest change first.',
			'can'   => 'edit_posts',
			'in'    => array(
				'type'     => array( 'type' => 'string', 'enum' => array( 'page', 'post', 'block', 'popup', 'product' ), 'default' => 'page' ),
				'search'   => array( 'type' => 'string', 'maxLength' => 100, 'description' => 'Words in the title or the text.' ),
				'status'   => array( 'type' => 'string', 'enum' => array( 'any', 'publish', 'draft', 'private' ), 'default' => 'any' ),
				'language' => array( 'type' => 'string', 'description' => 'Only this language, on a site with several.' ),
				'from'     => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0, 'description' => 'How many to skip.' ),
			),
			'run'   => 'zola_ai_list_content',
		),
		'get_content'    => array(
			'scope' => 'read',
			'title' => __( 'Read a page', 'zola' ),
			'text'  => 'One page, post, Block or popup: its settings and its elements, each with a path (such as 0/1/2) for edit_elements. Only options that differ from the default are shown. The hash is needed to change it.',
			'can'   => 'edit_posts',
			'in'    => array( 'id' => $id ),
			'needs' => array( 'id' ),
			'run'   => 'zola_ai_get_content',
		),
		'list_elements'  => array(
			'scope' => 'read',
			'title' => __( 'See the elements', 'zola' ),
			'text'  => 'What pages are made of. Without names: every element, by group. With names: all options of those elements, their choices and defaults, and an example of each.',
			'can'   => 'edit_posts',
			'in'    => array( 'names' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'maxItems' => 12, 'description' => 'Such as ["section", "heading"].' ) ),
			'run'   => 'zola_ai_list_elements',
		),
		'list_designs'   => array(
			'scope' => 'read',
			'title' => __( 'See the designs', 'zola' ),
			'text'  => 'Ready-made sections and whole parts (headers, footers, popups, page not found, cart …), by group. Use one with {"design": name}, or read it with get_design and give it words and pictures of its own.',
			'can'   => 'edit_posts',
			'in'    => array( 'group' => array( 'type' => 'string', 'description' => 'Only this group.' ) ),
			'run'   => 'zola_ai_list_designs',
		),
		'get_design'     => array(
			'scope' => 'read',
			'title' => __( 'Read a design', 'zola' ),
			'text'  => 'The elements of a design, in the form create_content takes.',
			'can'   => 'edit_posts',
			'in'    => array(
				'name'     => array( 'type' => 'string', 'description' => 'From list_designs.' ),
				'language' => array( 'type' => 'string', 'description' => 'Its words in this language; else the site’s main one.' ),
			),
			'needs' => array( 'name' ),
			'run'   => 'zola_ai_get_design',
		),
		'list_icons'     => array(
			'scope' => 'read',
			'title' => __( 'Find an icon', 'zola' ),
			'text'  => 'Names of icons that hold a word, for options of the type icon.',
			'can'   => 'edit_posts',
			'in'    => array( 'search' => array( 'type' => 'string', 'minLength' => 2, 'maxLength' => 40, 'description' => 'One English word, such as phone.' ) ),
			'needs' => array( 'search' ),
			'run'   => 'zola_ai_list_icons',
		),
		'create_content' => array(
			'scope' => 'write',
			'title' => __( 'Make a page', 'zola' ),
			'text'  => 'Make a page, post, Block or popup. It is a draft unless status says publish.',
			'can'   => 'edit_posts',
			'in'    => array(
				'type'     => array( 'type' => 'string', 'enum' => array_keys( ZOLA_AI_TYPES ), 'default' => 'page' ),
				'title'    => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 200 ),
				'elements' => $elements,
				'status'   => $status + array( 'default' => 'draft' ),
				'language' => array( 'type' => 'string', 'description' => 'One of the languages in get_site; else the site’s main one.' ),
			) + $fields,
			'needs' => array( 'title', 'elements' ),
			'run'   => 'zola_ai_create_content',
		),
		'update_content' => array(
			'scope' => 'write',
			'title' => __( 'Change a page', 'zola' ),
			'text'  => 'Change the settings of a page, or replace all its elements. To change only some elements use edit_elements.',
			'can'   => 'edit_posts',
			'in'    => array(
				'id'       => $id,
				'hash'     => array( 'type' => 'string', 'description' => 'From get_content. Needed with elements.' ),
				'title'    => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 200 ),
				'elements' => $elements,
				'status'   => $status,
			) + $fields,
			'needs' => array( 'id' ),
			'run'   => 'zola_ai_update_content',
		),
		'edit_elements'  => array(
			'scope' => 'write',
			'title' => __( 'Change parts of a page', 'zola' ),
			'text'  => 'Change some elements of a page and leave the rest as it is. Every path means the page as get_content gave it, also after an earlier change in the same call.',
			'can'   => 'edit_posts',
			'in'    => array(
				'id'      => $id,
				'hash'    => array( 'type' => 'string', 'description' => 'From get_content.' ),
				'changes' => array(
					'type'        => 'array',
					'minItems'    => 1,
					'maxItems'    => 100,
					'items'       => array( 'type' => 'object' ),
					'description' => 'In order, each one of: {"do": "set", "path": "0/1", "options": {…}, "text": "…"} changes only what is named, null puts an option back to its default; {"do": "add", "elements": […], "into" | "before" | "after": path} adds ("into": "" is the end of the page); {"do": "replace", "path": …, "elements": […]}; {"do": "move", "path": …, "into" | "before" | "after": path}; {"do": "remove", "path": …}.',
				),
			),
			'needs' => array( 'id', 'hash', 'changes' ),
			'run'   => 'zola_ai_edit_elements',
		),
		'delete_content' => array(
			'scope' => 'delete',
			'title' => __( 'Move a page to the trash', 'zola' ),
			'text'  => 'Move a page, post, Block or popup to the trash, where the person can still take it back.',
			'can'   => 'edit_posts',
			'in'    => array( 'id' => $id ),
			'needs' => array( 'id' ),
			'run'   => 'zola_ai_delete_content',
		),
	);
}

/* ---------- elements as an app reads and writes them ---------- */

/** The tag of an element by the name apps use: heading for zola_heading. */
function zola_ai_tag( string $name ): string {
	return str_starts_with( $name, 'zola_' ) ? $name : 'zola_' . str_replace( '-', '_', strtolower( $name ) );
}

/** Stored elements in the form an app reads, each with its path. */
function zola_ai_show( array $nodes, ?string $at = null ): array {
	$list = array();
	foreach ( array_values( $nodes ) as $place => $node ) {
		$path = null === $at ? array() : array( 'path' => ltrim( $at . '/' . $place, '/' ) );
		if ( '' === $node['tag'] ) {
			$list[] = $path + array( 'html' => $node['content'] );
			continue;
		}
		$list[] = $path + array( 'element' => substr( $node['tag'], 5 ) ) + array_filter( array(
			'options'  => $node['atts'],
			'text'     => $node['content'],
			'children' => zola_ai_show( $node['children'], $path['path'] ?? null ),
		), static fn( $part ): bool => '' !== $part && array() !== $part );
	}
	return $list;
}

/** What is said about the elements an app sent: problems stop the change, notes come back with the result. */
final class Zola_Ai_Reader {
	/** @var string[] */
	public array $problems = array();
	/** @var string[] */
	public array $notes = array();

	/** Elements an app sent, as the builder keeps them. "parent" is the tag they go into, '' for the page. */
	public function read( array $sent, string $parent = '', int $depth = 0 ): array {
		$nodes = array();
		foreach ( $sent as $one ) {
			if ( ! is_array( $one ) || $depth > ZOLA_BUILDER_MAX_DEPTH ) {
				$this->problems[] = 'An element has to be an object such as {"element": "heading"}, and not nested deeper than ' . ZOLA_BUILDER_MAX_DEPTH . '.';
			} elseif ( isset( $one['design'] ) ) {
				$nodes = array_merge( $nodes, $this->design( $one['design'] ) );
			} elseif ( isset( $one['html'] ) && ! isset( $one['element'] ) ) {
				$nodes[] = zola_builder_node( '', array(), is_string( $one['html'] ) ? $one['html'] : '' );
			} else {
				$nodes = array_merge( $nodes, $this->element( $one, $parent, $depth ) );
			}
		}
		return $nodes;
	}

	private function design( mixed $name ): array {
		$design = is_string( $name ) ? zola_builder_designs()[ $name ] ?? null : null;
		if ( ! $design ) {
			$this->problems[] = 'There is no design "' . ( is_string( $name ) ? $name : '' ) . '". list_designs names them.';
		}
		return $design['nodes'] ?? array();
	}

	private function element( array $one, string $parent, int $depth ): array {
		$name    = is_string( $one['element'] ?? null ) ? $one['element'] : '';
		$tag     = zola_ai_tag( $name );
		$element = zola_builder_get_element( $tag );
		if ( ! $element ) {
			$this->problems[] = 'There is no element "' . $name . '". list_elements names them.';
			return array();
		}
		$this->check_place( $tag, $parent );
		$text     = is_scalar( $one['text'] ?? '' ) ? (string) ( $one['text'] ?? '' ) : '';
		$children = is_array( $one['children'] ?? null ) ? $one['children'] : array();
		if ( '' !== $text && ! $element['content'] ) {
			$this->notes[] = $name . ': it has no text of its own; use its options' . ( $element['container'] ? ' or put a text element in it.' : '.' );
		}
		if ( $children && ! $element['container'] ) {
			$this->notes[] = $name . ': it cannot hold other elements, so its children were left out.';
			$children      = array();
		}
		return array( zola_builder_node( $tag, $this->options( $tag, $one['options'] ?? array() ), $element['content'] ? $text : '', $this->read( $children, $tag, $depth + 1 ) ) );
	}

	/** Some elements only work in, or only hold, certain others. */
	public function check_place( string $tag, string $parent ): void {
		$short  = static fn( array $tags ): string => implode( ', ', array_map( static fn( string $one ): string => '' === $one ? 'the page itself' : substr( $one, 5 ), $tags ) );
		$parents = zola_builder_get_element( $tag )['parents'] ?? array();
		$takes   = '' === $parent ? array() : zola_builder_get_element( $parent )['children'] ?? array();
		if ( $parents && ! in_array( $parent, $parents, true ) ) {
			$this->problems[] = substr( $tag, 5 ) . ' can only be in: ' . $short( $parents ) . '.';
		} elseif ( $takes && ! in_array( $tag, $takes, true ) ) {
			$this->problems[] = substr( $parent, 5 ) . ' only holds: ' . $short( $takes ) . '.';
		}
	}

	/** Options an app sent, with what it could not have. A value per device is spread over the three keys it is kept as. */
	public function options( string $tag, mixed $sent ): array {
		$fields = zola_builder_get_element( $tag )['options'];
		$name   = substr( $tag, 5 );
		$atts   = array();
		foreach ( is_array( $sent ) ? $sent : array() as $key => $value ) {
			$field = $fields[ $key ] ?? null;
			if ( ! $field ) {
				$this->notes[] = $name . ': it has no option "' . $key . '".';
				continue;
			}
			if ( is_array( $value ) && ! array_is_list( $value ) ) {
				if ( empty( $field['responsive'] ) ) {
					$this->notes[] = $name . '.' . $key . ': it has one value for all devices.';
					continue;
				}
				foreach ( array( 'desktop' => '', 'tablet' => '_t', 'mobile' => '_m' ) as $device => $suffix ) {
					if ( isset( $value[ $device ] ) ) {
						$atts[ $key . $suffix ] = $this->value( $name . '.' . $key, $fields[ $key . $suffix ], $value[ $device ] );
					}
				}
				continue;
			}
			$atts[ $key ] = $this->value( $name . '.' . $key, $field, $value );
		}
		return $atts;
	}

	/** One value, and a note when it became something else. */
	private function value( string $where, array $field, mixed $value ): string {
		$value = is_bool( $value ) ? ( $value ? '1' : '' ) : ( is_array( $value ) ? implode( ',', array_filter( $value, 'is_scalar' ) ) : trim( (string) $value ) );
		$clean = zola_builder_sanitize_value( $field, $value );
		$type  = $field['type'] ?? 'text';
		$lost  = '' !== $value && $clean !== $value && ( 'number' === $type || ( ( '' === $clean || $clean === (string) ( $field['default'] ?? '' ) ) && 'toggle' !== $type ) );
		if ( $lost ) {
			$choices       = 'select' === $type ? ' It is one of: ' . implode( ', ', array_map( static fn( $choice ): string => '"' . $choice . '"', array_keys( $field['choices'] ) ) ) . '.' : '';
			$this->notes[] = $where . ': "' . mb_substr( $value, 0, 60 ) . '" cannot be used, so it is "' . $clean . '".' . $choices;
		}
		return $clean;
	}
}

/** Every piece of code in some elements: loose markup, and what HTML elements hold. */
function zola_ai_code_in( array $nodes ): array {
	$code = array();
	foreach ( $nodes as $node ) {
		if ( zola_ai_is_code( $node ) ) {
			$code[] = $node['content'];
		}
		$code = array_merge( $code, zola_ai_code_in( $node['children'] ) );
	}
	return $code;
}

/** Whether an element's content is code, which only some people may post as they like. */
function zola_ai_is_code( array $node ): bool {
	return '' === $node['tag'] || 'html' === ( zola_builder_get_element( $node['tag'] )['content']['type'] ?? '' );
}

/**
 * Elements as they are stored. Code a person put on the page stays as it is
 * when the app leaves it alone; new code loses its scripts.
 *
 * @param array          $nodes  The elements to keep.
 * @param array          $before The ones the page has now.
 * @param Zola_Ai_Reader $said   Gets a note when something was taken out.
 */
function zola_ai_clean( array $nodes, array $before, Zola_Ai_Reader $said ): array {
	$holds =& zola_ai_holds_code();
	$holds = false;
	$nodes = zola_builder_sanitize_tree( $nodes );
	$known = zola_ai_code_in( zola_builder_sanitize_tree( $before ) );
	$holds = true;
	$clean = static function ( array $nodes ) use ( &$clean, $known, $said ): array {
		$kept = array();
		foreach ( $nodes as $node ) {
			$node['children'] = $clean( $node['children'] );
			if ( zola_ai_is_code( $node ) && ! in_array( $node['content'], $known, true ) ) {
				$safe = zola_builder_sanitize_tree( array( $node ) )[0] ?? null;
				if ( ( $safe['content'] ?? '' ) !== $node['content'] ) {
					$said->notes[] = 'Scripts, frames and other code were taken out of the HTML: only a person can add them, in the builder.';
				}
				$node = $safe;
			}
			$kept[] = $node;
		}
		return array_values( array_filter( $kept ) );
	};
	return $clean( $nodes );
}

/* ---------- reading ---------- */

/** A page, post, Block or popup the person may edit, or what is wrong. */
function zola_ai_post( int $id ): WP_Post|WP_Error {
	$post = get_post( $id );
	if ( ! $post || ! in_array( $post->post_type, ZOLA_AI_TYPES, true ) || 'trash' === $post->post_status ) {
		return zola_ai_problem( 'There is no page, post, Block or popup with the number ' . $id . '.' );
	}
	if ( ! current_user_can( 'edit_post', $id ) ) {
		return zola_ai_problem( 'The person this connection works for may not edit number ' . $id . '.' );
	}
	return $post;
}

/** The languages of the site: the short name => the locale. Empty with only one. */
function zola_ai_languages(): array {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return array();
	}
	return array_combine( pll_languages_list( array( 'fields' => 'slug' ) ), pll_languages_list( array( 'fields' => 'locale' ) ) );
}

/** The locale words are written in: of a language of the site, else its main one. */
function zola_ai_locale( string $language ): string {
	$languages = zola_ai_languages();
	return $languages[ $language ] ?? $languages[ function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '' ] ?? zola_builder_site_locale();
}

/** The few lines a list says about a page. */
function zola_ai_line( WP_Post $post ): array {
	return array_filter( array(
		'id'       => $post->ID,
		'type'     => (string) ( array_search( $post->post_type, ZOLA_AI_TYPES, true ) ?: $post->post_type ),
		'title'    => zola_ai_words( get_the_title( $post ) ),
		'status'   => $post->post_status,
		'language' => zola_builder_post_language( $post->ID ),
		'address'  => zola_builder_view_url( $post ),
		'changed'  => get_post_modified_time( 'Y-m-d H:i', false, $post ),
	) );
}

function zola_ai_list_content( array $in ): array|WP_Error {
	$type = ZOLA_AI_TYPES[ $in['type'] ?? 'page' ] ?? 'product';
	if ( ! post_type_exists( $type ) || ! current_user_can( get_post_type_object( $type )->cap->edit_posts ) ) {
		return zola_ai_problem( 'The person this connection works for may not see these, or the site has none.' );
	}
	$query = new WP_Query( array(
		'post_type'      => $type,
		'post_status'    => 'any' === ( $in['status'] ?? 'any' ) ? array( 'publish', 'draft', 'pending', 'private', 'future' ) : $in['status'],
		's'              => $in['search'] ?? '',
		'orderby'        => 'modified',
		'posts_per_page' => 50,
		'offset'         => $in['from'] ?? 0,
		'lang'           => $in['language'] ?? '',
		'perm'           => 'editable',
	) );
	return array( 'found' => $query->found_posts, 'items' => array_map( 'zola_ai_line', $query->posts ) );
}

function zola_ai_get_content( array $in ): array|WP_Error {
	$post = zola_ai_post( $in['id'] );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	$nodes = zola_builder_in_language( zola_builder_content_locale( $post->ID ), static fn(): array => zola_builder_parse_content( $post->post_content ) );
	return zola_ai_line( $post ) + zola_ai_settings_of( $post ) + array(
		'edit'     => zola_builder_user_can_edit( $post->ID ) ? zola_builder_launch_url( $post->ID ) : (string) get_edit_post_link( $post->ID, 'raw' ),
		'hash'     => zola_builder_content_hash( $post ),
		'elements' => zola_ai_show( $nodes, '' ),
	);
}

/** What is set for a page besides its elements, in the form create_content and update_content take. */
function zola_ai_settings_of( WP_Post $post ): array {
	$names = static fn( string $taxonomy ): array => array_map( 'zola_ai_words', (array) wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'names' ) ) );
	$style = in_array( $post->post_type, zola_page_header_types(), true ) ? (string) get_post_meta( $post->ID, '_zola_header_style', true ) : null;
	return array_filter( array(
		'slug'           => $post->post_name,
		'excerpt'        => $post->post_excerpt,
		'featured_image' => (int) get_post_thumbnail_id( $post ),
		'categories'     => 'post' === $post->post_type ? $names( 'category' ) : array(),
		'tags'           => 'post' === $post->post_type ? $names( 'post_tag' ) : array(),
		'template'       => 'page' === $post->post_type ? ( get_page_template_slug( $post ) ?: 'default' ) : '',
		'header'         => null === $style ? '' : ( '' === $style ? 'auto' : $style ),
		'popup'          => 'zola_popup' === $post->post_type ? zola_popup_settings( $post->ID ) : array(),
	) );
}

function zola_ai_list_elements( array $in ): array|WP_Error {
	return zola_ai_in_english( static function () use ( $in ): array|WP_Error {
		$all = array_filter( zola_builder_get_elements(), static fn( array $element ): bool => 'shop' !== $element['needs'] || zola_builder_has_shop() );
		if ( empty( $in['names'] ) ) {
			$groups = array();
			foreach ( $all as $tag => $element ) {
				$groups[ $element['listed'] ? $element['group'] : 'parts of other elements' ][ substr( $tag, 5 ) ] = zola_ai_element_line( $element );
			}
			return array( 'groups' => $groups );
		}
		$told = array();
		foreach ( $in['names'] as $name ) {
			$tag = zola_ai_tag( $name );
			if ( ! isset( $all[ $tag ] ) ) {
				return zola_ai_problem( 'There is no element "' . $name . '". Call list_elements without names to see them all.' );
			}
			$told[ substr( $tag, 5 ) ] = zola_ai_element_told( $all[ $tag ] );
		}
		$checks = array();
		foreach ( zola_builder_condition_kinds() as $kind => $about ) {
			$checks[] = $kind . ' (' . implode( ', ', array_keys( $about['ways'] ) ) . ')';
		}
		return array(
			'elements'      => $told,
			// Said once: every element has these.
			'every_element' => array_map( 'zola_ai_option', zola_ai_common_options( $all['zola_section'] ) ),
			'values'        => array(
				'color'      => 'global:<name> for a color of the site (' . implode( ', ', array_keys( zola_palette_colors() ) ) . '), or #rrggbb; either may end in /40 for 40 percent. Where gradient is true also linear-gradient(…) or gradient:<name>.',
				'length'     => 'Such as 24px, 2rem, 50% or 10vh.',
				'sides'      => 'One to four lengths, as CSS writes padding.',
				'toggle'     => 'true or false.',
				'image'      => 'The number of a picture from list_media, or art:<name> for a drawn sample.',
				'images'     => 'Several of them, in a list.',
				'icon'       => 'A name from list_icons.',
				'datetime'   => 'YYYY-MM-DDTHH:MM in the site’s time.',
				'conditions' => 'A sentence of checks, such as: visitor in and role is customer or price less 500. "and" binds first. The checks and their ways: ' . implode( ', ', $checks ) . '.',
				'per_device' => 'One value, or {"desktop": …, "tablet": …, "mobile": …}; an empty one takes the bigger screen’s.',
			),
		);
	} );
}

/** One line about an element. */
function zola_ai_element_line( array $element ): array {
	$short = static fn( array $tags ): array => array_map( static fn( string $tag ): string => '' === $tag ? 'page' : substr( $tag, 5 ), $tags );
	return array_filter( array(
		'title'    => $element['title'],
		'text'     => $element['content']['type'] ?? '',
		'holds'    => $element['container'] ? ( $element['children'] ? $short( $element['children'] ) : 'any element' ) : '',
		'only_in'  => $short( $element['parents'] ),
		'repeats'  => $element['loop'],
	) );
}

/** The options every element has, with where it lies: only one with a "place" of its own has none of these. */
function zola_ai_common_options( array $element ): array {
	return zola_builder_common_options( array( 'options' => array() ) + $element );
}

/** Everything about an element. */
function zola_ai_element_told( array $element ): array {
	$options = array();
	$common  = zola_ai_common_options( $element );
	foreach ( $element['options'] as $key => $field ) {
		// The keys a value per device is kept under are left out too: an app writes them as one.
		if ( ! isset( $field['device'] ) && $field['label'] !== ( $common[ $key ]['label'] ?? null ) ) {
			$options[ $key ] = zola_ai_option( $field );
		}
	}
	$start = $element['preset'];
	return zola_ai_element_line( $element ) + array_filter( array(
		'help'    => $element['help'],
		'options' => $options,
		'example' => $start ? zola_ai_example( $start ) : array(),
	) );
}

/** An option in a few words. */
function zola_ai_option( array $field ): array {
	$choices = $field['choices'] ?? array();
	return array_filter( array(
		'type'       => $field['type'] ?? 'text',
		'label'      => $field['label'] ?? '',
		'default'    => $field['default'] ?? '',
		'choices'    => $choices ? (object) $choices : '',
		'min'        => $field['min'] ?? '',
		'max'        => $field['max'] ?? '',
		'per_device' => ! empty( $field['responsive'] ),
		'gradient'   => ! empty( $field['gradient'] ),
		'only_when'  => empty( $field['needs'] ) ? '' : (object) $field['needs'],
	), static fn( $part ): bool => '' !== $part && false !== $part && array() !== $part );
}

/** What a new element starts as, in the form an app writes. */
function zola_ai_example( array $start ): array {
	return array_filter( array(
		'options'  => $start['atts'] ?? array(),
		'text'     => $start['content'] ?? '',
		'children' => zola_ai_show( zola_builder_sanitize_tree( $start['children'] ?? array() ) ),
	) );
}

function zola_ai_list_designs( array $in ): array|WP_Error {
	return zola_ai_in_english( static function () use ( $in ): array|WP_Error {
		$about  = zola_builder_design_groups();
		$groups = array();
		foreach ( zola_builder_designs( $in['group'] ?? '' ) as $name => $design ) {
			$part                       = $about[ $design['group'] ]['part'] ?? '';
			$groups[ $design['group'] ] = $groups[ $design['group'] ] ?? array( 'title' => $about[ $design['group'] ]['label'] ) + ( '' === $part ? array() : array( 'whole_part' => $part ) ) + array( 'designs' => array() );
			$groups[ $design['group'] ]['designs'][ $name ] = $design['title'];
		}
		return $groups ? array( 'groups' => $groups ) : zola_ai_problem( 'There is no such group. They are: ' . implode( ', ', array_keys( $about ) ) . '.' );
	} );
}

function zola_ai_get_design( array $in ): array|WP_Error {
	return zola_builder_in_language( zola_ai_locale( $in['language'] ?? '' ), static function () use ( $in ): array|WP_Error {
		$design = zola_builder_designs()[ $in['name'] ] ?? null;
		return $design
			? array( 'name' => $in['name'], 'title' => $design['title'], 'group' => $design['group'], 'elements' => zola_ai_show( zola_builder_sanitize_tree( $design['nodes'] ) ) )
			: zola_ai_problem( 'There is no design "' . $in['name'] . '". list_designs names them.' );
	} );
}

function zola_ai_list_icons( array $in ): array {
	$word  = strtolower( trim( $in['search'] ) );
	$names = array_merge( array_keys( zola_icon_set()['icons'] ), array_keys( zola_own_icons() ), array_keys( zola_icon_library()['icons'] ) );
	$found = array_values( array_unique( array_filter( $names, static fn( $name ): bool => str_contains( (string) $name, $word ) ) ) );
	return array( 'found' => count( $found ), 'icons' => array_slice( $found, 0, 80 ) );
}

/* ---------- writing ---------- */

/** Whether the person themself may post code. What they may do goes for what is on the page already. */
function zola_ai_person_may_post_code(): bool {
	$holds =& zola_ai_holds_code();
	$holds = false;
	$may   = current_user_can( 'unfiltered_html' );
	$holds = true;
	return $may;
}

/**
 * Elements an app sent as the content of a page.
 *
 * @param array  $sent   The elements.
 * @param string $locale The language of the page.
 * @param array  $before What the page holds now.
 * @return array{content: string, notes: string[]}|WP_Error
 */
function zola_ai_content( array $sent, string $locale, array $before = array() ): array|WP_Error {
	return zola_builder_in_language( $locale, static function () use ( $sent, $before ): array|WP_Error {
		$said = new Zola_Ai_Reader();
		return zola_ai_written( $said->read( $sent ), $before, $said );
	} );
}

/** Elements as the content of a page, or everything that is wrong with them. */
function zola_ai_written( array $nodes, array $before, Zola_Ai_Reader $said ): array|WP_Error {
	if ( $said->problems ) {
		return zola_ai_problem( 'Nothing was changed. ' . implode( ' ', array_unique( $said->problems ) ) );
	}
	return array( 'content' => zola_builder_serialize_tree( zola_ai_clean( $nodes, $before, $said ) ), 'notes' => array_values( array_unique( $said->notes ) ) );
}

/** What of the input goes into the post itself, or what is wrong with it. */
function zola_ai_post_fields( array $in, string $type ): array|WP_Error {
	$fields = array();
	if ( isset( $in['title'] ) ) {
		$fields['post_title'] = sanitize_text_field( $in['title'] );
	}
	if ( isset( $in['excerpt'] ) ) {
		$fields['post_excerpt'] = sanitize_textarea_field( $in['excerpt'] );
	}
	if ( isset( $in['slug'] ) ) {
		$fields['post_name'] = sanitize_title( $in['slug'] );
	}
	if ( isset( $in['status'] ) ) {
		if ( 'draft' !== $in['status'] && ! current_user_can( get_post_type_object( $type )->cap->publish_posts ) ) {
			return zola_ai_problem( 'The person this connection works for may not publish this. Leave it a draft.' );
		}
		$fields['post_status'] = $in['status'];
	}
	if ( isset( $in['template'] ) && 'page' === $type ) {
		if ( 'default' !== $in['template'] && ! isset( wp_get_theme()->get_page_templates( null, 'page' )[ $in['template'] ] ) ) {
			return zola_ai_problem( 'There is no page template "' . $in['template'] . '".' );
		}
		$fields['page_template'] = $in['template'];
	}
	if ( ! empty( $in['featured_image'] ) && ! wp_attachment_is_image( $in['featured_image'] ) ) {
		return zola_ai_problem( 'Number ' . $in['featured_image'] . ' is not a picture in the media library.' );
	}
	return $fields;
}

/**
 * Keep a post. Its content is clean already (zola_ai_clean()), and what a person
 * who may post code put there stays, so WordPress is kept from cleaning it again.
 */
function zola_ai_keep( array $fields ): int|WP_Error {
	if ( zola_ai_person_may_post_code() ) {
		kses_remove_filters();
	}
	$id = isset( $fields['ID'] ) ? wp_update_post( wp_slash( $fields ), true ) : wp_insert_post( wp_slash( $fields ), true );
	kses_init();
	return $id;
}

/** Keep what of the input is not part of the post itself. */
function zola_ai_keep_more( int $id, array $in ): void {
	$type = get_post_type( $id );
	if ( isset( $in['featured_image'] ) && post_type_supports( $type, 'thumbnail' ) ) {
		$in['featured_image'] ? set_post_thumbnail( $id, $in['featured_image'] ) : delete_post_thumbnail( $id );
	}
	foreach ( 'post' === $type ? array( 'categories' => 'category', 'tags' => 'post_tag' ) : array() as $key => $taxonomy ) {
		if ( isset( $in[ $key ] ) ) {
			wp_set_object_terms( $id, zola_ai_terms( $in[ $key ], $taxonomy ), $taxonomy );
		}
	}
	if ( isset( $in['header'] ) && in_array( $type, zola_page_header_types(), true ) ) {
		zola_page_header_store( $id, 'auto' === $in['header'] ? '' : $in['header'], (string) get_post_meta( $id, '_zola_header_text', true ) );
	}
	if ( isset( $in['popup'] ) && 'zola_popup' === $type ) {
		update_post_meta( $id, '_zola_popup', zola_popup_clean( $in['popup'] + zola_popup_settings( $id ) ) );
	}
}

/** Terms by name. A new one is made when the person may make them. */
function zola_ai_terms( array $names, string $taxonomy ): array {
	$ids = array();
	foreach ( array_filter( array_map( 'sanitize_text_field', $names ) ) as $name ) {
		$term = term_exists( $name, $taxonomy );
		if ( ! $term && current_user_can( get_taxonomy( $taxonomy )->cap->manage_terms ) ) {
			$term = wp_insert_term( $name, $taxonomy );
		}
		if ( is_array( $term ) ) {
			$ids[] = (int) $term['term_id'];
		}
	}
	return $ids;
}

/** What an app is told after a change. */
function zola_ai_changed( int $id, array $notes = array() ): array {
	$post = get_post( $id );
	return zola_ai_line( $post ) + array( 'hash' => zola_builder_content_hash( $post ), 'edit' => zola_builder_launch_url( $id ) ) + ( $notes ? array( 'not_used' => $notes ) : array() );
}

function zola_ai_create_content( array $in ): array|WP_Error {
	$type = ZOLA_AI_TYPES[ $in['type'] ?? 'page' ];
	if ( ! current_user_can( get_post_type_object( $type )->cap->create_posts ) ) {
		return zola_ai_problem( 'The person this connection works for may not make this.' );
	}
	$language = $in['language'] ?? '';
	if ( '' !== $language && zola_ai_languages() && ! isset( zola_ai_languages()[ $language ] ) ) {
		return zola_ai_problem( 'The site’s languages are: ' . implode( ', ', array_keys( zola_ai_languages() ) ) . '.' );
	}
	$fields = zola_ai_post_fields( $in + array( 'status' => 'draft' ), $type );
	$made   = is_wp_error( $fields ) ? $fields : zola_ai_content( $in['elements'], zola_ai_locale( $language ) );
	if ( is_wp_error( $made ) ) {
		return $made;
	}
	$fields += array( 'post_type' => $type, 'post_content' => $made['content'] ) + ( 'page' === $type ? array( 'page_template' => 'templates/template-full-width.php' ) : array() );
	$id      = zola_ai_keep( $fields );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	if ( function_exists( 'pll_set_post_language' ) && pll_is_translated_post_type( $type ) ) {
		pll_set_post_language( $id, '' === $language ? (string) pll_default_language() : $language );
	}
	zola_ai_keep_more( $id, $in );
	return zola_ai_changed( $id, $made['notes'] );
}

/** Whether a page is still as the app read it; else what to do. */
function zola_ai_same( WP_Post $post, string $hash ): ?WP_Error {
	return hash_equals( zola_builder_content_hash( $post ), $hash ) ? null : zola_ai_problem( 'The page is not as you read it: someone changed it, or the hash is missing. Call get_content again and work from that.' );
}

function zola_ai_update_content( array $in ): array|WP_Error {
	$post   = zola_ai_post( $in['id'] );
	$fields = is_wp_error( $post ) ? $post : zola_ai_post_fields( $in, $post->post_type );
	if ( is_wp_error( $fields ) ) {
		return $fields;
	}
	$notes = array();
	if ( isset( $in['elements'] ) ) {
		$locale = zola_builder_content_locale( $post->ID );
		$before = zola_builder_in_language( $locale, static fn(): array => zola_builder_parse_content( $post->post_content ) );
		$made   = zola_ai_same( $post, $in['hash'] ?? '' ) ?? zola_ai_content( $in['elements'], $locale, $before );
		if ( is_wp_error( $made ) ) {
			return $made;
		}
		$fields['post_content'] = $made['content'];
		$notes                  = $made['notes'];
	}
	$id = $fields ? zola_ai_keep( array( 'ID' => $post->ID ) + $fields ) : $post->ID;
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	zola_ai_keep_more( $id, $in );
	return zola_ai_changed( $id, $notes );
}

function zola_ai_edit_elements( array $in ): array|WP_Error {
	$post = zola_ai_post( $in['id'] );
	$no   = is_wp_error( $post ) ? $post : zola_ai_same( $post, $in['hash'] );
	if ( $no ) {
		return $no;
	}
	$made = zola_builder_in_language( zola_builder_content_locale( $post->ID ), static function () use ( $post, $in ): array|WP_Error {
		$before = zola_builder_parse_content( $post->post_content );
		$said   = new Zola_Ai_Reader();
		$page   = array( 'tag' => '', 'children' => zola_ai_with_paths( $before ) );
		foreach ( $in['changes'] as $place => $change ) {
			$wrong = zola_ai_change( $page, $change, $said );
			if ( '' !== $wrong ) {
				$said->problems[] = 'Change ' . ( $place + 1 ) . ': ' . $wrong;
			}
		}
		return zola_ai_written( $page['children'], $before, $said );
	} );
	$id = is_wp_error( $made ) ? $made : zola_ai_keep( array( 'ID' => $post->ID, 'post_content' => $made['content'] ) );
	return is_wp_error( $id ) ? $id : zola_ai_changed( $id, $made['notes'] );
}

/** The elements of a page with the path of each on it, so a change still finds its element after others moved. */
function zola_ai_with_paths( array $nodes, string $at = '' ): array {
	foreach ( $nodes as $place => $node ) {
		$path                         = ltrim( $at . '/' . $place, '/' );
		$nodes[ $place ]['path']     = $path;
		$nodes[ $place ]['children'] = zola_ai_with_paths( $node['children'], $path );
	}
	return $nodes;
}

/** Give the element with a path to a function, with the element it is in and its place there. False when it is not on the page. */
function zola_ai_at( array &$parent, string $path, callable $run ): bool {
	foreach ( $parent['children'] as $place => &$node ) {
		if ( ( $node['path'] ?? null ) === $path ) {
			$run( $node, $parent, $place );
			return true;
		}
		if ( zola_ai_at( $node, $path, $run ) ) {
			return true;
		}
	}
	return false;
}

/** Make one change to a page. Returns what is wrong, or ''. */
function zola_ai_change( array &$page, array $change, Zola_Ai_Reader $said ): string {
	$do   = $change['do'] ?? '';
	$path = is_scalar( $change['path'] ?? null ) ? (string) $change['path'] : '';
	$gone = 'there is no element with the path "' . $path . '" on the page.';
	$sent = is_array( $change['elements'] ?? null ) ? $change['elements'] : array();
	switch ( $do ) {
		case 'set':
			return zola_ai_at( $page, $path, static fn( array &$node ) => zola_ai_set( $node, $change, $said ) ) ? '' : $gone;
		case 'remove':
		case 'replace':
			$put = static function ( array &$node, array &$parent, int $place ) use ( $sent, $said, $do ): void {
				array_splice( $parent['children'], $place, 1, 'replace' === $do ? $said->read( $sent, $parent['tag'] ) : array() );
			};
			return zola_ai_at( $page, $path, $put ) ? '' : $gone;
		case 'add':
			return $sent ? zola_ai_put( $page, $change, static fn( string $parent ): array => $said->read( $sent, $parent ) ) : 'elements are missing.';
		case 'move':
			$moved = null;
			$take  = static function ( array &$node, array &$parent, int $place ) use ( &$moved ): void {
				$moved = $node;
				array_splice( $parent['children'], $place, 1 );
			};
			if ( ! zola_ai_at( $page, $path, $take ) ) {
				return $gone;
			}
			return zola_ai_put( $page, $change, static function ( string $parent ) use ( $moved, $said ): array {
				if ( '' !== $moved['tag'] ) {
					$said->check_place( $moved['tag'], $parent );
				}
				return array( $moved );
			} );
	}
	return 'do is one of set, add, replace, move and remove.';
}

/** Change options and words of an element. */
function zola_ai_set( array &$node, array $change, Zola_Ai_Reader $said ): void {
	if ( '' === $node['tag'] ) {
		$node['content'] = is_string( $change['html'] ?? null ) ? $change['html'] : $node['content'];
		return;
	}
	$options = is_array( $change['options'] ?? null ) ? $change['options'] : array();
	foreach ( $options as $key => $value ) {
		if ( null === $value ) {
			unset( $node['atts'][ $key ], $node['atts'][ $key . '_t' ], $node['atts'][ $key . '_m' ], $options[ $key ] );
		}
	}
	$node['atts'] = $said->options( $node['tag'], $options ) + $node['atts'];
	if ( isset( $change['text'] ) && is_scalar( $change['text'] ) ) {
		if ( zola_builder_get_element( $node['tag'] )['content'] ) {
			$node['content'] = (string) $change['text'];
		} else {
			$said->notes[] = substr( $node['tag'], 5 ) . ': it has no text of its own; use its options.';
		}
	}
}

/** Put elements where a change says: into, before or after a path. Returns what is wrong, or ''. */
function zola_ai_put( array &$page, array $change, callable $elements ): string {
	foreach ( array( 'into', 'before', 'after' ) as $way ) {
		if ( ! isset( $change[ $way ] ) || ! is_scalar( $change[ $way ] ) ) {
			continue;
		}
		$path = (string) $change[ $way ];
		if ( 'into' === $way && '' === $path ) {
			$page['children'] = array_merge( $page['children'], $elements( '' ) );
			return '';
		}
		$wrong = '';
		$put   = static function ( array &$node, array &$parent, int $place ) use ( $way, $elements, &$wrong ): void {
			if ( 'into' !== $way ) {
				array_splice( $parent['children'], 'after' === $way ? $place + 1 : $place, 0, $elements( $parent['tag'] ) );
			} elseif ( zola_builder_get_element( $node['tag'] )['container'] ?? false ) {
				$node['children'] = array_merge( $node['children'], $elements( $node['tag'] ) );
			} else {
				$wrong = 'the element there cannot hold others.';
			}
		};
		return zola_ai_at( $page, $path, $put ) ? $wrong : 'there is no element with the path "' . $path . '" on the page, or it is the one being moved.';
	}
	return 'say where: into, before or after a path.';
}

function zola_ai_delete_content( array $in ): array|WP_Error {
	$post = zola_ai_post( $in['id'] );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	if ( ! current_user_can( 'delete_post', $post->ID ) ) {
		return zola_ai_problem( 'The person this connection works for may not delete this.' );
	}
	if ( ! EMPTY_TRASH_DAYS ) {
		return zola_ai_problem( 'This site has no trash, so this would be gone for good. A person has to do it in WordPress.' );
	}
	$used = array_filter( array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ), (int) get_option( 'wp_page_for_privacy_policy' ) ) );
	$shop = function_exists( 'wc_get_page_id' ) ? array_map( 'wc_get_page_id', array( 'shop', 'cart', 'checkout', 'myaccount' ) ) : array();
	if ( in_array( $post->ID, array_merge( $used, $shop ), true ) || ( 'wp_block' === $post->post_type && '' !== zola_site_template_slot_of( $post->ID ) ) ) {
		return zola_ai_problem( 'The site uses this as its homepage, posts page, privacy policy, a page of the shop or one of its templates. Put something else in its place first.' );
	}
	$line = zola_ai_line( $post );
	return wp_trash_post( $post->ID ) ? array( 'status' => 'trash' ) + $line : zola_ai_problem( 'WordPress could not move it to the trash.' );
}
