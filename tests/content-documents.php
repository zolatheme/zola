<?php
/**
 * Checks for making, publishing and choosing what the editor edits
 * (inc/builder/documents.php) and for the site's templates with their rules
 * (inc/builder/site-templates.php). Included by content.php. The theme mods and
 * the homepage setting are written to memory only; the posts and categories made
 * here are deleted.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$doc_was   = get_current_user_id();
$doc_made  = array();
$doc_terms = array();
register_shutdown_function( static function () use ( &$doc_made, &$doc_terms ): void {
	foreach ( $doc_made as $one ) {
		wp_delete_post( $one, true );
	}
	foreach ( $doc_terms as $one ) {
		wp_delete_term( $one, 'category' );
	}
} );
$doc_option = 'theme_mods_' . get_option( 'stylesheet' );
$doc_mods   = array( 'zola_test_keep' => 1 );
$doc_read   = static function () use ( &$doc_mods ) {
	return $doc_mods;
};
$doc_write  = static function ( $value, $old ) use ( &$doc_mods ) {
	$doc_mods = $value;
	return $old;
};
add_filter( 'pre_option_' . $doc_option, $doc_read );
add_filter( 'pre_update_option_' . $doc_option, $doc_write, 10, 2 );
$doc_ask = static function ( string $route, array $body ): WP_REST_Response {
	$request = new WP_REST_Request( 'POST', '/zola/v1/builder/' . $route );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_body( wp_json_encode( $body ) );
	return rest_do_request( $request );
};
$doc_id = static function ( WP_REST_Response $response ) use ( &$doc_made ): int {
	$new = absint( preg_replace( '~^.*zola_builder=(\d+).*$~', '$1', (string) ( $response->get_data()['url'] ?? '' ) ) );
	if ( $new ) {
		$doc_made[] = $new;
	}
	return $new;
};

/* ---------- who may ---------- */

wp_set_current_user( 0 );
zola_check( 'documents: a visitor can make nothing, change no template and no homepage', 401 === $doc_ask( 'new', array( 'type' => 'page', 'title' => 'X' ) )->get_status() && 401 === $doc_ask( 'templates', array( 'do' => 'make', 'slot' => '404' ) )->get_status() && 401 === $doc_ask( get_option( 'page_on_front' ) . '/front', array() )->get_status() && 401 === $doc_ask( get_option( 'page_on_front' ) . '/scheme', array( 'scheme' => 'dark' ) )->get_status() );
$doc_editor = get_users( array( 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ) );
if ( $doc_editor ) {
	wp_set_current_user( (int) $doc_editor[0] );
	zola_check( 'documents: an editor makes pages, but no templates and no homepage', zola_builder_user_can_create( 'page' ) && 403 === $doc_ask( 'templates', array( 'do' => 'make', 'slot' => '404' ) )->get_status() && 403 === $doc_ask( get_option( 'page_on_front' ) . '/front', array() )->get_status() );
}
$doc_admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $doc_admin[0] );

/* ---------- new pages ---------- */

zola_check( 'documents: no title, no page; no kind outside the list', 400 === $doc_ask( 'new', array( 'type' => 'page', 'title' => '  ' ) )->get_status() && 401 !== $doc_ask( 'new', array( 'type' => 'attachment', 'title' => 'X' ) )->get_status() && 400 <= $doc_ask( 'new', array( 'type' => 'attachment', 'title' => 'X' ) )->get_status() );
$doc_res  = $doc_ask( 'new', array( 'type' => 'page', 'title' => 'Zola "new" <b>page</b>' ) );
$doc_page = $doc_id( $doc_res );
$doc_post = get_post( $doc_page );
zola_check( 'documents: a new page is a draft on the full-width template, opened in the builder', 201 === $doc_res->get_status() && 'draft' === $doc_post->post_status && 'Zola "new" page' === $doc_post->post_title && 'templates/template-full-width.php' === get_page_template_slug( $doc_page ), wp_json_encode( $doc_res->get_data() ) );
/* ---------- how the editor looks for each person ---------- */

