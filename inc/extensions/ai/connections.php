<?php
/**
 * The AI apps that are connected: who connected each, what it may do, its keys
 * and what it did last.
 *
 * A connection is a private post nobody can open, written by the person it works
 * for. An app never gets more than that person: every tool asks WordPress what
 * they may do, and a connection can only take away from it. Keys are kept as
 * fingerprints, so they cannot be read back from the database.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZOLA_AI_TYPE = 'zola_ai';

/** How long the two keys of an app last: one for its requests, one to get a new pair with. */
const ZOLA_AI_KEY_LIFE = array( 'access' => HOUR_IN_SECONDS, 'refresh' => 90 * DAY_IN_SECONDS );

/** How many of its last calls a connection remembers. */
const ZOLA_AI_LOG = 100;

function zola_ai_register_type(): void {
	register_post_type( ZOLA_AI_TYPE, array(
		'public'       => false,
		'show_ui'      => false,
		'show_in_rest' => false,
		'can_export'   => false,
		'query_var'    => false,
		'rewrite'      => false,
		'supports'     => array( 'title', 'author' ),
		'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'create_posts', 'delete_posts' ), 'do_not_allow' ),
	) );
}
add_action( 'init', 'zola_ai_register_type' );

/* ---------- keeping them ---------- */

/** Every connection, the last made first; or those of one person. */
function zola_ai_connections( int $user = 0 ): array {
	return get_posts( array( 'post_type' => ZOLA_AI_TYPE, 'post_status' => 'private', 'numberposts' => 200, 'suppress_filters' => true ) + ( $user ? array( 'author' => $user ) : array() ) );
}

/** One connection, or null. */
function zola_ai_connection( int $id ): ?WP_Post {
	$post = $id ? get_post( $id ) : null;
	// A connection stays with the person who made it, whatever happens to their posts.
	return $post && ZOLA_AI_TYPE === $post->post_type && (int) $post->post_author === (int) get_post_meta( $id, '_zola_ai_user', true ) ? $post : null;
}

/**
 * Keep a new connection.
 *
 * @param WP_User $user The person it works for.
 * @param string  $name The app's name.
 * @param array   $app  client (its id) and url (where it is answered), or password (an application password's id).
 * @param array   $may  write and delete, true or false.
 */
function zola_ai_connect( WP_User $user, string $name, array $app, array $may = array() ): ?WP_Post {
	zola_ai_tidy();
	$name = mb_substr( sanitize_text_field( $name ), 0, 100 );
	$id   = wp_insert_post( wp_slash( array(
		'post_type'   => ZOLA_AI_TYPE,
		'post_status' => 'private',
		'post_title'  => '' === $name ? __( 'An app without a name', 'zola' ) : $name,
		'post_author' => $user->ID,
		'meta_input'  => array( '_zola_ai_user' => $user->ID, '_zola_ai_app' => $app ),
	) ) );
	if ( ! $id ) {
		return null;
	}
	zola_ai_allow( $id, $may );
	return get_post( $id );
}

/** Keep what a connection may do: write, delete, and "off", the tools it may not use. */
function zola_ai_allow( int $id, array $may ): void {
	$write = ! empty( $may['write'] );
	update_post_meta( $id, '_zola_ai_may', array(
		'write'  => $write,
		'delete' => $write && ! empty( $may['delete'] ),
		'off'    => array_values( array_filter( (array) ( $may['off'] ?? array() ), 'is_string' ) ),
	) );
}

/** What a connection may do. */
function zola_ai_allowed( WP_Post $connection ): array {
	$may = get_post_meta( $connection->ID, '_zola_ai_may', true );
	return ( is_array( $may ) ? $may : array() ) + array( 'write' => false, 'delete' => false, 'off' => array() );
}

/** Where the app comes from: client and url, or password. */
function zola_ai_app( WP_Post $connection ): array {
	$app = get_post_meta( $connection->ID, '_zola_ai_app', true );
	return is_array( $app ) ? $app : array();
}

/** End a connection at once. */
function zola_ai_disconnect( int $id ): void {
	if ( ZOLA_AI_TYPE === get_post_type( $id ) ) {
		wp_delete_post( $id, true );
	}
}

