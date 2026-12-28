<?php
/**
 * Checks for the header and navigation elements and the site templates.
 * Included by content.php, which defines $html and $tree. Everything made
 * here (a menu, posts, a Block) is deleted at the end, and the templates are
 * chosen through filters, never stored in the site's settings.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

// A menu of our own: a parent with a child that has a child, and a plain link.
$nav_menu = wp_create_nav_menu( 'Zola test menu ' . wp_generate_password( 6, false ) );
$nav_top  = wp_update_nav_menu_item( $nav_menu, 0, array( 'menu-item-title' => 'Shop <b>now</b>', 'menu-item-url' => 'https://example.com/shop', 'menu-item-status' => 'publish' ) );
$nav_sub  = wp_update_nav_menu_item( $nav_menu, 0, array( 'menu-item-title' => 'Shoes', 'menu-item-url' => 'https://example.com/shoes', 'menu-item-parent-id' => $nav_top, 'menu-item-status' => 'publish' ) );
wp_update_nav_menu_item( $nav_menu, 0, array( 'menu-item-title' => 'Boots', 'menu-item-url' => 'https://example.com/boots', 'menu-item-parent-id' => $nav_sub, 'menu-item-status' => 'publish', 'menu-item-target' => '_blank' ) );
wp_update_nav_menu_item( $nav_menu, 0, array( 'menu-item-title' => 'Bad', 'menu-item-url' => 'javascript:alert(1)', 'menu-item-status' => 'publish' ) );
wp_update_nav_menu_item( $nav_menu, 0, array( 'menu-item-title' => 'About', 'menu-item-url' => 'https://example.com/about', 'menu-item-status' => 'publish' ) );

// The menus and pages to choose from are read when elements are registered: register them again to see ours.
$nav_parent = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Zola nav parent' ) );
$nav_child  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Zola nav child', 'post_parent' => $nav_parent ) );
foreach ( array( 'navigation', 'menu', 'accordion_nav', 'offcanvas', 'page_list' ) as $nav_el ) {
	call_user_func( 'zola_builder_register_' . $nav_el . '_element' );
}

$tree_of = zola_builder_menu_tree( (string) $nav_menu );
zola_check( 'menu: read as a tree, three levels deep, in order', 3 === count( $tree_of ) && 'Shoes' === ( $tree_of[0]['children'][0]['title'] ?? '' ) && 'Boots' === ( $tree_of[0]['children'][0]['children'][0]['title'] ?? '' ) && 'About' === $tree_of[2]['title'], wp_json_encode( $tree_of ) );
zola_check( 'menu: in the panel, the menus to choose from', isset( zola_builder_menu_choices()[ (string) $nav_menu ] ) && isset( zola_builder_menu_choices()[''] ) );

// Navigation: a bar with dropdowns, a button and a panel on small screens.
$out = $html( '[zola_navigation menu="' . $nav_menu . '" look="pills" collapse="mobile" side="right" label="Shop menu"]' );
zola_check( 'navigation: a named nav with a list', str_contains( $out, '<nav class="zola-el-nav zola-el-nav--pills zola-el-nav--collapse-mobile" aria-label="Shop menu"' ) && str_contains( $out, '<ul class="zola-el-nav__menu" role="list">' ), $out );
zola_check( 'navigation: dropdowns two levels down, marked and with a caret', 2 === substr_count( $out, 'zola-el-nav__item has-children' ) && 2 === substr_count( $out, 'class="zola-el-nav__sub"' ) && str_contains( $out, 'zola-el-nav__caret' ), $out );
zola_check( 'navigation: a link that opens a new tab says so to the browser', str_contains( $out, 'href="https://example.com/boots" target="_blank" rel="noopener"' ), $out );
zola_check( 'navigation: a menu title keeps only harmless tags, a script address is no link', str_contains( $out, 'Shop now' ) && ! str_contains( $out, '<b>' ) && ! str_contains( $out, 'javascript' ) && str_contains( $out, '<span class="zola-el-nav__link">Bad</span>' ), $out );
zola_check( 'navigation: the menu button opens a panel from the right, which closes', (bool) preg_match( '~<button class="zola-el-nav__toggle" type="button" popovertarget="(zola-nav-panel-\d+)">.*<div class="zola-el-panel zola-el-panel--right" id="\1" popover role="dialog" aria-label="Shop menu">~s', $out ) && str_contains( $out, 'popovertargetaction="hide"' ), $out );
zola_check( 'navigation: inside the panel the same menu as an accordion', str_contains( $out, 'zola-el-panel__body"><ul class="zola-el-accordion-nav__menu" role="list">' ) && str_contains( $out, '<details><summary class="zola-el-accordion-nav__summary"><span>Shop now</span>' ), $out );
$out = $html( '[zola_navigation menu="' . $nav_menu . '" depth="1" collapse="never"]' );
zola_check( 'navigation: one level only, and no button when it never collapses', ! str_contains( $out, 'zola-el-nav__sub' ) && ! str_contains( $out, 'popover' ), $out );
$preview = zola_builder_render_preview( $tree( '[zola_navigation menu="' . $nav_menu . '"]' ) );
zola_check( 'editor: no panel for the navigation, so the bar is what shows', ! str_contains( $preview, 'zola-el-panel' ), $preview );

// Menu and Accordion Navigation.
$out = $html( '[zola_menu menu="' . $nav_menu . '" direction="row" direction_m="column" depth="2" label="Footer links"]' );
zola_check( 'menu: a list, its direction per screen, two levels', str_contains( $out, 'aria-label="Footer links"' ) && str_contains( $out, '--zb-menu-dir:row;' ) && str_contains( $out, '--zb-menu-dir-m:column;' ) && str_contains( $out, 'zola-el-menu__sub' ) && ! str_contains( $out, 'Boots' ), $out );
$out = $html( '[zola_accordion_nav menu="' . $nav_menu . '" lines="1"]' );
zola_check( 'accordion: parents open and close, their own page the first link inside', str_contains( $out, 'zola-el-accordion-nav--lines' ) && (bool) preg_match( '~<summary class="zola-el-accordion-nav__summary"><span>Shop now</span>.*?</summary><ul class="zola-el-accordion-nav__sub" role="list"><li class="zola-el-accordion-nav__item"><a class="zola-el-accordion-nav__link" href="https://example.com/shop">~s', $out ), $out );

// Off-Canvas Menu: a button, a panel with the menu and what the editor puts in it.
$out = $html( '[zola_offcanvas menu="' . $nav_menu . '" side="right" width="400px" text="Browse" show_text="1"][zola_paragraph]Opening hours[/zola_paragraph][/zola_offcanvas]' );
zola_check( 'off-canvas: a button with its words, a panel of the width chosen', str_contains( $out, '<span class="zola-el-panel-button__label">Browse</span>' ) && str_contains( $out, 'zola-el-panel zola-el-panel--right' ) && str_contains( $out, '--zb-panel-w:400px' ) && str_contains( $out, ' popover ' ), $out );
zola_check( 'off-canvas: the menu then the elements inside', strpos( $out, 'zola-el-accordion-nav__menu' ) < strpos( $out, 'Opening hours' ), $out );
$out = $html( '[zola_offcanvas menu="none"][zola_paragraph]Only this[/zola_paragraph][/zola_offcanvas]' );
zola_check( 'off-canvas: without a menu only what is inside, and the button named for screen readers', ! str_contains( $out, 'accordion-nav' ) && str_contains( $out, 'Only this' ) && str_contains( $out, '<span class="screen-reader-text">Menu</span>' ), $out );
$preview = zola_builder_render_preview( $tree( '[zola_offcanvas][zola_paragraph]Edit me[/zola_paragraph][/zola_offcanvas]' ) );
zola_check( 'editor: the panel shows open in the page, so what is inside can be edited', str_contains( $preview, 'zola-el-panel--preview' ) && ! preg_match( '~ popover[ >]~', $preview ) && str_contains( $preview, 'Edit me' ), $preview );

// Search and Search Form.
$out = $html( '[zola_search placeholder="Find &quot;it&quot;"]' );
zola_check( 'search: an icon button opens the search from the top', str_contains( $out, 'zola-el-search__open' ) && str_contains( $out, 'zola-el-panel zola-el-panel--top' ) && str_contains( $out, 'type="search" name="s"' ) && str_contains( $out, 'placeholder="Find &quot;it&quot;"' ), $out );
$out = $html( '[zola_search_form button="Go" width="300px" width_m="100%" radius="4px"]' );
zola_check( 'search form: a labelled box sent to the site search', (bool) preg_match( '~<label class="screen-reader-text" for="(zola-search-\d+)">Search this site</label><input class="zola-el-search-form__input" id="\1"~', $out ) && str_contains( $out, 'action="' . esc_url( home_url( '/' ) ) . '"' ) && str_contains( $out, '<span>Go</span>' ), $out );
zola_check( 'search form: width per screen and corners', str_contains( $out, '--zb-search-w:300px;' ) && str_contains( $out, '--zb-search-w-m:100%;' ) && str_contains( $out, '--zb-search-radius:4px' ), $out );
zola_check( 'search form: products only asks the shop, when there is one', post_type_exists( 'product' ) === str_contains( $html( '[zola_search_form products="1"]' ), 'name="post_type" value="product"' ) );

// Logos.
$nav_pic = (int) ( get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) )[0] ?? 0 );
$out     = $html( '[zola_site_logo height="50px" height_m="32px" name="1"]' );
zola_check( 'site logo: links home, height per screen', str_contains( $out, 'href="' . esc_url( home_url( '/' ) ) . '" rel="home"' ) && str_contains( $out, '--zb-logo-h:50px;' ) && str_contains( $out, '--zb-logo-h-m:32px;' ), $out );
zola_check( 'site logo: the site name in it, as text or as the picture\'s name', str_contains( $out, esc_html( get_bloginfo( 'name' ) ) ) || str_contains( $out, esc_attr( get_bloginfo( 'name' ) ) ), $out );
if ( $nav_pic ) {
	$out = $html( '[zola_logo image="' . $nav_pic . '" name="Acme" link="https://example.com" gray="1"]' );
	zola_check( 'logo: a partner\'s logo named for screen readers, gray until pointed at', str_contains( $out, 'zola-el-logo--gray' ) && str_contains( $out, 'href="https://example.com"' ) && ( str_contains( $out, 'aria-label="Acme"' ) || str_contains( $out, 'alt="Acme"' ) ), $out );
}
zola_check( 'logo: no picture, nothing on the page', ! str_contains( $html( '[zola_logo]' ), 'zola-el-logo__image' ) );

// Account.
$nav_user = get_current_user_id();
wp_set_current_user( 0 );
$out = $html( '[zola_account_menu login="Sign in"]' );
zola_check( 'account: a visitor gets a way to log in', str_contains( $out, '<span>Sign in</span>' ) && str_contains( $out, 'zola-el-account__link' ), $out );
$out = $html( '[zola_account_item]' );
zola_check( 'account item: an icon link named for screen readers', str_contains( $out, 'zola-el-icon-link zola-el-account-item' ) && str_contains( $out, '<span class="screen-reader-text">Log in</span>' ), $out );
$nav_member = wp_insert_user( array( 'user_login' => 'zola_nav_' . wp_generate_password( 6, false ), 'user_pass' => wp_generate_password(), 'display_name' => 'Nav & Member', 'role' => 'subscriber' ) );
wp_set_current_user( $nav_member );
$out = $html( '[zola_account_menu]' );
zola_check( 'account: a member sees their name, opening their pages', str_contains( $out, '<span>Nav &amp; Member</span>' ) && str_contains( $out, '<ul class="zola-el-account__list" role="list">' ) && substr_count( $out, '<li>' ) >= 2, $out );
wp_set_current_user( $nav_user );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $nav_member );

// Page List and Nav Card.
$out = $html( '[zola_page_list parent="' . $nav_parent . '" label="In this section"]' );
zola_check( 'page list: the pages under the one chosen', str_contains( $out, 'aria-label="In this section"' ) && str_contains( $out, 'Zola nav child' ) && ! str_contains( $out, '>Zola nav parent<' ), $out );
$out = $html( '[zola_nav_card title="Returns" text="Free for 30 days" link="https://example.com/returns" icon="truck"]' );
zola_check( 'nav card: one link with its title and line', str_contains( $out, '<a class="zola-el-nav-card" href="https://example.com/returns">' ) && str_contains( $out, 'Returns' ) && str_contains( $out, 'Free for 30 days' ), $out );
zola_check( 'nav card: without a link it is no link', ! str_contains( $html( '[zola_nav_card title="A" link="javascript:alert(1)"]' ), '<a ' ) );

// Breadcrumbs, on the child page.
$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $nav_child ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$GLOBALS['wp_the_query'] = $GLOBALS['wp_query']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$GLOBALS['wp_query']->the_post();
$crumbs = zola_breadcrumbs_html();
$out    = $html( '[zola_breadcrumbs]' );
zola_check( 'breadcrumbs: the way home given as a string, and by the element', '' !== $crumbs && str_contains( $out, 'zola-el-breadcrumbs' ) && str_contains( $out, 'Zola nav parent' ), $out );
ob_start();
zola_breadcrumbs();
$echoed = (string) ob_get_clean();
zola_check( 'breadcrumbs: the theme still prints them where they are switched on', zola_breadcrumbs_enabled() ? $echoed === $crumbs : '' === $echoed );
wp_reset_query();

// What an item of a menu can have: a tag, its color, an icon and a mega menu, kept clean and shown in every menu.
zola_menu_item_store( $nav_top, array( 'tag' => '<b>New</b>', 'color' => 'global:accent', 'icon' => 'bolt', 'mega' => $nav_child, 'width' => 'huge' ) );
$nav_extras = zola_menu_item_extras( $nav_top );
zola_check( 'menu item: a tag as plain words, a color and an icon that exist; a page is no mega menu', array( 'tag' => 'New', 'color' => 'global:accent', 'icon' => 'bolt', 'mega' => 0, 'width' => '' ) === $nav_extras, wp_json_encode( $nav_extras ) );
$out = $html( '[zola_navigation menu="' . $nav_menu . '"]' );
zola_check( 'menu item: its icon and tag show beside its words, in the bar and in the panel', 2 === substr_count( $out, 'class="zola-menu-tag"' ) && 2 === substr_count( $out, 'zola-menu-icon' ) && str_contains( $out, 'background-color:var(--zola-accent' ), $out );
$out = wp_nav_menu( array( 'menu' => $nav_menu, 'echo' => false ) );
zola_check( 'menu item: and in the menus WordPress prints itself', str_contains( $out, '<span class="zola-menu-tag"' ) && str_contains( $out, 'zola-menu-icon' ), $out );

// The builder's own list of them: read, changed, and a mega menu made from a design.
$nav_who = get_current_user_id();
wp_set_current_user( 0 );
$nav_route = static function ( array $body ): WP_REST_Response {
	$request = new WP_REST_Request( 'POST', '/zola/v1/builder/menu' );
	$request->set_header( 'content-type', 'application/json' );
	$request->set_body( wp_json_encode( $body ) );
	return rest_do_request( $request );
};
zola_check( 'menu route: closed to visitors', in_array( $nav_route( array() )->get_status(), array( 401, 403 ), true ) );
wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );
$nav_answer = $nav_route( array( 'menu' => $nav_menu ) )->get_data();
zola_check( 'menu route: the items with their depth and what they have', array( 0, 1, 2, 0, 0 ) === array_column( $nav_answer['items'], 'depth' ) && 'New' === $nav_answer['items'][0]['extras']['tag'], wp_json_encode( $nav_answer['items'] ) );
$nav_answer = $nav_route( array( 'menu' => $nav_menu, 'item' => $nav_top, 'extras' => array( 'tag' => '', 'mega' => 'new:mega-columns' ) ) )->get_data();
$nav_mega   = zola_menu_item_extras( $nav_top )['mega'];
zola_check( 'menu route: a new mega menu is a draft Block with the design in it, so it is not shown yet', 'draft' === get_post_status( $nav_mega ) && str_contains( get_post_field( 'post_content', $nav_mega ), 'wp:zola/menu' ) && true === $nav_answer['items'][0]['draft'] && str_contains( $nav_answer['items'][0]['url'], 'zola_builder=' . $nav_mega ) && 0 === zola_mega_block( $nav_top ), wp_json_encode( $nav_answer['items'][0] ) );
zola_check( 'menu route: the Block is known as a mega menu, and is offered those designs', 'mega' === zola_builder_document_part( get_post( $nav_mega ) ) && 'mega' === array_key_first( zola_builder_design_groups_for( get_post( $nav_mega ) ) ) );
wp_publish_post( $nav_mega );
$out = $html( '[zola_navigation menu="' . $nav_menu . '"]' );
zola_check( 'mega menu: published, it opens in the bar and in the panel in place of the list', 1 === substr_count( $out, 'has-mega' ) && 2 === substr_count( $out, 'zola-mega__inner' ) && ! str_contains( $out, 'Shoes' ), $out );
zola_check( 'menu route: an item that is gone is said to be', 404 === $nav_route( array( 'item' => $nav_child ) )->get_status() );
wp_set_current_user( $nav_who );
wp_delete_post( $nav_mega, true );

// Site templates: a Block chosen for the header and for single posts.
$nav_block = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Zola test template', 'post_content' => "<!-- wp:shortcode -->\n[zola_post_title level=\"2\"][zola_post_content]\n<!-- /wp:shortcode -->" ) );
$nav_post  = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Zola template post', 'post_content' => 'The body of the post.' ) );
$use       = static fn() => $nav_block;
zola_check( 'templates: nothing chosen, the theme\'s own', 0 === zola_site_template_id( 'single' ) || 0 < absint( get_theme_mod( 'zola_template_single', 0 ) ) );
add_filter( 'theme_mod_zola_template_single', $use );
add_filter( 'theme_mod_zola_template_header', $use );
zola_check( 'templates: the Block chosen, and which part it is the template of', $nav_block === zola_site_template_id( 'single' ) && in_array( zola_site_template_slot_of( $nav_block ), array( 'header', 'single' ), true ) );
zola_check( 'templates: only a published Block counts', 0 === zola_site_template_id( 'nope' ) );

$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $nav_post ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$GLOBALS['wp_the_query'] = $GLOBALS['wp_query']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$GLOBALS['wp_query']->the_post();
zola_check( 'templates: a single post uses the single template', 'single' === zola_site_template_for_request() );
ob_start();
$printed = zola_render_site_main();
$out     = (string) ob_get_clean();
zola_check( 'templates: the post shown through the template', $printed && str_contains( $out, 'zola-site-template--single' ) && str_contains( $out, 'Zola template post' ) && str_contains( $out, 'The body of the post.' ), $out );
zola_check( 'templates: a template without a main heading gets the post\'s name as a hidden one', str_contains( $out, '<h1 class="screen-reader-text">Zola template post</h1>' ), $out );
ob_start();
zola_render_site_header();
$out = (string) ob_get_clean();
zola_check( 'templates: the header Block printed in a header of its own', str_starts_with( $out, '<header class="zola-site-header">' ) && ! str_contains( $out, 'screen-reader-text">Zola' ), $out );
wp_reset_query();

remove_filter( 'theme_mod_zola_template_header', $use );
$sample = zola_site_template_sample( get_post( $nav_block ) );
zola_check( 'templates: edited in the builder, a single template shows the latest post', $sample instanceof WP_Post && 'post' === $sample->post_type );
zola_check( 'templates: a Block that is no template shows itself', null === zola_site_template_sample( get_post( $nav_parent ) ) );
$chosen = zola_site_template_sample( get_post( $nav_block ), $nav_post );
zola_check( 'templates: the editor can show the template with a post of its choosing', $chosen instanceof WP_Post && $nav_post === $chosen->ID );
$wrong = zola_site_template_sample( get_post( $nav_block ), $nav_parent );
zola_check( 'templates: a choice of the wrong kind is ignored', $wrong instanceof WP_Post && 'post' === $wrong->post_type );
$samples = zola_builder_samples_for_ui( get_post( $nav_block ) );
zola_check( 'editor: a single template offers posts to be shown with', in_array( $nav_post, wp_list_pluck( $samples['items'], 'id' ), true ) && $samples['chosen'] > 0 );
zola_check( 'editor: a page offers none', array() === zola_builder_samples_for_ui( get_post( $nav_parent ) )['items'] );
// The document menu lists what the user can open, so it is read as an administrator, without storing anything.
$nav_admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( $nav_admins ) {
	wp_set_current_user( (int) $nav_admins[0] );
	$documents = zola_builder_documents_for_ui( get_post( $nav_block ) );
	$names     = wp_list_pluck( $documents, 'name' );
	$parts     = array_values( array_filter( $documents, static fn( $list ) => 'parts' === $list['name'] ) );
	zola_check( 'editor: the document menu lists pages, Blocks and template parts', in_array( 'pages', $names, true ) && in_array( 'blocks', $names, true ) && $parts );
	zola_check( 'editor: the template being edited is marked in it', $parts && in_array( true, wp_list_pluck( $parts[0]['items'], 'current' ), true ) );
	$pages = array_values( array_filter( $documents, static fn( $list ) => 'pages' === $list['name'] ) );
	zola_check( 'editor: pages open in the builder', $pages && str_contains( $pages[0]['items'][0]['url'], 'zola_builder=' ) );

	// The searches: by title, only what the menu could list, and only for someone who can edit this item.
	$nav_find = static function ( string $what, string $search ) use ( $nav_block ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/zola/v1/builder/' . $nav_block . '/find' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( array( 'what' => $what, 'search' => $search ) ) );
		return rest_do_request( $request );
	};
	$nav_title = get_post( $nav_post )->post_title;
	$found     = $nav_find( 'samples', $nav_title )->get_data()['items'] ?? array();
	zola_check( 'editor: a post to show a template with is found by its title', in_array( $nav_post, wp_list_pluck( $found, 'id' ), true ), wp_json_encode( $found ) );
	$found = $nav_find( 'documents', get_post( $nav_parent )->post_title )->get_data()['items'] ?? array();
	zola_check( 'editor: a page is found by its title, with the address that opens it', $found && 'pages' === $found[0]['name'] && in_array( zola_builder_launch_url( $nav_parent ), wp_list_pluck( $found[0]['items'], 'url' ), true ), wp_json_encode( $found ) );
	zola_check( 'editor: a title nothing has finds nothing', array() === $nav_find( 'documents', 'zq no such title zq' )->get_data()['items'] );
	zola_check( 'editor: only spaces find nothing, an unknown list and an empty search are refused', array() === $nav_find( 'documents', '  ' )->get_data()['items'] && 400 === $nav_find( 'users', 'a' )->get_status() && 400 === $nav_find( 'documents', '' )->get_status() );
	wp_set_current_user( 0 );
	zola_check( 'editor: a visitor cannot search', 401 === $nav_find( 'documents', $nav_title )->get_status() );
}
remove_filter( 'theme_mod_zola_template_single', $use );
zola_check( 'templates: filters removed, the theme\'s own again', null === zola_site_template_sample( get_post( $nav_block ) ) || 0 < absint( get_theme_mod( 'zola_template_single', 0 ) ) );

// Archive Title.
$GLOBALS['wp_query'] = new WP_Query( array( 'cat' => (int) get_option( 'default_category' ) ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$out = $html( '[zola_archive_title level="1"]' );
zola_check( 'archive title: the list\'s name as its heading, without "Category:"', str_contains( $out, '<h1 class="zola-el-heading zola-el-archive-title__name">' . esc_html( get_cat_name( (int) get_option( 'default_category' ) ) ) . '</h1>' ), $out );
wp_reset_query();
zola_check( 'archive title: on a page that is no list, nothing', '' === trim( $html( '[zola_archive_title]' ) ) );

// Every element of the group is listed, with its icon, and loads the shared stylesheet.
$nav_tags = array( 'zola_header', 'zola_site_logo', 'zola_logo', 'zola_navigation', 'zola_menu', 'zola_offcanvas', 'zola_accordion_nav', 'zola_nav_card', 'zola_page_list', 'zola_breadcrumbs', 'zola_search', 'zola_search_form', 'zola_languages', 'zola_account_menu', 'zola_account_item', 'zola_mini_cart' );
$missing  = array_filter( $nav_tags, static fn( $t ) => ! zola_builder_get_element( $t ) || 'navigation' !== zola_builder_get_element( $t )['group'] || ! in_array( 'zola-builder-nav', zola_builder_get_element( $t )['styles'], true ) );
zola_check( 'navigation group: all sixteen, sharing one stylesheet', ! $missing, implode( ', ', $missing ) );
$out = $html( '[zola_header sticky="1" width="full" justify="center" justify_m="space-between"][zola_site_logo][/zola_header]' );
zola_check( 'header: sticky, full width, spread per screen', str_contains( $out, 'zola-el-header zola-el-header--full zola-el-header--sticky' ) && str_contains( $out, '--zb-header-justify:center;' ) && str_contains( $out, '--zb-header-justify-m:space-between;' ) && str_contains( $out, 'zola-el-header__inner' ), $out );

// Clean up.
wp_delete_post( $nav_block, true );
wp_delete_post( $nav_post, true );
wp_delete_post( $nav_child, true );
wp_delete_post( $nav_parent, true );
wp_delete_nav_menu( $nav_menu );
zola_check( 'clean up: the test menu is gone', ! wp_get_nav_menu_object( $nav_menu ) );
