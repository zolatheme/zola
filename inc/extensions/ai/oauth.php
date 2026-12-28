<?php
/**
 * How a person lets an AI app in: OAuth 2.1 with this site as its own sign-in.
 *
 * The app finds out where to ask (zola/v1/oauth/resource and the metadata under
 * it), says who it is, and sends the person to /zola-connect, where they sign in
 * to WordPress as usual and choose what the app may do. The app then gets a code
 * for its keys (connections.php). Nothing is stored for an app nobody approved:
 * its id is its name and addresses, signed.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The site as the one that gives out keys: everything about it is found under this address. */
function zola_ai_issuer(): string {
	return untrailingslashit( rest_url( 'zola/v1/oauth' ) );
}

/** The page where a person lets an app in. Not home_url(): a language plugin would put a language in it. */
function zola_ai_connect_url(): string {
	return untrailingslashit( (string) get_option( 'home' ) ) . '/zola-connect';
}

/* ---------- what an app reads first ---------- */

/** The routes an app finds, registered with the address it talks to. */
function zola_ai_register_oauth_routes(): void {
	$open = static fn( string $method, callable $answer ): array => array( 'methods' => $method, 'callback' => $answer, 'permission_callback' => '__return_true' );
	register_rest_route( 'zola/v1', '/oauth/resource', $open( 'GET', static fn(): WP_REST_Response => zola_ai_response( zola_ai_resource() ) ) );
	// Apps look for either, under the issuer.
	foreach ( array( 'openid-configuration', 'oauth-authorization-server' ) as $name ) {
		register_rest_route( 'zola/v1', '/oauth/\.well-known/' . $name, $open( 'GET', static fn(): WP_REST_Response => zola_ai_response( zola_ai_metadata() ) ) );
	}
	register_rest_route( 'zola/v1', '/oauth/jwks', $open( 'GET', static fn(): WP_REST_Response => zola_ai_response( array( 'keys' => array() ) ) ) );
	register_rest_route( 'zola/v1', '/oauth/register', $open( 'POST', 'zola_ai_rest_register' ) );
	register_rest_route( 'zola/v1', '/oauth/token', $open( 'POST', 'zola_ai_rest_token' ) );
	register_rest_route( 'zola/v1', '/oauth/revoke', $open( 'POST', 'zola_ai_rest_revoke' ) );
}

/** What is protected, and who gives out the keys (RFC 9728). */
function zola_ai_resource(): array {
	return array(
		'resource'                 => zola_ai_url(),
		'resource_name'            => zola_ai_words( get_bloginfo( 'name' ) ),
		'authorization_servers'    => array( zola_ai_issuer() ),
		'scopes_supported'         => ZOLA_AI_SCOPES,
		'bearer_methods_supported' => array( 'header' ),
	);
}

/** Who gives out the keys, and how (RFC 8414). The last three are only there for apps that read it as OpenID. */
function zola_ai_metadata(): array {
	$issuer = zola_ai_issuer();
	return array(
		'issuer'                                         => $issuer,
		'authorization_endpoint'                         => zola_ai_connect_url(),
		'token_endpoint'                                 => $issuer . '/token',
		'registration_endpoint'                          => $issuer . '/register',
		'revocation_endpoint'                            => $issuer . '/revoke',
		'scopes_supported'                               => ZOLA_AI_SCOPES,
		'response_types_supported'                       => array( 'code' ),
		'response_modes_supported'                       => array( 'query' ),
		'grant_types_supported'                          => array( 'authorization_code', 'refresh_token' ),
		'token_endpoint_auth_methods_supported'          => array( 'none' ),
		'revocation_endpoint_auth_methods_supported'     => array( 'none' ),
		'code_challenge_methods_supported'               => array( 'S256' ),
		'client_id_metadata_document_supported'          => true,
		'authorization_response_iss_parameter_supported' => true,
		'jwks_uri'                                       => $issuer . '/jwks',
		'subject_types_supported'                        => array( 'public' ),
		'id_token_signing_alg_values_supported'          => array( 'RS256' ),
	);
}

/** The path asked for, without the query. */
function zola_ai_asked_path(): string {
	return untrailingslashit( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ) );
}