// Kept in memory: the account used here is a real one.
$doc_scheme = '';
$doc_look   = array(
	'get_user_metadata'    => static function ( $value, $user, $key ) use ( &$doc_scheme ) {
		return 'zola_builder_scheme' === $key ? array( $doc_scheme ) : $value;
	},
	'update_user_metadata' => static function ( $value, $user, $key, $new ) use ( &$doc_scheme ) {
		if ( 'zola_builder_scheme' !== $key ) {
			return $value;
		}
		$doc_scheme = $new;
		return true;
	},
	'delete_user_metadata' => static function ( $value, $user, $key ) use ( &$doc_scheme ) {
		if ( 'zola_builder_scheme' !== $key ) {
			return $value;
		}
		$doc_scheme = '';
		return true;
	},
);
foreach ( $doc_look as $doc_hook => $doc_call ) {
	add_filter( $doc_hook, $doc_call, 10, 4 );
}
$doc_default = zola_builder_user_scheme();
$doc_dark    = $doc_ask( $doc_page . '/scheme', array( 'scheme' => 'dark' ) );
zola_check( 'documents: the editor is light until its user chooses another look, which is kept', 'light' === $doc_default && 200 === $doc_dark->get_status() && 'dark' === $doc_scheme && 'dark' === zola_builder_user_scheme() );
zola_check( 'documents: a look outside the list is refused', 400 === $doc_ask( $doc_page . '/scheme', array( 'scheme' => 'pink' ) )->get_status() && 'dark' === $doc_scheme );
$doc_scheme = '"><script>';
zola_check( 'documents: a stored look outside the list counts as light', 'light' === zola_builder_user_scheme() );
$doc_ask( $doc_page . '/scheme', array( 'scheme' => 'auto' ) );
$doc_auto = $doc_scheme;
$doc_ask( $doc_page . '/scheme', array( 'scheme' => 'light' ) );
zola_check( 'documents: back to light, nothing is stored', 'auto' === $doc_auto && '' === $doc_scheme );
foreach ( $doc_look as $doc_hook => $doc_call ) {
	remove_filter( $doc_hook, $doc_call, 10 );
}

/* ---------- saving and publishing ---------- */

$doc_status = zola_builder_status_for_ui( $doc_post );
zola_check( 'documents: a draft offers Publish', ! $doc_status['published'] && $doc_status['canPublish'] );

$doc_tree = array( array( 'tag' => 'zola_heading', 'atts' => array(), 'content' => 'Hello', 'children' => array() ) );
$doc_save = $doc_ask( $doc_page . '/save', array( 'tree' => $doc_tree, 'hash' => zola_builder_content_hash( $doc_post ) ) );
zola_check( 'documents: saving a draft keeps it a draft', 200 === $doc_save->get_status() && 'draft' === get_post_status( $doc_page ) && ! $doc_save->get_data()['published'] );
zola_check( 'documents: a draft cannot be the homepage', 400 === $doc_ask( $doc_page . '/front', array() )->get_status() );

$doc_no_publish = static fn( array $caps ): array => array( 'publish_pages' => false ) + $caps;
add_filter( 'user_has_cap', $doc_no_publish );
$doc_refused = $doc_ask( $doc_page . '/save', array( 'tree' => $doc_tree, 'hash' => $doc_save->get_data()['hash'], 'publish' => true ) );
remove_filter( 'user_has_cap', $doc_no_publish );
zola_check( 'documents: someone who may not publish is refused, and it stays a draft', 403 === $doc_refused->get_status() && 'draft' === get_post_status( $doc_page ) );
$doc_save = $doc_ask( $doc_page . '/save', array( 'tree' => $doc_tree, 'hash' => $doc_save->get_data()['hash'], 'publish' => true ) );
zola_check( 'documents: Publish publishes, and gives the address visitors use', 'publish' === get_post_status( $doc_page ) && $doc_save->get_data()['published'] && ! $doc_save->get_data()['canPublish'] && get_permalink( $doc_page ) === $doc_save->get_data()['viewUrl'] );
wp_update_post( array( 'ID' => $doc_page, 'post_status' => 'private' ) );
$doc_ask( $doc_page . '/save', array( 'tree' => $doc_tree, 'hash' => $doc_save->get_data()['hash'], 'publish' => true ) );
zola_check( 'documents: a private page is never made public', 'private' === get_post_status( $doc_page ) && zola_builder_status_for_ui( get_post( $doc_page ) )['published'] );

