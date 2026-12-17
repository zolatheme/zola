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
			$tags = implode( '|', array_map( 'preg_quote', array_keys( zola_builder_get_elements() ) ) );
			$text = strip_shortcodes( (string) preg_replace( '~\[/?(?:' . $tags . ')(?![\w-])[^\]]*\]~', ' ', $post->post_content ) );
			$text = str_replace( '<', ' <', $text );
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
