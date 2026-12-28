<?php
/**
 * What an AI app can change around the pages: menus, styles, settings,
 * templates, the homepage, files and shop rules. Included by content-ai.php,
 * which defines $use, in the throwaway store only. Everything is put back, also
 * when a check stops half-way.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$kept_mods    = get_option( 'theme_mods_' . get_stylesheet() );
$kept_options = array_combine( array( 'show_on_front', 'page_on_front', 'page_for_posts' ), array_map( 'get_option', array( 'show_on_front', 'page_on_front', 'page_for_posts' ) ) );
$kept_rules   = get_option( 'zola_shop_rules' );
$elements     =& zola_builder_elements_store();
$kept_element = $elements;
$made_here    = array();
$put_back     = static function () use ( &$made_here, &$elements, $kept_mods, $kept_options, $kept_rules, $kept_element ): void {
	$elements = $kept_element; // The checks after these start from the site's own values.
	update_option( 'theme_mods_' . get_stylesheet(), $kept_mods );
	array_map( 'update_option', array_keys( $kept_options ), $kept_options );
	false === $kept_rules ? delete_option( 'zola_shop_rules' ) : update_option( 'zola_shop_rules', $kept_rules );
	foreach ( $made_here as $one ) {
		is_nav_menu( $one ) ? wp_delete_nav_menu( $one ) : wp_delete_post( $one, true );
	}
	foreach ( array( 'category' => 'Made by an app', 'post_tag' => 'made by an app' ) as $taxonomy => $name ) {
		$term = get_term_by( 'name', $name, $taxonomy );
		$term && wp_delete_term( $term->term_id, $taxonomy );
	}
	$made_here = array();
};
register_shutdown_function( $put_back );

$app       = zola_ai_connect( $owner, 'Test app', array( 'client' => $client, 'url' => $redirect ), array( 'write' => true, 'delete' => true ) );
$ai_apps[] = $app->ID;
$keys      = zola_ai_new_keys( $app );
// The helpers above kept the keys of the first connection.
$use = static function ( string $tool, array $in = array() ) use ( $ask, $keys ): array {
	$result = $ask( 'POST', '/mcp', array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => array( 'name' => $tool, 'arguments' => (object) $in ) ), array( 'authorization' => 'Bearer ' . $keys['access_token'] ) )->get_data()['result'];
	return $result['isError'] ? array( 'error' => $result['content'][0]['text'] ) : (array) json_decode( $result['content'][0]['text'], true );
};

// Menus.
$shop_page   = wc_get_page_id( 'shop' );
$menu        = $use( 'update_menu', array( 'name' => 'Made by an app', 'places' => array( 'primary' ), 'items' => array( array( 'page' => $shop_page ), array( 'title' => 'More & more', 'url' => '#', 'tag' => 'New', 'icon' => 'phone', 'children' => array( array( 'title' => 'Below', 'page' => wc_get_page_id( 'cart' ) ) ) ) ) ) );
$made_here[] = $menu['id'] ?? 0;
$check( 'it makes a menu, with items under others', 3 === count( $menu['items'] ?? array() ) && $menu['items'][2]['parent'] === $menu['items'][1]['id'] && 'New' === $menu['items'][1]['tag'] && $shop_page === $menu['items'][0]['page'] && $menu['id'] === get_nav_menu_locations()['primary'], $menu );
$changed = $use( 'update_menu', array( 'menu' => $menu['id'], 'items' => array( array( 'id' => $menu['items'][1]['id'], 'title' => 'Less' ) ), 'remove' => array( $menu['items'][0]['id'] ) ) );
$check( 'a change to a menu keeps what is not named', 2 === count( $changed['items'] ?? array() ) && 'Less' === $changed['items'][0]['title'] && 'New' === $changed['items'][0]['tag'] && '#' === $changed['items'][0]['url'], $changed );
$check( 'nothing of a menu changes when a part is wrong', isset( $use( 'update_menu', array( 'menu' => $menu['id'], 'name' => 'Other', 'items' => array( array( 'id' => $shop_page ) ) ) )['error'] ) && 'Made by an app' === wp_get_nav_menu_object( $menu['id'] )->name );

// Styles and settings.
$styles = $use( 'update_styles', array( 'values' => array( 'zola_accent_color' => '#0f766e', 'nope' => 1 ), 'dark' => array( 'accent' => '#5eead4' ), 'colors' => array( array( 'name' => 'custom-sand', 'label' => 'Sand', 'value' => '#e7d8c0' ) ), 'element_defaults' => array( 'button' => array( 'radius' => '0px', 'link' => 'x' ) ) ) );
$check( 'it changes the styles and is told what is not one', '#0f766e' === get_theme_mod( 'zola_accent_color' ) && isset( zola_palette_colors()['custom-sand'] ) && '0px' === ( get_theme_mod( 'zola_element_defaults' )['zola_button']['radius'] ?? '' ) && str_contains( $styles['not_used'][0] ?? '', 'nope, button.link' ), $styles['not_used'] ?? $styles );
$use( 'update_styles', array( 'colors' => array( array( 'name' => 'custom-sky', 'label' => 'Sky', 'value' => '#00aaff' ) ) ) );
$check( 'colors that are not named stay', isset( zola_palette_colors()['custom-sand'], zola_palette_colors()['custom-sky'] ) && '#5eead4' === zola_palette()['dark']['accent'] );
$answer = $use( 'update_settings', array( 'settings' => array( 'zola_breadcrumbs' => true, 'zola_shop_quick_view' => false, 'zola_shop_per_page' => 24, 'zola_ai' => false, 'zola_code_head' => '<script>1</script>', 'zola_form_to' => 'a@example.com', 'zola_maintenance' => 'nope' ) ) );
$check( 'it changes settings, but not code, mail or the switch for itself', 3 === ( $answer['changed'] ?? 0 ) && 4 === count( $answer['not_used'] ) && get_theme_mod( 'zola_breadcrumbs' ) && 24 === get_theme_mod( 'zola_shop_per_page' ) && '' === get_theme_mod( 'zola_code_head', '' ) && '' === get_theme_mod( 'zola_form_to', '' ), $answer );

// Parts of the site.
$header      = $use( 'create_content', array( 'type' => 'block', 'title' => 'Made by an app', 'status' => 'publish', 'elements' => array( array( 'design' => 'header-classic' ) ) ) );
$made_here[] = $header['id'] ?? 0;
$use( 'set_template', array( 'slot' => 'header', 'block' => $header['id'] ) );
$check( 'a Block becomes the header, and then stays', $header['id'] === zola_site_template_id( 'header' ) && isset( $use( 'delete_content', array( 'id' => $header['id'] ) )['error'] ) );
$use( 'set_template', array( 'slot' => 'header', 'block' => 0 ) );
$check( 'and the theme’s own comes back', 0 === zola_site_template_id( 'header' ) );
$front       = $use( 'create_content', array( 'title' => 'Made by an app', 'status' => 'publish', 'elements' => array( array( 'design' => 'hero-title' ) ) ) );
$made_here[] = $front['id'] ?? 0;
$use( 'set_homepage', array( 'page' => $front['id'] ) );
$check( 'it chooses the homepage, which then stays', $front['id'] === (int) get_option( 'page_on_front' ) && isset( $use( 'delete_content', array( 'id' => $front['id'] ) )['error'] ) );

// Posts and popups.
$post        = $use( 'create_content', array( 'type' => 'post', 'title' => 'Made by an app', 'categories' => array( 'Made by an app' ), 'tags' => array( 'made by an app' ), 'elements' => array( array( 'html' => '<p>Hello</p>' ) ) ) );
$made_here[] = $post['id'] ?? 0;
$post        = $use( 'get_content', array( 'id' => $post['id'] ?? 0 ) );
$check( 'a post with a category and a tag of its own', array( 'Made by an app' ) === ( $post['categories'] ?? null ) && array( 'made by an app' ) === $post['tags'] && '<p>Hello</p>' === $post['elements'][0]['html'], $post );
$popup       = $use( 'create_content', array( 'type' => 'popup', 'title' => 'Made by an app', 'popup' => array( 'trigger' => 'exit', 'days' => 3 ), 'elements' => array() ) );
$made_here[] = $popup['id'] ?? 0;
$check( 'a popup with its settings', 'exit' === zola_popup_settings( $popup['id'] ?? 0 )['trigger'] && 3 === zola_popup_settings( $popup['id'] )['days'], $popup );

// Files.
$dot         = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
$file        = $use( 'upload_media', array( 'data' => $dot, 'name' => 'made-by-an-app.png', 'alt' => 'A dot' ) );
$made_here[] = $file['id'] ?? 0;
$check( 'a picture sent as text', 'image/png' === ( $file['type'] ?? '' ) && 'A dot' === $file['alt'], $file );
$check( 'no programs, nothing that is not what it says, nothing from inside the network', isset( $use( 'upload_media', array( 'data' => base64_encode( '<?php echo 1;' ), 'name' => 'x.php' ) )['error'], $use( 'upload_media', array( 'data' => base64_encode( '<?php echo 1;' ), 'name' => 'x.jpg' ) )['error'], $use( 'upload_media', array( 'url' => 'http://example.com/x.jpg' ) )['error'], $use( 'upload_media', array( 'url' => 'https://127.0.0.1/x.jpg' ) )['error'] ) );

// Shop rules.
$rule = $use( 'update_shop_rule', array( 'kind' => 'deals', 'rule' => array( 'name' => 'Made by an app', 'type' => 'sale', 'off' => array( 'type' => 'percent', 'value' => 20 ) ) ) )['rule'] ?? array();
$check( 'a new rule is off', false === ( $rule['on'] ?? null ) && '20% off' === $rule['does'], $rule );
$use( 'update_shop_rule', array( 'kind' => 'deals', 'id' => $rule['id'], 'rule' => array( 'on' => true ) ) );
$now = array_column( zola_rules( 'deals' ), null, 'id' )[ $rule['id'] ];
$check( 'a change to a rule keeps the rest', $now['on'] && 20.0 === $now['off']['value'] && 'Made by an app' === $now['name'], $now );
$use( 'delete_shop_rule', array( 'kind' => 'deals', 'id' => $rule['id'] ) );
$check( 'a rule is deleted by its id', ! in_array( $rule['id'], array_column( zola_rules( 'deals' ), 'id' ), true ) && isset( $use( 'delete_shop_rule', array( 'kind' => 'deals', 'id' => 'nothere1' ) )['error'] ) );

// For an app that cannot open a page to sign in: an application password. WordPress writes to the person about a new one: not from here.
add_filter( 'pre_wp_mail', '__return_true' );
$_SERVER['REMOTE_ADDR'] ??= '127.0.0.1';
list( $secret, $item )    = WP_Application_Passwords::create_new_application_password( $owner->ID, array( 'name' => 'Made by an app' ) );
$_SERVER['PHP_AUTH_USER'] = $owner->user_login;
$_SERVER['PHP_AUTH_PW']   = $secret;
add_filter( 'application_password_is_api_request', '__return_true' );
$who  = wp_validate_application_password( false );
$ping = static fn(): WP_REST_Response => $ask( 'POST', '/mcp', array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping' ), array( 'authorization' => 'Basic x' ) );
$ping();
$first     = $ping();
$by        = array_values( array_filter( zola_ai_connections( $owner->ID ), static fn( WP_Post $one ): bool => isset( zola_ai_app( $one )['password'] ) ) );
$ai_apps[] = $by[0]->ID ?? 0;
$check( 'an application password works too, as one connection that only reads', $owner->ID === $who && 200 === $first->get_status() && 1 === count( $by ) && 'Made by an app' === $by[0]->post_title && ! zola_ai_allowed( $by[0] )['write'], $first->get_data() );
WP_Application_Passwords::delete_application_password( $owner->ID, $item['uuid'] );
remove_filter( 'application_password_is_api_request', '__return_true' );
remove_filter( 'pre_wp_mail', '__return_true' );
unset( $_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'], $GLOBALS['wp_rest_application_password_uuid'] );

$put_back();
