<?php
/**
 * Output in the document head that affects speed and search results.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mark the page as script-capable before anything is painted.
 *
 * theme.js is deferred; waiting for it would first paint the open, script-free
 * mobile menu and then collapse it, moving the page.
 */
function zola_print_js_flag(): void {
	wp_print_inline_script_tag( "document.documentElement.classList.add('has-js');" );
}
add_action( 'wp_head', 'zola_print_js_flag', 0 );

/** Connect early to the server that holds the font files, when web fonts are in use. */
function zola_font_resource_hints( array $urls, string $relation ): array {
	if ( 'preconnect' !== $relation ) {
		return $urls;
	}
	foreach ( wp_styles()->queue as $handle ) {
		if ( str_starts_with( $handle, 'zola-google-font-' ) ) {
			$urls[] = 'https://fonts.googleapis.com';
			$urls[] = array(
				'href'        => 'https://fonts.gstatic.com',
				'crossorigin' => 'anonymous',
			);
			break;
		}
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'zola_font_resource_hints', 10, 2 );

/**
 * Is an SEO plugin printing the page's description, canonical address and
 * share tags? Then the theme leaves them out. Rank Math prints nothing until
 * its setup wizard is finished (an account connected or the step skipped),
 * so until then the theme keeps printing its own.
 */
function zola_has_seo_plugin(): bool {
	$active = defined( 'RANK_MATH_VERSION' ) && function_exists( 'rank_math' ) && isset( rank_math()->frontend );
	foreach ( array( 'WPSEO_VERSION', 'AIOSEO_VERSION', 'SEOPRESS_VERSION', 'THE_SEO_FRAMEWORK_VERSION', 'SLIM_SEO_VER' ) as $constant ) {
		$active = $active || defined( $constant );
	}
	/** Filters whether an SEO plugin prints the description, canonical address and share tags, so the theme does not. */
	return (bool) apply_filters( 'zola_has_seo_plugin', $active );
}

/** Text cut to the length search results show (about 160 characters). */
function zola_trim_description( string $text ): string {
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	return mb_strlen( $text ) > 160 ? rtrim( mb_substr( $text, 0, 159 ) ) . '…' : $text;
}

/**
 * Describe the current page: a post or page from its excerpt or its text, a
 * list from the description written for it (category, tag, author, post
 * type), then the site tagline, a list with none of those from its name and
 * the titles it shows, and a post or page with no words from its title and the
 * site's name, so no page that search engines index goes without.
 */
function zola_get_meta_description(): string {
	$text = '';
	$post = get_queried_object();
	if ( is_singular() && $post instanceof WP_Post && ! post_password_required( $post ) ) {
		$text = $post->post_excerpt;
		if ( '' === trim( $text ) ) {
			// Keep the text inside builder elements; drop every other shortcode.
			$text = zola_builder_plain_text( $post->post_content );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$text = term_description();
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$shop = wc_get_page_id( 'shop' );
		$text = $shop > 0 ? get_post_field( 'post_excerpt', $shop ) . ' ' . zola_builder_plain_text( get_post_field( 'post_content', $shop ) ) : '';
	} elseif ( is_author() ) {
		$text = (string) get_the_author_meta( 'description', (int) get_queried_object_id() );
	} elseif ( is_post_type_archive() ) {
		$text = get_the_post_type_description();
	}

	$clean = static fn( string $value ): string => trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	$text  = $clean( $text );
	if ( '' === $text && ( is_front_page() || is_home() || is_singular() || is_post_type_archive() ) ) {
		$text = $clean( get_bloginfo( 'description' ) );
	}
	if ( '' === $text && ! is_singular() && ! is_search() && ! is_404() ) {
		$text = $clean( zola_listing_summary() );
	}
	if ( '' === $text && is_front_page() ) {
		// A new site's home page, with no tagline and nothing listed yet, still gets one.
		$text = $clean( get_bloginfo( 'name' ) );
	}
	if ( '' === $text && is_singular() ) {
		// A page with no words yet (only pictures, or nothing): its title and the site's name.
		$text = $clean( implode( ' — ', array_filter( array( single_post_title( '', false ), get_bloginfo( 'name' ) ) ) ) );
	}
	return zola_trim_description( $text );
}

/** A list page in one line: its name, then the titles it shows ("News — First post, Second post"), or the site's name while it is empty. */
function zola_listing_summary(): string {
	global $wp_query;
	$titles = array();
	foreach ( array_slice( (array) ( $wp_query->posts ?? array() ), 0, 6 ) as $post ) {
		$titles[] = wp_strip_all_tags( get_the_title( $post ) );
	}
	$titles = array_filter( $titles );
	if ( is_home() || is_front_page() ) {
		$name = is_front_page() ? get_bloginfo( 'name' ) : get_the_title( (int) get_option( 'page_for_posts' ) );
	} elseif ( is_author() ) {
		$name = (string) get_the_author_meta( 'display_name', (int) get_queried_object_id() );
	} else {
		// The archive's own name, without "Category:" in front.
		add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
		$name = wp_strip_all_tags( get_the_archive_title() );
		remove_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
	}
	$about = $titles ? implode( ', ', $titles ) : ( is_front_page() ? '' : get_bloginfo( 'name' ) );
	return implode( ' — ', array_filter( array( trim( $name ), $about ) ) );
}

/**
 * The address of the list on show (the blog, a category, tag, author, date or
 * post type archive), with its page number. WordPress gives a canonical
 * address to single posts and pages only; '' anywhere else.
 */
function zola_listing_url(): string {
	if ( is_singular() || is_search() || is_404() || is_feed() ) {
		return '';
	}
	$url = '';
	if ( is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( is_home() ) {
		$url = (string) get_permalink( (int) get_option( 'page_for_posts' ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		$url  = $term instanceof WP_Term ? get_term_link( $term ) : '';
	} elseif ( is_author() ) {
		$url = get_author_posts_url( (int) get_queried_object_id() );
	} elseif ( is_post_type_archive() ) {
		$type = get_query_var( 'post_type' );
		$url  = (string) get_post_type_archive_link( is_array( $type ) ? (string) reset( $type ) : (string) $type );
	} elseif ( is_day() ) {
		$url = get_day_link( (int) get_query_var( 'year' ), (int) get_query_var( 'monthnum' ), (int) get_query_var( 'day' ) );
	} elseif ( is_month() ) {
		$url = get_month_link( (int) get_query_var( 'year' ), (int) get_query_var( 'monthnum' ) );
	} elseif ( is_year() ) {
		$url = get_year_link( (int) get_query_var( 'year' ) );
	}
	if ( ! is_string( $url ) || '' === $url ) {
		return '';
	}

	$page = (int) get_query_var( 'paged' );
	if ( $page > 1 ) {
		global $wp_rewrite;
		$url = $wp_rewrite->using_permalinks() && ! str_contains( $url, '?' )
			? user_trailingslashit( trailingslashit( $url ) . $wp_rewrite->pagination_base . '/' . $page, 'paged' )
			: add_query_arg( 'paged', $page, $url );
	}
	return $url;
}

/** Print the canonical address of a list page, which WordPress leaves out, unless an SEO plugin does. */
function zola_print_listing_canonical(): void {
	$url = zola_has_seo_plugin() ? '' : zola_listing_url();
	if ( '' !== $url ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'zola_print_listing_canonical', 3 );

/** Print a search description, unless an SEO plugin does. */
function zola_print_meta_description(): void {
	if ( zola_has_seo_plugin() ) {
		return;
	}
	/** Filters the search description. Return '' to print none. */
	$description = (string) apply_filters( 'zola_meta_description', zola_get_meta_description() );
	if ( '' !== $description ) {
		echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'zola_print_meta_description', 1 );

/**
 * Open Graph and Twitter card tags, so a shared link shows a title, a summary
 * and a picture. Left to an SEO plugin, or to Jetpack, when one is active.
 */
function zola_print_social_meta(): void {
	/** Filters whether the theme prints Open Graph and Twitter card tags. */
	if ( zola_has_seo_plugin() || defined( 'JETPACK__VERSION' ) || ! apply_filters( 'zola_social_meta', true ) || is_404() || is_search() ) {
		return;
	}
	$id       = is_singular() ? (int) get_queried_object_id() : 0; // The page asked for, not whatever post a loop last set up.
	$singular = $id && ! is_front_page();
	$tags     = array(
		'og:type'      => is_singular( 'post' ) ? 'article' : 'website',
		'og:site_name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'og:title'     => $singular ? wp_specialchars_decode( single_post_title( '', false ), ENT_QUOTES ) : wp_specialchars_decode( wp_get_document_title(), ENT_QUOTES ),
		/** This filter is documented in inc/structure/head.php */
		'og:description' => (string) apply_filters( 'zola_meta_description', zola_get_meta_description() ),
		'og:url'       => $id ? (string) wp_get_canonical_url( $id ) : zola_listing_url(),
	);
	if ( $id && is_singular( 'post' ) ) {
		$tags['article:published_time'] = (string) get_post_time( 'c', true, $id );
		$tags['article:modified_time']  = (string) get_post_modified_time( 'c', true, $id );
	}

	// The featured picture, or the first one a builder page shows, or else the site icon.
	$image = array();
	if ( $id && ! post_password_required( $id ) ) {
		$picture = has_post_thumbnail( $id ) ? (int) get_post_thumbnail_id( $id ) : zola_builder_first_image( zola_builder_parse_content( zola_builder_with_synced( (string) get_post_field( 'post_content', $id ) ) ) );
		$found   = $picture ? wp_get_attachment_image_src( $picture, 'large' ) : false;
		if ( $found ) {
			$image = array( $found[0], $found[1], $found[2], (string) get_post_meta( $picture, '_wp_attachment_image_alt', true ) );
		}
	}
	if ( ! $image && has_site_icon() ) {
		$image = array( get_site_icon_url( 512 ), 512, 512, '' );
	}
	if ( $image ) {
		$tags += array(
			'og:image'        => $image[0],
			'og:image:width'  => (string) $image[1],
			'og:image:height' => (string) $image[2],
			'og:image:alt'    => $image[3],
		);
	}
	$tags['twitter:card'] = $image && $image[1] >= 600 ? 'summary_large_image' : 'summary';

	foreach ( $tags as $name => $value ) {
		if ( '' === $value ) {
			continue;
		}
		$is_url = in_array( $name, array( 'og:url', 'og:image' ), true );
		printf( '<meta %s="%s" content="%s">' . "\n", str_starts_with( $name, 'twitter:' ) ? 'name' : 'property', esc_attr( $name ), $is_url ? esc_url( $value ) : esc_attr( $value ) );
	}
}
add_action( 'wp_head', 'zola_print_social_meta', 2 );

/**
 * A small icon in the theme colour with the site name's first letter, while no
 * Site Icon is set (Customizer > Site Identity). Drawn in the page, so the
 * browser does not ask for a /favicon.ico that is not there.
 */
function zola_fallback_site_icon(): void {
	if ( has_site_icon() || ! apply_filters( 'zola_fallback_site_icon', true ) ) {
		return;
	}
	$accent = sanitize_hex_color( (string) get_theme_mod( 'zola_accent_color', '#2563eb' ) );
	$name   = trim( wp_strip_all_tags( get_bloginfo( 'name' ) ) );
	$letter = '' === $name ? 'Z' : mb_strtoupper( mb_substr( $name, 0, 1 ) );
	$svg    = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="' . ( $accent ? $accent : '#2563eb' ) . '"/>'
		. '<text x="32" y="45" font-family="Arial,Helvetica,sans-serif" font-size="38" font-weight="700" text-anchor="middle" fill="#fff">' . htmlspecialchars( $letter, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</text></svg>';
	echo '<link rel="icon" href="' . esc_attr( 'data:image/svg+xml,' . rawurlencode( $svg ) ) . '">' . "\n";
}
add_action( 'wp_head', 'zola_fallback_site_icon', 99 );
