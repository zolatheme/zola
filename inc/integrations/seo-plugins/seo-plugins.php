<?php
/**
 * Working with SEO plugins. When one is active it prints the description,
 * canonical address, share tags and schema, and the theme steps aside (see
 * zola_has_seo_plugin()). What the plugin cannot know on its own is what a
 * Zola Builder page shows: only the words and options of its elements are
 * stored, not the pictures, links and lists made from them. These hooks hand
 * Rank Math the page as the visitor gets it. Each does nothing without the
 * plugin.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Does this stored content hold builder elements? */
function zola_seo_has_builder_content( string $content ): bool {
	return (bool) zola_builder_used_elements( $content );
}

/**
 * Rank Math's %excerpt% (the default description of posts and pages, which
 * its share tags and schema reuse) is the first paragraph of the stored
 * content, which on a builder page may be a button's label. Give it the page's
 * words instead, unless an excerpt was written by hand.
 *
 * @param array $replacements Variable => value.
 * @param mixed $object       The post, term or user the values are for. A post comes as a copy of its
 *                            fields with the shortcodes already stripped, so the stored content is read again.
 */
function zola_rank_math_excerpt( $replacements, $object ) {
	if ( ! is_array( $replacements ) || ! isset( $replacements['%excerpt%'] ) || ! is_object( $object ) || empty( $object->ID ) || ! isset( $object->post_content ) ) {
		return $replacements;
	}
	$post = get_post( (int) $object->ID );
	if ( ! $post instanceof WP_Post || '' !== trim( $post->post_excerpt ) || post_password_required( $post ) || ! zola_seo_has_builder_content( $post->post_content ) ) {
		return $replacements;
	}
	$text = zola_trim_description( zola_builder_plain_text( $post->post_content ) );
	if ( '' !== $text ) {
		$replacements['%excerpt%'] = $text;
	}
	return $replacements;
}
add_filter( 'rank_math/replacements', 'zola_rank_math_excerpt', 10, 2 );

/**
 * Rank Math gives a list page no description unless one is written for it
 * (a category or tag description, an author's biography, a home page
 * description or the site tagline), and search results then flag the page.
 * Fill only that gap, with the theme's summary of the list; anything Rank
 * Math has wins.
 */
function zola_rank_math_list_description( $description ) {
	if ( ! is_string( $description ) || '' !== trim( $description ) || is_singular() || is_search() || is_404() ) {
		return $description;
	}
	/** This filter is documented in inc/structure/head.php */
	return (string) apply_filters( 'zola_meta_description', zola_get_meta_description() );
}
add_filter( 'rank_math/frontend/description', 'zola_rank_math_list_description' );

/** A later page of a Posts or Products element keeps its page number in Rank Math's canonical address too. */
function zola_rank_math_canonical( $url ) {
	return is_singular() ? zola_builder_canonical_list_page( $url, get_queried_object() ) : $url;
}
add_filter( 'rank_math/frontend/canonical', 'zola_rank_math_canonical' );

/**
 * Share a builder page with no featured image by its first picture. Rank Math
 * looks for <img> tags in the stored content, and builder pictures are kept
 * as attachment ids.
 *
 * @param object $image Rank Math's list of share images for this page.
 */
function zola_rank_math_share_image( $image ): void {
	if ( ! is_object( $image ) || ! method_exists( $image, 'has_images' ) || ! method_exists( $image, 'add_image_by_id' ) || $image->has_images() || ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || post_password_required( $post ) || ! zola_seo_has_builder_content( $post->post_content ) ) {
		return;
	}
	$id = zola_builder_first_image( zola_builder_parse_content( zola_builder_with_synced( $post->post_content ) ) );
	if ( $id ) {
		$image->add_image_by_id( $id );
	}
}
add_action( 'rank_math/opengraph/facebook/add_additional_images', 'zola_rank_math_share_image' );
add_action( 'rank_math/opengraph/twitter/add_additional_images', 'zola_rank_math_share_image' );

