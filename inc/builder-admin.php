<?php
/**
 * Zola Builder — Phase 2: the builder shell.
 *
 * Adds an "Edit with Zola Builder" launcher (admin bar + list-table row action)
 * and a full-screen shell that shows the post's live preview in an iframe next
 * to an element inserter and a layers tree built from the element registry.
 *
 * This phase is read-only: no drag/drop, inline editing or saving yet — those
 * arrive in Phase 3. The shell proves the registry drives the UI and that the
 * stored shortcode content renders live.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Can the current user open the builder for this post? */
function zola_builder_user_can_edit( int $post_id ): bool {
	$post = get_post( $post_id );
	if ( ! $post || ! post_type_supports( $post->post_type, 'editor' ) ) {
		return false;
	}
	return current_user_can( 'edit_post', $post_id );
}

/** The URL that launches the builder shell for a post. */
function zola_builder_launch_url( int $post_id ): string {
	return add_query_arg( 'zola_builder', $post_id, home_url( '/' ) );
}

/* ---------- launchers ---------- */

/** Add an "Edit with Zola Builder" node to the admin bar. */
function zola_builder_admin_bar( WP_Admin_Bar $bar ): void {
	$post_id = 0;

	if ( is_admin() ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'post' === $screen->base ) {
			$post_id = (int) get_the_ID();
		}
	} elseif ( is_singular() ) {
		$post_id = (int) get_queried_object_id();
	}

	if ( $post_id <= 0 || ! zola_builder_user_can_edit( $post_id ) ) {
		return;
	}

	$bar->add_node( array(
		'id'    => 'zola-builder-edit',
		'title' => '<span class="ab-icon dashicons dashicons-layout" style="top:2px;"></span>' . esc_html__( 'Edit with Zola Builder', 'zola' ),
		'href'  => esc_url( zola_builder_launch_url( $post_id ) ),
		'meta'  => array( 'title' => esc_attr__( 'Open the Zola Builder', 'zola' ) ),
	) );
}
add_action( 'admin_bar_menu', 'zola_builder_admin_bar', 100 );

/** Add a row action to the posts/pages list tables. */
function zola_builder_row_action( array $actions, WP_Post $post ): array {
	if ( zola_builder_user_can_edit( (int) $post->ID ) ) {
		$actions['zola_builder'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( zola_builder_launch_url( (int) $post->ID ) ),
			esc_html__( 'Zola Builder', 'zola' )
		);
	}
	return $actions;
}
add_filter( 'post_row_actions', 'zola_builder_row_action', 10, 2 );
add_filter( 'page_row_actions', 'zola_builder_row_action', 10, 2 );

/* ---------- the shell route ---------- */

