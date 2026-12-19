<?php
/**
 * Load more and infinite scroll for the blog, archives, search results and the shop.
 *
 * The page numbers are printed as always, so search engines and visitors
 * without a script still reach every page. When the Customizer asks for a
 * Load more button or for loading as the visitor scrolls, the list gets
 * data-zola-more and assets/js/extensions/load-more.js swaps the page numbers
 * for a link to the next page that fetches it and adds its cards to the list.
 * Nothing loads on a list with a single page.
 *
 * Settings: Customizer > Blog and Customizer > WooCommerce.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The ways a list can go on, as choices. */
function zola_load_more_choices(): array {
	return array(
		'numbers' => esc_html__( 'Page numbers', 'zola' ),
		'button'  => esc_html__( 'A Load more button', 'zola' ),
		'scroll'  => esc_html__( 'Load more as the visitor scrolls', 'zola' ),
	);
}

/** Keep a setting to one of the choices. */
function zola_sanitize_load_more( $value ): string {
	return array_key_exists( (string) $value, zola_load_more_choices() ) ? (string) $value : 'numbers';
}

/**
 * How a list goes on: "numbers", "button" or "scroll".
 *
 * @param string $list "blog" or "shop".
 */
function zola_load_more_mode( string $list ): string {
	return zola_sanitize_load_more( get_theme_mod( 'zola_' . $list . '_pagination', 'numbers' ) );
}

/** Register the script. */
function zola_load_more_register_assets(): void {
	$script = '/assets/js/extensions/load-more.js';
	wp_register_script( 'zola-load-more', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_load_more_register_assets', 5 );

/**
 * The attributes that make a list load its next pages in place, and the script that does it.
 * Empty when the list shows page numbers or has a single page. Every page of the list is marked,
 * the last one too, so the script finds the cards in whichever page it fetches; only a page with
 * a next one loads the script.
 *
 * @param string $list    "blog" or "shop".
 * @param int    $current The page shown.
 * @param int    $pages   How many pages the list has.
 */
function zola_load_more_attrs( string $list, int $current, int $pages ): string {
	$mode = zola_load_more_mode( $list );
	if ( 'numbers' === $mode || $pages < 2 || is_admin() || ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() ) ) {
		return '';
	}
	if ( $current < $pages ) {
		zola_load_more_use();
	}
	return sprintf( ' data-zola-more="%s" data-zola-more-kind="%s"', esc_attr( $mode ), esc_attr( $list ) );
}

/** Load the script on this page, with its words in the site's language (once). */
function zola_load_more_use(): void {
	if ( ! wp_script_is( 'zola-load-more', 'registered' ) ) {
		zola_load_more_register_assets();
	}
	if ( ! wp_script_is( 'zola-load-more', 'enqueued' ) ) {
		wp_enqueue_script( 'zola-load-more' );
		$text = array(
			'blog'    => __( 'Load more posts', 'zola' ),
			'shop'    => __( 'Load more products', 'zola' ),
			'loading' => __( 'Loading…', 'zola' ),
			/* translators: %d: how many cards were added to the list. */
			'loaded'  => __( 'Added to the list: %d', 'zola' ),
			'end'     => __( 'That is everything.', 'zola' ),
		);
		wp_add_inline_script( 'zola-load-more', 'window.zolaLoadMore = ' . wp_json_encode( array( 'text' => $text ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
}

/** The attributes for the main list of posts on this page. */
function zola_load_more_blog_attrs(): string {
	global $wp_query;
	return zola_load_more_attrs( 'blog', max( 1, (int) get_query_var( 'paged' ) ), (int) $wp_query->max_num_pages );
}

/**
 * Put the attributes on the shop's product list (the shop page and product categories and tags).
 *
 * @param string $html The list's opening tag.
 */
function zola_load_more_shop_list( $html ): string {
	$html = (string) $html;
	if ( ! function_exists( 'wc_get_loop_prop' ) || wc_get_loop_prop( 'is_shortcode' ) || ! ( is_shop() || is_product_taxonomy() ) || ! wc_get_loop_prop( 'is_paginated' ) ) {
		return $html;
	}
	$attrs = zola_load_more_attrs( 'shop', (int) wc_get_loop_prop( 'current_page' ), (int) wc_get_loop_prop( 'total_pages' ) );
	return '' === $attrs ? $html : (string) preg_replace( '/^(\s*<ul\b)/', '$1' . $attrs, $html, 1 );
}
add_filter( 'woocommerce_product_loop_start', 'zola_load_more_shop_list', 20 );

/**
 * Settings in Customizer > Blog and > WooCommerce.
 *
 * @param WP_Customize_Manager $wp_customize The Customizer.
 */
function zola_load_more_customize( WP_Customize_Manager $wp_customize ): void {
	$description = esc_html__( 'The page numbers stay in the page for search engines and for visitors without JavaScript.', 'zola' );
	if ( $wp_customize->get_section( 'zola_blog' ) ) {
		zola_add_customizer_control( $wp_customize, 'zola_blog', 'zola_blog_pagination', array(
			'label'       => esc_html__( 'How visitors reach older posts', 'zola' ),
			'description' => $description,
			'type'        => 'select',
			'default'     => 'numbers',
			'sanitize'    => 'zola_sanitize_load_more',
			'choices'     => zola_load_more_choices(),
		) );
	}
	if ( $wp_customize->get_section( 'zola_shop' ) ) {
		zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_shop_pagination', array(
			'label'       => esc_html__( 'How visitors reach more products', 'zola' ),
			'description' => $description,
			'type'        => 'select',
			'default'     => 'numbers',
			'sanitize'    => 'zola_sanitize_load_more',
			'choices'     => zola_load_more_choices(),
		) );
	}
}
add_action( 'customize_register', 'zola_load_more_customize', 25 );
