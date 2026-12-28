<?php
/**
 * Checks for what search engines and shared links see of builder pages: the
 * plain text, excerpts, the main heading, canonical addresses of list pages,
 * Open Graph tags, image sizes and link text, and the same for the theme's
 * own lists and pages. Included by content.php. Every post, term and user
 * made here is deleted when the run ends, even one that stops on an error.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$made    = array();
$cat     = null;
$author  = 0;
register_shutdown_function( static function () use ( &$made, &$cat, &$author ): void {
	foreach ( $made as $id ) {
		wp_delete_post( $id, true );
	}
	if ( is_array( $cat ) ) {
		wp_delete_term( $cat['term_id'], 'category' );
	}
	if ( $author ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $author );
	}
} );
// The theme's own tags first, whichever SEO plugin the site has; how it works with one comes last.
add_filter( 'zola_has_seo_plugin', '__return_false' );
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
// Never $page: setup_postdata() sets that global to 1, and with it the first post of the site was written to.
$coffee = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Our coffee', 'post_content' => $builder ) );
$made[] = $coffee;
$out    = $heading( $coffee );
zola_check( 'h1: a page with none gets its title as one only machines read', str_starts_with( $out, '<h1 class="screen-reader-text">Our coffee</h1>' ) && 1 === substr_count( $out, '<h1' ), substr( $out, 0, 200 ) );
wp_update_post( wp_slash( array( 'ID' => $coffee, 'post_content' => str_replace( 'level="2"', 'level="1"', $builder ) ) ) );
$out = $heading( $coffee );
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
	$out = $html( '[zola_icon_box id="' . $image[0] . '" title="x"][/zola_icon_box]' );
	zola_check( 'icon box: its picture is chosen for the icon size', (bool) preg_match( '/sizes="(auto, )?72px"/', $out ), $out );
	$out = $html( '[zola_icon_box id="' . $image[0] . '" icon_width="120px"][/zola_icon_box]' );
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
foreach ( zola_builder_designs() as $design ) {
	array_map( $walk, $design['nodes'] );
}
restore_previous_locale();
$found = array_intersect( array_map( 'strtolower', $labels ), $vague );
zola_check( 'links: no design has a button that says nothing', ! $found, implode( ', ', $found ) );

// The whole theme: lists, pages and post cards.
$author = wp_insert_user( array( 'user_login' => 'zola-seo-writer', 'user_pass' => wp_generate_password( 24 ), 'user_email' => 'zola-seo-writer@example.invalid', 'display_name' => 'SEO Writer', 'role' => 'author' ) );
$cat    = wp_insert_term( 'SEO list test', 'category', array( 'slug' => 'zola-seo-list-test' ) );
foreach ( array( 'First listed', 'Second listed', 'Third listed' ) as $i => $title ) {
	$made[] = $third = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $title, 'post_author' => $author, 'post_category' => array( $cat['term_id'] ), 'post_date' => gmdate( 'Y-m-d H:i:s', time() - ( 10 - $i ) * HOUR_IN_SECONDS ) ) );
}
$listed = static function ( array $query ): array {
	query_posts( $query ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- Pretends to be on that list.
	$found = array( zola_get_meta_description(), zola_listing_url() );
	ob_start();
	zola_print_listing_canonical();
	$found[] = (string) ob_get_clean();
	wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
	return $found;
};
[ $text, $url, $tag ] = $listed( array( 'cat' => $cat['term_id'] ) );
zola_check( 'list: a category with no description is described by its name and the titles it shows', 'SEO list test — Third listed, Second listed, First listed' === $text, $text );
$no_tagline = static fn(): string => '';
add_filter( 'option_blogdescription', $no_tagline );
$text = $listed( array( 'cat' => $cat['term_id'], 'post__in' => array( 0 ) ) )[0];
remove_filter( 'option_blogdescription', $no_tagline );
zola_check( 'list: one with nothing in it yet is described by its name and the site’s', 'SEO list test — ' . trim( wp_strip_all_tags( get_bloginfo( 'name' ) ) ) === $text, $text );
zola_check( 'list: its canonical address is printed', get_term_link( $cat['term_id'] ) === $url && str_contains( $tag, 'rel="canonical" href="' . esc_url( $url ) . '"' ), $tag );
wp_update_term( $cat['term_id'], 'category', array( 'description' => 'Notes on lists.' ) );
zola_check( 'list: a description written for it wins', 'Notes on lists.' === $listed( array( 'cat' => $cat['term_id'] ) )[0] );
[ $text, $url ] = $listed( array( 'cat' => $cat['term_id'], 'posts_per_page' => 1, 'paged' => 2 ) );
zola_check( 'list: a later page has its own address', trailingslashit( get_term_link( $cat['term_id'] ) ) . 'page/2/' === $url, $url );
[ $text, $url ] = $listed( array( 'author' => $author ) );
zola_check( 'list: an author with no biography gets a description too', str_starts_with( $text, 'SEO Writer — Third listed' ) && get_author_posts_url( $author ) === $url, $text . ' ' . $url );
wp_update_user( array( 'ID' => $author, 'description' => 'Writes about lists.' ) );
zola_check( 'list: and one with a biography is described by it', 'Writes about lists.' === $listed( array( 'author' => $author ) )[0] );
[ $text, $url ] = $listed( array( 'year' => (int) gmdate( 'Y' ), 'monthnum' => (int) gmdate( 'n' ) ) );
zola_check( 'list: a month has a description and an address', '' !== $text && get_month_link( (int) gmdate( 'Y' ), (int) gmdate( 'n' ) ) === $url, $text . ' ' . $url );
[ $text, $url, $tag ] = $listed( array( 's' => 'listed' ) );
zola_check( 'list: search results, which WordPress keeps out of search engines, get no canonical', '' === $url && '' === $tag );
$thai = zola_listing_summary();
zola_check( 'list: a summary never ends in a broken character', mb_check_encoding( $thai, 'UTF-8' ) );

// Post cards.
$card = static function ( int $id, array $args = array() ): string {
	global $post;
	$post = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A loop of one.
	setup_postdata( $post );
	ob_start();
	get_template_part( 'template-parts/posts/content', 'card', $args );
	wp_reset_postdata();
	return (string) ob_get_clean();
};
$sizes = zola_post_card_sizes( false );
zola_check( 'cards: pictures are sized for one column of the list, not the whole page', (bool) preg_match( '/^\(max-width: 782px\) 100vw, \(max-width: \d+px\) \d+vw, \d+px$/', $sizes ) && ! str_contains( $sizes, '1024px' ), $sizes );
zola_check( 'cards: a list layout asks for a smaller picture', ( static function (): bool {
	add_filter( 'theme_mod_zola_archive_layout', static fn() => 'list' );
	$list = zola_post_card_sizes( false );
	remove_all_filters( 'theme_mod_zola_archive_layout' );
	return str_starts_with( $list, '(max-width: 782px) 42vw' );
} )() );
if ( $image ) {
	set_post_thumbnail( $third, $image[0] );
	$out = $card( $third );
	zola_check( 'cards: the picture carries those sizes', str_contains( $out, $sizes ) || str_contains( $out, zola_post_card_sizes() ), $out );
}
if ( $image ) {
	// Whichever post is shown has a picture.
	$with  = static fn( $value, $post_id, $key ) => '_thumbnail_id' === $key ? array( $image[0] ) : $value;
	add_filter( 'get_post_metadata', $with, 10, 3 );
	$nodes = zola_builder_parse_content( '[zola_posts count="1" columns="2" columns_t="2" columns_m="1"][/zola_posts]' );
	$out   = zola_builder_render_node( $nodes[0] );
	remove_filter( 'get_post_metadata', $with, 10 );
	zola_check( 'cards: in a Posts element, pictures are sized for its columns', str_contains( $out, zola_builder_image_sizes( array( 'desktop' => 2, 'tablet' => 2, 'mobile' => 1 ) ) ), $out );
}
$out = $card( $third, array( 'heading' => 'h3' ) );
zola_check( 'cards: the title is a level below the part it sits in', str_contains( $out, '<h3 class="post-card__title">Third listed</h3>' ), $out );
zola_check( 'cards: and nothing else', str_contains( $card( $third, array( 'heading' => 'script' ) ), '<h2 class="post-card__title">' ) );

// Pages whose title is hidden, and the front page. The template prints a whole page, as a visit would.
$_SERVER['REQUEST_METHOD'] = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$plain_page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Hidden title page', 'post_content' => '<p>Words only.</p>' ) );
$made[]     = $plain_page;
$template   = static function ( int $id ): string {
	query_posts( array( 'page_id' => $id ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts
	ob_start();
	include ZOLA_DIR . '/page.php';
	$out = (string) ob_get_clean();
	wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
	return $out;
};
$main = static fn( string $out ): array => preg_match_all( '/<h1[^>]*>([^<]*)<\/h1>/', $out, $found ) ? $found[0] : array();
zola_check( 'page: the title shows as its main heading', array( '<h1 data-reveal>Hidden title page</h1>' ) === $main( $template( $plain_page ) ), implode( ' ', $main( $template( $plain_page ) ) ) );
add_filter( 'theme_mod_zola_page_show_title', '__return_false' );
zola_check( 'page: with the title turned off, it is kept for search engines only', array( '<h1 class="screen-reader-text">Hidden title page</h1>' ) === $main( $template( $plain_page ) ), implode( ' ', $main( $template( $plain_page ) ) ) );
remove_filter( 'theme_mod_zola_page_show_title', '__return_false' );
$front = static fn() => 'page';
$front_id = static fn() => $plain_page;
add_filter( 'pre_option_show_on_front', $front );
add_filter( 'pre_option_page_on_front', $front_id );
$out = $template( $plain_page );
remove_filter( 'pre_option_show_on_front', $front );
remove_filter( 'pre_option_page_on_front', $front_id );
zola_check( 'page: the front page is headed by the site name', array( '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>' ) === $main( $out ), implode( ' ', $main( $out ) ) );

// Article dates for shared posts, and small stylesheets put into the page.
query_posts( array( 'p' => $third ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts
ob_start();
zola_print_social_meta();
$tags = (string) ob_get_clean();
wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
zola_check( 'share: a post says when it was published and changed', (bool) preg_match( '/<meta property="article:published_time" content="\d{4}-\d\d-\d\dT[^"]+">/', $tags ) && str_contains( $tags, 'property="article:modified_time"' ) && str_contains( $tags, 'content="article"' ), $tags );
do_action( 'enqueue_block_assets' );
zola_check( 'speed: the small block stylesheet is put into the page instead of being fetched', ZOLA_DIR . '/assets/css/blocks.css' === wp_styles()->get_data( 'zola-blocks', 'path' ) );

// With an SEO plugin, the theme prints none of its own tags.
remove_filter( 'zola_has_seo_plugin', '__return_false' );
add_filter( 'zola_has_seo_plugin', '__return_true' );
query_posts( array( 'cat' => $cat['term_id'] ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts
ob_start();
zola_print_meta_description();
zola_print_listing_canonical();
zola_print_social_meta();
$off = (string) ob_get_clean();
wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
remove_filter( 'zola_has_seo_plugin', '__return_true' );
zola_check( 'seo plugin: the theme leaves the description, canonical and share tags to it', '' === $off, $off );

// Rank Math: what it is handed about builder pages. These are plain filters, so they are checked with or without the plugin.
$picture = $image[0] ?? 0;
$rm_page = wp_insert_post( wp_slash( array(
	'post_type'    => 'page',
	'post_status'  => 'publish',
	'post_title'   => 'Rank Math test',
	'post_content' => "<!-- wp:shortcode -->\n[zola_section][zola_heading]Fresh coffee[/zola_heading][zola_text]<p>We roast our beans weekly.</p>[/zola_text]" . ( $picture ? '[zola_image id="' . $picture . '"][/zola_image]' : '' ) . "[zola_button link=\"https://example.com/beans\"]Order beans[/zola_button][/zola_section]\n<!-- /wp:shortcode -->",
) ) );
$made[] = $rm_page;
$copy   = (object) array( 'ID' => $rm_page, 'post_content' => 'Fresh coffee<p>We roast', 'post_excerpt' => '' ); // Rank Math's copy, shortcodes stripped.
$found  = zola_rank_math_excerpt( array( '%excerpt%' => 'Fresh coffee' ), $copy );
zola_check( 'rank math: a builder page is described by its words', str_starts_with( $found['%excerpt%'], 'Fresh coffee We roast our beans weekly' ), $found['%excerpt%'] );
zola_check( 'rank math: other variables and other posts are left alone', array( '%title%' => 'x' ) === zola_rank_math_excerpt( array( '%title%' => 'x' ), $copy ) && 'raw' === zola_rank_math_excerpt( array( '%excerpt%' => 'raw' ), (object) array( 'ID' => $plain, 'post_content' => '' ) )['%excerpt%'] );

query_posts( array( 'cat' => $cat['term_id'] ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts
$filled = array( zola_rank_math_list_description( '' ), zola_rank_math_list_description( 'Its own' ) );
wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
zola_check( 'rank math: a list it gives no description gets the theme\'s, and one it describes keeps its own', array( 'Notes on lists.', 'Its own' ) === $filled, implode( ' | ', $filled ) );

$collector = new class() {
	/** @var int[] */
	public array $ids = array();
	public function has_images(): bool {
		return (bool) $this->ids;
	}
	public function add_image_by_id( $id ): void {
		$this->ids[] = (int) $id;
	}
};
query_posts( array( 'page_id' => $rm_page ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts
zola_rank_math_share_image( $collector );
wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
zola_check( 'rank math: a builder page is shared with its first picture', ! $picture || array( $picture ) === $collector->ids, implode( ',', $collector->ids ) );
$sitemap = zola_rank_math_sitemap_images( array(), $rm_page );
zola_check( 'rank math: its pictures are in the image sitemap', ! $picture || ( 1 === count( $sitemap ) && wp_get_attachment_image_url( $picture, 'full' ) === $sitemap[0]['src'] ), wp_json_encode( $sitemap ) );
$queued = array( wp_styles()->queue, wp_scripts()->queue );
$linked = zola_rank_math_link_content( (string) get_post_field( 'post_content', $rm_page ) );
zola_check( 'rank math: links are counted from the page as visitors get it', str_contains( $linked, 'href="https://example.com/beans"' ) && ! str_contains( $linked, '[zola_' ), $linked );
zola_check( 'rank math: rendering for it leaves no stylesheet or script queued', array( wp_styles()->queue, wp_scripts()->queue ) === $queued );

$paged = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Rank Math list', 'post_content' => '[zola_posts][/zola_posts]' ) );
$made[] = $paged;
query_posts( array( 'page_id' => $paged ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts
$get  = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$_GET = array( 'zb-posts-1' => '2' );
$url  = (string) zola_rank_math_canonical( get_permalink( $paged ) );
$_GET = $get;
wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
zola_check( 'rank math: a later page of a Posts element keeps its number in the canonical address', str_contains( $url, 'zb-posts-1=2' ), $url );

// A second category of its own: the site's first category may be gone or renumbered.
$second = wp_insert_term( 'SEO list test two', 'category', array( 'slug' => 'zola-seo-list-test-two' ) );
$second = is_array( $second ) ? (int) $second['term_id'] : 0;
wp_set_post_categories( $third, array( $second, $cat['term_id'] ) );
$listed_first = get_the_category( $third )[0]->term_id;
$other        = $second === $listed_first ? $cat['term_id'] : $second;
zola_check( 'categories: without a primary one, the first is shown', $listed_first === zola_primary_category( $third )->term_id );
update_post_meta( $third, 'rank_math_primary_category', $other );
zola_check( 'categories: the primary category chosen in Rank Math is the one shown', $other === zola_primary_category( $third )->term_id );
if ( $second ) {
	wp_delete_term( $second, 'category' );
}

add_filter( 'zola_breadcrumbs_enabled', '__return_true' );
query_posts( array( 'p' => $third ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts
ob_start();
zola_breadcrumbs();
$trail = (string) ob_get_clean();
wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
remove_filter( 'zola_breadcrumbs_enabled', '__return_true' );
zola_check( 'breadcrumbs: never an empty trail, when Rank Math\'s are off the theme\'s show', str_contains( $trail, 'Third listed' ) && 1 === substr_count( $trail, '<nav' ), $trail );

// The page itself, with Rank Math working (in a process of its own, so nothing on the site changes).
if ( defined( 'RANK_MATH_VERSION' ) ) {
	$head = static function ( string $query ): array {
		$out = (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/seo-plugin-head.php' ) . ' ' . escapeshellarg( $query ) . ' 2>/dev/null' );
		$out = preg_match( '/\{"rank_math".*\}/s', $out, $json ) ? json_decode( $json[0], true ) : null;
		return is_array( $out ) ? $out : array( 'rank_math' => false, 'tags' => array(), 'schema' => array() );
	};
	$value = static fn( array $found, string $name ): array => array_column( array_filter( $found['tags'], static fn( array $tag ): bool => $name === $tag[0] ), 1 );
	$found = $head( 'page_id=' . $rm_page );
	zola_check( 'with rank math: it is the one printing the tags', true === $found['rank_math'] && in_array( 'WebPage', $found['schema'], true ), wp_json_encode( $found ) );
	$once = array();
	foreach ( array( 'description', 'canonical', 'og:title', 'og:description', 'og:url', 'twitter:card' ) as $name ) {
		if ( 1 !== count( $value( $found, $name ) ) ) {
			$once[] = $name . ' ×' . count( $value( $found, $name ) );
		}
	}
	zola_check( 'with rank math: every tag once, none from the theme as well', ! $once, implode( ', ', $once ) );
	zola_check( 'with rank math: a builder page is described by its words', str_starts_with( $value( $found, 'description' )[0] ?? '', 'Fresh coffee We roast our beans weekly' ), wp_json_encode( $value( $found, 'description' ) ) );
	zola_check( 'with rank math: and shared with its picture', ! $picture || str_contains( $value( $found, 'og:image' )[0] ?? '', pathinfo( (string) get_attached_file( $picture ), PATHINFO_FILENAME ) ), wp_json_encode( $value( $found, 'og:image' ) ) );
	$found = $head( 'cat=' . $cat['term_id'] );
	zola_check( 'with rank math: a category keeps one description and one canonical address', array( 'Notes on lists.' ) === $value( $found, 'description' ) && 1 === count( $value( $found, 'canonical' ) ), wp_json_encode( $found['tags'] ) );
}

// Without a Site Icon the page draws one, so the browser asks for no /favicon.ico; with one, WordPress' own stands.
ob_start();
zola_fallback_site_icon();
$seo_icon = (string) ob_get_clean();
$seo_has_icon = static fn(): string => 'https://example.com/icon.png';
add_filter( 'get_site_icon_url', $seo_has_icon );
ob_start();
zola_fallback_site_icon();
$seo_icon_set = (string) ob_get_clean();
remove_filter( 'get_site_icon_url', $seo_has_icon );
zola_check( 'seo: a drawn icon stands in while no Site Icon is set', has_site_icon() || ( str_starts_with( $seo_icon, '<link rel="icon" href="data:image/svg+xml,' ) && ! str_contains( $seo_icon, '<svg' ) ), $seo_icon );
zola_check( 'seo: a Site Icon set leaves no drawn one', '' === $seo_icon_set );

// A home page listing nothing yet, on a site with no tagline, is still described: by the site name.
$seo_saved_query = $GLOBALS['wp_query'];
$seo_home        = new WP_Query();
$seo_home->is_home = true;
$seo_front       = static fn(): string => 'posts';
$seo_no_tagline  = static fn(): string => '';
add_filter( 'pre_option_show_on_front', $seo_front );
add_filter( 'option_blogdescription', $seo_no_tagline );
$GLOBALS['wp_query'] = $seo_home; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back below.
$seo_home_text = zola_get_meta_description();
$GLOBALS['wp_query'] = $seo_saved_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
remove_filter( 'pre_option_show_on_front', $seo_front );
remove_filter( 'option_blogdescription', $seo_no_tagline );
zola_check( 'seo: an empty home page with no tagline is described by the site name', '' !== $seo_home_text && $seo_home_text === zola_trim_description( trim( wp_strip_all_tags( get_bloginfo( 'name' ) ) ) ), $seo_home_text );

// A page with no words yet, on a site with no tagline: its title and the site name.
$seo_empty = new WP_Query();
$seo_empty->is_page = true;
$seo_empty->is_singular = true;
$seo_empty->queried_object = new WP_Post( (object) array( 'ID' => 987654, 'post_type' => 'page', 'post_title' => 'Gallery <b>only</b>', 'post_content' => '<!-- wp:image /-->', 'post_excerpt' => '', 'post_status' => 'publish', 'filter' => 'raw' ) );
$seo_empty->queried_object_id = 987654;
add_filter( 'option_blogdescription', $seo_no_tagline );
$GLOBALS['wp_query'] = $seo_empty; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back below.
$seo_empty_text = zola_get_meta_description();
$GLOBALS['wp_query'] = $seo_saved_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
remove_filter( 'option_blogdescription', $seo_no_tagline );
zola_check( 'seo: a page with no words and no tagline is described by its title and the site name', 'Gallery only — ' . trim( wp_strip_all_tags( get_bloginfo( 'name' ) ) ) === $seo_empty_text, $seo_empty_text );