/** Catch ?zola_builder=ID on the front end and render the shell instead of the page. */
function zola_builder_maybe_launch(): void {
	if ( ! isset( $_GET['zola_builder'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$post_id = absint( wp_unslash( $_GET['zola_builder'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $post_id <= 0 || ! zola_builder_user_can_edit( $post_id ) ) {
		wp_die(
			esc_html__( 'You are not allowed to edit this content with the Zola Builder.', 'zola' ),
			esc_html__( 'Zola Builder', 'zola' ),
			array( 'response' => 403 )
		);
	}
	zola_builder_render_shell( $post_id );
	exit;
}
add_action( 'template_redirect', 'zola_builder_maybe_launch' );

/* ---------- tree parser ---------- */

/**
 * Parse builder shortcode content into a nested tree for the layers panel.
 *
 * Uses the shortcode regex limited to registered element tags, then recurses
 * into the enclosed content of container elements.
 *
 * @return array<int,array> Nodes: tag, title, icon, atts, children, text.
 */
function zola_builder_parse_tree( string $content ): array {
	$tags = array_keys( zola_builder_get_elements() );
	if ( empty( $tags ) || '' === trim( $content ) ) {
		return array();
	}

	$pattern = get_shortcode_regex( $tags );
	if ( ! preg_match_all( '/' . $pattern . '/', $content, $matches, PREG_SET_ORDER ) ) {
		return array();
	}

	$nodes = array();
	foreach ( $matches as $match ) {
		$tag     = $match[2];
		$atts    = shortcode_parse_atts( $match[3] );
		$inner   = (string) $match[5];
		$element = zola_builder_get_element( $tag );

		$node = array(
			'tag'      => $tag,
			'title'    => $element['title'] ?? $tag,
			'icon'     => $element['icon'] ?? 'block-default',
			'atts'     => is_array( $atts ) ? $atts : array(),
			'children' => array(),
			'text'     => '',
		);

		if ( $element && ! empty( $element['container'] ) ) {
			$node['children'] = zola_builder_parse_tree( $inner );
		} else {
			$snippet      = trim( wp_strip_all_tags( $inner ) );
			$node['text'] = ( strlen( $snippet ) > 48 ) ? substr( $snippet, 0, 48 ) . '…' : $snippet;
		}

		$nodes[] = $node;
	}

	return $nodes;
}

/** The element registry reduced to what the shell UI needs (title, icon, options). */
function zola_builder_registry_for_ui(): array {
	$ui = array();
	foreach ( zola_builder_get_elements() as $tag => $element ) {
		$ui[] = array(
			'tag'       => $tag,
			'title'     => $element['title'],
			'icon'      => $element['icon'],
			'container' => (bool) $element['container'],
			'options'   => $element['options'],
		);
	}
	return $ui;
}

/* ---------- shell renderer ---------- */

/** Output the full-screen builder shell for a post, then the caller exits. */
function zola_builder_render_shell( int $post_id ): void {
	$post = get_post( $post_id );

	$preview_url = ( 'publish' === $post->post_status )
		? get_permalink( $post_id )
		: get_preview_post_link( $post_id );
	$edit_url    = get_edit_post_link( $post_id, 'raw' );

	$data = array(
		'postId'     => $post_id,
		'title'      => get_the_title( $post_id ),
		'previewUrl' => $preview_url,
		'editUrl'    => $edit_url,
		'homeUrl'    => home_url( '/' ),
		'elements'   => zola_builder_registry_for_ui(),
		'tree'       => zola_builder_parse_tree( (string) $post->post_content ),
		'i18n'       => array(
			'elements'    => __( 'Elements', 'zola' ),
			'layers'      => __( 'Layers', 'zola' ),
			'inspector'   => __( 'Inspector', 'zola' ),
			'empty'       => __( 'No elements yet. Saving from the builder arrives in Phase 3 — for now add Zola Builder shortcodes in the editor to see them here.', 'zola' ),
			'selectHint'  => __( 'Select an element or a layer to preview its options.', 'zola' ),
			'phase3'      => __( 'Editing these options is coming in Phase 3.', 'zola' ),
			'reload'      => __( 'Reload preview', 'zola' ),
			'exit'        => __( 'Exit to WordPress', 'zola' ),
			'save'        => __( 'Save (Phase 3)', 'zola' ),
			'desktop'     => __( 'Desktop', 'zola' ),
			'tablet'      => __( 'Tablet', 'zola' ),
			'mobile'      => __( 'Mobile', 'zola' ),
			'container'   => __( 'Container', 'zola' ),
		),
	);

	$style  = '/assets/css/builder-app.css';
	$script = '/assets/js/builder-app.js';

	wp_enqueue_style( 'dashicons' );
	wp_register_style( 'zola-builder-app', ZOLA_URI . $style, array( 'dashicons' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_enqueue_style( 'zola-builder-app' );

	wp_register_script( 'zola-builder-app', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), true );
	wp_add_inline_script(
		'zola-builder-app',
		'window.ZolaBuilder = ' . wp_json_encode( $data ) . ';',
		'before'
	);
	wp_enqueue_script( 'zola-builder-app' );

	$locale = get_bloginfo( 'language' );
	$dir    = is_rtl() ? 'rtl' : 'ltr';

	echo '<!DOCTYPE html>';
	echo '<html lang="' . esc_attr( $locale ) . '" dir="' . esc_attr( $dir ) . '">';
	echo '<head>';
	echo '<meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">';
	echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
	echo '<meta name="robots" content="noindex, nofollow">';
	echo '<title>' . esc_html__( 'Zola Builder', 'zola' ) . ' · ' . esc_html( get_the_title( $post_id ) ) . '</title>';
	wp_print_styles();
	echo '</head>';
	echo '<body class="zola-builder-shell"></body>';
	wp_print_footer_scripts();
	echo '</html>';
}
