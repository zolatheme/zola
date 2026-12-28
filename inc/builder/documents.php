<?php
/**
 * Zola Builder: making and publishing what the editor edits. New pages, posts and
 * Blocks from the document menu, the Save draft and Publish buttons, the page
 * used as the homepage, and the site's templates (inc/builder/site-templates.php):
 * making one, choosing a Block for one, and going back to the theme's own.
 *
 * A template made here starts as a draft with a design in it. Visitors
 * keep seeing the theme's own part until it is published.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- status ---------- */

/** The statuses the Publish button is offered for. A private or scheduled post is left as its author set it. */
function zola_builder_unpublished(): array {
	return array( 'auto-draft', 'draft', 'pending' );
}

/** Whether the current user may publish this. */
function zola_builder_user_can_publish( WP_Post $post ): bool {
	$type = get_post_type_object( $post->post_type );
	return $type && current_user_can( $type->cap->publish_posts );
}

/** Whether the current user may make a new page, post or Block. */
function zola_builder_user_can_create( string $type ): bool {
	$object = in_array( $type, array( 'page', 'post', 'wp_block' ), true ) ? get_post_type_object( $type ) : null;
	return $object && current_user_can( $object->cap->create_posts );
}

/** Where a page or post is seen: its address, or its preview while it is not published. '' for what has no page of its own. */
function zola_builder_view_url( WP_Post $post ): string {
	if ( in_array( $post->post_type, zola_builder_canvas_types(), true ) ) {
		return '';
	}
	return (string) ( 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post ) );
}

/** What the top bar needs to know: whether it is published, whether the user may publish it, and where to see it. */
function zola_builder_status_for_ui( WP_Post $post ): array {
	$open = in_array( $post->post_status, zola_builder_unpublished(), true );
	return array(
		'published'  => ! $open,
		'canPublish' => $open && zola_builder_user_can_publish( $post ),
		'viewUrl'    => zola_builder_view_url( $post ),
	);
}

/* ---------- the homepage ---------- */

/** The page to name in the site's settings for this one: with Polylang the one in the main language, which stands for its translations. */
function zola_builder_front_candidate( WP_Post $post ): int {
	$main = function_exists( 'pll_default_language' ) && function_exists( 'pll_get_post' ) ? absint( pll_get_post( $post->ID, pll_default_language() ) ) : 0;
	return $main ? $main : $post->ID;
}

