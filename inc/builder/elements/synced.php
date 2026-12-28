<?php
/**
 * Zola Builder element: Synced Block.
 *
 * Shows a saved Block. The Block is changed in one place and every page that
 * shows it follows; the page itself keeps only the Block's id.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Synced Block element. */
function zola_builder_register_synced_element(): void {
	zola_builder_register_element( 'zola_synced', array(
		'title'   => __( 'Synced Block', 'zola' ),
		'icon'    => 'refresh',
		'group'   => 'layout',
		'help'    => __( 'Shows one of your saved Blocks. Change the Block once and every page that shows it follows.', 'zola' ),
		'options' => array(
			'block' => array( 'type' => 'block', 'label' => __( 'Block', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_synced',
	) );
}
add_action( 'init', 'zola_builder_register_synced_element', 9 );

function zola_builder_render_synced( array $atts ): string {
	$id = zola_resolve_block_id( $atts['block'] );
	if ( ! $id ) {
		return zola_builder_dynamic_placeholder( 'zola-el-synced', '' === $atts['block'] ? __( 'Choose a Block in the options.', 'zola' ) : __( 'This Block is not published, so visitors do not see it.', 'zola' ) );
	}
	// WordPress stops a Block that shows itself.
	$html = do_blocks( '<!-- wp:block {"ref":' . $id . '} /-->' );
	if ( '' === trim( $html ) ) {
		return zola_builder_dynamic_placeholder( 'zola-el-synced', __( 'This Block is still empty.', 'zola' ) );
	}
	return '<div class="zola-el-synced' . ( zola_builder_block_is_wide( $id ) ? ' alignfull' : '' ) . '">' . $html . '</div>';
}

/** Whether a Block has sections of its own, which take the full width of the page. */
function zola_builder_block_is_wide( int $id ): bool {
	foreach ( zola_builder_parse_content( (string) get_post_field( 'post_content', $id ) ) as $node ) {
		if ( 'zola_section' === $node['tag'] || ( '' === $node['tag'] && str_contains( $node['content'], '"align":"full"' ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Some stored content with the content of the Blocks it shows after each
 * Synced Block, for whatever asks what a page holds: its elements, its words,
 * its pictures.
 *
 * @param int[] $inside The Blocks this content is in, so one that shows itself ends here.
 */
function zola_builder_with_synced( string $content, array $inside = array() ): string {
	if ( ! str_contains( $content, 'synced' ) ) {
		return $content;
	}
	return (string) preg_replace_callback(
		'~<!--\s+wp:zola/synced\s+(\{.*?\})\s+/-->|\[zola_synced\s[^\]]*?\bblock="(\d+)"[^\]]*\](?:\[/zola_synced\])?~s',
		static function ( array $found ) use ( $inside ): string {
			$options = '' === $found[1] ? array( 'block' => $found[2] ) : json_decode( $found[1], true );
			$id      = zola_resolve_block_id( (string) ( $options['block'] ?? '' ) );
			return $found[0] . ( $id && ! in_array( $id, $inside, true ) ? "\n" . zola_builder_with_synced( (string) get_post_field( 'post_content', $id ), array_merge( $inside, array( $id ) ) ) : '' );
		},
		$content
	);
}

/* ---------- in the editor ---------- */

/** Whether the current user may make a Block that pages show at once. */
function zola_builder_user_can_sync(): bool {
	return zola_builder_user_can_create( 'wp_block' ) && current_user_can( get_post_type_object( 'wp_block' )->cap->publish_posts );
}

/** One Block as the editor lists it. */
function zola_builder_block_for_ui( WP_Post $block ): array {
	$title = trim( html_entity_decode( get_the_title( $block ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	return array(
		'id'    => $block->ID,
		'title' => '' === $title ? __( '(no title)', 'zola' ) : $title,
		'url'   => zola_builder_user_can_edit( $block->ID ) ? zola_builder_launch_url( $block->ID ) : '',
		'draft' => 'publish' !== $block->post_status,
		'wide'  => zola_builder_block_is_wide( $block->ID ),
	);
}

/** The Blocks a page can show: not the one being edited, and none that stands in for a part of the site. */
function zola_builder_blocks_for_ui( WP_Post $current ): array {
	$blocks = get_posts( array(
		'post_type'        => 'wp_block',
		'post_status'      => array( 'publish', 'draft', 'pending' ),
		'numberposts'      => 200,
		'orderby'          => 'title',
		'order'            => 'ASC',
		'exclude'          => array( $current->ID ),
		'suppress_filters' => false,
	) + zola_builder_list_language( $current, '' ) );
	$blocks = array_filter( $blocks, static fn( WP_Post $block ): bool => null === zola_site_template_use_of( $block->ID ) && current_user_can( 'read_post', $block->ID ) );
	return array_values( array_map( 'zola_builder_block_for_ui', $blocks ) );
}

/** The routes that make a Block of an element, and give the elements of a Block to go on with as ordinary ones. */
function zola_builder_register_synced_routes(): void {
	register_rest_route( 'zola/v1', '/builder/blocks', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zola_builder_rest_make_block',
		'permission_callback' => 'zola_builder_user_can_sync',
		'args'                => array(
			'title' => array( 'type' => 'string', 'required' => true, 'maxLength' => 200 ),
			'node'  => array( 'type' => 'object', 'required' => true ),
			// The page it was made on: the Block is in its language.
			'post'  => array( 'type' => 'integer', 'default' => 0, 'minimum' => 0 ),
		),
	) );
	register_rest_route( 'zola/v1', '/builder/blocks/(?P<id>\d+)/tree', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zola_builder_rest_block_tree',
		'permission_callback' => static fn( WP_REST_Request $request ): bool => 'wp_block' === get_post_type( (int) $request['id'] ) && current_user_can( 'edit_posts' ) && current_user_can( 'read_post', (int) $request['id'] ),
	) );
}
add_action( 'rest_api_init', 'zola_builder_register_synced_routes' );

/** Keep an element, with everything in it, as a published Block. */
function zola_builder_rest_make_block( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$title   = trim( sanitize_text_field( (string) $request['title'] ) );
	$content = zola_builder_in_language( zola_builder_content_locale( (int) $request['post'] ), static fn(): string => zola_builder_serialize_tree( zola_builder_sanitize_tree( array( $request['node'] ) ) ) );
	if ( '' === $title || '' === $content ) {
		return new WP_Error( 'zola_builder_block', __( 'Only a builder element with a name can be saved.', 'zola' ), array( 'status' => 400 ) );
	}
	$language = zola_builder_user_can_edit( (int) $request['post'] ) ? zola_builder_post_language( (int) $request['post'] ) : '';
	$id       = zola_builder_create( 'wp_block', $title, $content, $language, 'publish' );
	return is_wp_error( $id ) ? $id : new WP_REST_Response( zola_builder_block_for_ui( get_post( $id ) ), 201 );
}

/** The elements of a Block, as the page would hold them. */
function zola_builder_rest_block_tree( WP_REST_Request $request ): WP_REST_Response {
	// The one a page in this language shows.
	$id = zola_resolve_block_id( (string) $request['id'] );
	$id = $id ? $id : (int) $request['id'];
	return new WP_REST_Response( array(
		'tree' => zola_builder_in_language( zola_builder_content_locale( $id ), static fn(): array => zola_builder_sanitize_tree( zola_builder_parse_content( (string) get_post_field( 'post_content', $id ) ) ) ),
	) );
}