/** The two pages outside the REST API: where a person lets an app in, and the metadata at the root of the host, where apps look first. */
function zola_ai_pages(): void {
	if ( ! zola_ai_on() ) {
		return;
	}
	$path = zola_ai_asked_path();
	if ( (string) wp_parse_url( zola_ai_connect_url(), PHP_URL_PATH ) === $path ) {
		zola_ai_connect_page();
		exit;
	}
	$root = array(
		'/.well-known/oauth-protected-resource' . wp_parse_url( zola_ai_url(), PHP_URL_PATH )      => 'zola_ai_resource',
		'/.well-known/oauth-authorization-server' . wp_parse_url( zola_ai_issuer(), PHP_URL_PATH ) => 'zola_ai_metadata',
		'/.well-known/openid-configuration' . wp_parse_url( zola_ai_issuer(), PHP_URL_PATH )       => 'zola_ai_metadata',
	);
	if ( isset( $root[ $path ] ) ) {
		header( 'Access-Control-Allow-Origin: *' );
		nocache_headers();
		wp_send_json( $root[ $path ]() );
	}
}
add_action( 'init', 'zola_ai_pages', 20 );

/* ---------- who the app is ---------- */

/** Whether an address may get the answer: HTTPS, this computer, or an app's own kind of address, such as cursor://. */
function zola_ai_redirect_ok( mixed $url ): bool {
	if ( ! is_string( $url ) || strlen( $url ) > 500 || ! preg_match( '~^([a-z][a-z0-9+.-]*):/?/?[^\s"<>\\\\#]+$~iD', $url, $found ) ) {
		return false;
	}
	$scheme = strtolower( $found[1] );
	if ( 'http' === $scheme ) {
		return zola_ai_is_loopback( $url );
	}
	return 'https' === $scheme ? '' !== (string) wp_parse_url( $url, PHP_URL_HOST ) : ! in_array( $scheme, array( 'javascript', 'data', 'vbscript', 'file', 'blob', 'about', 'ftp', 'mailto', 'tel', 'ws', 'wss', 'view-source' ), true );
}

/** Whether an address is one the app named. On this computer the port may be another one each time (RFC 8252). */
function zola_ai_redirect_known( string $url, array $named ): bool {
	if ( in_array( $url, $named, true ) ) {
		return true;
	}
	$portless = static fn( string $one ): string => (string) preg_replace( '~^(http://(?:\[::1\]|[^/:?]+)):\d+~i', '$1', $one );
	return zola_ai_is_loopback( $url ) && in_array( $portless( $url ), array_map( $portless, array_filter( $named, 'zola_ai_is_loopback' ) ), true );
}

/** Sign what an app said about itself. */
function zola_ai_sign( string $text ): string {
	return hash_hmac( 'sha256', 'zola_ai_client|' . $text, wp_salt( 'auth' ) );
}

