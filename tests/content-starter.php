<?php
/**
 * Checks for starter sites (inc/admin/starter-sites.php) that write nothing:
 * the plan, the pages' content and the screen's steps. Included by content.php.
 * Importing and removing are checked in the throwaway store (shop/elements.php).
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$starter_sites = zola_starter_sites();
zola_check( 'starter sites: four sites, each with a home page and a contact page', array( 'business', 'studio', 'blog', 'shop' ) === array_keys( $starter_sites ) && ! array_filter( $starter_sites, static fn( array $site ): bool => empty( $site['pages']['home']['front'] ) || empty( $site['pages']['contact'] ) ) );
$starter_known = zola_starter_sections();
$starter_missing = array();
foreach ( $starter_sites as $starter_key => $starter_site ) {
	foreach ( $starter_site['pages'] as $starter_page ) {
		foreach ( $starter_page['sections'] as $starter_section ) {
			if ( ! isset( $starter_known[ $starter_section ] ) && ( 'new-products' !== $starter_section || zola_builder_has_shop() ) ) {
				$starter_missing[] = $starter_key . ':' . $starter_section;
			}
		}
	}
}
zola_check( 'starter sites: every section a page names exists', ! $starter_missing, implode( ',', $starter_missing ) );
zola_check( 'starter sites: an unknown site is refused', is_wp_error( zola_starter_plan( 'nope' ) ) );

$starter_user = get_current_user_id();
wp_set_current_user( 0 );
$starter_plan = zola_starter_plan( 'blog', array( 'front' => true, 'menu' => true ) );
zola_check( 'starter sites: someone who cannot manage the settings is never offered the home page change', ! is_wp_error( $starter_plan ) && false === $starter_plan['front'] && true === $starter_plan['menu_location'] && is_wp_error( zola_starter_import( 'blog' ) ) && is_wp_error( zola_starter_remove() ) );
$starter_admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) ( $starter_admins[0] ?? 0 ) );
$starter_plan = zola_starter_plan( 'blog', array( 'front' => true ) );
zola_check( 'starter sites: the plan lists the pages, the home and posts pages, the menu', array( 'home', 'blog', 'about', 'contact' ) === array_keys( $starter_plan['pages'] ) && $starter_plan['pages']['home']['front'] && $starter_plan['pages']['blog']['posts'] && $starter_plan['front'] && ! $starter_plan['menu_location'] && str_contains( $starter_plan['menu'], 'Blog' ), wp_json_encode( $starter_plan ) );

// The pages' content: the editor's own sections, cleaned, one main heading, buttons leading to the contact page.
$starter_home = zola_starter_page_content( $starter_sites['business']['pages']['home'], 'https://example.com/contact/' );
$starter_tree = zola_builder_parse_content( $starter_home );
zola_check( 'starter sites: a page is Zola Builder sections in Shortcode blocks', 5 === count( $starter_tree ) && ! array_filter( $starter_tree, static fn( array $node ): bool => 'zola_section' !== $node['tag'] ) && str_starts_with( $starter_home, "<!-- wp:shortcode -->\n[zola_section" ) );
zola_check( 'starter sites: the sections’ buttons lead to the contact page', str_contains( $starter_home, 'link="https://example.com/contact/"' ) && ! str_contains( $starter_home, 'link="#"' ) );
$starter_html = zola_builder_render_html( $starter_home );
zola_check( 'starter sites: the home page has one main heading, from its hero', 1 === substr_count( $starter_html, '<h1' ) && ! str_contains( $starter_html, '[zola_' ) );
$starter_about = zola_starter_page_content( $starter_sites['business']['pages']['about'], '', true );
zola_check( 'starter sites: other pages start with their name as the main heading', str_starts_with( $starter_about, "<!-- wp:shortcode -->\n[zola_section" ) && 1 === substr_count( zola_builder_render_html( $starter_about ), '<h1' ) && str_contains( zola_builder_render_html( $starter_about ), 'About us</h1>' ) );
zola_check( 'starter sites: a page with no sections has no content', '' === zola_starter_page_content( array( 'title' => 'Blog', 'sections' => array() ) ) );

// The screen: the list, the confirm step and its choices, and never the import itself on a GET.
require_once ABSPATH . 'wp-admin/includes/template.php';
$starter_screen = static function ( array $get ): string {
	$_GET = $get;
	ob_start();
	zola_render_starter_sites_page();
	$_GET = array();
	return (string) ob_get_clean();
};
$starter_list = $starter_screen( array() );
zola_check( 'starter sites: the screen lists every site with a way to choose it', 4 === substr_count( $starter_list, 'class="zola-admin-card zola-starter__card' ) && 1 === preg_match( '/page=zola-starter-sites&(#038;|amp;)site=business/', $starter_list ), $starter_list );
$starter_confirm = $starter_screen( array( 'site' => 'business' ) );
zola_check( 'starter sites: the confirm step says what is added, offers both settings and posts with a nonce', str_contains( $starter_confirm, 'name="action" value="zola_starter_import"' ) && str_contains( $starter_confirm, 'name="_wpnonce"' ) && str_contains( $starter_confirm, 'name="front" value="1"' ) && str_contains( $starter_confirm, 'name="menu" value="1"' ) && str_contains( $starter_confirm, '<li>Services</li>' ) && ! zola_starter_current(), $starter_confirm );
zola_check( 'starter sites: an unknown site shows the list', str_contains( $starter_screen( array( 'site' => '<x>' ) ), 'zola-starter__card' ) );
wp_set_current_user( $starter_user );
