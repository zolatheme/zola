<?php
/**
 * Renders the <head> of one page with Rank Math working, in this process
 * only: its setup wizard need not be finished on the site, and no setting is
 * changed. content-seo.php runs it and checks what it prints.
 *
 *   php seo-plugin-head.php <query>   e.g. page_id=12, p=5, cat=3, or "" for the home page
 *
 * Prints JSON: whether Rank Math ran, the head's tags, and the types in its schema.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'RANK_MATH_REGISTRATION_SKIP', true );
require __DIR__ . '/bootstrap.php';

$_SERVER['REQUEST_METHOD'] = 'GET';
$query                     = (string) ( $argv[1] ?? '' );
parse_str( $query, $_GET );
wp( $query );
remove_action( 'template_redirect', 'redirect_canonical' );
do_action( 'template_redirect' );
ob_start();
wp_head();
$head = (string) ob_get_clean();

$tags = array();
if ( preg_match_all( '/<meta (?:name|property)="([^"]+)" content="([^"]*)"|<link rel="canonical" href="([^"]+)"/', $head, $found, PREG_SET_ORDER ) ) {
	foreach ( $found as $tag ) {
		$tags[] = isset( $tag[3] ) && '' !== $tag[3] ? array( 'canonical', $tag[3] ) : array( $tag[1], html_entity_decode( $tag[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
}
$schema = array();
if ( preg_match( '/<script type="application\/ld\+json" class="rank-math-schema">(.*?)<\/script>/s', $head, $found ) ) {
	foreach ( json_decode( $found[1], true )['@graph'] ?? array() as $node ) {
		$schema[] = implode( '/', (array) $node['@type'] );
	}
}
echo wp_json_encode( array(
	'rank_math' => zola_has_seo_plugin(),
	'tags'      => $tags,
	'schema'    => $schema,
) );
