<?php
/**
 * AI apps that work on the site through the Model Context Protocol (MCP): the
 * address they talk to, POST zola/v1/mcp. Off until it is turned on in
 * Zola > AI or Zola > Settings > Modules (theme mod zola_ai).
 *
 * Who may connect and how is in oauth.php and connections.php, what an app can
 * do in tools.php, the screen in screen.php. Words an app reads stay in
 * English; those a person reads are translated.
 *
 * Two ways of talking are answered, as the protocol asks of a server that wants
 * to work with old and new apps: since 2026-07-28 every request carries its
 * version, before that an app says "initialize" first. Neither needs a session,
 * so nothing is kept between two requests.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The version in which each request says what it speaks. */
const ZOLA_AI_VERSION = '2026-07-28';

/** The versions with a handshake that are still understood, the newest first. */
const ZOLA_AI_FORMER_VERSIONS = array( '2025-11-25', '2025-06-18', '2025-03-26' );

/** What an app may be allowed to do. */
const ZOLA_AI_SCOPES = array( 'read', 'write', 'delete' );

/** Whether AI apps may connect at all. */
function zola_ai_on(): bool {
	return wp_validate_boolean( get_theme_mod( 'zola_ai', false ) );
}

/** The address to give to an AI app. */
function zola_ai_url(): string {
	return untrailingslashit( rest_url( 'zola/v1/mcp' ) );
}

/** Whether an address is this computer itself. */
function zola_ai_is_loopback( string $url ): bool {
	return in_array( strtolower( trim( (string) wp_parse_url( $url, PHP_URL_HOST ), '[]' ) ), array( 'localhost', '127.0.0.1', '::1' ), true );
}

/** Keys and pages travel over HTTPS only, except on a site tried on one's own computer. */
function zola_ai_is_safe_here(): bool {
	return is_ssl() || zola_ai_is_loopback( zola_ai_url() );
}

/** The routes: the address apps talk to, and what oauth.php needs. */
function zola_ai_register_routes(): void {
	if ( ! zola_ai_on() ) {
		return;
	}
	register_rest_route( 'zola/v1', '/mcp', array(
		array(
			'methods'             => 'POST',
			'callback'            => 'zola_ai_answer',
			// Asked in the callback: a refusal has to say where to sign in.
			'permission_callback' => '__return_true',
		),
		array(
			'methods'             => 'GET, DELETE',
			'callback'            => 'zola_ai_only_post',
			'permission_callback' => '__return_true',
		),
	) );
	zola_ai_register_oauth_routes();
	add_filter( 'rest_allowed_cors_headers', static fn( array $headers ): array => array_merge( $headers, array( 'MCP-Protocol-Version', 'Mcp-Method', 'Mcp-Name' ) ) );
	add_filter( 'rest_exposed_cors_headers', static fn( array $headers ): array => array_merge( $headers, array( 'WWW-Authenticate' ) ) );
}
add_action( 'rest_api_init', 'zola_ai_register_routes' );

/** There are no streams to open and no sessions to end. */
function zola_ai_only_post(): WP_REST_Response {
	return new WP_REST_Response( null, 405, array( 'Allow' => 'POST' ) );
}

/* ---------- one request ---------- */

/** An answer that no cache keeps. */
function zola_ai_response( mixed $data, int $status = 200, array $headers = array() ): WP_REST_Response {
	return new WP_REST_Response( $data, $status, $headers + array( 'Cache-Control' => 'no-store' ) );
}

/** An error as JSON-RPC writes it. */
function zola_ai_error( mixed $id, int $code, string $message, int $status = 200, array $data = array() ): WP_REST_Response {
	$error = array( 'code' => $code, 'message' => $message ) + ( $data ? array( 'data' => $data ) : array() );
	return zola_ai_response( array( 'jsonrpc' => '2.0' ) + ( null === $id ? array() : array( 'id' => $id ) ) + array( 'error' => $error ), $status );
}

