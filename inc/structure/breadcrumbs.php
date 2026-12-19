<?php
/**
 * Breadcrumbs: Home › section › page, shown above page titles when switched on
 * in Customizer › Layout. When an SEO plugin makes breadcrumbs, its trail is used.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Are breadcrumbs switched on for this page? */
function zola_breadcrumbs_enabled(): bool {
	$enabled = (bool) get_theme_mod( 'zola_breadcrumbs', false ) && ! is_front_page();
	/** Filters whether the current page shows breadcrumbs. */
	return (bool) apply_filters( 'zola_breadcrumbs_enabled', $enabled );
}

/**
 * The trail for the current page.
 *
 * @return array<int, array{0: string, 1: string}> Label and address; the last one has no address.
 */
function zola_breadcrumb_items(): array {
	$items = array( array( __( 'Home', 'zola' ), home_url( '/' ) ) );
	$terms = static function ( WP_Term $term ) use ( &$items ): void {
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor ) {
			$items[] = array( get_term( $ancestor )->name, get_term_link( $ancestor ) );
		}
	};
	$blog = static function () use ( &$items ): void {
		$page = (int) get_option( 'page_for_posts' );
		if ( $page && 'page' === get_option( 'show_on_front' ) ) {
			$items[] = array( get_the_title( $page ), get_permalink( $page ) );
		}
	};
	$shop = static function () use ( &$items ): void {
		$page = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0;
		if ( $page > 0 && ! is_shop() ) {
			$items[] = array( get_the_title( $page ), get_permalink( $page ) );
		}
	};

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( 'post' === $post->post_type ) {
			$blog();
			$category = get_the_category( $post->ID );
			if ( $category ) {
				$terms( $category[0] );
				$items[] = array( $category[0]->name, get_category_link( $category[0] ) );
			}
		} elseif ( 'product' === $post->post_type ) {
			$shop();
			$category = get_the_terms( $post->ID, 'product_cat' );
			if ( $category && ! is_wp_error( $category ) ) {
				$terms( $category[0] );
				$items[] = array( $category[0]->name, get_term_link( $category[0] ) );
			}
		} elseif ( 'page' !== $post->post_type && get_post_type_archive_link( $post->post_type ) ) {
			$items[] = array( get_post_type_object( $post->post_type )->labels->name, get_post_type_archive_link( $post->post_type ) );
		}
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
			$items[] = array( get_the_title( $ancestor ), get_permalink( $ancestor ) );
		}
		$items[] = array( get_the_title( $post ), '' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( in_array( $term->taxonomy, array( 'product_cat', 'product_tag' ), true ) ) {
			$shop();
		} elseif ( in_array( $term->taxonomy, array( 'category', 'post_tag' ), true ) ) {
			$blog();
		}
		$terms( $term );
		$items[] = array( $term->name, '' );
	} elseif ( is_home() ) {
		$items[] = array( get_the_title( (int) get_option( 'page_for_posts' ) ) ?: __( 'Latest posts', 'zola' ), '' );
	} elseif ( is_post_type_archive() ) {
		$items[] = array( post_type_archive_title( '', false ), '' );
	} elseif ( is_search() ) {
		/* translators: %s: search terms. */
		$items[] = array( sprintf( __( 'Results for “%s”', 'zola' ), get_search_query( false ) ), '' );
	} elseif ( is_author() ) {
		$items[] = array( get_the_author_meta( 'display_name', (int) get_query_var( 'author' ) ), '' );
	} elseif ( is_date() ) {
		$items[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
	} elseif ( is_404() ) {
		$items[] = array( __( 'Page not found', 'zola' ), '' );
	}

	/** Filters the breadcrumb trail: a list of [ label, address ] pairs. */
	return (array) apply_filters( 'zola_breadcrumb_items', $items );
}

/** Print the breadcrumbs, if they are switched on. */
function zola_breadcrumbs(): void {
	if ( zola_breadcrumbs_enabled() ) {
		echo zola_breadcrumbs_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in zola_breadcrumbs_html().
	}
}

/** The breadcrumbs of the page viewed: an SEO plugin's when it makes them, else the theme's. Empty on the home page. */
function zola_breadcrumbs_html(): string {
	$open = '<nav class="zola-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'zola' ) . '">';
	if ( function_exists( 'yoast_breadcrumb' ) && class_exists( 'WPSEO_Options' ) && WPSEO_Options::get( 'breadcrumbs-enable' ) ) {
		return (string) yoast_breadcrumb( $open, '</nav>', false );
	}
	// Rank Math's, when its breadcrumbs are switched on (it gives none otherwise). They come in a <nav> of their own.
	$rank_math = function_exists( 'rank_math_get_breadcrumbs' ) ? (string) rank_math_get_breadcrumbs() : '';
	if ( '' !== trim( wp_strip_all_tags( $rank_math ) ) ) {
		return '<div class="zola-breadcrumbs">' . wp_kses_post( $rank_math ) . '</div>';
	}

	$items = zola_breadcrumb_items();
	if ( count( $items ) < 2 ) {
		return '';
	}
	$html = '';
	foreach ( array_values( $items ) as $index => $item ) {
		$name = '<span itemprop="name">' . esc_html( wp_strip_all_tags( (string) $item[0] ) ) . '</span>';
		$url  = is_string( $item[1] ?? null ) ? $item[1] : '';
		$html .= '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
		$html .= '' === $url
			? '<span aria-current="page">' . $name . '</span>'
			: '<a itemprop="item" href="' . esc_url( $url ) . '">' . $name . '</a>';
		$html .= '<meta itemprop="position" content="' . ( $index + 1 ) . '"></li>';
	}
	return $open . '<ol itemscope itemtype="https://schema.org/BreadcrumbList">' . $html . '</ol></nav>';
}
