<?php
/**
 * Zola Builder — elements saved for reuse: posts of a private type, stored
 * like page content.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZOLA_BUILDER_TEMPLATE_TYPE = 'zola_template';

/** Register the private type that holds saved elements. */
function zola_builder_register_template_type(): void {
	register_post_type( ZOLA_BUILDER_TEMPLATE_TYPE, array(
		'label'        => __( 'Builder templates', 'zola' ),
		'public'       => false,
		'map_meta_cap' => true,
		'supports'     => array( 'title', 'editor' ),
	) );
}
add_action( 'init', 'zola_builder_register_template_type' );

/** One saved element as the editor needs it, or null when it is empty. */
function zola_builder_saved_item( WP_Post $post ): ?array {
	$tree = zola_builder_sanitize_tree( zola_builder_parse_content( $post->post_content ) );
	if ( ! $tree || '' === $tree[0]['tag'] ) {
		return null;
	}
	return array(
		'id'        => $post->ID,
		'title'     => html_entity_decode( $post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'tree'      => $tree[0],
		'canDelete' => current_user_can( 'delete_post', $post->ID ),
	);
}

/** Every saved element, by name. */
function zola_builder_saved_items(): array {
	$posts = get_posts( array(
		'post_type'   => ZOLA_BUILDER_TEMPLATE_TYPE,
		'numberposts' => 200,
		'orderby'     => 'title',
		'order'       => 'ASC',
	) );
	return array_values( array_filter( array_map( 'zola_builder_saved_item', $posts ) ) );
}

/** Register the routes that save and delete them. */
function zola_builder_register_template_routes(): void {
	register_rest_route( 'zola/v1', '/builder-templates', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => static fn(): bool => current_user_can( 'publish_posts' ),
		'callback'            => 'zola_builder_rest_save_template',
		'args'                => array(
			'title' => array( 'type' => 'string', 'required' => true ),
			'node'  => array( 'type' => 'object', 'required' => true ),
			// The page it was made on: its language is the one the default texts are in.
			'post'  => array( 'type' => 'integer', 'default' => 0, 'minimum' => 0 ),
		),
	) );
	register_rest_route( 'zola/v1', '/builder-templates/(?P<id>\d+)/delete', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => static fn( WP_REST_Request $request ): bool => ZOLA_BUILDER_TEMPLATE_TYPE === get_post_type( (int) $request['id'] ) && current_user_can( 'delete_post', (int) $request['id'] ),
		'callback'            => static fn( WP_REST_Request $request ): WP_REST_Response => new WP_REST_Response( array( 'deleted' => (bool) wp_delete_post( (int) $request['id'], true ) ) ),
	) );
}
add_action( 'rest_api_init', 'zola_builder_register_template_routes' );

/** Save one element with everything in it. */
function zola_builder_rest_save_template( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	return zola_builder_in_language( zola_builder_content_locale( (int) $request['post'] ), static fn() => zola_builder_store_template( $request ) );
}

function zola_builder_store_template( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$title = sanitize_text_field( $request['title'] );
	$tree  = zola_builder_sanitize_tree( array( $request['node'] ) );
	if ( '' === $title || ! $tree || '' === $tree[0]['tag'] ) {
		return new WP_Error( 'zola_builder_template', __( 'Only a builder element with a name can be saved.', 'zola' ), array( 'status' => 400 ) );
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => ZOLA_BUILDER_TEMPLATE_TYPE,
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_content' => zola_builder_serialize_tree( $tree ),
	) ), true );
	if ( is_wp_error( $id ) ) {
		$id->add_data( array( 'status' => 500 ) );
		return $id;
	}
	return new WP_REST_Response( zola_builder_saved_item( get_post( $id ) ) );
}
