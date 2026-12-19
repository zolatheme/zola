<?php
/**
 * Checks for live search (inc/extensions/live-search/). Included by content.php.
 * Settings are changed through theme_mod filters only, and every post made here
 * is deleted at the end.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$ls_form = get_search_form( array( 'echo' => false ) );
zola_check( 'live search: the WordPress search form is marked and its browser history turned off', str_contains( $ls_form, 'data-zola-live-search="any"' ) && str_contains( $ls_form, 'autocomplete="off"' ), $ls_form );
zola_check( 'live search: a form on the page loads the script and its words', wp_script_is( 'zola-live-search', 'enqueued' ) && str_contains( (string) wp_scripts()->get_inline_script_data( 'zola-live-search', 'before' ), 'zola\/v1\/search' ) );
$ls_builder = $html( '[zola_search_form products="1"][zola_search_form]' );
zola_check( 'live search: the Search Form element keeps its own choice', ( post_type_exists( 'product' ) ? str_contains( $ls_builder, 'data-zola-live-search="product"' ) : true ) && str_contains( $ls_builder, 'data-zola-live-search="any"' ), $ls_builder );
zola_check( 'live search: never in the editor', ! str_contains( zola_builder_render_preview( $tree( '[zola_search_form]' ) ), 'data-zola-live-search' ) );

$ls_off = static fn(): bool => false;
add_filter( 'theme_mod_zola_live_search', $ls_off );
zola_check( 'live search: turned off, forms are left as they are', ! str_contains( get_search_form( array( 'echo' => false ) ), 'data-zola-live-search' ) );
remove_filter( 'theme_mod_zola_live_search', $ls_off );

if ( post_type_exists( 'product' ) ) {
	$ls_products = static fn(): string => 'product';
	add_filter( 'theme_mod_zola_live_search_scope', $ls_products );
	$ls_form = get_search_form( array( 'echo' => false ) );
	zola_check( 'live search: products only, the plain form searches products and opens the product search', str_contains( $ls_form, 'data-zola-live-search="product"' ) && 1 === substr_count( $ls_form, 'name="post_type" value="product"' ), $ls_form );
	remove_filter( 'theme_mod_zola_live_search_scope', $ls_products );
}

// The route: what it finds, and what it never gives away.
$ls_word = 'Zebrafinch' . wp_generate_password( 6, false, false );
$ls_ids  = array(
	'post'     => wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => "$ls_word <em>public</em> &amp; open" ) ),
	'draft'    => wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => "$ls_word draft" ) ),
	'private'  => wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'private', 'post_title' => "$ls_word private" ) ),
	'password' => wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => "$ls_word locked", 'post_password' => 'secret' ) ),
);
$ls_ask = static function ( array $params ): WP_REST_Response {
	$request = new WP_REST_Request( 'GET', '/zola/v1/search' );
	$request->set_query_params( $params );
	return rest_do_request( $request );
};
$ls_was = get_current_user_id();
wp_set_current_user( 0 );
$ls_res = $ls_ask( array( 's' => $ls_word ) );
$ls_got = $ls_res->get_data();
zola_check( 'live search: only the published post without a password comes back', 200 === $ls_res->get_status() && 1 === count( $ls_got['items'] ) && 1 === $ls_got['total'], wp_json_encode( $ls_got ) );
zola_check( 'live search: a result is plain text with its address and kind', "$ls_word public & open" === ( $ls_got['items'][0]['title'] ?? '' ) && get_permalink( $ls_ids['post'] ) === $ls_got['items'][0]['url'] && '' !== $ls_got['items'][0]['kind'], wp_json_encode( $ls_got ) );
zola_check( 'live search: the link to all results is the search page', str_contains( $ls_got['all'], 's=' . $ls_word ), $ls_got['all'] );
zola_check( 'live search: one letter or a long text is refused', 400 === $ls_ask( array( 's' => 'z' ) )->get_status() && 400 === $ls_ask( array( 's' => str_repeat( 'z', 101 ) ) )->get_status() );
zola_check( 'live search: an unknown kind or language is refused', 400 === $ls_ask( array( 's' => $ls_word, 'type' => 'attachment' ) )->get_status() && 400 === $ls_ask( array( 's' => $ls_word, 'lang' => '"><x' ) )->get_status() );
wp_set_current_user( $ls_was );

foreach ( $ls_ids as $ls_id ) {
	wp_delete_post( $ls_id, true );
}