/** An app says who it is (RFC 7591) and gets an id that holds its name and addresses, signed. Nothing is stored. */
function zola_ai_rest_register( WP_REST_Request $request ): WP_REST_Response {
	$sent  = $request->get_json_params();
	$sent  = is_array( $sent ) ? $sent : array();
	$urls  = array_values( array_unique( array_filter( (array) ( $sent['redirect_uris'] ?? array() ), 'zola_ai_redirect_ok' ) ) );
	$wrong = static fn( string $code, string $message ): WP_REST_Response => zola_ai_response( array( 'error' => $code, 'error_description' => $message ), 400 );
	if ( ! $urls || count( $urls ) > 10 ) {
		return $wrong( 'invalid_redirect_uri', 'Name one to ten redirect_uris: https addresses, addresses on this computer (http://localhost or http://127.0.0.1), or an app’s own scheme.' );
	}
	$name = mb_substr( sanitize_text_field( is_string( $sent['client_name'] ?? null ) ? $sent['client_name'] : '' ), 0, 100 );
	$text = (string) wp_json_encode( array( 'n' => $name, 'r' => $urls ) );
	if ( strlen( $text ) > 2000 ) {
		return $wrong( 'invalid_client_metadata', 'The redirect_uris are too long.' );
	}
	return zola_ai_response( array(
		'client_id'                  => rtrim( strtr( base64_encode( $text ), '+/', '-_' ), '=' ) . '.' . zola_ai_sign( $text ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- An id that can travel in an address.
		'client_id_issued_at'        => time(),
		'client_name'                => $name,
		'redirect_uris'              => $urls,
		'grant_types'                => array( 'authorization_code', 'refresh_token' ),
		'response_types'             => array( 'code' ),
		'token_endpoint_auth_method' => 'none',
	), 201 );
}

/**
 * The app behind an id: its name, its addresses and where it lives, or an error
 * in words for the person.
 *
 * @return array{name: string, urls: string[], from: string}|WP_Error
 */
function zola_ai_client( string $id ): array|WP_Error {
	if ( str_starts_with( $id, 'https://' ) ) {
		return zola_ai_client_document( $id );
	}
	list( $text, $sign ) = explode( '.', $id, 2 ) + array( '', '' );
	$text = (string) base64_decode( strtr( $text, '-_', '+/' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- See zola_ai_rest_register().
	$said = '' !== $text && hash_equals( zola_ai_sign( $text ), $sign ) ? json_decode( $text, true ) : null;
	if ( ! is_array( $said ) ) {
		return new WP_Error( 'zola_ai_client', __( 'This site does not know the app that sent you here. Remove the site from the app and add it again.', 'zola' ) );
	}
	return array( 'name' => (string) $said['n'], 'urls' => (array) $said['r'], 'from' => '' );
}

/** An app whose id is the address of a page about it. Read only when a person is at the door, and kept for an hour. */
function zola_ai_client_document( string $url ): array|WP_Error {
	$wrong = new WP_Error( 'zola_ai_client', __( 'The app’s own description of itself could not be read, so it cannot be let in. Try again in a while.', 'zola' ) );
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( strlen( $url ) > 500 || in_array( $path, array( '', '/' ), true ) || str_contains( $url, '#' ) || str_contains( $path, '/.' ) || null !== wp_parse_url( $url, PHP_URL_USER ) || ! wp_http_validate_url( $url ) ) {
		return $wrong;
	}
	$key  = 'zola_ai_client_' . md5( $url );
	$said = get_transient( $key );
	if ( ! is_array( $said ) ) {
		$answer = wp_safe_remote_get( $url, array( 'timeout' => 5, 'redirection' => 0, 'limit_response_size' => 20 * KB_IN_BYTES, 'headers' => array( 'Accept' => 'application/json' ), 'user-agent' => 'WordPress' ) );
		$said   = 200 === wp_remote_retrieve_response_code( $answer ) ? json_decode( wp_remote_retrieve_body( $answer ), true ) : null;
		if ( ! is_array( $said ) || ( $said['client_id'] ?? '' ) !== $url || ! is_array( $said['redirect_uris'] ?? null ) ) {
			return $wrong;
		}
		$said = array(
			'name' => mb_substr( sanitize_text_field( is_string( $said['client_name'] ?? null ) ? $said['client_name'] : '' ), 0, 100 ),
			'urls' => array_slice( array_values( array_filter( $said['redirect_uris'], 'zola_ai_redirect_ok' ) ), 0, 30 ),
			'from' => (string) wp_parse_url( $url, PHP_URL_HOST ),
		);
		set_transient( $key, $said, HOUR_IN_SECONDS );
	}
	return $said;
}

/* ---------- the page where a person lets it in ---------- */

/** What the app sent the person here with. */
function zola_ai_asked(): array {
	$asked = array();
	foreach ( array( 'client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'state', 'resource' ) as $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared or checked below, and given back as it came.
		$asked[ $key ] = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : '';
	}
	return $asked;
}

/** The app's address with an answer in it. */
function zola_ai_answer_url( array $asked, array $answer ): string {
	$answer += array( 'iss' => zola_ai_issuer() ) + ( '' === $asked['state'] ? array() : array( 'state' => $asked['state'] ) );
	return $asked['redirect_uri'] . ( str_contains( $asked['redirect_uri'], '?' ) ? '&' : '?' ) . http_build_query( $answer, '', '&', PHP_QUERY_RFC3986 );
}

/** Send the person back to the app. */
function zola_ai_go_back( array $asked, array $answer ): never {
	// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Another site or an app by design: the address was checked against the ones the app named.
	wp_redirect( zola_ai_answer_url( $asked, $answer ), 302, 'Zola' );
	exit;
}

/** Let an app in: sign in, see who asks, choose what it may do. */
function zola_ai_connect_page(): void {
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The name cache plugins look for.
	do_action( 'litespeed_control_set_nocache', 'zola ai' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
	nocache_headers();
	header( 'X-Frame-Options: DENY' );
	header( "Content-Security-Policy: frame-ancestors 'none'" );
	header( 'Referrer-Policy: no-referrer' );
	switch_to_locale( is_user_logged_in() ? get_user_locale() : get_locale() );

	if ( ! zola_ai_is_safe_here() ) {
		zola_ai_connect_error( __( 'This site has to be opened over HTTPS before an app can connect to it.', 'zola' ) );
	}
	$asked  = zola_ai_asked();
	$client = '' === $asked['client_id'] ? null : ( is_user_logged_in() ? zola_ai_client( $asked['client_id'] ) : true );
	if ( null === $client ) {
		zola_ai_connect_error( __( 'This page is opened by an AI app that wants to connect to the site. There is nothing to see here on its own.', 'zola' ) );
	}
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( zola_ai_connect_url() . '?' . http_build_query( array_filter( $asked, static fn( string $one ): bool => '' !== $one ), '', '&', PHP_QUERY_RFC3986 ) ) );
		exit;
	}
	if ( is_wp_error( $client ) ) {
		zola_ai_connect_error( $client->get_error_message() );
	}
	// Until the address is known to be the app's own, nobody is sent there.
	if ( ! zola_ai_redirect_ok( $asked['redirect_uri'] ) || ! zola_ai_redirect_known( $asked['redirect_uri'], $client['urls'] ) ) {
		zola_ai_connect_error( __( 'The app asked to be answered at an address that is not one of its own, so it was not let in.', 'zola' ) );
	}
	if ( 'code' !== $asked['response_type'] ) {
		zola_ai_go_back( $asked, array( 'error' => 'unsupported_response_type' ) );
	}
	if ( 'S256' !== $asked['code_challenge_method'] || ! preg_match( '/^[A-Za-z0-9_-]{43}$/D', $asked['code_challenge'] ) ) {
		zola_ai_go_back( $asked, array( 'error' => 'invalid_request', 'error_description' => 'A code_challenge with the method S256 is needed.' ) );
	}
	if ( '' !== $asked['resource'] && untrailingslashit( $asked['resource'] ) !== zola_ai_url() ) {
		zola_ai_go_back( $asked, array( 'error' => 'invalid_target', 'error_description' => 'Keys are given for ' . zola_ai_url() . ' only.' ) );
	}
	if ( ! current_user_can( 'edit_posts' ) ) {
		zola_ai_connect_error( __( 'Only people who write on this site can connect an app to it.', 'zola' ) );
	}

	if ( isset( $_POST['zola_ai_answer'] ) ) {
		check_admin_referer( 'zola_ai_connect' );
		if ( 'yes' !== $_POST['zola_ai_answer'] ) {
			zola_ai_go_back( $asked, array( 'error' => 'access_denied' ) );
		}
		$change = current_user_can( 'edit_theme_options' );
		$code   = wp_generate_password( 43, false );
		set_transient( 'zola_ai_code_' . zola_ai_print( $code ), array(
			'user'      => get_current_user_id(),
			'client'    => $asked['client_id'],
			'name'      => $client['name'],
			'redirect'  => $asked['redirect_uri'],
			'challenge' => $asked['code_challenge'],
			'may'       => array( 'write' => $change && 'write' === ( $_POST['zola_ai_may'] ?? '' ), 'delete' => $change && ! empty( $_POST['zola_ai_delete'] ) ),
		), 5 * MINUTE_IN_SECONDS );
		zola_ai_go_back( $asked, array( 'code' => $code ) );
	}
	zola_ai_connect_form( $asked, $client );
}

/** Where the answer goes, in words a person can check. */
function zola_ai_place( string $url ): string {
	if ( zola_ai_is_loopback( $url ) ) {
		return __( 'an app on this computer', 'zola' );
	}
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	return str_starts_with( strtolower( $url ), 'https:' ) ? $host : strtok( $url, ':' ) . '://' . $host;
}

/** The start and the end of the page around it. */
function zola_ai_connect_shell( string $title, callable $inside, int $status = 200 ): never {
	status_header( $status );
	$file = '/assets/css/admin/connect.css';
	wp_register_style( 'zola-connect', ZOLA_URI . $file, array(), (string) filemtime( ZOLA_DIR . $file ) );
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?php echo esc_html( $title . ' – ' . zola_ai_words( get_bloginfo( 'name' ) ) ); ?></title>
	<?php wp_print_styles( 'zola-connect' ); ?>
</head>
<body>
<main class="zola-connect">
	<h1><?php echo esc_html( $title ); ?></h1>
	<?php $inside(); ?>
</main>
</body>
</html>
	<?php
	exit;
}

/** The page when nobody can be let in. */
function zola_ai_connect_error( string $message ): never {
	zola_ai_connect_shell( __( 'The app could not connect', 'zola' ), static function () use ( $message ): void {
		echo '<p>' . esc_html( $message ) . '</p><p><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Go to the site', 'zola' ) . '</a></p>';
	}, 400 );
}

/** The page that asks. */
function zola_ai_connect_form( array $asked, array $client ): never {
	$name  = '' === $client['name'] ? __( 'An app without a name', 'zola' ) : $client['name'];
	$place = zola_ai_place( $asked['redirect_uri'] );
	/* translators: %s: the name of an app. */
	zola_ai_connect_shell( sprintf( __( 'Let %s in?', 'zola' ), $name ), static function () use ( $name, $place, $client ): void {
		$user = wp_get_current_user();
		?>
	<p><?php
		/* translators: 1: the name of an app, 2: the name of the site, 3: the name of the person signed in. */
		echo esc_html( sprintf( __( '%1$s wants to work on %2$s as you, %3$s. It never gets your password, and can never do more than you can.', 'zola' ), $name, zola_ai_words( get_bloginfo( 'name' ) ), $user->display_name ) );
	?></p>
	<dl>
		<div><dt><?php esc_html_e( 'You will be sent to', 'zola' ); ?></dt><dd><?php echo esc_html( $place ); ?></dd></div>
		<?php if ( '' !== $client['from'] ) : ?>
			<div><dt><?php esc_html_e( 'The app says it comes from', 'zola' ); ?></dt><dd><?php echo esc_html( $client['from'] ); ?></dd></div>
		<?php endif; ?>
	</dl>
	<p class="zola-connect__note"><?php esc_html_e( 'An app can give itself any name. Go on only if you have just started this yourself.', 'zola' ); ?></p>
	<form method="post">
		<?php wp_nonce_field( 'zola_ai_connect' ); ?>
		<?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
			<fieldset>
				<legend><?php esc_html_e( 'What it may do', 'zola' ); ?></legend>
				<label><input type="radio" name="zola_ai_may" value="read" checked> <span><b><?php esc_html_e( 'Only look', 'zola' ); ?></b> <?php esc_html_e( 'Read pages, designs, menus and settings.', 'zola' ); ?></span></label>
				<label><input type="radio" name="zola_ai_may" value="write"> <span><b><?php esc_html_e( 'Look and make changes', 'zola' ); ?></b> <?php esc_html_e( 'Also build pages, add pictures, and change menus, styles and settings. New pages are drafts unless you ask for more.', 'zola' ); ?></span></label>
				<label class="zola-connect__more"><input type="checkbox" name="zola_ai_delete" value="1"> <span><b><?php esc_html_e( 'Also delete', 'zola' ); ?></b> <?php esc_html_e( 'Move pages to the trash and remove shop rules.', 'zola' ); ?></span></label>
			</fieldset>
			<p class="zola-connect__note"><?php esc_html_e( 'You can change this, or end the connection, in Zola > AI.', 'zola' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'It will be able to read the site and change nothing. An administrator can allow more in Zola > AI.', 'zola' ); ?></p>
		<?php endif; ?>
		<div class="zola-connect__answer">
			<button type="submit" name="zola_ai_answer" value="yes"><?php esc_html_e( 'Let it in', 'zola' ); ?></button>
			<button type="submit" name="zola_ai_answer" value="no"><?php esc_html_e( 'No', 'zola' ); ?></button>
		</div>
	</form>
	<p class="zola-connect__who"><a href="<?php echo esc_url( wp_logout_url() ); ?>"><?php
		/* translators: %s: the name of the person signed in. */
		echo esc_html( sprintf( __( 'Not %s? Sign out', 'zola' ), $user->display_name ) );
	?></a></p>
		<?php
	} );
}

/* ---------- keys for a code ---------- */

/** One word the app sent, as a form or as JSON. */
function zola_ai_sent( WP_REST_Request $request, string $key ): string {
	$value = $request->get_body_params()[ $key ] ?? $request->get_json_params()[ $key ] ?? '';
	return is_string( $value ) ? $value : '';
}

/** Change a code, or the key to go on with, for a pair of keys. */
function zola_ai_rest_token( WP_REST_Request $request ): WP_REST_Response {
	$result = zola_ai_is_safe_here() ? zola_ai_exchange( $request ) : new WP_Error( 'invalid_request', 'This site has to be opened over HTTPS.' );
	return is_wp_error( $result )
		? zola_ai_response( array( 'error' => $result->get_error_code(), 'error_description' => $result->get_error_message() ), 400 )
		: zola_ai_response( $result, 200, array( 'Pragma' => 'no-cache' ) );
}

/** The keys an app asks for, or what is wrong. */
function zola_ai_exchange( WP_REST_Request $request ): array|WP_Error {
	$client   = zola_ai_sent( $request, 'client_id' );
	$resource = zola_ai_sent( $request, 'resource' );
	if ( '' !== $resource && untrailingslashit( $resource ) !== zola_ai_url() ) {
		return new WP_Error( 'invalid_target', 'Keys are given for ' . zola_ai_url() . ' only.' );
	}
	switch ( zola_ai_sent( $request, 'grant_type' ) ) {
		case 'refresh_token':
			return zola_ai_renew( zola_ai_sent( $request, 'refresh_token' ), $client );
		case 'authorization_code':
			$key  = 'zola_ai_code_' . zola_ai_print( zola_ai_sent( $request, 'code' ) );
			$code = get_transient( $key );
			// Whoever takes it away has it: a code works once.
			if ( ! is_array( $code ) || ! delete_transient( $key ) ) {
				return new WP_Error( 'invalid_grant', 'This code is not valid any more. Connect again.' );
			}
			$proof = rtrim( strtr( base64_encode( hash( 'sha256', zola_ai_sent( $request, 'code_verifier' ), true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE, RFC 7636.
			if ( $client !== $code['client'] || zola_ai_sent( $request, 'redirect_uri' ) !== $code['redirect'] || ! hash_equals( $code['challenge'], $proof ) ) {
				return new WP_Error( 'invalid_grant', 'The client_id, redirect_uri or code_verifier is not the one this code was given for.' );
			}
			$user       = get_user_by( 'id', $code['user'] );
			$connection = $user ? zola_ai_connect( $user, $code['name'], array( 'client' => $client, 'url' => $code['redirect'] ), $code['may'] ) : null;
			return $connection ? zola_ai_new_keys( $connection ) : new WP_Error( 'invalid_grant', 'The connection could not be kept.' );
	}
	return new WP_Error( 'unsupported_grant_type', 'Ask with authorization_code or refresh_token.' );
}

/** An app that says goodbye ends its connection. The answer is the same for a key nobody knows (RFC 7009). */
function zola_ai_rest_revoke( WP_REST_Request $request ): WP_REST_Response {
	$secret = zola_ai_sent( $request, 'token' );
	$found  = zola_ai_find_key( $secret, 'refresh' ) ?? zola_ai_find_key( $secret, 'access' );
	if ( $found ) {
		zola_ai_disconnect( $found[0]->ID );
	}
	return zola_ai_response( new stdClass() );
}