/** Forget the connections that can never be used again: their keys ran out, or their application password is gone. */
function zola_ai_tidy(): void {
	foreach ( zola_ai_connections() as $connection ) {
		$password = zola_ai_app( $connection )['password'] ?? '';
		$usable   = '' === $password ? (bool) zola_ai_keys( $connection->ID ) : null !== WP_Application_Passwords::get_user_application_password( (int) $connection->post_author, $password );
		// One made this moment has no keys yet.
		if ( ! $usable && time() - (int) get_post_timestamp( $connection ) > 10 * MINUTE_IN_SECONDS ) {
			zola_ai_disconnect( $connection->ID );
		}
	}
}

/** Someone who leaves takes their connections along: their posts may be given to somebody else, these never. */
function zola_ai_forget_user( $user_id ): void {
	foreach ( zola_ai_connections( (int) $user_id ) as $connection ) {
		zola_ai_disconnect( $connection->ID );
	}
}
add_action( 'delete_user', 'zola_ai_forget_user' );
add_action( 'remove_user_from_blog', 'zola_ai_forget_user' );

/* ---------- keys ---------- */

/** The fingerprint a key is kept as. */
function zola_ai_print( string $key ): string {
	return hash( 'sha256', $key );
}

/** The keys of a connection that have not run out; the others are thrown away. One row each, so two requests at a time never undo each other. */
function zola_ai_keys( int $id ): array {
	$keys = array();
	foreach ( get_post_meta( $id, '_zola_ai_key' ) as $key ) {
		if ( is_array( $key ) && $key['until'] > time() ) {
			$keys[] = $key;
		} else {
			delete_post_meta( $id, '_zola_ai_key', $key );
		}
	}
	return $keys;
}

/** A new pair of keys, as the app is told them. */
function zola_ai_new_keys( WP_Post $connection ): array {
	$made = array();
	foreach ( ZOLA_AI_KEY_LIFE as $kind => $life ) {
		// The id says which connection to look at; the rest is the secret.
		$made[ $kind ] = 'zola_' . $kind . '_' . $connection->ID . '_' . wp_generate_password( 43, false );
		add_post_meta( $connection->ID, '_zola_ai_key', array( 'kind' => $kind, 'print' => zola_ai_print( $made[ $kind ] ), 'until' => time() + $life, 'used' => 0 ) );
	}
	return array(
		'access_token'  => $made['access'],
		'token_type'    => 'Bearer',
		'expires_in'    => ZOLA_AI_KEY_LIFE['access'],
		'refresh_token' => $made['refresh'],
		'scope'         => zola_ai_scope( $connection ),
	);
}

/** What a connection may do, as OAuth writes it: "read write". */
function zola_ai_scope( WP_Post $connection ): string {
	$may = zola_ai_allowed( $connection );
	return implode( ' ', array_filter( ZOLA_AI_SCOPES, static fn( string $scope ): bool => 'read' === $scope || $may[ $scope ] ) );
}

/**
 * Find the connection a key belongs to.
 *
 * @param string $secret What the app sent.
 * @param string $kind   access or refresh.
 * @return array{0: WP_Post, 1: array}|null The connection and the key as it is kept.
 */
function zola_ai_find_key( string $secret, string $kind ): ?array {
	if ( ! preg_match( '/^zola_' . $kind . '_(\d+)_[A-Za-z0-9]{43}$/D', $secret, $found ) ) {
		return null;
	}
	$connection = zola_ai_connection( (int) $found[1] );
	foreach ( $connection ? zola_ai_keys( $connection->ID ) : array() as $key ) {
		if ( $kind === $key['kind'] && hash_equals( $key['print'], zola_ai_print( $secret ) ) ) {
			return array( $connection, $key );
		}
	}
	return null;
}

/**
 * A new pair for an app that sends its refresh key. Each works once; for two
 * minutes it still does, for an app that asks twice at the same time or did not
 * get the answer. After that somebody else has it too, and the connection ends.
 */
function zola_ai_renew( string $secret, string $client ): array|WP_Error {
	$found = zola_ai_find_key( $secret, 'refresh' );
	if ( ! $found || ! hash_equals( (string) ( zola_ai_app( $found[0] )['client'] ?? '' ), $client ) ) {
		return new WP_Error( 'invalid_grant', 'This refresh token is not valid any more. Connect again.' );
	}
	list( $connection, $key ) = $found;
	if ( $key['used'] && time() - $key['used'] > 2 * MINUTE_IN_SECONDS ) {
		zola_ai_disconnect( $connection->ID );
		return new WP_Error( 'invalid_grant', 'This refresh token was used before, so the connection was ended. Connect again.' );
	}
	if ( ! $key['used'] ) {
		update_post_meta( $connection->ID, '_zola_ai_key', array( 'used' => time() ) + $key, $key );
	}
	return zola_ai_new_keys( $connection );
}