/* ---------- the homepage ---------- */

wp_update_post( array( 'ID' => $doc_page, 'post_status' => 'publish' ) );
$doc_set  = array();
$doc_keep = static function ( $value, $old, string $name ) use ( &$doc_set ) {
	$doc_set[ $name ] = $value;
	return $old;
};
foreach ( array( 'show_on_front', 'page_on_front', 'page_for_posts' ) as $doc_name ) {
	add_filter( 'pre_update_option_' . $doc_name, $doc_keep, 10, 3 );
}
$doc_front = $doc_ask( $doc_page . '/front', array() );
foreach ( array( 'show_on_front', 'page_on_front', 'page_for_posts' ) as $doc_name ) {
	remove_filter( 'pre_update_option_' . $doc_name, $doc_keep, 10 );
}
zola_check( 'documents: a published page can be the homepage', 200 === $doc_front->get_status() && array( 'page_on_front' => $doc_page, 'show_on_front' => 'page' ) === $doc_set, wp_json_encode( $doc_set ) );
$doc_now = (int) get_option( 'page_on_front' );
if ( $doc_now && 'page' === get_option( 'show_on_front' ) ) {
	zola_check( 'documents: the page settings say which page is the homepage', zola_builder_front_for_ui( get_post( $doc_now ) )['is'] && ! zola_builder_front_for_ui( $doc_post )['is'] );
}
$doc_blog = static fn(): int => $doc_page;
add_filter( 'pre_option_page_for_posts', $doc_blog );
$doc_items = array_column( zola_builder_document_items( 'page', $doc_post ), null, 'id' );
remove_filter( 'pre_option_page_for_posts', $doc_blog );
zola_check( 'documents: the blog page leads to the template of the blog', 'archive' === ( $doc_items[ $doc_page ]['slot'] ?? '' ) );

/* ---------- templates ---------- */

$doc_slots = array_keys( zola_site_template_slots() );
zola_check( 'templates: every part of the site is offered, the footer too', ! array_diff( array( 'header', 'footer', 'single', 'archive', 'search', '404' ), $doc_slots ) );
$doc_parts = zola_builder_template_parts( $doc_post );
zola_check( 'templates: each is the theme\'s own until one is made', count( $doc_slots ) === count( $doc_parts ) && array( true ) === array_values( array_unique( array_column( $doc_parts, 'empty' ) ) ) );
$doc_blocks = array();
foreach ( $doc_slots as $doc_slot ) {
	$doc_res                 = $doc_ask( 'templates', array( 'do' => 'make', 'slot' => (string) $doc_slot, 'from' => $doc_page ) );
	$doc_blocks[ $doc_slot ] = $doc_id( $doc_res );
	$doc_content             = (string) get_post_field( 'post_content', $doc_blocks[ $doc_slot ] );
	$doc_html                = do_blocks( $doc_content );
	zola_check( "templates: a new template for $doc_slot is a draft that starts with a layout", 'draft' === get_post_status( $doc_blocks[ $doc_slot ] ) && str_starts_with( $doc_content, '<!-- wp:zola/' ) && zola_builder_used_elements( $doc_content ) && str_contains( $doc_html, 'zola-el' ), $doc_content );
	zola_check( "templates: visitors keep the theme's own $doc_slot until it is published", 0 === zola_site_template_id( (string) $doc_slot ) && (string) $doc_slot === zola_site_template_slot_of( $doc_blocks[ $doc_slot ] ) );
}
$doc_again = $doc_ask( 'templates', array( 'do' => 'make', 'slot' => '404', 'from' => $doc_page ) );
zola_check( 'templates: asked for again, the one there is opened', zola_builder_launch_url( $doc_blocks['404'] ) === $doc_again->get_data()['url'] );
wp_update_post( array( 'ID' => $doc_blocks['404'], 'post_status' => 'publish' ) );
wp_update_post( array( 'ID' => $doc_blocks['footer'], 'post_status' => 'publish' ) );
zola_check( 'templates: once published it stands in for the theme\'s own', $doc_blocks['404'] === zola_site_template_id( '404' ) && $doc_blocks['footer'] === zola_footer_block_id() );
$doc_stop = $doc_ask( 'templates', array( 'do' => 'stop', 'slot' => '404', 'from' => $doc_page ) );
$doc_404  = array_column( $doc_stop->get_data()['parts'], null, 'slot' )['404'];
zola_check( 'templates: stopped, the theme\'s own is back and the Block is kept', 0 === zola_site_template_id( '404' ) && $doc_404['empty'] && 'publish' === get_post_status( $doc_blocks['404'] ) && ! isset( $doc_mods['zola_template_404'] ) );
$doc_ask( 'templates', array( 'do' => 'use', 'slot' => 'search', 'block' => $doc_blocks['404'] ) );
zola_check( 'templates: a Block the site has can be used', $doc_blocks['404'] === zola_site_template_id( 'search' ) );
zola_check( 'templates: a page is no template, and there is no such part', 400 === $doc_ask( 'templates', array( 'do' => 'use', 'slot' => 'search', 'block' => $doc_page ) )->get_status() && 400 === $doc_ask( 'templates', array( 'do' => 'make', 'slot' => 'sidebar' ) )->get_status() );

