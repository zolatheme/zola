<?php
/**
 * Zola Builder — which language is used where.
 *
 * Two languages meet in the editor. Its own words (menus, options, notes) are
 * in the language the user chose in their profile, like the dashboard. What
 * belongs to the page (the text a new element starts with, designs, the
 * words elements print) is in the language of that page, so the editor
 * shows what visitors get. Neither depends on the address the editor was opened
 * with, nor on the language the server happens to answer its requests in.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The language set for a post in Polylang, as its short code; '' when it has none. */
function zola_builder_post_language( int $post_id ): string {
	return function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'slug' ) : '';
}

/** The language a post's own words are in: the one set for it, or else the site's main one. */
function zola_builder_content_locale( int $post_id ): string {
	$locale = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'locale' ) : '';
	if ( '' === $locale && function_exists( 'pll_default_language' ) ) {
		$locale = (string) pll_default_language( 'locale' );
	}
	return '' === $locale ? zola_builder_site_locale() : $locale;
}

/**
 * The language in Settings > General. get_locale() is no help here: a language
 * plugin makes it follow the address.
 */
function zola_builder_site_locale(): string {
	$locale = (string) get_option( 'WPLANG', is_multisite() ? get_site_option( 'WPLANG' ) : '' );
	return '' === $locale ? 'en_US' : $locale;
}

/** The language of the editor itself: the user's, as in the dashboard. */
function zola_builder_interface_locale(): string {
	$locale = (string) wp_get_current_user()->locale;
	$locale = '' === $locale ? zola_builder_site_locale() : $locale;
	return in_array( $locale, get_available_languages(), true ) ? $locale : 'en_US';
}

/**
 * Where the editor for a post opens: the home page in the post's language, so
 * the lists in it (pages, categories, menus) are that language's too.
 */
function zola_builder_home_url( int $post_id ): string {
	$home     = home_url( '/' );
	$language = zola_builder_post_language( $post_id );
	if ( '' === $language && function_exists( 'pll_default_language' ) ) {
		$language = (string) pll_default_language( 'slug' );
	}
	$url = '' !== $language && function_exists( 'pll_home_url' ) ? (string) pll_home_url( $language ) : $home;
	// A language with a domain of its own: the user may not be signed in there.
	return wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( $home, PHP_URL_HOST ) ? $url : $home;
}

/** The REST route this request asks for, before WordPress has read the address; '' when it is none. */
function zola_builder_requested_route(): string {
	if ( isset( $_GET['rest_route'] ) && is_string( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a language.
		return '/' . ltrim( sanitize_text_field( wp_unslash( $_GET['rest_route'] ) ), '/' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	$path  = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
	$parts = explode( '/' . rest_get_url_prefix() . '/', $path, 2 );
	return isset( $parts[1] ) ? '/' . $parts[1] : '';
}

/**
 * Settle the language of the editor and of its requests, before the elements
 * register and take their titles and starting texts from it.
 */
function zola_builder_set_language(): void {
	if ( ! is_admin() && isset( $_GET['zola_builder'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a language.
		switch_to_locale( zola_builder_interface_locale() );
		return;
	}
	$route = zola_builder_requested_route();
	if ( preg_match( '#^/zola/v1/(?:builder/(\d+)/(?:preview|save)|list/[a-z]+/(\d+))/?$#', $route, $found ) ) {
		// What the server draws or stores for a page: that page's language, for its texts and its lists.
		$post_id = (int) end( $found );
		switch_to_locale( zola_builder_content_locale( $post_id ) );
		zola_builder_keep_lists_in( zola_builder_post_language( $post_id ) );
	} elseif ( preg_match( '#^/zola/v1/builder[/-]#', $route ) ) {
		switch_to_locale( zola_builder_interface_locale() );
	}
}
add_action( 'init', 'zola_builder_set_language', 1 );

/**
 * Lists drawn in answer to a request hold the posts of one language, as they do
 * on the page itself: Polylang filters them there, but not in REST requests.
 */
function zola_builder_keep_lists_in( string $language ): void {
	if ( '' === $language || ! function_exists( 'pll_is_translated_post_type' ) ) {
		return;
	}
	add_action( 'pre_get_posts', static function ( WP_Query $query ) use ( $language ): void {
		$types = array_filter( (array) $query->get( 'post_type' ) );
		if ( ! $types || $query->is_singular() || isset( $query->query_vars['lang'] ) ) {
			return;
		}
		if ( count( array_filter( $types, 'pll_is_translated_post_type' ) ) === count( $types ) ) {
			$query->set( 'lang', $language );
		}
	} );
}

/**
 * Run something with the elements registered in another language, so starting
 * texts, designs and cleaned content are in it.
 *
 * Cleaning content drops every value that is the default one. With the defaults
 * of another language a text typed on purpose would be lost, and the page would
 * show its own language's default instead.
 *
 * @param string   $locale Such as th or en_US.
 * @param callable $run    What to do; its result is returned.
 */
function zola_builder_in_language( string $locale, callable $run ): mixed {
	if ( ! switch_to_locale( $locale ) ) {
		return $run();
	}
	try {
		return zola_builder_registered_again( $run );
	} finally {
		restore_previous_locale();
	}
}

/** Run something with the elements registered again, as the language and the site's values for them are now. */
function zola_builder_registered_again( callable $run ): mixed {
	$store =& zola_builder_elements_store();
	$kept  = $store;
	try {
		foreach ( $GLOBALS['wp_filter']['init']->callbacks[9] ?? array() as $hook ) {
			// Elements register in functions named after them, zola_builder_register_<name>_element().
			if ( is_string( $hook['function'] ) && preg_match( '/^\w+_register_\w+_elements?$/', $hook['function'] ) ) {
				$hook['function']();
			}
		}
		return $run();
	} finally {
		$store = $kept;
	}
}

/**
 * A note to the person editing, shown on the page in place of what is missing
 * ("Choose a menu"): in the language of the editor, not of the page.
 *
 * @param string $text The note, translated as usual with __().
 */
function zola_builder_note( string $text ): string {
	$locale = zola_builder_interface_locale();
	if ( determine_locale() === $locale ) {
		return $text;
	}
	$words = WP_Translation_Controller::get_instance();
	foreach ( zola_translation_files( $locale ) as $file ) {
		$php = substr( $file, 0, -3 ) . '.l10n.php';
		$words->load_file( is_readable( $php ) ? $php : $file, 'zola', $locale ); // Read once; later calls do nothing.
	}
	// Back to the words in the code, then into the editor's language.
	$source = array_search( $text, $words->get_entries( 'zola' ), true );
	$source = false === $source ? $text : (string) $source;
	$note   = $words->translate( $source, '', 'zola', $locale );
	return false === $note ? $source : $note;
}
