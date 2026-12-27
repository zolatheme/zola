<?php
/**
 * Checks for the two languages of the editor (inc/builder/language.php): the person's own for its words,
 * the page's for what belongs to the page. Included by content.php. Languages are switched in memory only.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

if ( ! in_array( 'th', get_available_languages(), true ) ) {
	zola_check( 'language: skipped, Thai is not installed', true );
	return;
}

$lang_was  = determine_locale();
$lang_text = static fn(): string => (string) zola_builder_get_element( 'zola_heading' )['preset']['content'];
$lang_here = $lang_text();
$lang_tags = array_keys( zola_builder_get_elements() );
$lang_tree = array( array( 'tag' => 'zola_query', 'atts' => array( 'empty' => 'Nothing to show here yet.' ), 'content' => '', 'children' => array() ) );

$lang_thai = zola_builder_in_language( 'th', static fn(): array => array(
	'text'  => $lang_text(),
	'tags'  => array_keys( zola_builder_get_elements() ),
	'ready' => wp_json_encode( current( zola_builder_ready_sections() )['tree'], JSON_UNESCAPED_UNICODE ),
	'tree'  => zola_builder_sanitize_tree( $lang_tree ),
	'note'  => zola_builder_note( __( 'Choose a menu', 'zola' ) ),
	'own'   => zola_builder_note( 'Words of a plugin' ),
) );
zola_check( 'language: elements start in the language asked for', 'หัวข้อของคุณ' === $lang_thai['text'], $lang_thai['text'] );
zola_check( 'language: ready-made sections too', 1 === preg_match( '/[ก-๙]/u', $lang_thai['ready'] ), $lang_thai['ready'] );
zola_check( 'language: every element is there, in the same order', $lang_tags === $lang_thai['tags'], (string) wp_json_encode( array_diff( $lang_tags, $lang_thai['tags'] ) ) );
zola_check( 'language: afterwards everything is as it was', $lang_was === determine_locale() && $lang_here === $lang_text() );
zola_check( 'language: words that are the default of another language are kept', 'Nothing to show here yet.' === ( $lang_thai['tree'][0]['atts']['empty'] ?? '' ), (string) wp_json_encode( $lang_thai['tree'] ) );

// Nobody is signed in here, so the editor's language is the site's.
if ( 'en_US' === zola_builder_interface_locale() ) {
	zola_check( 'language: a note is in the editor\'s language, not the page\'s', 'Choose a menu' === $lang_thai['note'], $lang_thai['note'] );
}
zola_check( 'language: a note the theme does not know stays as it is', 'Words of a plugin' === $lang_thai['own'], $lang_thai['own'] );

// Which route a request asks for, in both kinds of address.
$lang_uri                = $_SERVER['REQUEST_URI'] ?? '';
$_SERVER['REQUEST_URI'] = '/wordpress/' . rest_get_url_prefix() . '/zola/v1/builder/12/preview?_=1';
zola_check( 'language: the route is read from a pretty address', '/zola/v1/builder/12/preview' === zola_builder_requested_route(), zola_builder_requested_route() );
$_SERVER['REQUEST_URI'] = '/wordpress/a-page/';
zola_check( 'language: a page is no route', '' === zola_builder_requested_route(), zola_builder_requested_route() );
$_GET['rest_route'] = '/zola/v1/builder/12/save';
zola_check( 'language: and from a plain one', '/zola/v1/builder/12/save' === zola_builder_requested_route(), zola_builder_requested_route() );
unset( $_GET['rest_route'] );
$_SERVER['REQUEST_URI'] = $lang_uri;