/**
 * Whether a request may come from here. Apps outside a browser send no origin.
 * Pages of other sites cannot use a person's sign-in here, since cookies do not
 * count, but a page without HTTPS could be anybody's.
 */
function zola_ai_origin_ok( string $origin ): bool {
	if ( '' === $origin ) {
		return true;
	}
	$scheme = strtolower( (string) wp_parse_url( $origin, PHP_URL_SCHEME ) );
	return '' !== $scheme && ( 'http' !== $scheme || zola_ai_is_loopback( $origin ) );
}

/** Answer one message from an app. */
function zola_ai_answer( WP_REST_Request $request ): WP_REST_Response {
	if ( ! zola_ai_origin_ok( (string) $request->get_header( 'origin' ) ) ) {
		return zola_ai_error( null, -32600, 'Requests from this origin are not accepted.', 403 );
	}
	if ( ! zola_ai_is_safe_here() ) {
		return zola_ai_error( null, -32600, 'This site has to be opened over HTTPS before an app can connect to it.', 403 );
	}
	$connection = zola_ai_connection_of( $request );
	if ( is_wp_error( $connection ) ) {
		return zola_ai_response(
			array( 'error' => $connection->get_error_code(), 'error_description' => $connection->get_error_message() ),
			401,
			array( 'WWW-Authenticate' => zola_ai_challenge( (string) $connection->get_error_code(), $connection->get_error_message() ) )
		);
	}

	$message = json_decode( $request->get_body(), true );
	if ( ! is_array( $message ) ) {
		return zola_ai_error( null, -32700, 'The request is not JSON.', 400 );
	}
	$id     = $message['id'] ?? null;
	$method = $message['method'] ?? '';
	$params = $message['params'] ?? array();
	if ( '2.0' !== ( $message['jsonrpc'] ?? '' ) || ! is_string( $method ) || ! is_array( $params ) || ! ( null === $id || is_string( $id ) || is_int( $id ) ) ) {
		return zola_ai_error( is_string( $id ) || is_int( $id ) ? $id : null, -32600, 'This is not one JSON-RPC 2.0 request.', 400 );
	}
	if ( null === $id || '' === $method ) {
		// Told, not asked: a notification, or the answer to a question that was never put.
		return zola_ai_response( null, array_key_exists( 'id', $message ) && '' !== $method ? 400 : 202 );
	}

	$modern = zola_ai_version_of( $request, $params );
	$wrong  = $modern ? zola_ai_check_headers( $request, $id, $method, $params ) : null;
	if ( $wrong ) {
		return $wrong;
	}
	$result = zola_ai_result( $method, $params, $connection, $modern );
	if ( null === $result ) {
		return zola_ai_error( $id, -32601, 'Method not found: ' . $method, $modern ? 404 : 200 );
	}
	if ( is_wp_error( $result ) ) {
		return zola_ai_error( $id, -32602, $result->get_error_message(), $modern ? 400 : 200 );
	}
	if ( $modern ) {
		$result = array( 'resultType' => 'complete' ) + $result + array( '_meta' => array( 'io.modelcontextprotocol/serverInfo' => zola_ai_server() ) );
	}
	return zola_ai_response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result ? $result : new stdClass() ) );
}

/** The version a request says it speaks, when it is one that says so in every request; else ''. */
function zola_ai_version_of( WP_REST_Request $request, array $params ): string {
	$said   = is_array( $params['_meta'] ?? null ) ? $params['_meta']['io.modelcontextprotocol/protocolVersion'] ?? '' : '';
	$header = (string) $request->get_header( 'mcp_protocol_version' );
	if ( is_string( $said ) && '' !== $said ) {
		return $said;
	}
	return '' === $header || in_array( $header, ZOLA_AI_FORMER_VERSIONS, true ) ? '' : $header;
}

