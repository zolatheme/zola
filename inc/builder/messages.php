<?php
/**
 * Messages sent with a Zola Builder form, kept in the dashboard.
 *
 * Each message is a private post of its own type. Only people who may edit
 * others' posts (editors and administrators) can read them, and no one can
 * write one by hand. New messages are marked until they are opened, and
 * WordPress' own privacy tools can export or erase them by email address.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZOLA_MESSAGE_TYPE = 'zola_message';

function zola_messages_register_type(): void {
	register_post_type( ZOLA_MESSAGE_TYPE, array(
		'labels'              => array(
			'name'               => __( 'Messages', 'zola' ),
			'singular_name'      => __( 'Message', 'zola' ),
			'menu_name'          => __( 'Messages', 'zola' ),
			'all_items'          => __( 'All messages', 'zola' ),
			'edit_item'          => __( 'Message', 'zola' ),
			'search_items'       => __( 'Search messages', 'zola' ),
			'not_found'          => __( 'No messages yet. Messages sent with a Zola Builder form appear here.', 'zola' ),
			'not_found_in_trash' => __( 'No messages in the trash.', 'zola' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_admin_bar'   => false,
		'show_in_nav_menus'   => false,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'query_var'           => false,
		'rewrite'             => false,
		'menu_position'       => 26,
		'menu_icon'           => 'dashicons-email-alt',
		'supports'            => false,
		'map_meta_cap'        => true,
		'capabilities'        => array(
			// Messages hold visitors' details: editors and administrators only, and only the form writes them.
			'edit_posts'         => 'edit_others_posts',
			'read_private_posts' => 'edit_others_posts',
			'delete_posts'       => 'delete_others_posts',
			'create_posts'       => 'do_not_allow',
			'publish_posts'      => 'do_not_allow',
		),
	) );
}
add_action( 'init', 'zola_messages_register_type' );

/**
 * Keep one message. Returns its post id, or 0 when it could not be kept.
 *
 * @param array $data name, email, phone, topic, message, fields (label/value pairs), form (its name), subject, page and to.
 */
function zola_messages_store( array $data ): int {
	$id = wp_insert_post( array(
		'post_type'    => ZOLA_MESSAGE_TYPE,
		'post_status'  => 'private',
		'post_author'  => 0,
		'post_title'   => (string) $data['subject'],
		// Only so that searching the list finds words in it; the screen shows the kept copy.
		'post_content' => (string) $data['message'],
		'meta_input'   => array(
			'_zola_message' => $data,
			'_zola_email'   => (string) $data['email'],
			'_zola_unread'  => '1',
		) + ( '' === $data['form'] ? array() : array( '_zola_form_name' => $data['form'] ) ),
	), true );
	return is_wp_error( $id ) ? 0 : (int) $id;
}

/** The kept copy of a message. */
function zola_messages_data( int $id ): array {
	$data = get_post_meta( $id, '_zola_message', true );
	return wp_parse_args( is_array( $data ) ? $data : array(), array(
		'name'    => '',
		'email'   => '',
		'phone'   => '',
		'topic'   => '',
		'message' => '',
		'fields'  => array(),
		'form'    => '',
		'subject' => '',
		'page'    => '',
		'to'      => '',
	) );
}

/** Every detail of a message as label => text, for the screen and for a privacy export. */
function zola_messages_rows( int $id ): array {
	$data = zola_messages_data( $id );
	$rows = array(
		__( 'Name', 'zola' )  => $data['name'],
		__( 'Email', 'zola' ) => $data['email'],
		__( 'Phone', 'zola' ) => $data['phone'],
		__( 'Subject', 'zola' ) => $data['topic'],
	);
	foreach ( (array) $data['fields'] as $field ) {
		if ( is_array( $field ) && isset( $field['label'], $field['value'] ) ) {
			$rows[ (string) $field['label'] ] = (string) $field['value'];
		}
	}
	$rows[ __( 'Message', 'zola' ) ] = $data['message'];
	$rows[ __( 'Form', 'zola' ) ]    = $data['form'];
	$rows[ __( 'Page', 'zola' ) ]    = $data['page'];
	return array_filter( $rows, 'strlen' );
}

/* ---------- the list ---------- */

