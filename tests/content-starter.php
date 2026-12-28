<?php
/**
 * Checks for starter sites (inc/admin/starter-sites/) that write nothing: what
 * the sites are made of, a page put together, and the screen's steps.
 * Included by content.php. Importing and removing are checked in the throwaway
 * store (shop/elements.php), the preview by shop.mjs.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$starter_sites   = zola_starter_sites();
$starter_designs = zola_builder_designs();
zola_check( 'starter sites: each has a title, a line about it, a home page and a contact page', 6 <= count( $starter_sites ) && ! array_filter( $starter_sites, static fn( array $site ): bool => '' === $site['title'] || '' === $site['description'] || 1 !== count( array_filter( $site['pages'], static fn( array $page ): bool => ! empty( $page['front'] ) ) ) || empty( $site['pages']['contact'] ) ) );
zola_check( 'starter sites: each has a header, a footer, a page for a wrong address, and a menu', ! array_filter( $starter_sites, static fn( array $site ): bool => array( 'header', 'footer', 404 ) !== array_keys( $site['parts'] ) || ! $site['menu'] ) );

// Everything a site names is there, and its words fit the designs: none is left over.
$starter_wrong = array();
$starter_items = static function ( array $items ) use ( &$starter_items ): array {
	$all = array();
	foreach ( $items as $item ) {
		$all[] = $item;
		array_push( $all, ...$starter_items( $item['children'] ?? array() ) );
	}
	return $all;
};
foreach ( $starter_sites as $starter_key => $starter_site ) {
	$starter_menu  = $starter_items( $starter_site['menu'] );
	$starter_uses  = array_merge( array_values( $starter_site['parts'] ), array_column( $starter_menu, 'mega' ), ...array_column( $starter_site['pages'], 'sections' ) );
	$starter_leads = array_column( $starter_menu, 0 );
	foreach ( $starter_uses as $starter_use ) {
		if ( ! isset( $starter_designs[ $starter_use[0] ] ) ) {
			// The designs of the shop are there only while it is on.
			if ( zola_builder_has_shop() || 'shop' !== $starter_site['needs'] ) {
				$starter_wrong[] = "$starter_key: design {$starter_use[0]}";
			}
			continue;
		}
		$starter_leads = array_merge( $starter_leads, $starter_use['links'] ?? array() );
		foreach ( array_diff( array_filter( $starter_use['pictures'] ?? array() ), array_keys( ZOLA_BUILDER_SAMPLES ) ) as $starter_name ) {
			$starter_wrong[] = "$starter_key: picture $starter_name";
		}
		foreach ( array_filter( $starter_use['icons'] ?? array(), static fn( ?string $name ): bool => null !== $name && ! zola_icon_exists( $name ) ) as $starter_name ) {
			$starter_wrong[] = "$starter_key: icon $starter_name";
		}
		$starter_lists = $starter_use + array( 'words' => array(), 'pictures' => array(), 'icons' => array(), 'links' => array(), 'set' => array() );
		zola_starter_fill( $starter_designs[ $starter_use[0] ]['nodes'], $starter_lists, static fn(): string => 'https://example.com/' );
		foreach ( array( 'words', 'pictures', 'icons', 'links' ) as $starter_list ) {
			if ( $starter_lists[ $starter_list ] ) {
				$starter_wrong[] = "$starter_key: {$starter_use[0]} has " . count( $starter_lists[ $starter_list ] ) . " $starter_list too many";
			}
		}
	}
	foreach ( array_unique( array_filter( $starter_leads ) ) as $starter_to ) {
		$starter_there = str_starts_with( $starter_to, 'category:' ) ? in_array( substr( $starter_to, 9 ), array_column( $starter_site['products'], 'category' ), true ) : isset( $starter_site['pages'][ $starter_to ] ) || in_array( $starter_to, array( 'shop', 'cart', 'myaccount' ), true );
		if ( ! $starter_there ) {
			$starter_wrong[] = "$starter_key: link to $starter_to";
		}
	}
	foreach ( array_diff( array_merge( array_column( $starter_site['posts'], 'picture' ), array_column( $starter_site['products'], 'picture' ) ), array_keys( ZOLA_BUILDER_SAMPLES ) ) as $starter_name ) {
		$starter_wrong[] = "$starter_key: picture $starter_name";
	}
}
zola_check( 'starter sites: every design, picture, icon and link a site names exists, and its words fit', ! $starter_wrong, implode( ' | ', $starter_wrong ) );

// A design with words of its own.
$starter_html = static fn( array $use, ?callable $to = null ): string => zola_builder_render_html( zola_builder_serialize_tree( zola_builder_sanitize_tree( zola_starter_nodes( array( $use ), $to ?? static fn( string $page ): string => 'https://example.com/' . $page . '/' ) ) ) );
$starter_out  = $starter_html( array( 'hero', 'words' => array( 'Good & <b>new</b>', null, 'See it' ), 'pictures' => array( 'cafe' ), 'links' => array( 'about' ) ) );
zola_check( 'starter sites: a design gets its words, picture and links, in the order they come', str_contains( $starter_out, 'Good &amp; ' ) && str_contains( $starter_out, 'See it' ) && str_contains( $starter_out, 'samples/cafe.svg' ) && str_contains( $starter_out, 'href="https://example.com/about/"' ), $starter_out );
zola_check( 'starter sites: a link that is not named leads to the contact page', str_contains( $starter_out, 'href="https://example.com/contact/"' ) && ! str_contains( $starter_out, 'href="#"' ), $starter_out );
$starter_out = $starter_html( array( 'footer-center', 'links' => array( '', '', '', 'about' ) ) );
zola_check( 'starter sites: a menu link that leads nowhere is left out', ! str_contains( $starter_out, 'href="#"' ) && str_contains( $starter_out, 'https://example.com/about/' ), $starter_out );

$starter_user = get_current_user_id();
wp_set_current_user( 0 );
zola_check( 'starter sites: a visitor can neither add nor remove one', is_wp_error( zola_starter_import( 'blog' ) ) && is_wp_error( zola_starter_remove() ) );
$starter_admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) ( $starter_admins[0] ?? 0 ) );
zola_check( 'starter sites: an unknown site is refused', is_wp_error( zola_starter_import( 'nope' ) ) );

// The look: the site's own, or with the colors chosen, or none.
$starter_look = zola_starter_look( $starter_sites['cafe'], array( 'look' => 1, 'accent' => '#7c3aed', 'secondary' => 'red' ) );
zola_check( 'starter sites: a color chosen takes the place of the site’s, links with it; what is no color is dropped', '#7c3aed' === $starter_look['zola_accent_color'] && '#7c3aed' === $starter_look['zola_link_color'] && $starter_sites['cafe']['look']['zola_secondary_color'] === $starter_look['zola_secondary_color'] && array() === zola_starter_look( $starter_sites['cafe'], array( 'accent' => '#7c3aed' ) ), wp_json_encode( $starter_look ) );
zola_check( 'starter sites: a color in the preview’s address is written so it arrives', str_contains( zola_starter_preview_url( 'cafe', array( 'accent' => '#7c3aed' ) ), 'zola_starter_preview=cafe&accent=%237c3aed' ) );

// The screen: the list, the step for one site and its choices, and never the import itself on a GET.
require_once ABSPATH . 'wp-admin/includes/template.php';
$starter_screen = static function ( array $get ): string {
	$_GET = $get;
	ob_start();
	zola_render_starter_sites_page();
	$_GET = array();
	return (string) ob_get_clean();
};
if ( ! zola_starter_current() ) {
	$starter_out = $starter_screen( array() );
	zola_check( 'starter sites: the screen shows every site as it would be, with a way to choose it', count( $starter_sites ) === substr_count( $starter_out, 'zola-starter__card' ) && 1 === preg_match( '/<iframe src="[^"]+zola_starter_preview=business" loading="lazy" title="[^"]+" inert>/', $starter_out ) && 1 === preg_match( '/page=zola-starter-sites&(#038;|amp;)site=business/', $starter_out ), $starter_out );
	$starter_out = $starter_screen( array( 'site' => 'business' ) );
	zola_check( 'starter sites: the step for one offers the logo, colors and what to add, and posts with a nonce', ! array_filter( array( 'name="action" value="zola_starter_import"', 'name="_wpnonce"', 'name="logo"', 'type="color" name="accent"', 'type="color" name="secondary"', 'name="look" value="1"', 'name="parts" value="1"', 'name="front" value="1"', 'name="samples" value="1"' ), static fn( string $part ): bool => ! str_contains( $starter_out, $part ) ) && ! zola_starter_current(), $starter_out );
	zola_check( 'starter sites: an unknown site shows the list', str_contains( $starter_screen( array( 'site' => '<x>' ) ), 'zola-starter__card' ) );
}
wp_set_current_user( $starter_user );
