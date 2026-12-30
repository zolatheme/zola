<?php
/**
 * Checks for the connection of AI apps: what the address answers, how an app is
 * let in, and what its tools do. Included by content.php. The setting is only
 * turned on for these checks (a filter), and the pages and connections made here
 * are deleted at the end. What changes the whole site is tried in the throwaway
 * store alone.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$owner    = wp_get_current_user();
$ai_pages = $ai_apps = array();
$ai_https = $_SERVER['HTTPS'] ?? null;
$ai_on    = '__return_true';
$check    = static function ( string $name, mixed $ok, mixed $detail = '' ): void {
	zola_check( 'ai: ' . $name, (bool) $ok, is_string( $detail ) ? $detail : (string) wp_json_encode( $detail ) );
};
$ask      = static function ( string $method, string $path, $body = null, array $headers = array() ): WP_REST_Response {
	$request = new WP_REST_Request( $method, '/zola/v1' . $path );
	$request->set_header( 'content-type', is_array( $body ) ? 'application/json' : 'application/x-www-form-urlencoded' );
	foreach ( $headers as $name => $value ) {
		$request->set_header( $name, $value );
	}
	is_array( $body ) ? $request->set_body( (string) wp_json_encode( $body ) ) : $request->set_body_params( wp_parse_args( (string) $body ) );
	return rest_do_request( $request );
};

$check( 'off until it is turned on, and then nothing answers', ! zola_ai_on() || get_theme_mod( 'zola_ai' ), get_theme_mod( 'zola_ai' ) );
add_filter( 'theme_mod_zola_ai', $ai_on );
$_SERVER['HTTPS'] = 'on';
// The routes were left out while it was off.
do_action( 'rest_api_init', rest_get_server() );

// Finding out where to sign in.
$answer = $ask( 'POST', '/mcp', array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list' ) );
$header = (string) ( $answer->get_headers()['WWW-Authenticate'] ?? '' );
$check( 'without a key it says where to sign in, even to an administrator with cookies', 401 === $answer->get_status() && str_contains( $header, 'resource_metadata="' . rest_url( 'zola/v1/oauth/resource' ) . '"' ) && str_contains( $header, 'scope="read"' ) && ! str_contains( $header, 'error=' ), $header );
$answer = $ask( 'POST', '/mcp', array(), array( 'authorization' => 'Bearer zola_access_1_' . str_repeat( 'a', 43 ) ) );
$check( 'a wrong key is told so', 401 === $answer->get_status() && str_contains( $answer->get_headers()['WWW-Authenticate'], 'error="invalid_token"' ) );
$check( 'only POST', 405 === $ask( 'GET', '/mcp' )->get_status() && 405 === $ask( 'DELETE', '/mcp' )->get_status() );
$check( 'a page without HTTPS cannot ask, an app and this computer can', 403 === $ask( 'POST', '/mcp', array(), array( 'origin' => 'http://evil.example' ) )->get_status() && zola_ai_origin_ok( '' ) && zola_ai_origin_ok( 'https://claude.ai' ) && zola_ai_origin_ok( 'http://localhost:6274' ) && ! zola_ai_origin_ok( 'null' ) );
$resource = $ask( 'GET', '/oauth/resource' )->get_data();
$metadata = $ask( 'GET', '/oauth/.well-known/openid-configuration' )->get_data();
$check( 'the metadata names this site, and a proof key is needed', zola_ai_url() === $resource['resource'] && array( $metadata['issuer'] ) === $resource['authorization_servers'] && array( 'S256' ) === $metadata['code_challenge_methods_supported'] && $metadata === $ask( 'GET', '/oauth/.well-known/oauth-authorization-server' )->get_data(), $metadata );

// Who the app is.
$redirect = 'http://127.0.0.1:4711/callback';
$answer   = $ask( 'POST', '/oauth/register', array( 'client_name' => 'Test <b>app</b>', 'redirect_uris' => array( $redirect, 'https://app.example/done?a=1' ) ) );
$client   = (string) ( $answer->get_data()['client_id'] ?? '' );
$known    = zola_ai_client( $client );
$check( 'an app gets an id that holds its name and addresses', 201 === $answer->get_status() && 'Test app' === $known['name'] && in_array( $redirect, $known['urls'], true ), $answer->get_data() );
$check( 'an id somebody changed is not known', is_wp_error( zola_ai_client( substr( $client, 0, -1 ) . ( str_ends_with( $client, '0' ) ? '1' : '0' ) ) ) && is_wp_error( zola_ai_client( 'x' ) ) );
$bad = array( 'http://evil.example/', 'javascript:alert(1)', 'data:text/html,x', 'https://a.example/#x', "https://a.example/\n", 'https:///x', 'http://localhost@evil.example/', '' );
$check( 'addresses that could hurt are turned away, an app’s own kind is not', ! array_filter( $bad, 'zola_ai_redirect_ok' ) && zola_ai_redirect_ok( 'cursor://anysphere.cursor-mcp/oauth/callback' ) && 400 === $ask( 'POST', '/oauth/register', array( 'redirect_uris' => $bad ) )->get_status(), array_filter( $bad, 'zola_ai_redirect_ok' ) );
$check( 'on this computer the port may differ, elsewhere nothing may', zola_ai_redirect_known( 'http://127.0.0.1:9/callback', $known['urls'] ) && ! zola_ai_redirect_known( 'http://127.0.0.1:9/other', $known['urls'] ) && ! zola_ai_redirect_known( 'https://app.example/done?a=2', $known['urls'] ) );

// An app that describes itself at an address of its own. No request leaves: the answer is made up here.
$document = 'https://203.0.113.5/client.json';
$says     = array( 'client_id' => $document, 'client_name' => 'Described', 'redirect_uris' => array( 'https://app.example/cb', 'http://evil.example/' ) );
$web      = static function () use ( &$says ): array {
	return array( 'response' => array( 'code' => 200, 'message' => 'OK' ), 'headers' => array(), 'cookies' => array(), 'body' => wp_json_encode( $says ) );
};
$none  = static fn() => null;
$there = static fn( bool $external, string $host ): bool => '203.0.113.5' === $host || $external; // An address kept for examples: nobody has it.
add_filter( 'http_request_host_is_external', $there, 10, 2 );
add_filter( 'pre_http_request', $web );
add_filter( 'pre_transient_zola_ai_client_' . md5( $document ), $none ); // Asked again each time.
$check( 'an app can describe itself at an address', array( 'name' => 'Described', 'urls' => array( 'https://app.example/cb' ), 'from' => '203.0.113.5' ) === zola_ai_client( $document ), zola_ai_client( $document ) );
$says['client_id'] = 'https://203.0.113.5/other.json';
$check( 'a description of another app does not count', is_wp_error( zola_ai_client( $document ) ) );
$check( 'an app cannot make the site fetch from itself', is_wp_error( zola_ai_client( 'https://127.0.0.1/x.json' ) ) && is_wp_error( zola_ai_client( 'https://203.0.113.5/' ) ) && is_wp_error( zola_ai_client( 'https://203.0.113.5/../x' ) ) );
remove_filter( 'pre_http_request', $web );
remove_filter( 'http_request_host_is_external', $there );
remove_filter( 'pre_transient_zola_ai_client_' . md5( $document ), $none );
delete_transient( 'zola_ai_client_' . md5( $document ) );

// A code for a pair of keys.
$verifier = str_repeat( 'v', 50 );
$code     = static function ( array $may = array() ) use ( $client, $redirect, $verifier, $owner ): string {
	$code = wp_generate_password( 43, false );
	set_transient( 'zola_ai_code_' . zola_ai_print( $code ), array( 'user' => $owner->ID, 'client' => $client, 'name' => 'Test app', 'redirect' => $redirect, 'challenge' => rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ), 'may' => $may ), 60 );
	return $code;
};
$token = static fn( array $form ): WP_REST_Response => $ask( 'POST', '/oauth/token', http_build_query( $form + array( 'client_id' => $client ) ) );
$trade = static fn( string $code, array $form = array() ): WP_REST_Response => $token( $form + array( 'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $redirect, 'code_verifier' => $verifier ) );
$check( 'a code needs its proof, its address and its app', 400 === $trade( $code(), array( 'code_verifier' => 'x' ) )->get_status() && 400 === $trade( $code(), array( 'redirect_uri' => 'http://127.0.0.1:1/callback' ) )->get_status() && 400 === $trade( $code(), array( 'client_id' => 'x' ) )->get_status() && 'invalid_target' === $trade( $code(), array( 'resource' => 'https://other.example/' ) )->get_data()['error'] );
$once   = $code();
$answer = $trade( $once, array( 'resource' => zola_ai_url() ) );
$keys   = $answer->get_data();
$app    = zola_ai_find_key( (string) ( $keys['access_token'] ?? '' ), 'access' )[0] ?? null;
$ai_apps[] = $app->ID ?? 0;
$check( 'a code becomes a pair of keys, and may only read', 200 === $answer->get_status() && 'Bearer' === $keys['token_type'] && 'read' === $keys['scope'] && $app && (int) $app->post_author === $owner->ID && 'no-store' === $answer->get_headers()['Cache-Control'], $keys );
$check( 'a code works once', 'invalid_grant' === $trade( $once )->get_data()['error'] );
$check( 'keys are kept as fingerprints', ! str_contains( (string) wp_json_encode( get_post_meta( $app->ID ) ), $keys['access_token'] ) && ! str_contains( (string) wp_json_encode( get_post_meta( $app->ID ) ), $keys['refresh_token'] ) );
$renew = static fn( string $secret, array $form = array() ): WP_REST_Response => $token( $form + array( 'grant_type' => 'refresh_token', 'refresh_token' => $secret ) );
$next  = $renew( $keys['refresh_token'] )->get_data();
$check( 'the second key gives a new pair, also when asked twice at once', isset( $next['access_token'] ) && $next['refresh_token'] !== $keys['refresh_token'] && 200 === $renew( $keys['refresh_token'] )->get_status() && 400 === $renew( $next['refresh_token'], array( 'client_id' => 'x' ) )->get_status() && 400 === $renew( $next['access_token'] )->get_status() );
foreach ( zola_ai_keys( $app->ID ) as $key ) {
	if ( $key['used'] ) {
		update_post_meta( $app->ID, '_zola_ai_key', array( 'used' => time() - 600 ) + $key, $key );
	}
}
$check( 'an old key sent again later ends the connection', 400 === $renew( $keys['refresh_token'] )->get_status() && ! zola_ai_connection( $app->ID ) && 400 === $renew( $next['refresh_token'] )->get_status() );

// Talking to it.
$app       = zola_ai_connect( $owner, 'Test app', array( 'client' => $client, 'url' => $redirect ) );
$ai_apps[] = $app->ID;
$keys      = zola_ai_new_keys( $app );
$send      = static fn( array $message, array $headers = array() ): WP_REST_Response => $ask( 'POST', '/mcp', $message, $headers + array( 'authorization' => 'Bearer ' . $keys['access_token'] ) );
$say       = static fn( string $method, array $params = array() ): array => (array) $send( array( 'jsonrpc' => '2.0', 'id' => 7, 'method' => $method, 'params' => (object) $params ) )->get_data();
$use       = static function ( string $tool, array $in = array() ) use ( $say ): array {
	$result = $say( 'tools/call', array( 'name' => $tool, 'arguments' => (object) $in ) )['result'] ?? array( 'isError' => true, 'content' => array( array( 'text' => '' ) ) );
	$text   = $result['content'][0]['text'];
	return $result['isError'] ? array( 'error' => $text ) : (array) json_decode( $text, true );
};
$hello = $say( 'initialize', array( 'protocolVersion' => '2025-06-18', 'capabilities' => array(), 'clientInfo' => array( 'name' => 'x', 'version' => '1' ) ) )['result'];
$check( 'an app of before is greeted in its version, an unknown one in the newest of those', '2025-06-18' === $hello['protocolVersion'] && '' !== $hello['instructions'] && ZOLA_AI_FORMER_VERSIONS[0] === $say( 'initialize', array( 'protocolVersion' => '1999-01-01' ) )['result']['protocolVersion'], $hello );
$told = $send( array( 'jsonrpc' => '2.0', 'method' => 'notifications/initialized' ) );
$check( 'what is only told gets no answer', 202 === $told->get_status() && null === $told->get_data() );
$check( 'unknown methods, wrong messages and lists of them', -32601 === $say( 'resources/list' )['error']['code'] && 400 === $send( array( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping' ) ) )->get_status() && 400 === $send( array( 'id' => 1, 'method' => 'ping' ) )->get_status() && -32602 === $say( 'tools/call', array( 'name' => 'nothing' ) )['error']['code'] );
$meta   = array( 'io.modelcontextprotocol/protocolVersion' => ZOLA_AI_VERSION, 'io.modelcontextprotocol/clientInfo' => array( 'name' => 'x', 'version' => '1' ), 'io.modelcontextprotocol/clientCapabilities' => (object) array() );
$modern = static fn( string $method, array $params = array(), array $headers = array(), array $about = array() ): WP_REST_Response => $send( array( 'jsonrpc' => '2.0', 'id' => 'a', 'method' => $method, 'params' => $params + array( '_meta' => $about + $meta ) ), $headers + array( 'mcp-protocol-version' => ZOLA_AI_VERSION, 'mcp-method' => $method ) );
$found  = $modern( 'server/discover' )->get_data()['result'];
$check( 'an app of now finds out what is here', ZOLA_AI_VERSION === $found['supportedVersions'][0] && 'complete' === $found['resultType'] && 'private' === $found['cacheScope'] && isset( $found['_meta']['io.modelcontextprotocol/serverInfo'] ), $found );
$codes = array(
	$modern( 'tools/list', array(), array( 'mcp-method' => 'ping' ) )->get_data()['error']['code'],
	$modern( 'tools/call', array( 'name' => 'get_site' ) )->get_data()['error']['code'],
	$modern( 'tools/list', array(), array( 'mcp-protocol-version' => '2099-01-01' ), array( 'io.modelcontextprotocol/protocolVersion' => '2099-01-01' ) )->get_data()['error']['code'],
	$modern( 'tools/list', array(), array(), array( 'io.modelcontextprotocol/clientInfo' => null ) )->get_data()['error']['code'],
);
$check( 'its headers have to say what its message says', array( -32020, -32020, -32022, -32602 ) === $codes && 404 === $modern( 'initialize' )->get_status(), $codes );
$check( 'and then its tools work', false === ( $modern( 'tools/call', array( 'name' => 'get_site' ), array( 'mcp-name' => '=?base64?' . base64_encode( 'get_site' ) . '?=' ) )->get_data()['result']['isError'] ?? null ) );

// What it may do.
$names = static fn(): array => array_column( $say( 'tools/list' )['result']['tools'], 'name' );
$check( 'a new connection sees only what reads', in_array( 'get_content', $names(), true ) && ! array_intersect( array( 'create_content', 'delete_content', 'update_settings' ), $names() ), $names() );
$check( 'and is told where more is allowed', str_contains( $use( 'create_content', array( 'title' => 'x', 'elements' => array() ) )['error'], 'page=zola-ai' ) );
zola_ai_allow( $app->ID, array( 'delete' => true ) );
$check( 'deleting comes only with changing', ! zola_ai_allowed( $app )['delete'] );
zola_ai_allow( $app->ID, array( 'write' => true, 'off' => array( 'update_menu' ) ) );
$check( 'with more it sees more, but not what was turned off', in_array( 'create_content', $names(), true ) && ! in_array( 'delete_content', $names(), true ) && ! in_array( 'update_menu', $names(), true ) );
require_once ZOLA_DIR . '/inc/extensions/ai/tools.php';
$wrong = array();
foreach ( zola_ai_tools() as $name => $tool ) {
	if ( ! preg_match( '/^[a-z_]+$/', $name ) || ! in_array( $tool['scope'], ZOLA_AI_SCOPES, true ) || ! is_callable( $tool['run'] ) || '' === $tool['title'] . $tool['text'] || array_diff( $tool['needs'] ?? array(), array_keys( $tool['in'] ) ) || ! wp_roles()->roles['administrator']['capabilities'][ $tool['can'] ] ) {
		$wrong[] = $name;
	}
}
$check( 'every tool is whole', ! $wrong, $wrong );

// Reading.
$site = $use( 'get_site' );
$check( 'it reads the site', html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES ) === $site['name'] && isset( $site['colors']['accent'] ), $site );
$about = $use( 'list_elements', array( 'names' => array( 'heading', 'zola_section' ) ) );
$check( 'elements are told in English, with their choices, a device value once', 'Heading' === ( $about['elements']['heading']['title'] ?? '' ) && isset( $about['elements']['heading']['options']['level']['choices'] ) && true === ( $about['elements']['heading']['options']['size']['per_device'] ?? null ) && ! isset( $about['elements']['heading']['options']['size_m'] ) && ! isset( $about['elements']['heading']['options']['mt'] ) && isset( $about['every_element']['mt'] ), $about['elements'] ?? $about );
$designs = $use( 'list_designs' )['groups'];
$check( 'every design can be read', count( zola_builder_designs() ) === array_sum( array_map( static fn( array $group ): int => count( $group['designs'] ), $designs ) ) && 'section' === ( $use( 'get_design', array( 'name' => 'hero-split' ) )['elements'][0]['element'] ?? '' ) );
$check( 'icons by a word', in_array( 'phone', $use( 'list_icons', array( 'search' => 'phone' ) )['icons'], true ) );
$settings = (string) wp_json_encode( $use( 'get_settings' ) );
$check( 'code, tokens and addresses for mail are not told', str_contains( $settings, 'zola_breadcrumbs' ) && ! preg_match( '/zola_code_|zola_instagram_token|zola_form_to|"zola_ai"|zola_maintenance_key/', $settings ) );

// Writing a page.
$made = $use( 'create_content', array( 'title' => 'AI test <i>page</i>', 'elements' => array(
	array( 'design' => 'hero-split' ),
	array( 'element' => 'section', 'options' => array( 'nope' => 1, 'padding' => array( 'desktop' => '80px 0', 'mobile' => '40px 0' ) ), 'children' => array( array( 'element' => 'row', 'children' => array( array( 'element' => 'col', 'options' => array( 'span' => 6 ), 'children' => array(
		array( 'element' => 'heading', 'options' => array( 'level' => 9 ), 'text' => 'One & "two"' ),
		array( 'element' => 'html', 'text' => '<b>Bold</b><script>alert(1)</script>' ),
	) ) ) ) ) ),
) ) );
$id         = (int) ( $made['id'] ?? 0 );
$ai_pages[] = $id;
$check( 'it makes a page, as a draft', 'draft' === get_post_status( $id ) && 'AI test page' === get_post( $id )->post_title && 'templates/template-full-width.php' === get_page_template_slug( $id ), $made );
$check( 'it is told what could not be used', 3 === count( $made['not_used'] ?? array() ) && str_contains( implode( ' ', $made['not_used'] ), 'nope' ) && str_contains( implode( ' ', $made['not_used'] ), 'It is one of: "1", "2"' ), $made['not_used'] ?? '' );
$check( 'no app can post a script, not even for an administrator', ! str_contains( get_post( $id )->post_content, 'alert(' ) && str_contains( get_post( $id )->post_content, '<b>Bold</b>' ), get_post( $id )->post_content );
$ai_read = $use( 'get_content', array( 'id' => $id ) );
$check( 'it reads what it wrote, with a path for each element', '1/0/0/0' === ( $ai_read['elements'][1]['children'][0]['children'][0]['children'][0]['path'] ?? '' ) && 'One & "two"' === $ai_read['elements'][1]['children'][0]['children'][0]['children'][0]['text'] && '40px 0px' === $ai_read['elements'][1]['options']['padding_m'], $ai_read );
$edit = static fn( array $changes, ?string $hash = null ): array => $use( 'edit_elements', array( 'id' => $id, 'hash' => $hash ?? md5( get_post( $id )->post_content ), 'changes' => $changes ) );
$edit( array(
	array( 'do' => 'remove', 'path' => '0' ),
	array( 'do' => 'set', 'path' => '1/0/0/0', 'text' => 'New', 'options' => array( 'level' => 1, 'align' => 'center' ) ),
	array( 'do' => 'add', 'into' => '1/0/0', 'elements' => array( array( 'element' => 'button', 'text' => 'Go to the shop', 'options' => array( 'link' => '/shop/' ) ) ) ),
	array( 'do' => 'move', 'path' => '1/0/0/1', 'before' => '1/0/0/0' ),
) );
$now = zola_builder_parse_content( get_post( $id )->post_content );
$check( 'changes find their elements after others moved', 'section(row(col(html,heading,button)))' === $shape( $now ) && 'New' === $now[0]['children'][0]['children'][0]['children'][1]['content'], $shape( $now ) );
$edit( array( array( 'do' => 'set', 'path' => '0/0/0/1', 'options' => array( 'align' => null ) ) ) );
$check( 'null puts an option back', ! str_contains( get_post( $id )->post_content, 'center' ) && str_contains( get_post( $id )->post_content, '<h1>New</h1>' ) );
$before = get_post( $id )->post_content;
$wrong  = $edit( array( array( 'do' => 'set', 'path' => '0/0/0/1', 'text' => 'Lost' ), array( 'do' => 'remove', 'path' => '9' ), array( 'do' => 'add', 'into' => '', 'elements' => array( array( 'element' => 'col' ), array( 'element' => 'nothing' ) ) ), array( 'do' => 'move', 'path' => '0/0', 'into' => '0/0/0' ), array( 'do' => 'x' ) ) )['error'] ?? '';
$check( 'with one thing wrong nothing changes, and everything wrong is said', $before === get_post( $id )->post_content && str_contains( $wrong, '"9"' ) && str_contains( $wrong, 'col can only be in: row' ) && str_contains( $wrong, '"nothing"' ) && str_contains( $wrong, 'the one being moved' ) && str_contains( $wrong, 'Change 5' ), $wrong );
$check( 'a page someone changed since is read again first', str_contains( $edit( array( array( 'do' => 'remove', 'path' => '0' ) ), 'old' )['error'] ?? '', 'get_content again' ) && isset( $use( 'update_content', array( 'id' => $id, 'elements' => array() ) )['error'] ) );

// Code a person put there.
$code_there = "<!-- wp:zola/section -->\n\t<!-- wp:zola/row -->\n\t\t<!-- wp:zola/col -->\n\t\t\t<!-- wp:zola/html -->\n\t\t\t<script>var mine = 1;</script>\n\t\t\t<!-- /wp:zola/html -->\n\t\t<!-- /wp:zola/col -->\n\t<!-- /wp:zola/row -->\n<!-- /wp:zola/section -->\n\n<!-- wp:html -->\n<script>var too = 1;</script>\n<!-- /wp:html -->";
$holds      =& zola_ai_holds_code();
$holds      = false;
kses_remove_filters();
wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $code_there ) ) );
$edit( array( array( 'do' => 'add', 'into' => '0/0/0', 'elements' => array( array( 'element' => 'heading', 'text' => 'Beside it' ), array( 'html' => '<script>var theirs = 1;</script>' ) ) ) ) );
$now = get_post( $id )->post_content;
$check( 'code a person put on the page stays, code of an app does not', str_contains( $now, '<script>var mine = 1;</script>' ) && str_contains( $now, '<script>var too = 1;</script>' ) && str_contains( $now, 'Beside it' ) && ! str_contains( $now, '<script>var theirs' ), $now );
$use( 'update_content', array( 'id' => $id, 'title' => 'Another name', 'slug' => 'ai-test', 'excerpt' => "Two\nlines", 'header' => 'overlay', 'template' => 'default' ) );
$check( 'changing a page’s settings leaves its content alone', $now === get_post( $id )->post_content && 'Another name' === get_post( $id )->post_title && 'overlay' === get_post_meta( $id, '_zola_header_style', true ) && '' === get_page_template_slug( $id ) );
$check( 'what it cannot do is said', isset( $use( 'update_content', array( 'id' => $id, 'template' => 'x.php' ) )['error'], $use( 'update_content', array( 'id' => $id, 'featured_image' => $id ) )['error'], $use( 'get_content', array( 'id' => 0 ) )['error'], $use( 'get_content', array( 'id' => $id, 'more' => 1 ) )['error'], $use( 'set_template', array( 'slot' => 'nowhere', 'block' => 0 ) )['error'] ) );

// A trash, never the end.
zola_ai_allow( $app->ID, array( 'write' => true, 'delete' => true ) );
$gone = $use( 'delete_content', array( 'id' => $id ) );
$check( 'a page goes to the trash', 'trash' === ( $gone['status'] ?? '' ) && 'trash' === get_post_status( $id ) && isset( $use( 'delete_content', array( 'id' => $id ) )['error'] ) );
$home = (int) get_option( 'page_on_front' );
if ( $home ) {
	$check( 'the homepage stays', isset( $use( 'delete_content', array( 'id' => $home ) )['error'] ) && 'publish' === get_post_status( $home ) );
}
$log = zola_ai_log( $app );
$check( 'what it did is kept, the last first', count( $log ) <= ZOLA_AI_LOG && in_array( 'delete_content', array_column( $log, 'tool' ), true ) && in_array( false, array_column( $log, 'done' ), true ) && in_array( 'Another name', array_column( $log, 'about' ), true ), $log[0] ?? '' );

// Never more than the person.
$holds = false;
$role  = $owner->roles;
$few   = static fn( array $all ): array => array_intersect_key( $all, array( 'read' => 1, 'edit_posts' => 1, 'administrator' => 0 ) );
add_filter( 'user_has_cap', $few );
$check( 'someone who only writes posts gets no more through an app', ! array_intersect( array( 'update_settings', 'set_homepage', 'update_styles', 'upload_media' ), $names() ) && isset( $use( 'create_content', array( 'title' => 'x', 'elements' => array() ) )['error'], $use( 'create_content', array( 'type' => 'post', 'title' => 'x', 'status' => 'publish', 'elements' => array() ) )['error'] ), $names() );
remove_filter( 'user_has_cap', $few );
$none = static fn(): array => array( 'read' => true );
add_filter( 'user_has_cap', $none );
$check( 'someone who may not write any more has no connection', 401 === $send( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping' ) )->get_status() );
remove_filter( 'user_has_cap', $none );
update_post_meta( $app->ID, '_zola_ai_user', $owner->ID + 1 );
$check( 'a connection given to somebody else with the posts is worth nothing', 401 === $send( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping' ) )->get_status() );
update_post_meta( $app->ID, '_zola_ai_user', $owner->ID );
$ask( 'POST', '/oauth/revoke', http_build_query( array( 'token' => $keys['access_token'] ) ) );
$check( 'an app that says goodbye is gone', ! get_post( $app->ID ) && 200 === $ask( 'POST', '/oauth/revoke', 'token=x' )->get_status() );

// What changes the whole site: in the throwaway store only.
if ( getenv( 'ZOLA_TEST_SITE' ) ) {
	require __DIR__ . '/shop/ai-site.php';
}

foreach ( array_filter( $ai_pages ) as $made_id ) {
	wp_delete_post( $made_id, true );
}
array_map( 'zola_ai_disconnect', array_filter( $ai_apps ) );
$holds = false;
remove_filter( 'theme_mod_zola_ai', $ai_on );
if ( null === $ai_https ) {
	unset( $_SERVER['HTTPS'] );
} else {
	$_SERVER['HTTPS'] = $ai_https;
}
wp_set_current_user( $owner->ID );
kses_init();
