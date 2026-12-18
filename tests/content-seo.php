<?php
/**
 * Checks for what search engines and shared links see of builder pages: the
 * plain text, excerpts, the main heading, canonical addresses of list pages,
 * Open Graph tags, image sizes and link text. Included by content.php, which
 * defines $html. Every post made here is deleted at the end.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$made    = array();
$builder = "<!-- wp:shortcode -->\n[zola_section][zola_heading level=\"2\"]Fresh coffee[/zola_heading][zola_text]<p>We roast&nbsp;our beans <strong>weekly</strong>.</p>[/zola_text][zola_button link=\"#\"]Order now[/zola_button][/zola_section]\n<!-- /wp:shortcode -->";

// Plain text.
$text = zola_builder_plain_text( $builder . ' [gallery ids="1"] <p>After</p>' );
zola_check( 'text: the words inside elements, apart and without markup', 'Fresh coffee We roast our beans weekly . Order now After' === $text || 'Fresh coffee We roast our beans weekly. Order now After' === $text, $text );

// Excerpts.
$post = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'SEO test', 'post_content' => $builder ) );
$made[] = $post;
zola_check( 'excerpt: a post made with the builder has one', str_starts_with( get_the_excerpt( $post ), 'Fresh coffee We roast' ), get_the_excerpt( $post ) );
wp_update_post( array( 'ID' => $post, 'post_excerpt' => 'Written by hand' ) );
zola_check( 'excerpt: one written by hand wins', 'Written by hand' === get_the_excerpt( $post ) );
$plain  = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'Plain', 'post_content' => '<p>Only words here.</p>' ) );
$made[] = $plain;
zola_check( 'excerpt: other posts are left to WordPress', 'Only words here.' === get_the_excerpt( $plain ) );

// The main heading of title-less templates.
$heading = static function ( int $id ): string {
	global $post;
	$post = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The loop, as a template has it.
	setup_postdata( $post );
	ob_start();
	zola_the_content_with_title();
	$out = (string) ob_get_clean();
	wp_reset_postdata();
	return $out;
};
$page   = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Our coffee', 'post_content' => $builder ) );
$made[] = $page;
$out    = $heading( $page );
zola_check( 'h1: a page with none gets its title as one only machines read', str_starts_with( $out, '<h1 class="screen-reader-text">Our coffee</h1>' ) && 1 === substr_count( $out, '<h1' ), substr( $out, 0, 200 ) );
wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => str_replace( 'level="2"', 'level="1"', $builder ) ) ) );
$out = $heading( $page );
zola_check( 'h1: a page with its own gets no second one', 1 === substr_count( $out, '<h1' ) && ! str_contains( $out, 'screen-reader-text">Our coffee' ), substr( $out, 0, 200 ) );

// Canonical addresses of list pages.
$list   = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'SEO list test', 'post_name' => 'zola-seo-list-test', 'post_content' => '[zola_posts][/zola_posts][zola_products][/zola_products]' ) );
$made[] = $list;
$get    = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$_GET   = array( 'zb-posts-1' => '3', 'zb-posts-2' => '4', 'zb-products-1' => '1', 'other' => 'x' );
$url    = (string) wp_get_canonical_url( $list );
zola_check( 'canonical: a later page of a list keeps its number', str_contains( $url, 'zb-posts-1=3' ), $url );
zola_check( 'canonical: a list the page lacks, page one, or anything else is left out', ! str_contains( $url, 'zb-posts-2' ) && ! str_contains( $url, 'zb-products-1' ) && ! str_contains( $url, 'other' ), $url );
$_GET = $get;
zola_check( 'canonical: without a page number it is the plain address', get_permalink( $list ) === wp_get_canonical_url( $list ) );

// Open Graph tags, and the picture a page without a featured image is shared with.
$image = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) );
if ( $image ) {
	$first = zola_builder_first_image( zola_builder_parse_content( '[zola_section bg_image="' . $image[0] . '"][zola_image id="999999999"][/zola_image][/zola_section]' ) );
	zola_check( 'share: the first picture of a builder page, in page order', $image[0] === $first );
	wp_update_post( wp_slash( array( 'ID' => $list, 'post_content' => '[zola_section][zola_image id="' . $image[0] . '"][/zola_image][/zola_section]' ) ) );
}
query_posts( array( 'page_id' => $list ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- Pretends to be on that page.
ob_start();
zola_print_social_meta();
$tags = (string) ob_get_clean();
wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
zola_check( 'share: title, address and card for a page', str_contains( $tags, '<meta property="og:title" content="SEO list test">' ) && str_contains( $tags, '<meta property="og:url" content="' . esc_url( get_permalink( $list ) ) . '">' ) && str_contains( $tags, 'name="twitter:card"' ), $tags );
zola_check( 'share: its picture', ! $image || str_contains( $tags, 'property="og:image" content="' . esc_url( (string) wp_get_attachment_image_url( $image[0], 'large' ) ) . '"' ), $tags );
add_filter( 'zola_social_meta', '__return_false' );
query_posts( array( 'page_id' => $list ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts
ob_start();
zola_print_social_meta();
$off = (string) ob_get_clean();
wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
remove_filter( 'zola_social_meta', '__return_false' );
zola_check( 'share: nothing when turned off, as an SEO plugin does', '' === $off, $off );

// Pictures sized for where they show.
if ( $image ) {
	$out = render_block( array( 'blockName' => 'zola/icon-box', 'attrs' => array( 'mediaId' => $image[0], 'title' => 'x' ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
	zola_check( 'icon box: its picture is chosen for the icon size', (bool) preg_match( '/sizes="(auto, )?72px"/', $out ), $out );
	$out = render_block( array( 'blockName' => 'zola/icon-box', 'attrs' => array( 'mediaId' => $image[0], 'iconWidth' => '120px' ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
	zola_check( 'icon box: or for the width it is given', (bool) preg_match( '/sizes="(auto, )?120px"/', $out ), $out );
}

// Link text of the ready-made sections.
$vague  = array( 'click here', 'click this', 'go', 'here', 'information', 'learn more', 'more', 'more info', 'more information', 'right here', 'read more', 'see more', 'start', 'this' );
$labels = array();
$walk   = static function ( array $node ) use ( &$walk, &$labels ): void {
	if ( 'zola_button' === $node['tag'] ) {
		$labels[] = (string) ( $node['content'] ?? '' );
	}
	foreach ( array( 'primary', 'secondary', 'button' ) as $key ) {
		if ( isset( $node['atts'][ $key ] ) ) {
			$labels[] = (string) $node['atts'][ $key ];
		}
	}
	array_map( $walk, $node['children'] ?? array() );
};
switch_to_locale( 'en_US' );
foreach ( zola_builder_ready_sections() as $section ) {
	$walk( $section['tree'] );
}
restore_previous_locale();
$found = array_intersect( array_map( 'strtolower', $labels ), $vague );
zola_check( 'links: no ready-made section has a button that says nothing', ! $found, implode( ', ', $found ) );

foreach ( $made as $id ) {
	wp_delete_post( $id, true );
}