/* ---------- a request ---------- */

/** What the 401 answer says about where to sign in. */
function zola_ai_challenge( string $code, string $message ): string {
	return 'Bearer ' . ( 'missing_token' === $code ? '' : 'error="' . $code . '", error_description="' . $message . '", ' ) . 'resource_metadata="' . esc_url_raw( rest_url( 'zola/v1/oauth/resource' ) ) . '", scope="read"';
}

/**
 * The connection a request came through, with its person signed in for the rest
 * of the request. Only a key or an application password counts, never the
 * cookies of a browser.
 */
function zola_ai_connection_of( WP_REST_Request $request ): WP_Post|WP_Error {
	$sent       = (string) $request->get_header( 'authorization' );
	$connection = null;
	if ( preg_match( '/^Bearer\s+(\S+)$/i', $sent, $found ) ) {
		$key = zola_ai_find_key( $found[1], 'access' );
		if ( ! $key ) {
			return new WP_Error( 'invalid_token', 'The access token is not valid or has run out.' );
		}
		$connection = $key[0];
	} elseif ( rest_get_authenticated_app_password() ) {
		$connection = zola_ai_password_connection( wp_get_current_user(), (string) rest_get_authenticated_app_password() );
	}
	if ( ! $connection ) {
		return new WP_Error( 'missing_token', 'Sign in to this site first.' );
	}
	$user = get_user_by( 'id', (int) $connection->post_author );
	if ( ! $user || ! user_can( $user, 'edit_posts' ) ) {
		return new WP_Error( 'invalid_token', 'The person who connected this app may not work on this site any more.' );
	}
	wp_set_current_user( $user->ID );
	$holds =& zola_ai_holds_code();
	$holds = true;
	kses_init();
	if ( time() - (int) get_post_meta( $connection->ID, '_zola_ai_used', true ) > 5 * MINUTE_IN_SECONDS ) {
		update_post_meta( $connection->ID, '_zola_ai_used', time() );
	}
	return $connection;
}

/** The connection of an application password. It is made the first time the password is used, and may only read until more is allowed in Zola > AI. */
function zola_ai_password_connection( WP_User $user, string $password ): ?WP_Post {
	foreach ( zola_ai_connections( $user->ID ) as $connection ) {
		if ( ( zola_ai_app( $connection )['password'] ?? '' ) === $password ) {
			return zola_ai_connection( $connection->ID );
		}
	}
	$about = WP_Application_Passwords::get_user_application_password( $user->ID, $password );
	return zola_ai_connect( $user, (string) ( $about['name'] ?? '' ), array( 'password' => $password ) );
}

/**
 * Whether code is held back: while an app works, nobody may post scripts, not
 * even an administrator. What an app writes can come from a page it read.
 */
function &zola_ai_holds_code(): bool {
	static $holds = false;
	return $holds;
}
add_filter( 'map_meta_cap', static fn( array $caps, string $cap ): array => 'unfiltered_html' === $cap && zola_ai_holds_code() ? array( 'do_not_allow' ) : $caps, 10, 2 );

/* ---------- what it did ---------- */

/** Remember a call. */
function zola_ai_remember( WP_Post $connection, string $tool, string $about, bool $done ): void {
	$log   = get_post_meta( $connection->ID, '_zola_ai_log', true );
	$log   = is_array( $log ) ? $log : array();
	$log[] = array( 'time' => time(), 'tool' => $tool, 'about' => mb_substr( $about, 0, 120 ), 'done' => $done );
	update_post_meta( $connection->ID, '_zola_ai_log', wp_slash( array_slice( $log, -ZOLA_AI_LOG ) ) );
}

/** The last calls, the newest first. */
function zola_ai_log( WP_Post $connection ): array {
	$log = get_post_meta( $connection->ID, '_zola_ai_log', true );
	return array_reverse( is_array( $log ) ? $log : array() );
}
