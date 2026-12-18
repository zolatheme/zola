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

/** Is a plugin already responsible for the page's search description? */
function zola_has_seo_plugin(): bool {
	foreach ( array( 'WPSEO_VERSION', 'RANK_MATH_VERSION', 'AIOSEO_VERSION', 'SEOPRESS_VERSION', 'THE_SEO_FRAMEWORK_VERSION', 'SLIM_SEO_VER' ) as $constant ) {
		if ( defined( $constant ) ) {
			return true;
		}
	}
	return false;
}

/** Describe the current page from its excerpt, its text, or the site tagline. */
function zola_get_meta_description(): string {
	$text = '';
	if ( is_singular() && ! post_password_required() ) {
		$post = get_queried_object();
		$text = $post->post_excerpt;
		if ( '' === trim( $text ) ) {
			// Keep the text inside builder elements; drop every other shortcode.
			$text = zola_builder_plain_text( $post->post_content );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$text = term_description();
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$shop = wc_get_page_id( 'shop' );
		$text = $shop > 0 ? get_post_field( 'post_excerpt', $shop ) . ' ' . strip_shortcodes( get_post_field( 'post_content', $shop ) ) : '';
	}

	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	if ( '' === $text && ( is_front_page() || is_home() || is_singular() || is_post_type_archive() ) ) {
		$text = html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
	return mb_strlen( $text ) > 160 ? rtrim( mb_substr( $text, 0, 159 ) ) . '…' : $text;
}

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
		/** This filter is documented in inc/head.php */
		'og:description' => (string) apply_filters( 'zola_meta_description', zola_get_meta_description() ),
		'og:url'       => $id ? (string) wp_get_canonical_url( $id ) : ( is_front_page() || is_home() ? home_url( '/' ) : '' ),
	);

	// The featured picture, or the first one a builder page shows, or else the site icon.
	$image = array();
	if ( $id && ! post_password_required( $id ) ) {
		$picture = has_post_thumbnail( $id ) ? (int) get_post_thumbnail_id( $id ) : zola_builder_first_image( zola_builder_parse_content( (string) get_post_field( 'post_content', $id ) ) );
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
		printf( '<meta %s="%s" content="%s">' . "\n", str_starts_with( $name, 'og:' ) ? 'property' : 'name', esc_attr( $name ), $is_url ? esc_url( $value ) : esc_attr( $value ) );
	}
}
add_action( 'wp_head', 'zola_print_social_meta', 2 );
