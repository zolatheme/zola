<?php
/**
 * Zola Builder — the editable preview page and the render/save REST routes.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- preview page ---------- */

/** Is this request the page shown inside the builder's preview frame? */
function zola_builder_is_preview(): bool {
	static $is_preview = null;
	if ( null === $is_preview && did_action( 'wp' ) ) {
		$is_preview = isset( $_GET['zola_builder_preview'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view, gated by capability.
			&& ( zola_builder_preview_block_id() || ( is_singular() && zola_builder_user_can_edit( (int) get_queried_object_id() ) ) );
	}
	return (bool) $is_preview;
}

/** The saved Block being edited, when the preview page is one. */
function zola_builder_preview_block_id(): int {
	$id = isset( $_GET['zola_builder_block'] ) ? absint( wp_unslash( $_GET['zola_builder_block'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view, gated by capability.
	return $id && 'wp_block' === get_post_type( $id ) && zola_builder_user_can_edit( $id ) ? $id : 0;
}

/**
 * A saved Block has no page of its own: show it between the site's header and
 * footer, where a footer or a section built from it would sit.
 */
function zola_builder_block_preview_page(): void {
	if ( ! zola_builder_is_preview() || ! zola_builder_preview_block_id() ) {
		return;
	}
	status_header( 200 );
	$canvas = zola_builder_preview_canvas_markers();
	if ( zola_footer_block_id() === zola_builder_preview_block_id() ) {
		// The footer is edited where it shows, in place of its saved version.
		get_header();
		do_action( 'zola_before_footer' );
		echo '<main id="main-content" class="site-main"></main><footer class="site-footer site-footer--block">' . $canvas . '</footer>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		do_action( 'zola_after_footer' );
		wp_footer();
		echo '</body></html>';
		exit;
	}
	get_header();
	echo '<main id="main-content" class="site-main site-main--full-width"><div class="entry-content entry-content--builder">' . $canvas . '</div></main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
	get_footer();
	exit;
}
add_action( 'template_redirect', 'zola_builder_block_preview_page', 20 );

/** Prepare the preview page: no admin bar, no caching, editor outlines. */
function zola_builder_setup_preview(): void {
	if ( ! zola_builder_is_preview() ) {
		return;
	}
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
	nocache_headers();
	show_admin_bar( false );
	if ( isset( $_GET['zola_builder_template'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view, gated by capability.
		zola_builder_preview_template( sanitize_text_field( wp_unslash( $_GET['zola_builder_template'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	add_filter( 'the_content', 'zola_builder_preview_canvas', PHP_INT_MAX );
	add_action( 'wp_enqueue_scripts', 'zola_builder_enqueue_preview_styles', 20 );
}
add_action( 'wp', 'zola_builder_setup_preview' );

/** Show the preview with a page template that is not saved yet. */
function zola_builder_preview_template( string $template ): void {
	$post = get_queried_object();
	if ( 'default' !== $template && ! isset( wp_get_theme()->get_page_templates( $post )[ $template ] ) ) {
		return;
	}
	add_filter( 'get_post_metadata', static function ( $value, $object_id, $key, $single ) use ( $post, $template ) {
		if ( '_wp_page_template' !== $key || (int) $object_id !== $post->ID ) {
			return $value;
		}
		return $single ? $template : array( $template );
	}, 10, 4 );
}

/** Load the editor outlines inside the preview frame. */
function zola_builder_enqueue_preview_styles(): void {
	$file = '/assets/css/builder-preview.css';
	array_map( 'zola_builder_enqueue_element', zola_builder_get_elements() );
	wp_enqueue_style( 'zola-builder-preview', ZOLA_URI . $file, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $file ) );
}

/** Replace the post's content with markers; the editor fills the space between them. */
function zola_builder_preview_canvas( string $content ): string {
	if ( ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
		return $content;
	}
	return zola_builder_preview_canvas_markers();
}

/** The two markers the editor fills its content between. */
function zola_builder_preview_canvas_markers(): string {
	return '<template data-zb-start></template><template data-zb-end></template>';
}

/* ---------- REST routes ---------- */

/** Fingerprint of the stored content, used to notice edits made elsewhere. */
function zola_builder_content_hash( WP_Post $post ): string {
	return md5( $post->post_content );
}

/** Register the routes the editor uses. */
function zola_builder_register_routes(): void {
	$shared = array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => static fn( WP_REST_Request $request ): bool => zola_builder_user_can_edit( (int) $request['id'] ),
	);
	$tree   = array(
		'type'     => 'array',
		'required' => true,
	);

	register_rest_route( 'zola/v1', '/builder/(?P<id>\d+)/preview', array(
		'callback' => 'zola_builder_rest_preview',
		'args'     => array( 'tree' => $tree ),
	) + $shared );

	register_rest_route( 'zola/v1', '/builder/(?P<id>\d+)/save', array(
		'callback' => 'zola_builder_rest_save',
		'args'     => array(
			'tree'     => $tree,
			'hash'     => array( 'type' => 'string', 'required' => true ),
			'force'    => array( 'type' => 'boolean', 'default' => false ),
			'template' => array( 'type' => 'string', 'default' => '' ),
		),
	) + $shared );
}
add_action( 'rest_api_init', 'zola_builder_register_routes' );

/** Render an unsaved tree for the preview frame. */
function zola_builder_rest_preview( WP_REST_Request $request ): WP_REST_Response {
	global $post;
	$post = get_post( (int) $request['id'] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Shortcodes and blocks read the current post.
	setup_postdata( $post );
	$html = zola_builder_render_preview( zola_builder_sanitize_tree( $request['tree'] ) );
	wp_reset_postdata();
	return new WP_REST_Response( array( 'html' => $html ) );
}

/** Save a tree to post_content. */
function zola_builder_rest_save( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$post = get_post( (int) $request['id'] );
	if ( ! $request['force'] && ! hash_equals( zola_builder_content_hash( $post ), $request['hash'] ) ) {
		return new WP_Error( 'zola_builder_conflict', __( 'This content was changed somewhere else.', 'zola' ), array( 'status' => 409 ) );
	}

	$content = zola_builder_serialize_tree( zola_builder_sanitize_tree( $request['tree'] ) );
	$update  = array(
		'ID'           => $post->ID,
		'post_content' => $content,
	);
	// WordPress checks the template against the ones this post can use.
	if ( zola_builder_page_templates( $post ) && '' !== $request['template'] ) {
		$update['page_template'] = $request['template'];
	}
	if ( 'auto-draft' === $post->post_status ) {
		$update['post_status'] = 'draft';
	}
	$result = wp_update_post( wp_slash( $update ), true );
	if ( is_wp_error( $result ) ) {
		$result->add_data( array( 'status' => 500 ) );
		return $result;
	}

	$saved = get_post( $post->ID );
	return new WP_REST_Response( array(
		'hash' => zola_builder_content_hash( $saved ),
		// What was stored can differ from what was sent, so the editor reloads it.
		'tree' => zola_builder_sanitize_tree( zola_builder_parse_content( $saved->post_content ) ),
	) );
}