/**
 * List a builder page's pictures in Rank Math's image sitemap, which only
 * finds <img> tags and the featured image.
 *
 * @param array $images  Each with src, title and alt.
 * @param int   $post_id The post the sitemap entry is for.
 */
function zola_rank_math_sitemap_images( $images, $post_id ) {
	$content = (string) get_post_field( 'post_content', (int) $post_id );
	if ( ! is_array( $images ) || ! zola_seo_has_builder_content( $content ) || post_password_required( (int) $post_id ) ) {
		return $images;
	}
	$listed = array_column( $images, 'src' );
	foreach ( zola_builder_image_ids( zola_builder_parse_content( zola_builder_with_synced( $content ) ) ) as $id ) {
		$src = wp_get_attachment_image_url( $id, 'full' );
		if ( $src && ! in_array( $src, $listed, true ) ) {
			$images[] = array(
				'src'   => $src,
				'title' => get_the_title( $id ),
				'alt'   => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			);
			$listed[] = $src;
		}
	}
	return $images;
}
add_filter( 'rank_math/sitemap/urlimages', 'zola_rank_math_sitemap_images', 10, 2 );

/** Rank Math counts a post's internal and external links from its HTML: give it the builder's, not what is stored. */
function zola_rank_math_link_content( $content ) {
	return is_string( $content ) && zola_seo_has_builder_content( $content ) ? zola_builder_render_html( $content ) : $content;
}
add_filter( 'rank_math/links/content', 'zola_rank_math_link_content' );

/**
 * In the post editor, Rank Math scores the content for the focus keyword:
 * its length, headings, links and image alt text. Builder elements sit there
 * the way they are stored, so hand it the HTML of each as the visitor sees it.
 * A block changed since the page opened is scored as written.
 */
function zola_rank_math_editor_content( string $hook ): void {
	if ( ! defined( 'RANK_MATH_VERSION' ) || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$post = get_post();
	if ( ! $post instanceof WP_Post || ! zola_seo_has_builder_content( $post->post_content ) ) {
		return;
	}

	$pairs = array();
	$walk  = static function ( array $blocks ) use ( &$walk, &$pairs ): void {
		foreach ( $blocks as $block ) {
			$element = '' !== zola_builder_block_tag( (string) $block['blockName'] );
			$text    = trim( $element ? serialize_block( $block ) : (string) $block['innerHTML'] );
			if ( $element || ( 'core/shortcode' === $block['blockName'] && zola_seo_has_builder_content( $text ) ) ) {
				$pairs[] = array( $text, zola_builder_render_html( $text ) );
			} else {
				$walk( $block['innerBlocks'] );
			}
		}
	};
	if ( has_blocks( $post->post_content ) ) {
		$walk( parse_blocks( $post->post_content ) );
	} else {
		// Content without blocks opens as one Classic block holding the whole text.
		$pairs[] = array( trim( $post->post_content ), zola_builder_render_html( $post->post_content ) );
	}
	if ( ! $pairs ) {
		return;
	}

	$file = '/assets/js/admin/seo-plugins.js';
	wp_enqueue_script( 'zola-seo-plugins', ZOLA_URI . $file, array( 'wp-hooks' ), (string) filemtime( ZOLA_DIR . $file ), true );
	wp_add_inline_script( 'zola-seo-plugins', 'window.zolaSeoContent = ' . wp_json_encode( array( 'pairs' => $pairs ) ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'zola_rank_math_editor_content' );

/**
 * The category a post is filed under first: the primary one chosen in Rank
 * Math or Yoast SEO, else the first one WordPress lists.
 */
function zola_primary_category( int $post_id = 0 ): ?WP_Term {
	$post_id    = $post_id ? $post_id : (int) get_the_ID();
	$categories = get_the_category( $post_id );
	if ( ! $categories ) {
		return null;
	}
	$chosen = (int) get_post_meta( $post_id, 'rank_math_primary_category', true );
	if ( ! $chosen ) {
		$chosen = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_category', true );
	}
	foreach ( $categories as $category ) {
		if ( $chosen === $category->term_id ) {
			return $category;
		}
	}
	return $categories[0];
}
