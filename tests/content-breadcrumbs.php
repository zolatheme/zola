<?php
/**
 * Breadcrumbs, included by content.php.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$crumbs = static function ( string $url ): string {
	global $wp_query, $wp_the_query;
	add_filter( 'theme_mod_zola_breadcrumbs', '__return_true' );
	$wp_the_query = $wp_query = new WP_Query(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$wp = new WP();
	$_SERVER['REQUEST_URI'] = (string) wp_parse_url( $url, PHP_URL_PATH ) . ( wp_parse_url( $url, PHP_URL_QUERY ) ? '?' . wp_parse_url( $url, PHP_URL_QUERY ) : '' );
	$wp->main( (string) wp_parse_url( $url, PHP_URL_QUERY ) );
	ob_start();
	zola_breadcrumbs();
	remove_filter( 'theme_mod_zola_breadcrumbs', '__return_true' );
	return (string) ob_get_clean();
};

$parent = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1 ) )[0] ?? null;
if ( $parent ) {
	$out = $crumbs( add_query_arg( 'page_id', $parent->ID, home_url( '/' ) ) );
	zola_check( 'breadcrumbs show Home then the page', (bool) preg_match( '~<a itemprop="item" href="[^"]+"><span itemprop="name">' . preg_quote( esc_html__( 'Home', 'zola' ), '~' ) . '</span></a>.*aria-current="page"><span itemprop="name">' . preg_quote( esc_html( get_the_title( $parent ) ), '~' ) . '<~s', $out ), $out );
}
$post = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1 ) )[0] ?? null;
if ( $post ) {
	$out = $crumbs( add_query_arg( 'p', $post->ID, home_url( '/' ) ) );
	zola_check( 'a post shows its category', str_contains( $out, esc_html( get_the_category( $post->ID )[0]->name ) ) && 3 <= substr_count( $out, '<li' ), $out );
}
$out = $crumbs( add_query_arg( 's', '<b>"x"</b>', home_url( '/' ) ) );
zola_check( 'search terms cannot add markup', str_contains( $out, '&quot;x&quot;' ) && ! str_contains( $out, '<b>' ), $out );
zola_check( 'breadcrumbs are off unless switched on', '' === ( static function () {
	ob_start();
	zola_breadcrumbs();
	return (string) ob_get_clean();
} )() || (bool) get_theme_mod( 'zola_breadcrumbs', false ) );
