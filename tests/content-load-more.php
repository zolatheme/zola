<?php
/**
 * Checks for Load more and infinite scroll (inc/extensions/load-more/). Included by
 * content.php. Settings are changed through theme_mod filters only. The lists
 * themselves are checked in the browser in the throwaway store (shop.mjs).
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

zola_check( 'load more: page numbers by default, nothing added', 'numbers' === zola_load_more_mode( 'blog' ) && '' === zola_load_more_attrs( 'blog', 1, 3 ) );
zola_check( 'load more: a setting outside the choices means page numbers', 'numbers' === zola_sanitize_load_more( 'forever' ) && 'scroll' === zola_sanitize_load_more( 'scroll' ) );

$lm_button = static fn(): string => 'button';
add_filter( 'theme_mod_zola_blog_pagination', $lm_button );
wp_dequeue_script( 'zola-load-more' );
zola_check( 'load more: a list of one page is left alone', '' === zola_load_more_attrs( 'blog', 1, 1 ) && ! wp_script_is( 'zola-load-more', 'enqueued' ) );
zola_check( 'load more: the last page is marked but loads no script', ' data-zola-more="button" data-zola-more-kind="blog"' === zola_load_more_attrs( 'blog', 3, 3 ) && ! wp_script_is( 'zola-load-more', 'enqueued' ) );
zola_check( 'load more: a page with a next one is marked and loads the script and its words', ' data-zola-more="button" data-zola-more-kind="blog"' === zola_load_more_attrs( 'blog', 1, 3 ) && wp_script_is( 'zola-load-more', 'enqueued' ) && str_contains( (string) wp_scripts()->get_inline_script_data( 'zola-load-more', 'before' ), 'zolaLoadMore' ) );
remove_filter( 'theme_mod_zola_blog_pagination', $lm_button );
wp_dequeue_script( 'zola-load-more' );