/** What is wrong with the version, the headers or the "_meta" of a request, or null. */
function zola_ai_check_headers( WP_REST_Request $request, string|int $id, string $method, array $params ): ?WP_REST_Response {
	$meta    = is_array( $params['_meta'] ?? null ) ? $params['_meta'] : array();
	$version = $meta['io.modelcontextprotocol/protocolVersion'] ?? '';
	$name    = (string) $request->get_header( 'mcp_name' );
	if ( preg_match( '/^=\?base64\?(.*)\?=$/', $name, $found ) ) {
		$name = (string) base64_decode( $found[1], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- The protocol's way of writing a name in a header.
	}
	$header = (string) $request->get_header( 'mcp_protocol_version' );
	$asked  = array( 'MCP-Protocol-Version' => array( $header, $version ), 'Mcp-Method' => array( (string) $request->get_header( 'mcp_method' ), $method ) );
	if ( 'tools/call' === $method ) {
		$asked['Mcp-Name'] = array( $name, $params['name'] ?? '' );
	}
	foreach ( $asked as $title => $pair ) {
		if ( $pair[0] !== $pair[1] ) {
			return zola_ai_error( $id, -32020, 'Header mismatch: ' . $title . ' is missing or does not say what the body says.', 400 );
		}
	}
	if ( ZOLA_AI_VERSION !== $version ) {
		return zola_ai_error( $id, -32022, 'Unsupported protocol version', 400, array( 'supported' => array_merge( array( ZOLA_AI_VERSION ), ZOLA_AI_FORMER_VERSIONS ), 'requested' => $version ) );
	}
	foreach ( array( 'clientInfo', 'clientCapabilities' ) as $key ) {
		if ( ! is_array( $meta[ 'io.modelcontextprotocol/' . $key ] ?? null ) ) {
			return zola_ai_error( $id, -32602, 'Missing in _meta: io.modelcontextprotocol/' . $key, 400 );
		}
	}
	return null;
}

/* ---------- what is asked ---------- */

/** Who answers. */
function zola_ai_server(): array {
	return array( 'name' => 'zola', 'title' => zola_ai_words( get_bloginfo( 'name' ) ), 'version' => ZOLA_VERSION );
}

/** A title or name as plain words. */
function zola_ai_words( string $text ): string {
	return trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/**
 * The result of a method. Null for one that is not known, an error for wrong parameters.
 *
 * @param string  $method     Such as tools/list.
 * @param array   $params     What came with it.
 * @param WP_Post $connection The connection it came through.
 * @param string  $modern     The version it says it speaks, or '' for one with a handshake.
 */
function zola_ai_result( string $method, array $params, WP_Post $connection, string $modern ): array|WP_Error|null {
	require_once ZOLA_DIR . '/inc/extensions/ai/tools.php';
	$about = array( 'capabilities' => array( 'tools' => new stdClass() ), 'instructions' => zola_ai_instructions() );
	// How long an app may keep an answer: what a connection may do can be changed at any time.
	$fresh = '' === $modern ? array() : array( 'ttlMs' => 300000, 'cacheScope' => 'private' );
	switch ( $method ) {
		case 'initialize':
			if ( '' !== $modern ) {
				return null;
			}
			$asked = $params['protocolVersion'] ?? '';
			return array( 'protocolVersion' => in_array( $asked, ZOLA_AI_FORMER_VERSIONS, true ) ? $asked : ZOLA_AI_FORMER_VERSIONS[0], 'serverInfo' => zola_ai_server() ) + $about;
		case 'ping':
			return '' === $modern ? array() : null;
		case 'server/discover':
			return array( 'supportedVersions' => array_merge( array( ZOLA_AI_VERSION ), ZOLA_AI_FORMER_VERSIONS ) ) + $about + $fresh;
		case 'tools/list':
			return array( 'tools' => zola_ai_tools_for_app( $connection ) ) + $fresh;
		case 'tools/call':
			return zola_ai_call( $params, $connection );
	}
	return null;
}
