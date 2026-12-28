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

/**
 * Is this the builder's preview: the page shown inside its frame, or the
 * elements the editor asks the server to render into it?
 */
function zola_builder_is_preview(): bool {
	if ( zola_builder_rendering_for_editor() ) {
		return true;
	}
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
	return $id && in_array( get_post_type( $id ), zola_builder_canvas_types(), true ) && zola_builder_user_can_edit( $id ) ? $id : 0;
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
	$slot   = zola_site_template_slot_of( zola_builder_preview_block_id() );
	if ( 'header' === $slot ) {
		// The header template is edited where it shows: header.php prints the canvas in its place.
		get_header();
		echo '<main id="main-content" class="site-main"></main>';
		get_footer();
		exit;
	}
	if ( 'footer' === $slot ) {
		// The footer is edited where it shows, in place of its saved version.
		get_header();
		do_action( 'zola_before_footer' );
		echo '<main id="main-content" class="site-main"></main><footer class="site-footer site-footer--block">' . $canvas . '</footer>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		do_action( 'zola_after_footer' );
		wp_footer();
		echo '</body></html>';
		exit;
	}
	if ( 'zola_popup' === get_post_type( zola_builder_preview_block_id() ) && function_exists( 'zola_popup_settings' ) ) {
		// A popup is edited in a box of its own size, as it opens over the page.
		$settings = zola_popup_settings( zola_builder_preview_block_id() );
		wp_enqueue_style( 'zola-popup', ZOLA_URI . '/assets/css/extensions/popup.css', array(), (string) filemtime( ZOLA_DIR . '/assets/css/extensions/popup.css' ) );
		get_header();
		echo '<main id="main-content" class="site-main zola-popup-preview"><div class="zola-popup zola-popup--' . esc_attr( $settings['size'] ) . ' zola-popup--' . esc_attr( $settings['position'] ) . ' zola-popup--preview"><div class="zola-popup__body entry-content entry-content--builder">' . $canvas . '</div></div></main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		get_footer();
		exit;
	}
	/**
	 * Filters the markup a Block stands in while it is edited: one that shows in a box of its own on the site.
	 *
	 * @param string[] $around   What comes before it, and after.
	 * @param int      $block_id The Block.
	 */
	list( $before, $after ) = apply_filters( 'zola_builder_canvas_around', array( '<div class="entry-content entry-content--builder">', '</div>' ), zola_builder_preview_block_id() );
	get_header();
	echo '<main id="main-content" class="site-main site-main--full-width">' . $before . $canvas . $after . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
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
	$file = '/assets/css/builder/preview.css';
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
		'args'     => array(
			'tree'   => $tree,
			// The post a single post or product template shows; anything else is ignored.
			'sample' => array( 'type' => 'integer', 'default' => 0, 'minimum' => 0 ),
			// Changes to the site styles that are not saved yet (zola_builder_read_styles()).
			'styles' => array( 'type' => 'object', 'default' => array() ),
		),
	) + $shared );

	register_rest_route( 'zola/v1', '/builder/(?P<id>\d+)/save', array(
		'callback' => 'zola_builder_rest_save',
		'args'     => array(
			'tree'     => $tree,
			'hash'     => array( 'type' => 'string', 'required' => true ),
			'force'    => array( 'type' => 'boolean', 'default' => false ),
			// Show it to visitors too, for something not published yet.
			'publish'  => array( 'type' => 'boolean', 'default' => false ),
			'template' => array( 'type' => 'string', 'default' => '' ),
			// The header of this page (inc/structure/page-header.php); left as it is when not sent.
			'header_style' => array( 'type' => 'string' ),
			'header_text'  => array( 'type' => 'string' ),
		),
	) + $shared );

	// The search in the document menu, and in the list of posts a template can be shown with.
	register_rest_route( 'zola/v1', '/builder/(?P<id>\d+)/find', array(
		'callback' => 'zola_builder_rest_find',
		'args'     => array(
			'what'   => array( 'type' => 'string', 'enum' => array( 'documents', 'samples', 'targets' ), 'required' => true ),
			// For "targets": the part of the site a template of its own is looked for.
			'slot'   => array( 'type' => 'string', 'default' => '' ),
			'search' => array( 'type' => 'string', 'required' => true, 'minLength' => 1, 'maxLength' => 100 ),
		),
	) + $shared );

	register_rest_route( 'zola/v1', '/builder/(?P<id>\d+)/scheme', array(
		'callback' => 'zola_builder_rest_scheme',
		'args'     => array(
			'scheme' => array( 'type' => 'string', 'enum' => ZOLA_BUILDER_SCHEMES, 'required' => true ),
		),
	) + $shared );

	// The next page of a Posts or Products element. Public, read-only, and the
	// query comes from the element's own stored options: the request only says
	// which element on which page, and which page of its list.
	register_rest_route( 'zola/v1', '/list/(?P<element>[a-z]+)/(?P<id>\d+)', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'zola_builder_rest_list',
		'permission_callback' => '__return_true',
		'args'                => array(
			'element' => array( 'type' => 'string', 'enum' => array( 'posts', 'products' ) ),
			'index'   => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1, 'maximum' => 50 ),
			'page'    => array( 'type' => 'integer', 'default' => 2, 'minimum' => 2, 'maximum' => 200 ),
		),
	) );
}
add_action( 'rest_api_init', 'zola_builder_register_routes' );

