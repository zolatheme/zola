<?php
/**
 * Popups: a window over the page, designed in Zola Builder like a saved
 * Block. Each popup (the private post type zola_popup, under its own Popups menu)
 * says when it opens (after some seconds, after part of the page is scrolled,
 * as the visitor is about to leave, or from a link to #zola-popup-ID), where
 * (every page, the front page, posts, chosen pages, the shop), for whom, how
 * often, its size and where it sits. A page prints only the popups that apply
 * to it, as <dialog> elements, and loads the small script and styles only
 * then; nothing about who saw what is stored on the server.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The popup post type: designed in the builder, set up on its own screen. Only those who manage the site's look may edit popups. */
function zola_popups_register(): void {
	$cap = 'edit_theme_options';
	register_post_type( 'zola_popup', array(
		'labels'              => array(
			'name'               => __( 'Popups', 'zola' ),
			'singular_name'      => __( 'Popup', 'zola' ),
			'add_new'            => __( 'Add New Popup', 'zola' ),
			'add_new_item'       => __( 'Add New Popup', 'zola' ),
			'edit_item'          => __( 'Edit Popup', 'zola' ),
			'new_item'           => __( 'New Popup', 'zola' ),
			'search_items'       => __( 'Search Popups', 'zola' ),
			'not_found'          => __( 'No popups found.', 'zola' ),
			'not_found_in_trash' => __( 'No popups found in Trash.', 'zola' ),
			'all_items'          => __( 'Popups', 'zola' ),
			'menu_name'          => __( 'Popups', 'zola' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'menu_position'       => 29,
		'menu_icon'           => 'dashicons-feedback',
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'rewrite'             => false,
		'query_var'           => false,
		'supports'            => array( 'title', 'editor', 'revisions' ),
		'map_meta_cap'        => false,
		'capabilities'        => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts', 'edit_published_posts', 'edit_private_posts', 'create_posts' ), $cap ),
	) );
}
add_action( 'init', 'zola_popups_register' );

/** A popup is laid out in the builder, never in the block editor. */
function zola_popups_no_block_editor( bool $use, string $post_type ): bool {
	return 'zola_popup' === $post_type ? false : $use;
}
add_filter( 'use_block_editor_for_post_type', 'zola_popups_no_block_editor', 10, 2 );

/** The builder edits popups like saved Blocks, on a preview page of their own. */
function zola_popups_canvas_type( array $types ): array {
	$types[] = 'zola_popup';
	return $types;
}
add_filter( 'zola_builder_canvas_types', 'zola_popups_canvas_type' );

/* ---------- settings ---------- */

/** The choices of each setting, the first one the default. */
function zola_popup_choices(): array {
	return array(
		'trigger'   => array(
			'load'   => __( 'After some seconds', 'zola' ),
			'scroll' => __( 'After part of the page is scrolled', 'zola' ),
			'exit'   => __( 'When the visitor is about to leave (pointer leaves the window)', 'zola' ),
			'click'  => __( 'Only from a link to it', 'zola' ),
		),
		'where'     => array(
			'all'   => __( 'Every page', 'zola' ),
			'front' => __( 'The front page', 'zola' ),
			'posts' => __( 'Blog posts', 'zola' ),
			'pages' => __( 'The pages chosen below', 'zola' ),
			'shop'  => __( 'The shop and its products', 'zola' ),
		),
		'who'       => array(
			'all'     => __( 'Everyone', 'zola' ),
			'guests'  => __( 'Visitors who are not signed in', 'zola' ),
			'members' => __( 'Signed-in users', 'zola' ),
		),
		'frequency' => array(
			'days'    => __( 'Once, then again after the days below', 'zola' ),
			'session' => __( 'Once per visit', 'zola' ),
			'always'  => __( 'Every time', 'zola' ),
		),
		'size'      => array(
			'medium' => __( 'Medium', 'zola' ),
			'small'  => __( 'Small', 'zola' ),
			'large'  => __( 'Large', 'zola' ),
			'full'   => __( 'Whole screen', 'zola' ),
		),
		'position'  => array(
			'center' => __( 'In the middle, over a dimmed page', 'zola' ),
			'corner' => __( 'In the bottom corner, the page still usable', 'zola' ),
			'bar'    => __( 'A bar along the bottom, the page still usable', 'zola' ),
		),
	);
}

/**
 * A popup's settings, cleaned and complete.
 *
 * @param array $raw What was stored or sent.
 * @return array{trigger: string, delay: int, scroll: int, where: string, pages: array<int>, exclude: array<int>, who: string, frequency: string, days: int, size: string, position: string}
 */
function zola_popup_clean( array $raw ): array {
	$clean = array();
	foreach ( zola_popup_choices() as $key => $choices ) {
		$value         = (string) ( $raw[ $key ] ?? '' );
		$clean[ $key ] = array_key_exists( $value, $choices ) ? $value : (string) array_key_first( $choices );
	}
	$ids = static fn( $value ): array => array_values( array_unique( array_filter( array_map( 'absint', is_array( $value ) ? $value : preg_split( '/[\s,]+/', (string) $value ) ) ) ) );
	$clean['delay']   = min( 120, max( 0, (int) ( $raw['delay'] ?? 5 ) ) );
	$clean['scroll']  = min( 100, max( 5, (int) ( $raw['scroll'] ?? 50 ) ) );
	$clean['days']    = min( 365, max( 1, (int) ( $raw['days'] ?? 7 ) ) );
	$clean['pages']   = $ids( $raw['pages'] ?? '' );
	$clean['exclude'] = $ids( $raw['exclude'] ?? '' );
	return $clean;
}

/** A popup's stored settings. */
function zola_popup_settings( int $id ): array {
	$raw = get_post_meta( $id, '_zola_popup', true );
	return zola_popup_clean( is_array( $raw ) ? $raw : array() );
}

/* ---------- which popups a page shows ---------- */

/** Whether a popup's settings let it show on the page viewed, to this visitor. */
function zola_popup_applies( array $settings ): bool {
	if ( ( 'guests' === $settings['who'] && is_user_logged_in() ) || ( 'members' === $settings['who'] && ! is_user_logged_in() ) ) {
		return false;
	}
	$id = is_singular() ? (int) get_queried_object_id() : 0;
	if ( $id && in_array( $id, $settings['exclude'], true ) ) {
		return false;
	}
	switch ( $settings['where'] ) {
		case 'front':
			return is_front_page();
		case 'posts':
			return is_singular( 'post' );
		case 'pages':
			return $id && in_array( $id, $settings['pages'], true );
		case 'shop':
			return function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() );
	}
	return true;
}

/**
 * The published popups for this page, worked out once.
 *
 * @return array<int, array> id => settings
 */
function zola_popups_for_request(): array {
	static $found = null;
	if ( null !== $found ) {
		return $found;
	}
	$found = array();
	if ( is_admin() || is_feed() || is_robots() || is_embed() || ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() ) || isset( $_GET['zola_builder'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads whether the builder is opening.
		return $found;
	}
	$ids = get_posts( array(
		'post_type'        => 'zola_popup',
		'post_status'      => 'publish',
		'numberposts'      => 20,
		'orderby'          => 'menu_order date',
		'order'            => 'ASC',
		'fields'           => 'ids',
		'suppress_filters' => false,
	) );
	foreach ( $ids as $id ) {
		$settings = zola_popup_settings( (int) $id );
		if ( zola_popup_applies( $settings ) ) {
			$found[ (int) $id ] = $settings;
		}
	}
	/** Filters the popups a page shows: id => settings. */
	$found = (array) apply_filters( 'zola_popups_for_request', $found );
	return $found;
}

/** Load the popups' script and styles, and their elements' own, on a page that shows one. */
function zola_popups_assets(): void {
	$popups = zola_popups_for_request();
	if ( ! $popups ) {
		return;
	}
	foreach ( array_keys( $popups ) as $id ) {
		zola_builder_enqueue_used( (string) get_post_field( 'post_content', $id ) );
	}
	$style  = '/assets/css/extensions/popup.css';
	$script = '/assets/js/extensions/popup.js';
	wp_enqueue_style( 'zola-popup', ZOLA_URI . $style, array(), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-popup', 'path', ZOLA_DIR . $style );
	wp_enqueue_script( 'zola-popup', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_popups_assets', 12 );

/** One popup as printed: a dialog with a close button and its content. */
function zola_popup_html( int $id, array $settings ): string {
	$title  = wp_strip_all_tags( get_the_title( $id ) );
	$script = array(
		'trigger'   => $settings['trigger'],
		'delay'     => $settings['delay'],
		'scroll'    => $settings['scroll'],
		'frequency' => $settings['frequency'],
		'days'      => $settings['days'],
		'modal'     => 'center' === $settings['position'],
	);
	return sprintf(
		'<dialog class="zola-popup zola-popup--%1$s zola-popup--%2$s" id="zola-popup-%3$d" aria-label="%4$s" data-zola-popup="%5$s"><button class="zola-popup__close" type="button">%6$s<span class="screen-reader-text">%7$s</span></button><div class="zola-popup__body entry-content entry-content--builder">%8$s</div></dialog>',
		esc_attr( $settings['size'] ),
		esc_attr( $settings['position'] ),
		$id,
		esc_attr( '' === $title ? __( 'Popup', 'zola' ) : $title ),
		esc_attr( (string) wp_json_encode( $script ) ),
		zola_icon( 'x' ),
		esc_html__( 'Close', 'zola' ),
		zola_builder_render_html( (string) get_post_field( 'post_content', $id ) )
	);
}

/** Print the page's popups at the end of the page. */
function zola_popups_print(): void {
	foreach ( zola_popups_for_request() as $id => $settings ) {
		echo zola_popup_html( (int) $id, $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built; elements escape their own output.
	}
}
add_action( 'wp_footer', 'zola_popups_print', 6 );

/* ---------- the popup's screen ---------- */

/** The settings box, and the way into the builder, on a popup's screen. */
function zola_popups_meta_boxes(): void {
	add_meta_box( 'zola-popup-design', __( 'Design', 'zola' ), 'zola_popups_design_box', 'zola_popup', 'normal', 'high' );
	add_meta_box( 'zola-popup-settings', __( 'When and where it opens', 'zola' ), 'zola_popups_settings_box', 'zola_popup', 'normal', 'high' );
}
add_action( 'add_meta_boxes_zola_popup', 'zola_popups_meta_boxes' );

/**
 * The way into the builder.
 *
 * @param WP_Post $post The popup.
 */
function zola_popups_design_box( WP_Post $post ): void {
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p>' . esc_html__( 'Give the popup a title and save it as a draft, then design it in Zola Builder.', 'zola' ) . '</p>';
		return;
	}
	echo '<p><a class="button button-primary button-hero" href="' . esc_url( zola_builder_launch_url( $post->ID ) ) . '">' . esc_html__( 'Edit with Zola Builder', 'zola' ) . '</a></p>';
	/* translators: %s: the link that opens the popup, such as #zola-popup-12. */
	echo '<p class="description">' . esc_html( sprintf( __( 'A link to %s anywhere on the site opens this popup, whatever starts it otherwise.', 'zola' ), '#zola-popup-' . $post->ID ) ) . '</p>';
}

/**
 * The settings.
 *
 * @param WP_Post $post The popup.
 */
function zola_popups_settings_box( WP_Post $post ): void {
	$settings = zola_popup_settings( $post->ID );
	$choices  = zola_popup_choices();
	$labels   = array(
		'trigger'   => __( 'Opens', 'zola' ),
		'where'     => __( 'On', 'zola' ),
		'who'       => __( 'For', 'zola' ),
		'frequency' => __( 'How often', 'zola' ),
		'size'      => __( 'Size', 'zola' ),
		'position'  => __( 'Position', 'zola' ),
	);
	$numbers  = array(
		'delay'  => array( __( 'Seconds before it opens', 'zola' ), 0, 120 ),
		'scroll' => array( __( 'Percent of the page scrolled', 'zola' ), 5, 100 ),
		'days'   => array( __( 'Days before it opens again', 'zola' ), 1, 365 ),
	);
	wp_nonce_field( 'zola_popup', 'zola_popup_nonce' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( $labels as $key => $label ) {
		echo '<tr><th scope="row"><label for="zola-popup-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><select id="zola-popup-' . esc_attr( $key ) . '" name="zola_popup[' . esc_attr( $key ) . ']">';
		foreach ( $choices[ $key ] as $value => $text ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $settings[ $key ], $value, false ) . '>' . esc_html( $text ) . '</option>';
		}
		echo '</select></td></tr>';
		if ( 'trigger' === $key ) {
			foreach ( array( 'delay', 'scroll' ) as $number ) {
				zola_popups_number_row( $number, $numbers[ $number ], $settings[ $number ] );
			}
		}
		if ( 'where' === $key ) {
			echo '<tr><th scope="row"><label for="zola-popup-pages">' . esc_html__( 'Pages (IDs)', 'zola' ) . '</label></th><td><input class="regular-text" id="zola-popup-pages" name="zola_popup[pages]" value="' . esc_attr( implode( ', ', $settings['pages'] ) ) . '"><p class="description">' . esc_html__( 'For "The pages chosen below": the IDs of pages, posts or products, separated by commas.', 'zola' ) . '</p></td></tr>';
			echo '<tr><th scope="row"><label for="zola-popup-exclude">' . esc_html__( 'Never on (IDs)', 'zola' ) . '</label></th><td><input class="regular-text" id="zola-popup-exclude" name="zola_popup[exclude]" value="' . esc_attr( implode( ', ', $settings['exclude'] ) ) . '"></td></tr>';
		}
		if ( 'frequency' === $key ) {
			zola_popups_number_row( 'days', $numbers['days'], $settings['days'] );
		}
	}
	echo '</tbody></table>';
}

/** One number field of the settings. */
function zola_popups_number_row( string $key, array $field, int $value ): void {
	printf(
		'<tr><th scope="row"><label for="zola-popup-%1$s">%2$s</label></th><td><input type="number" class="small-text" id="zola-popup-%1$s" name="zola_popup[%1$s]" value="%3$d" min="%4$d" max="%5$d"></td></tr>',
		esc_attr( $key ),
		esc_html( $field[0] ),
		$value,
		$field[1],
		$field[2]
	);
}

/**
 * Keep the settings.
 *
 * @param int $post_id The popup.
 */
function zola_popups_save( int $post_id ): void {
	if ( ! isset( $_POST['zola_popup_nonce'], $_POST['zola_popup'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['zola_popup_nonce'] ) ), 'zola_popup' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	$raw = map_deep( wp_unslash( (array) $_POST['zola_popup'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned here and by zola_popup_clean().
	update_post_meta( $post_id, '_zola_popup', zola_popup_clean( $raw ) );
}
add_action( 'save_post_zola_popup', 'zola_popups_save' );

/** The popup's screen shows the builder button in place of the text box, which would only show how it is stored. */
function zola_popups_admin_style(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && 'zola_popup' === $screen->post_type && 'post' === $screen->base ) {
		echo '<style>#postdivrich{display:none}</style>';
	}
}
add_action( 'admin_head', 'zola_popups_admin_style' );

/** The popups list: how each opens and where. */
function zola_popups_columns( array $columns ): array {
	$date = $columns['date'] ?? null;
	unset( $columns['date'] );
	$columns['zola_popup_trigger'] = __( 'Opens', 'zola' );
	$columns['zola_popup_where']   = __( 'On', 'zola' );
	if ( $date ) {
		$columns['date'] = $date;
	}
	return $columns;
}
add_filter( 'manage_zola_popup_posts_columns', 'zola_popups_columns' );

/**
 * One cell of the list.
 *
 * @param string $column  The column.
 * @param int    $post_id The popup.
 */
function zola_popups_column( string $column, int $post_id ): void {
	$settings = zola_popup_settings( $post_id );
	$choices  = zola_popup_choices();
	if ( 'zola_popup_trigger' === $column ) {
		echo esc_html( $choices['trigger'][ $settings['trigger'] ] );
	} elseif ( 'zola_popup_where' === $column ) {
		echo esc_html( $choices['where'][ $settings['where'] ] );
	}
}
add_action( 'manage_zola_popup_posts_custom_column', 'zola_popups_column', 10, 2 );