/* ---------- templates for a category or an item ---------- */

$doc_language = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '';
foreach ( array( 'Zola rule parent' => 0, 'Zola rule child' => 1 ) as $doc_name => $doc_child ) {
	$doc_term    = wp_insert_term( $doc_name, 'category', array( 'parent' => $doc_child ? $doc_terms[0] : 0 ) );
	$doc_terms[] = (int) $doc_term['term_id'];
	if ( '' !== $doc_language && function_exists( 'pll_set_term_language' ) ) {
		pll_set_term_language( (int) $doc_term['term_id'], $doc_language );
	}
}
foreach ( array( array( $doc_terms[1] ), array( $doc_terms[1] ) ) as $doc_cats ) {
	$doc_made[] = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Zola rule post', 'post_content' => 'Words.', 'post_category' => $doc_cats ) );
}
$doc_posts = array_slice( $doc_made, -2 );
$doc_found = $doc_ask( $doc_page . '/find', array( 'what' => 'targets', 'slot' => 'single', 'search' => 'Zola rule' ) )->get_data()['items'];
zola_check( 'rules: categories and posts are found by name', ! array_diff( array( 'term-' . $doc_terms[0], 'term-' . $doc_terms[1], 'item-' . $doc_posts[0] ), array_column( $doc_found, 'target' ) ), wp_json_encode( $doc_found ) );
zola_check( 'rules: a part without categories finds nothing and takes none', array() === $doc_ask( $doc_page . '/find', array( 'what' => 'targets', 'slot' => '404', 'search' => 'Zola rule' ) )->get_data()['items'] && 400 === $doc_ask( 'templates', array( 'do' => 'make', 'slot' => '404', 'target' => 'term-' . $doc_terms[0] ) )->get_status() );
zola_check( 'rules: something that does not exist or is of another kind is refused', 400 === $doc_ask( 'templates', array( 'do' => 'make', 'slot' => 'single', 'target' => 'term-99999999' ) )->get_status() && 400 === $doc_ask( 'templates', array( 'do' => 'make', 'slot' => 'single', 'target' => 'item-' . $doc_page ) )->get_status() );