/** One more page of cards for a Posts or Products element in a published page. */
function zola_builder_rest_list( WP_REST_Request $request ) {
	$kinds = array(
		'posts'    => array( 'zola_posts', 'zola_builder_posts_cards' ),
		'products' => array( 'zola_products', 'zola_builder_products_cards' ),
	);
	$kind = $kinds[ (string) $request['element'] ] ?? null;
	$post = get_post( (int) $request['id'] );
	$gone = new WP_Error( 'zola_builder_no_posts', __( 'There are no more posts to show.', 'zola' ), array( 'status' => 404 ) );
	if ( ! $kind || ! $post || '' !== $post->post_password || ! is_post_publicly_viewable( $post ) ) {
		return $gone;
	}

	$node = zola_builder_list_node( $post, $kind[0], (int) $request['index'] );
	if ( ! $node ) {
		return $gone;
	}

	$pages = 0;
	$atts  = zola_builder_parse_atts( zola_builder_get_element( $kind[0] )['options'], $node['atts'] );
	$html  = $kind[1]( $atts, (int) $request['page'], $pages );
	return new WP_REST_Response( array( 'html' => $html, 'pages' => $pages ) );
}

/**
 * The nth element of one tag in a page's content, counted the way it is rendered.
 *
 * @param WP_Post $post  The page the list lives in.
 * @param string  $tag   The element to look for, such as zola_posts.
 * @param int     $index Which one of them, from 1.
 */
function zola_builder_list_node( WP_Post $post, string $tag, int $index ): ?array {
	$found = array();
	$walk  = static function ( array $nodes ) use ( &$walk, &$found, $tag ): void {
		foreach ( $nodes as $node ) {
			if ( $tag === $node['tag'] ) {
				$found[] = $node;
			}
			$walk( $node['children'] ?? array() );
		}
	};
	$walk( zola_builder_sanitize_tree( zola_builder_parse_content( zola_builder_with_synced( $post->post_content ) ) ) );
	return $found[ $index - 1 ] ?? null;
}

/** What can be opened in the builder, or shown in a template, with these words in its title. */
function zola_builder_rest_find( WP_REST_Request $request ): WP_REST_Response {
	$post   = get_post( (int) $request['id'] );
	$search = trim( sanitize_text_field( (string) $request['search'] ) );
	if ( '' === $search ) {
		return new WP_REST_Response( array( 'items' => array() ) );
	}
	return new WP_REST_Response( array(
		'items' => match ( $request['what'] ) {
			'samples' => zola_builder_samples_for_ui( $post, $search )['items'],
			'targets' => zola_builder_find_targets( (string) $request['slot'], $search ),
			default   => zola_builder_documents_for_ui( $post, $search ),
		},
	) );
}

/** Render an unsaved tree for the preview frame. */
function zola_builder_rest_preview( WP_REST_Request $request ): WP_REST_Response {
	global $post;
	$post = get_post( (int) $request['id'] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Shortcodes and blocks read the current post.
	// A single post template shows the latest post while it is edited, so its post elements have something to show.
	$post = zola_site_template_sample( $post, (int) $request['sample'] ) ?? $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	setup_postdata( $post );
	$render = static fn(): string => zola_builder_render_preview( zola_builder_sanitize_tree( $request['tree'] ) );
	// With site styles that are not saved yet, for someone who may change them.
	$mods = $request['styles'] && current_user_can( 'edit_theme_options' ) ? zola_builder_read_styles( $request['styles'] ) : array();
	$html = $mods && ! is_wp_error( $mods )
		? zola_with_theme_mods( $mods, static fn(): string => zola_builder_registered_again( $render ) )
		: $render();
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
	if ( $request['publish'] && in_array( $post->post_status, zola_builder_unpublished(), true ) ) {
		if ( ! zola_builder_user_can_publish( $post ) ) {
			return new WP_Error( 'zola_builder_publish', __( 'You are not allowed to publish this.', 'zola' ), array( 'status' => 403 ) );
		}
		$update['post_status'] = 'publish';
	} elseif ( 'auto-draft' === $post->post_status ) {
		$update['post_status'] = 'draft';
	}
	$result = wp_update_post( wp_slash( $update ), true );
	if ( is_wp_error( $result ) ) {
		$result->add_data( array( 'status' => 500 ) );
		return $result;
	}

	if ( null !== $request['header_style'] && in_array( $post->post_type, zola_page_header_types(), true ) ) {
		zola_page_header_store( $post->ID, sanitize_key( (string) $request['header_style'] ), sanitize_key( (string) $request['header_text'] ) );
	}

	$saved = get_post( $post->ID );
	return new WP_REST_Response( array(
		'hash' => zola_builder_content_hash( $saved ),
		// What was stored can differ from what was sent, so the editor reloads it.
		'tree' => zola_builder_sanitize_tree( zola_builder_parse_content( $saved->post_content ) ),
	) + zola_builder_status_for_ui( $saved ) );
}