/** How many messages have not been opened yet, up to 100. */
function zola_messages_unread_count(): int {
	$query = new WP_Query( array(
		'post_type'              => ZOLA_MESSAGE_TYPE,
		'post_status'            => 'private',
		'meta_key'               => '_zola_unread', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Few rows, only in the dashboard.
		'fields'                 => 'ids',
		'posts_per_page'         => 100,
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	) );
	return count( $query->posts );
}

/**
 * Show how many messages are new next to the menu item. Done just before the
 * menu is printed, so a message being opened is no longer counted.
 */
function zola_messages_menu_count(): void {
	global $menu;
	if ( ! current_user_can( 'edit_others_posts' ) || ! is_array( $menu ) ) {
		return;
	}
	$count = zola_messages_unread_count();
	if ( ! $count ) {
		return;
	}
	foreach ( $menu as $index => $item ) {
		if ( 'edit.php?post_type=' . ZOLA_MESSAGE_TYPE === ( $item[2] ?? '' ) ) {
			/* translators: %s: number of new messages. */
			$label                = sprintf( _n( '%s new message', '%s new messages', $count, 'zola' ), number_format_i18n( $count ) );
			$menu[ $index ][0] .= sprintf( ' <span class="awaiting-mod count-%1$d"><span aria-hidden="true">%2$s</span><span class="screen-reader-text">%3$s</span></span>', $count, esc_html( $count >= 100 ? '99+' : number_format_i18n( $count ) ), esc_html( $label ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Adds the count, as WordPress does for comments.
		}
	}
}
add_action( 'admin_head', 'zola_messages_menu_count' );

function zola_messages_columns(): array {
	return array(
		'cb'        => '<input type="checkbox">',
		'title'     => __( 'Subject', 'zola' ),
		'zola_from' => __( 'From', 'zola' ),
		'zola_form' => __( 'Form', 'zola' ),
		'zola_page' => __( 'Page', 'zola' ),
		'date'      => __( 'Received', 'zola' ),
	);
}
add_filter( 'manage_' . ZOLA_MESSAGE_TYPE . '_posts_columns', 'zola_messages_columns' );

function zola_messages_column( string $column, int $id ): void {
	$data = zola_messages_data( $id );
	if ( 'zola_from' === $column ) {
		printf( '%s<a href="mailto:%s">%s</a>', '' === $data['name'] ? '' : esc_html( $data['name'] ) . '<br>', esc_attr( $data['email'] ), esc_html( $data['email'] ) );
	} elseif ( 'zola_form' === $column ) {
		echo '' === $data['form'] ? '<span aria-hidden="true">—</span>' : esc_html( $data['form'] );
	} elseif ( 'zola_page' === $column && '' !== $data['page'] ) {
		$path = (string) wp_parse_url( $data['page'], PHP_URL_PATH );
		printf( '<a href="%s">%s</a>', esc_url( $data['page'] ), esc_html( '' === $path ? '/' : $path ) );
	}
}
add_action( 'manage_' . ZOLA_MESSAGE_TYPE . '_posts_custom_column', 'zola_messages_column', 10, 2 );

/** The names of the forms messages came from, in order. */
function zola_messages_forms(): array {
	global $wpdb;
	return $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_zola_form_name' ORDER BY meta_value" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Only on the Messages screen; WordPress has no function for it.
}

/** The form whose messages the list is showing, or an empty string for all of them. */
function zola_messages_form_shown(): string {
	return isset( $_GET['zola_form_name'] ) && is_string( $_GET['zola_form_name'] ) ? sanitize_text_field( wp_unslash( $_GET['zola_form_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks what is listed.
}

/** A query for the messages of one form, or of every form. */
function zola_messages_form_query( string $form ): array {
	return '' === $form ? array() : array( 'meta_key' => '_zola_form_name', 'meta_value' => $form ); // phpcs:ignore WordPress.DB.SlowDBQuery -- Only in the dashboard.
}

/** A list of the forms above the messages, once one has a name. */
function zola_messages_form_filter( string $type ): void {
	$forms = ZOLA_MESSAGE_TYPE === $type ? zola_messages_forms() : array();
	if ( ! $forms ) {
		return;
	}
	$options = '';
	foreach ( $forms as $form ) {
		$options .= sprintf( '<option%s>%s</option>', selected( $form, zola_messages_form_shown(), false ), esc_html( $form ) );
	}
	printf( '<label class="screen-reader-text" for="zola-form-name">%s</label><select name="zola_form_name" id="zola-form-name"><option value="">%s</option>%s</select>', esc_html__( 'Show the messages of', 'zola' ), esc_html__( 'All forms', 'zola' ), $options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
}
add_action( 'restrict_manage_posts', 'zola_messages_form_filter' );

function zola_messages_filter_list( WP_Query $query ): void {
	if ( is_admin() && $query->is_main_query() && ZOLA_MESSAGE_TYPE === $query->get( 'post_type' ) ) {
		foreach ( zola_messages_form_query( zola_messages_form_shown() ) as $key => $value ) {
			$query->set( $key, $value );
		}
	}
}
add_action( 'pre_get_posts', 'zola_messages_filter_list' );

/** Opening a message is the only thing to do with one from the list, besides throwing it away. */
function zola_messages_row_actions( array $actions, WP_Post $post ): array {
	if ( ZOLA_MESSAGE_TYPE !== $post->post_type ) {
		return $actions;
	}
	if ( isset( $actions['edit'] ) ) {
		$actions['edit'] = sprintf( '<a href="%s">%s</a>', esc_url( (string) get_edit_post_link( $post->ID ) ), esc_html__( 'Read', 'zola' ) );
	}
	unset( $actions['inline hide-if-no-js'], $actions['view'] );
	return $actions;
}
add_filter( 'post_row_actions', 'zola_messages_row_actions', 10, 2 );

function zola_messages_bulk_actions( array $actions ): array {
	unset( $actions['edit'] );
	return $actions;
}
add_filter( 'bulk_actions-edit-' . ZOLA_MESSAGE_TYPE, 'zola_messages_bulk_actions' );

/** Every message is private, so saying so on each row tells nothing. */
function zola_messages_views( array $views ): array {
	unset( $views['private'], $views['mine'] );
	return $views;
}
add_filter( 'views_edit-' . ZOLA_MESSAGE_TYPE, 'zola_messages_views' );

/** A message is received, not modified, whatever its status says. */
function zola_messages_date_label( string $status, WP_Post $post ): string {
	return ZOLA_MESSAGE_TYPE === $post->post_type ? '' : $status;
}
add_filter( 'post_date_column_status', 'zola_messages_date_label', 10, 2 );

function zola_messages_post_states( array $states, WP_Post $post ): array {
	if ( ZOLA_MESSAGE_TYPE === $post->post_type ) {
		unset( $states['private'] );
		if ( get_post_meta( $post->ID, '_zola_unread', true ) ) {
			$states['zola_unread'] = __( 'New', 'zola' );
		}
	}
	return $states;
}
add_filter( 'display_post_states', 'zola_messages_post_states', 10, 2 );

function zola_messages_row_class( array $classes, array $more, int $id ): array {
	if ( is_admin() && ZOLA_MESSAGE_TYPE === get_post_type( $id ) && get_post_meta( $id, '_zola_unread', true ) ) {
		$classes[] = 'zola-unread';
	}
	return $classes;
}
add_filter( 'post_class', 'zola_messages_row_class', 10, 3 );

/* ---------- one message ---------- */

/** Opening a message marks it as read, and the screen shows it rather than a form to edit it. */
function zola_messages_open_screen(): void {
	$screen = get_current_screen();
	if ( ! $screen || ZOLA_MESSAGE_TYPE !== $screen->post_type ) {
		return;
	}
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reading.
	if ( $id && current_user_can( 'edit_post', $id ) ) {
		delete_post_meta( $id, '_zola_unread' );
	}
	remove_meta_box( 'submitdiv', ZOLA_MESSAGE_TYPE, 'side' );
	remove_meta_box( 'slugdiv', ZOLA_MESSAGE_TYPE, 'normal' );
	add_meta_box( 'zola-message', __( 'Message', 'zola' ), 'zola_messages_box', ZOLA_MESSAGE_TYPE, 'normal', 'high' );
	add_meta_box( 'zola-message-actions', __( 'Reply', 'zola' ), 'zola_messages_actions_box', ZOLA_MESSAGE_TYPE, 'side', 'high' );
}
add_action( 'load-post.php', 'zola_messages_open_screen' );

function zola_messages_box( WP_Post $post ): void {
	$data = zola_messages_data( $post->ID );
	echo '<h2 class="zola-message__subject">' . esc_html( $data['subject'] ) . '</h2><table class="widefat striped zola-message__details"><tbody>';
	foreach ( zola_messages_rows( $post->ID ) as $label => $value ) {
		if ( __( 'Message', 'zola' ) === $label ) {
			continue;
		}
		if ( __( 'Email', 'zola' ) === $label ) {
			$value = '<a href="mailto:' . esc_attr( $value ) . '">' . esc_html( $value ) . '</a>';
		} elseif ( __( 'Page', 'zola' ) === $label ) {
			$value = '<a href="' . esc_url( $value ) . '">' . esc_html( $value ) . '</a>';
		} else {
			$value = nl2br( esc_html( $value ) );
		}
		printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html( $label ), $value ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	}
	printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html__( 'Received', 'zola' ), esc_html( get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) ) );
	echo '</tbody></table>';
	if ( '' !== $data['message'] ) {
		echo '<div class="zola-message__text">' . nl2br( esc_html( $data['message'] ) ) . '</div>';
	}
}

function zola_messages_actions_box( WP_Post $post ): void {
	$data   = zola_messages_data( $post->ID );
	$mailed = (string) get_post_meta( $post->ID, '_zola_mailed', true );
	/* translators: %s: the subject of the message being answered. */
	$subject = sprintf( __( 'Re: %s', 'zola' ), '' === $data['topic'] ? $data['subject'] : $data['topic'] );
	printf( '<p><a class="button button-primary" href="%s">%s</a></p>', esc_url( 'mailto:' . $data['email'] . '?subject=' . rawurlencode( $subject ) ), esc_html__( 'Reply by email', 'zola' ) );

	if ( 'sent' === $mailed ) {
		/* translators: %s: email address. */
		$note = sprintf( __( 'A copy was emailed to %s.', 'zola' ), $data['to'] );
	} elseif ( 'failed' === $mailed ) {
		$note = __( 'The site could not email this message. Check that it can send email, for example with an SMTP plugin.', 'zola' );
	} else {
		$note = __( 'This form keeps its messages here only.', 'zola' );
	}
	echo '<p class="description">' . esc_html( $note ) . '</p>';
	if ( current_user_can( 'delete_post', $post->ID ) ) {
		printf( '<p><a class="submitdelete" href="%s">%s</a></p>', esc_url( (string) get_delete_post_link( $post->ID ) ), esc_html__( 'Move to Trash', 'zola' ) );
	}
	printf( '<p><a href="%s">%s</a></p>', esc_url( admin_url( 'edit.php?post_type=' . ZOLA_MESSAGE_TYPE ) ), esc_html__( 'All messages', 'zola' ) );
}

function zola_messages_admin_style( string $hook ): void {
	$screen = get_current_screen();
	if ( ! $screen || ZOLA_MESSAGE_TYPE !== $screen->post_type ) {
		return;
	}
	wp_add_inline_style( 'common', '
		.zola-unread .row-title { font-weight: 700; }
		#zola-message .zola-message__subject { margin: 0 0 12px; padding: 0; font-size: 1.3em; }
		.zola-message__details th { width: 28%; font-weight: 600; }
		.zola-message__text { margin-top: 16px; padding: 16px; border-left: 4px solid #2271b1; background: #f6f7f7; font-size: 14px; line-height: 1.6; white-space: normal; overflow-wrap: anywhere; }
		.post-type-zola_message #post-body-content { margin-bottom: 0; }
	' );
}
add_action( 'admin_enqueue_scripts', 'zola_messages_admin_style' );

/* ---------- download as a spreadsheet (CSV) ---------- */

/** Whether the person signed in may download the messages: whoever may read them. */
function zola_messages_csv_allowed(): bool {
	$type = get_post_type_object( ZOLA_MESSAGE_TYPE );
	return $type && current_user_can( $type->cap->edit_posts );
}

/** One row of a CSV file: a cell is quoted when it holds a comma, a quote, a space or a line break, and its quotes doubled. */
function zola_messages_csv_line( array $row ): string {
	$cells = array();
	foreach ( $row as $cell ) {
		$cell    = (string) $cell;
		$cells[] = preg_match( '/[",\s]/', $cell ) ? '"' . str_replace( '"', '""', $cell ) . '"' : $cell;
	}
	return implode( ',', $cells ) . "\n";
}

/** Whether any message is kept (the trash left out): with none, there is nothing to download. */
function zola_messages_exist(): bool {
	return (bool) get_posts( array(
		'post_type'      => ZOLA_MESSAGE_TYPE,
		'post_status'    => 'private',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
}

/**
 * One cell, safe to open in a spreadsheet: text that a spreadsheet would run as a formula
 * (starting with = + - @, a tab or a return) gets a ' in front, so it stays text.
 */
function zola_messages_csv_cell( string $text ): string {
	return '' !== $text && str_contains( "=+-@\t\r", $text[0] ) ? "'" . $text : $text;
}

/**
 * The cells of the file: a heading row, then one row per message in the order given. The
 * fields of every form get a column each, named by their label, in the order first met.
 *
 * @param int[] $ids Message ids.
 */
function zola_messages_csv_table( array $ids ): array {
	$fields   = array();
	$messages = array();
	foreach ( $ids as $id ) {
		$data   = zola_messages_data( (int) $id );
		$values = array();
		foreach ( (array) $data['fields'] as $field ) {
			if ( is_array( $field ) && isset( $field['label'], $field['value'] ) ) {
				$label            = (string) $field['label'];
				$fields[ $label ] = true;
				$values[ $label ] = (string) $field['value'];
			}
		}
		$messages[] = array( (int) $id, $data, $values );
	}
	$table = array(
		array_merge(
			array( __( 'Received', 'zola' ), __( 'Name', 'zola' ), __( 'Email', 'zola' ), __( 'Phone', 'zola' ), __( 'Subject', 'zola' ) ),
			array_keys( $fields ),
			array( __( 'Message', 'zola' ), __( 'Form', 'zola' ), __( 'Page', 'zola' ) )
		),
	);
	foreach ( $messages as list( $id, $data, $values ) ) {
		$row = array( (string) get_post_time( 'Y-m-d H:i', false, $id ), $data['name'], $data['email'], $data['phone'], $data['topic'] );
		foreach ( array_keys( $fields ) as $label ) {
			$row[] = $values[ $label ] ?? '';
		}
		$row[]   = $data['message'];
		$row[]   = $data['form'];
		$row[]   = $data['page'];
		$table[] = $row;
	}
	return array_map( static fn( array $row ): array => array_map( static fn( $cell ): string => zola_messages_csv_cell( (string) $cell ), $row ), $table );
}

/** The Download CSV button above the list. */
function zola_messages_csv_button( string $which ): void {
	$screen = get_current_screen();
	if ( 'top' !== $which || ! $screen || ZOLA_MESSAGE_TYPE !== $screen->post_type || ! zola_messages_csv_allowed() || ! zola_messages_exist() ) {
		return;
	}
	$url = wp_nonce_url( add_query_arg( array_filter( array( 'action' => 'zola_messages_csv', 'zola_form_name' => rawurlencode( zola_messages_form_shown() ) ) ), admin_url( 'admin-post.php' ) ), 'zola_messages_csv' );
	printf( '<div class="alignleft actions"><a class="button zola-messages-csv" href="%s">%s</a></div>', esc_url( $url ), esc_html__( 'Download CSV', 'zola' ) );
}
add_action( 'manage_posts_extra_tablenav', 'zola_messages_csv_button' );

/** Send every message (not those in the trash), or those of the form listed, as a CSV file, newest first. */
function zola_messages_csv_download(): void {
	if ( ! zola_messages_csv_allowed() ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to download the messages.', 'zola' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'zola_messages_csv' );
	$ids = get_posts( array(
		'post_type'      => ZOLA_MESSAGE_TYPE,
		'post_status'    => 'private',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	) + zola_messages_form_query( zola_messages_form_shown() ) );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="messages-' . wp_date( 'Y-m-d' ) . '.csv"' );
	header( 'X-Content-Type-Options: nosniff' );
	// The mark first, so spreadsheets read the file as UTF-8 (Thai and other scripts).
	echo "\xEF\xBB\xBF"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A CSV file, not HTML.
	foreach ( zola_messages_csv_table( $ids ) as $row ) {
		echo zola_messages_csv_line( $row ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A CSV file, not HTML; cells are made safe by zola_messages_csv_cell().
	}
	exit;
}
add_action( 'admin_post_zola_messages_csv', 'zola_messages_csv_download' );

/* ---------- how long messages are kept ---------- */

/** After how many days messages are deleted; 0 keeps them until someone does. */
function zola_messages_days(): int {
	return max( 0, (int) get_theme_mod( 'zola_messages_days', 0 ) );
}

/** Look for old messages once a day, only while the site has a limit. */
function zola_messages_schedule(): void {
	$next = wp_next_scheduled( 'zola_messages_tidy' );
	if ( zola_messages_days() && ! $next ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'zola_messages_tidy' );
	} elseif ( $next && ! zola_messages_days() ) {
		wp_unschedule_hook( 'zola_messages_tidy' );
	}
}
add_action( 'init', 'zola_messages_schedule' );

/** Leave nothing behind for a theme that does not know what to do with it. */
function zola_messages_unschedule(): void {
	wp_unschedule_hook( 'zola_messages_tidy' );
}
add_action( 'switch_theme', 'zola_messages_unschedule' );

/** Delete messages, those in the trash too, older than the site keeps them. */
function zola_messages_tidy(): void {
	$days = zola_messages_days();
	if ( ! $days ) {
		return;
	}
	$old = get_posts( array(
		'post_type'      => ZOLA_MESSAGE_TYPE,
		'post_status'    => array( 'private', 'trash' ),
		'posts_per_page' => 500,
		'fields'         => 'ids',
		'orderby'        => 'date',
		'order'          => 'ASC',
		'no_found_rows'  => true,
		'date_query'     => array( array( 'column' => 'post_date_gmt', 'before' => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ),
	) );
	foreach ( $old as $id ) {
		wp_delete_post( $id, true );
	}
}
add_action( 'zola_messages_tidy', 'zola_messages_tidy' );

/* ---------- privacy ---------- */

/** Messages sent from one email address, a page at a time. */
function zola_messages_by_email( string $email, int $page ): array {
	return get_posts( array(
		'post_type'      => ZOLA_MESSAGE_TYPE,
		'post_status'    => 'any',
		'meta_key'       => '_zola_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Run only by the privacy tools.
		'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Run only by the privacy tools.
		'posts_per_page' => 50,
		'paged'          => max( 1, $page ),
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) );
}

function zola_messages_register_exporter( array $exporters ): array {
	$exporters['zola-messages'] = array(
		'exporter_friendly_name' => __( 'Form messages', 'zola' ),
		'callback'               => 'zola_messages_export',
	);
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'zola_messages_register_exporter' );

function zola_messages_export( string $email, int $page = 1 ): array {
	$posts = zola_messages_by_email( $email, $page );
	$items = array();
	foreach ( $posts as $post ) {
		$data = array();
		foreach ( zola_messages_rows( $post->ID ) as $label => $value ) {
			$data[] = array( 'name' => $label, 'value' => $value );
		}
		$data[]  = array( 'name' => __( 'Received', 'zola' ), 'value' => $post->post_date );
		$items[] = array(
			'group_id'    => 'zola-messages',
			'group_label' => __( 'Form messages', 'zola' ),
			'item_id'     => 'zola-message-' . $post->ID,
			'data'        => $data,
		);
	}
	return array(
		'data' => $items,
		'done' => count( $posts ) < 50,
	);
}

function zola_messages_register_eraser( array $erasers ): array {
	$erasers['zola-messages'] = array(
		'eraser_friendly_name' => __( 'Form messages', 'zola' ),
		'callback'             => 'zola_messages_erase',
	);
	return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'zola_messages_register_eraser' );

function zola_messages_erase( string $email, int $page = 1 ): array {
	// Each pass deletes what it finds, so the next one starts from the top again.
	$posts   = zola_messages_by_email( $email, 1 );
	$removed = false;
	foreach ( $posts as $post ) {
		$removed = (bool) wp_delete_post( $post->ID, true ) || $removed;
	}
	return array(
		'items_removed'  => $removed,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => count( $posts ) < 50,
	);
}

/** Suggested words for the site's privacy policy. */
function zola_messages_privacy_text(): void {
	if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
		return;
	}
	wp_add_privacy_policy_content(
		'Zola',
		'<p>' . esc_html__( 'When you send a message with a form on this site, we keep your name, email address and what you wrote, and any other details the form asks for, together with the page you sent it from and when. We use them only to answer you. Messages can be kept by email and in the site’s dashboard; ask us and we will export or erase them.', 'zola' ) . '</p>'
	);
}
add_action( 'admin_init', 'zola_messages_privacy_text' );