/** For the page settings: whether this page is the homepage and which one is; null for someone who may not choose it. */
function zola_builder_front_for_ui( WP_Post $post ): ?array {
	if ( 'page' !== $post->post_type || ! current_user_can( 'manage_options' ) ) {
		return null;
	}
	$front = 'page' === get_option( 'show_on_front' ) ? absint( get_option( 'page_on_front' ) ) : 0;
	return array(
		'is'  => $front > 0 && zola_builder_front_candidate( $post ) === $front,
		'now' => $front ? html_entity_decode( get_the_title( $front ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '',
	);
}

/** Make a published page the homepage. */
function zola_builder_rest_front( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$post = get_post( zola_builder_front_candidate( get_post( (int) $request['id'] ) ) );
	if ( ! $post || 'page' !== $post->post_type || 'publish' !== $post->post_status ) {
		return new WP_Error( 'zola_builder_front', __( 'Publish the page first. Then it can be the homepage.', 'zola' ), array( 'status' => 400 ) );
	}
	if ( (int) get_option( 'page_for_posts' ) === $post->ID ) {
		update_option( 'page_for_posts', 0 );
	}
	update_option( 'page_on_front', $post->ID );
	update_option( 'show_on_front', 'page' );
	zola_site_templates_changed();
	return new WP_REST_Response( array( 'front' => zola_builder_front_for_ui( $post ) ) );
}

/* ---------- new pages, posts and Blocks ---------- */

/**
 * Make a page, a post or a Block and give back its id. Pages start on the full-width template,
 * where the builder has the whole page to itself.
 *
 * @param string $type     page, post or wp_block.
 * @param string $title    Its title.
 * @param string $content  What it starts with.
 * @param string $language Its language, for Polylang.
 * @param string $status   A draft, unless it is shown at once.
 */
function zola_builder_create( string $type, string $title, string $content = '', string $language = '', string $status = 'draft' ): int|WP_Error {
	$new = array( 'post_type' => $type, 'post_status' => $status, 'post_title' => $title, 'post_content' => $content );
	if ( 'page' === $type ) {
		$new['page_template'] = 'templates/template-full-width.php';
	}
	$id = wp_insert_post( wp_slash( $new ), true );
	if ( ! is_wp_error( $id ) && '' !== $language && function_exists( 'pll_set_post_language' ) && pll_is_translated_post_type( $type ) ) {
		pll_set_post_language( $id, $language );
	}
	return $id;
}

/** Make a page, a post or a Block from the document menu, in the language of what is open. */
function zola_builder_rest_new( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$title = trim( sanitize_text_field( (string) $request['title'] ) );
	if ( '' === $title ) {
		return new WP_Error( 'zola_builder_title', __( 'Give it a title first.', 'zola' ), array( 'status' => 400 ) );
	}
	$language = zola_builder_user_can_edit( (int) $request['from'] ) ? zola_builder_post_language( (int) $request['from'] ) : '';
	$id       = zola_builder_create( (string) $request['type'], $title, '', $language );
	return is_wp_error( $id ) ? $id : new WP_REST_Response( array( 'url' => zola_builder_launch_url( $id ) ), 201 );
}

/* ---------- templates ---------- */

/** What a template can be made for, by name: "Shoes" for term-12. */
function zola_builder_target_title( string $target ): string {
	list( $kind, $id ) = explode( '-', $target );
	$term = 'term' === $kind ? get_term( (int) $id ) : null;
	$name = 'term' === $kind ? ( $term instanceof WP_Term ? $term->name : '' ) : get_the_title( (int) $id );
	return '' === $name ? '#' . $id : html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/** Whether a part can have a template for this: the term or the item exists and is of the kind the part takes. */
function zola_builder_target_valid( string $slot, string $target ): bool {
	$info = zola_site_template_slots()[ $slot ] ?? array();
	if ( ! preg_match( '~^(term|item)-(\d+)$~', $target, $found ) ) {
		return false;
	}
	if ( 'term' === $found[1] ) {
		return isset( $info['terms'] ) && get_term( (int) $found[2], $info['terms'] ) instanceof WP_Term;
	}
	return isset( $info['items'] ) && get_post_type( (int) $found[2] ) === $info['items'];
}

/**
 * Categories, posts and products with these words in the name, for a template of their own.
 *
 * @return array<int, array{target: string, title: string, kind: string}>
 */
function zola_builder_find_targets( string $slot, string $search ): array {
	$info  = zola_site_template_slots()[ $slot ] ?? array();
	$items = array();
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return $items;
	}
	if ( isset( $info['terms'] ) ) {
		$terms = get_terms( array( 'taxonomy' => $info['terms'], 'name__like' => $search, 'hide_empty' => false, 'number' => 10, 'lang' => '' ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$items[] = array( 'target' => 'term-' . $term->term_id, 'title' => html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'kind' => __( 'Category', 'zola' ) );
		}
	}
	if ( isset( $info['items'] ) ) {
		$kind = get_post_type_object( $info['items'] )->labels->singular_name;
		foreach ( get_posts( array( 'post_type' => $info['items'], 'post_status' => 'publish', 'numberposts' => 10, 'suppress_filters' => false, 'lang' => '' ) + zola_builder_title_search( $search ) ) as $post ) {
			$items[] = array( 'target' => 'item-' . $post->ID, 'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'kind' => $kind );
		}
	}
	return $items;
}

/** What a new template of a part starts with: a working layout to change, one of the designs when the library has some for the part. */
function zola_builder_template_start( string $slot ): array {
	$design = array( 'header' => 'header-classic', 'footer' => 'footer-columns', '404' => '404-search', 'cookie' => 'cookie-bar', 'age' => 'age-box', 'product' => 'product-classic', 'quickview' => 'quickview-classic' )[ $slot ] ?? '';
	if ( '' !== $design ) {
		return zola_builder_designs( $slot )[ $design ]['nodes'] ?? array();
	}
	$title = zola_builder_part( 'archive_title', array( 'mb' => '32px' ) );
	switch ( $slot ) {
		case 'single':
			return array(
				zola_builder_part( 'section', array( 'width' => 'content' ), array(
					zola_builder_part( 'breadcrumbs' ),
					zola_builder_part( 'post_terms' ),
					zola_builder_part( 'post_title', array( 'level' => '1', 'link' => '' ) ),
					zola_builder_part( 'flex', array( 'gap' => '16px' ), array( zola_builder_part( 'post_author' ), zola_builder_part( 'post_date' ) ) ),
					zola_builder_part( 'image', array( 'source' => 'featured', 'radius' => '12px' ) ),
					zola_builder_part( 'post_content' ),
					zola_builder_part( 'share' ),
				) ),
			);
		case 'archive':
			return array( zola_builder_part( 'section', array(), array( $title, zola_builder_part( 'query', array( 'source' => 'main', 'pagination' => 'numbers' ), zola_builder_part_inside( 'query' ) ) ) ) );
		case 'search':
			return array( zola_builder_part( 'section', array(), array( $title, zola_builder_part( 'search_form', array( 'mb' => '32px' ) ), zola_builder_part( 'query', array( 'source' => 'main', 'pagination' => 'numbers' ), zola_builder_part_inside( 'query' ) ) ) ) );
		case 'shop':
			return array( zola_builder_part( 'section', array(), array( $title, zola_builder_part( 'products_query', array( 'source' => 'main', 'pagination' => 'numbers' ), zola_builder_part_inside( 'products_query' ) ) ) ) );
	}
	return array();
}

/** Put a Block in a part's place, for a target or for all of it; 0 goes back to the theme's own. */
function zola_builder_template_set( string $slot, string $target, int $block_id ): void {
	if ( '' === $target ) {
		$setting = zola_site_template_setting( $slot );
		$block_id ? set_theme_mod( $setting, $block_id ) : remove_theme_mod( $setting );
	} else {
		$rules = get_theme_mod( 'zola_template_rules', array() );
		$rules = is_array( $rules ) ? $rules : array();
		if ( $block_id ) {
			$rules[ $slot ][ $target ] = $block_id;
		} else {
			unset( $rules[ $slot ][ $target ] );
		}
		$rules = array_filter( $rules );
		$rules ? set_theme_mod( 'zola_template_rules', $rules ) : remove_theme_mod( 'zola_template_rules' );
	}
	zola_site_templates_changed();
}

/**
 * Make a template for a part of the site: a draft Block with a layout to start
 * from, in the site's main language, put in the part's place.
 */
function zola_builder_template_make( string $slot, string $target = '' ): int|WP_Error {
	$label   = zola_site_template_slots()[ $slot ]['label'];
	$content = zola_builder_in_language( zola_builder_site_locale(), static fn(): string => zola_builder_serialize_tree( zola_builder_sanitize_tree( zola_builder_template_start( $slot ) ) ) );
	$id      = zola_builder_create( 'wp_block', '' === $target ? $label : $label . ': ' . zola_builder_target_title( $target ), $content, function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '' );
	if ( ! is_wp_error( $id ) ) {
		zola_builder_template_set( $slot, $target, $id );
	}
	return $id;
}

/** What opens the designs library in the editor, for a part of the site that has designs to choose from; else ''. */
function zola_builder_design_hash( string $slot ): string {
	return zola_builder_designs( $slot ) ? '#designs' : '';
}

/** Make, choose or stop using a template, and give back the parts as they are now. */
function zola_builder_rest_template( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$slot   = (string) $request['slot'];
	$target = (string) $request['target'];
	$wrong  = new WP_Error( 'zola_builder_template', __( 'This template cannot be used there.', 'zola' ), array( 'status' => 400 ) );
	if ( ! isset( zola_site_template_slots()[ $slot ] ) || ( '' !== $target && ! zola_builder_target_valid( $slot, $target ) ) ) {
		return $wrong;
	}
	$url = '';
	switch ( $request['do'] ) {
		case 'make':
			if ( ! zola_builder_user_can_create( 'wp_block' ) ) {
				return new WP_Error( 'zola_builder_template', __( 'You are not allowed to make Blocks.', 'zola' ), array( 'status' => 403 ) );
			}
			// One that is there already is opened, not replaced by an empty new one.
			$there = '' === $target ? absint( get_theme_mod( zola_site_template_setting( $slot ), 0 ) ) : ( zola_site_template_rules( $slot )[ $target ] ?? 0 );
			$ready = $there && zola_builder_user_can_edit( $there );
			$id    = $ready ? $there : zola_builder_template_make( $slot, $target );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$url = zola_builder_launch_url( $id ) . ( $ready ? '' : zola_builder_design_hash( $slot ) );
			break;
		case 'use':
			if ( 'wp_block' !== get_post_type( (int) $request['block'] ) || ! zola_builder_user_can_edit( (int) $request['block'] ) ) {
				return $wrong;
			}
			zola_builder_template_set( $slot, $target, (int) $request['block'] );
			break;
		default:
			zola_builder_template_set( $slot, $target, 0 );
	}
	$from = get_post( (int) $request['from'] );
	return new WP_REST_Response( array( 'url' => $url, 'parts' => $from ? zola_builder_template_parts( $from ) : array() ) );
}

/* ---------- routes ---------- */

/** The routes for all of these. */
function zola_builder_register_document_routes(): void {
	$from = array( 'type' => 'integer', 'default' => 0, 'minimum' => 0 );
	register_rest_route( 'zola/v1', '/builder/new', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zola_builder_rest_new',
		'permission_callback' => static fn( WP_REST_Request $request ): bool => zola_builder_user_can_create( (string) $request['type'] ),
		'args'                => array(
			'type'  => array( 'type' => 'string', 'enum' => array( 'page', 'post', 'wp_block' ), 'required' => true ),
			'title' => array( 'type' => 'string', 'required' => true, 'maxLength' => 200 ),
			'from'  => $from,
		),
	) );
	register_rest_route( 'zola/v1', '/builder/templates', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zola_builder_rest_template',
		'permission_callback' => static fn(): bool => current_user_can( 'edit_theme_options' ),
		'args'                => array(
			'do'     => array( 'type' => 'string', 'enum' => array( 'make', 'use', 'stop' ), 'required' => true ),
			'slot'   => array( 'type' => 'string', 'required' => true ),
			'target' => array( 'type' => 'string', 'default' => '' ),
			'block'  => $from,
			'from'   => $from,
		),
	) );
	register_rest_route( 'zola/v1', '/builder/(?P<id>\d+)/front', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zola_builder_rest_front',
		'permission_callback' => static fn( WP_REST_Request $request ): bool => current_user_can( 'manage_options' ) && zola_builder_user_can_edit( (int) $request['id'] ),
	) );
}
add_action( 'rest_api_init', 'zola_builder_register_document_routes' );