$doc_rule = array();
foreach ( array( 'term-' . $doc_terms[0], 'term-' . $doc_terms[1], 'item-' . $doc_posts[0] ) as $doc_target ) {
	$doc_rule[ $doc_target ] = $doc_id( $doc_ask( 'templates', array( 'do' => 'make', 'slot' => 'single', 'target' => $doc_target, 'from' => $doc_page ) ) );
	wp_update_post( array( 'ID' => $doc_rule[ $doc_target ], 'post_status' => 'publish' ) );
}
zola_check( 'rules: its Block says what it is for', str_ends_with( get_the_title( $doc_rule[ 'term-' . $doc_terms[1] ] ), ': Zola rule child' ) );
$doc_visit = static function ( array $query, callable $read ) {
	$were                = array( $GLOBALS['wp_query'] ?? null, $GLOBALS['post'] ?? null );
	$GLOBALS['wp_query'] = new WP_Query( $query ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$result              = $read();
	list( $GLOBALS['wp_query'], $GLOBALS['post'] ) = $were; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	return $result;
};
$doc_single = static fn(): int => zola_site_template_id( 'single' );
zola_check( 'rules: the post itself comes first', $doc_rule[ 'item-' . $doc_posts[0] ] === $doc_visit( array( 'p' => $doc_posts[0] ), $doc_single ) );
zola_check( 'rules: then its deepest category', $doc_rule[ 'term-' . $doc_terms[1] ] === $doc_visit( array( 'p' => $doc_posts[1] ), $doc_single ) );
$doc_ask( 'templates', array( 'do' => 'stop', 'slot' => 'single', 'target' => 'term-' . $doc_terms[1] ) );
zola_check( 'rules: then the category above it', $doc_rule[ 'term-' . $doc_terms[0] ] === $doc_visit( array( 'p' => $doc_posts[1] ), $doc_single ) );
wp_update_post( array( 'ID' => $doc_rule[ 'term-' . $doc_terms[0] ], 'post_status' => 'draft' ) );
wp_update_post( array( 'ID' => $doc_blocks['single'], 'post_status' => 'publish' ) );
zola_check( 'rules: a draft is passed over for the part\'s own template', $doc_blocks['single'] === $doc_visit( array( 'p' => $doc_posts[1] ), $doc_single ) );
$doc_sample = zola_site_template_sample( get_post( $doc_rule[ 'item-' . $doc_posts[0] ] ) );
zola_check( 'rules: edited, a template for one post shows that post', $doc_sample && $doc_posts[0] === $doc_sample->ID && $doc_posts[0] === zola_builder_samples_for_ui( get_post( $doc_rule[ 'item-' . $doc_posts[0] ] ) )['chosen'] );
$doc_ask( 'templates', array( 'do' => 'stop', 'slot' => 'single', 'target' => 'term-' . $doc_terms[0] ) );
$doc_ask( 'templates', array( 'do' => 'stop', 'slot' => 'single', 'target' => 'item-' . $doc_posts[0] ) );
zola_check( 'rules: with the last one gone nothing is left stored', ! isset( $doc_mods['zola_template_rules'] ), wp_json_encode( $doc_mods ) );

/* ---------- put back ---------- */

remove_filter( 'pre_option_' . $doc_option, $doc_read );
remove_filter( 'pre_update_option_' . $doc_option, $doc_write, 10 );
foreach ( $doc_made as $doc_one ) {
	wp_delete_post( $doc_one, true );
}
foreach ( $doc_terms as $doc_one ) {
	wp_delete_term( $doc_one, 'category' );
}
$doc_made  = array();
$doc_terms = array();
wp_set_current_user( $doc_was );

/* ---------- the dashboard ---------- */

wp_set_current_user( (int) $doc_admin[0] );
foreach ( array( 'zola_render_admin_page', 'zola_render_site_builder_page', 'zola_render_features_page', 'zola_render_help_page', 'zola_render_theme_options_page' ) as $doc_screen ) {
	ob_start();
	$doc_screen();
	$doc_screens[ $doc_screen ] = (string) ob_get_clean();
}
zola_check( 'dashboard: Edit homepage opens Zola Builder', ! $doc_now || str_contains( $doc_screens['zola_render_admin_page'], 'zola_builder=' . $doc_now ) );
zola_check( 'dashboard: the screens no longer send people to the block editor', ! str_contains( implode( '', $doc_screens ), 'block editor' ) );
zola_check( 'dashboard: Site Builder shows every part with a button', count( zola_site_template_slots() ) === substr_count( $doc_screens['zola_render_site_builder_page'], 'button-primary' ) );
wp_set_current_user( $doc_was );
