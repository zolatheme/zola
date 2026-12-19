<?php
/**
 * Checks for the loops and the dynamic elements: Repeater, Posts Query, Terms
 * Query, Post Title, Post Excerpt, Post Date, Post Date Badge, Post Author,
 * Post Terms, Post Read More, Post Content and the Image's featured picture.
 * Included by content.php, which defines $html and $tree. Makes its own posts
 * and deletes them.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$dyn_made   = array();
$dyn_cat    = null;
$dyn_author = 0;
register_shutdown_function( static function () use ( &$dyn_made, &$dyn_cat, &$dyn_author ): void {
	foreach ( $dyn_made as $id ) {
		wp_delete_post( $id, true );
	}
	if ( is_array( $dyn_cat ) ) {
		wp_delete_term( $dyn_cat['term_id'], 'category' );
	}
	if ( $dyn_author ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $dyn_author );
	}
} );

// Every list here is narrowed to the posts made below, whatever else the site has.
$dyn_author = wp_insert_user( array( 'user_login' => 'zola-loop-writer', 'user_pass' => wp_generate_password( 24 ), 'user_email' => 'zola-loop-writer@example.invalid', 'display_name' => 'Loop & Writer', 'role' => 'author' ) );
$dyn_cat    = wp_insert_term( 'Loop test', 'category', array( 'slug' => 'zola-loop-test', 'description' => 'Posts made by the loop checks.' ) );
foreach ( array( 'Alpha <b>one</b>', 'Bravo two', 'Charlie three' ) as $i => $title ) {
	$dyn_made[] = wp_insert_post( array(
		'post_type'     => 'post',
		'post_status'   => 'publish',
		'post_title'    => $title,
		'post_author'   => $dyn_author,
		'post_category' => array( $dyn_cat['term_id'] ),
		'post_content'  => '[zola_text]<p>Words of post ' . ( $i + 1 ) . ' that go on for a while.</p>[/zola_text]',
		'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( 10 - $i ) * HOUR_IN_SECONDS ),
	) );
}
$dyn_pic = (int) ( get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) )[0] ?? 0 );
if ( $dyn_pic ) {
	set_post_thumbnail( $dyn_made[2], $dyn_pic );
}

// Repeater.
$out = $html( "[zola_repeater items=\"One | first\n\n<script>x</script>Fish & chips | second\nThree\" columns=\"2\" columns_m=\"1\"][zola_heading]{1}[/zola_heading][zola_paragraph]{2}[/zola_paragraph][/zola_repeater]" );
zola_check( 'repeater: one item per line, blank lines skipped', 3 === substr_count( $out, 'class="zola-el-query__item"' ) && str_contains( $out, '>One</h2>' ) && str_contains( $out, '>first</p>' ), $out );
zola_check( 'repeater: fields are text, never markup', ! str_contains( $out, '<script>' ) && str_contains( $out, '>Fish &amp; chips</h2>' ), $out );
zola_check( 'repeater: a missing field is left empty', str_contains( $out, '>Three</h2>' ) && ! str_contains( $out, '{2}' ), $out );
zola_check( 'repeater: columns per screen go on the list', str_contains( $out, '--zb-q-cols:2;' ) && str_contains( $out, '--zb-q-cols-m:1;' ) && str_contains( $out, 'role="list"' ), $out );
zola_check( 'repeater: with no lines it says so, or nothing', str_contains( $html( '[zola_repeater items="" empty="None yet"][zola_heading]{1}[/zola_heading][/zola_repeater]' ), 'None yet' ) && ! str_contains( $html( '[zola_repeater items="" empty=""][zola_heading]{1}[/zola_heading][/zola_repeater]' ), 'zola-el-query' ) );
$preview = zola_builder_render_preview( $tree( "[zola_repeater items=\"A | a\nB | b\"][zola_heading]{1}[/zola_heading][/zola_repeater]" ) );
zola_check( 'editor: the first item keeps its placeholders and can be picked, the copies cannot', 1 === substr_count( $preview, '>{1}</h2>' ) && str_contains( $preview, '>B</h2>' ) && 2 === substr_count( $preview, 'data-zb-id' ), $preview );
zola_check( 'repeater: a new one starts with a card of two fields', '{1}' === ( zola_builder_get_element( 'zola_repeater' )['preset']['children'][0]['children'][0]['content'] ?? '' ) );

// Posts Query.
$loop = '[zola_card][zola_image source="featured" link_item="1" ratio="16/9"][/zola_image][zola_post_date_badge place="top-left"][/zola_post_date_badge][zola_post_date icon="1" before="On"][/zola_post_date][zola_post_title level="3"][/zola_post_title][zola_post_excerpt words="4"][/zola_post_excerpt][zola_post_terms][/zola_post_terms][zola_post_author][/zola_post_author][zola_post_read_more][/zola_post_read_more][/zola_card]';
$out  = $html( '[zola_query terms="zola-loop-test" count="2" columns="2" pagination="numbers"]' . $loop . '[/zola_query]' );
zola_check( 'query: one item per post, newest first', 2 === substr_count( $out, 'class="zola-el-query__item"' ) && strpos( $out, 'Charlie three' ) < strpos( $out, 'Bravo two' ) && ! str_contains( $out, 'Alpha' ), $out );
zola_check( 'post title: the post\'s title as text, linked to it', str_contains( $out, '<h3 class="zola-el-heading zola-el-post-title"><a href="' . esc_url( get_permalink( $dyn_made[2] ) ) . '">Charlie three</a></h3>' ), $out );
zola_check( 'post date: a time element with the machine date', str_contains( $out, '<time datetime="' . esc_attr( get_the_date( DATE_W3C, $dyn_made[2] ) ) . '">' ) && str_contains( $out, 'zola-el-post-date__before">On</span>' ) && str_contains( $out, '<svg' ), $out );
zola_check( 'post date badge: day and month, over the corner', str_contains( $out, 'zola-el-date-badge zola-el-date-badge--top-left' ) && str_contains( $out, 'zola-el-date-badge__day">' . get_the_date( 'j', $dyn_made[2] ) . '<' ), $out );
zola_check( 'post excerpt: the start of the text, cut to the words asked', str_contains( $out, '>Words of post 3…</p>' ), $out );
zola_check( 'post terms: the post\'s categories as linked badges', str_contains( $out, 'zola-el-post-terms--badges' ) && str_contains( $out, 'href="' . esc_url( get_term_link( $dyn_cat['term_id'] ) ) . '">Loop test</a>' ), $out );
zola_check( 'post author: the name escaped and linked to their posts', str_contains( $out, 'Loop &amp; Writer</a>' ) && str_contains( $out, esc_url( get_author_posts_url( $dyn_author ) ) ), $out );
zola_check( 'read more: says where it goes to screen readers', str_contains( $out, 'Continue reading<span class="screen-reader-text">: Charlie three</span>' ), $out );
zola_check( 'query: page numbers with the list\'s own address parameter', str_contains( $out, 'zola-el-query__nav' ) && str_contains( $out, 'aria-current="page">1<' ) && (bool) preg_match( '~zb-query-\d+=2~', $out ), $out );
if ( $dyn_pic ) {
	zola_check( 'image: the featured image of the post, sized for one column, linked and named', str_contains( $out, 'zola-el-image zola-el-at-left zola-el-image--ratio' ) && str_contains( $out, '--zb-ratio:16/9' ) && (bool) preg_match( '~sizes="(?:auto, )?\(max-width: 600px\) 100vw, \(max-width: 782px\) 50vw, 50vw"~', $out ), $out );
	zola_check( 'image: a post without a featured image shows none', 1 === substr_count( $out, 'zola-el-image__img' ), $out );
}
zola_check( 'query: the global post is put back afterwards', get_post() === null || ! in_array( get_the_ID(), $dyn_made, true ) );
$out = $html( '[zola_query terms="zola-loop-test" count="1" skip="1" order="old"][zola_post_title][/zola_post_title][/zola_query]' );
zola_check( 'query: order and skip', str_contains( $out, 'Bravo two' ) && 1 === substr_count( $out, 'zola-el-post-title' ), $out );
$out = $html( '[zola_query terms="zola-loop-test" type="nope" order="nope" count="900"][zola_post_title link=""][/zola_post_title][/zola_query]' );
zola_check( 'query: a made-up type or order falls back, and the title can stand unlinked', 3 === substr_count( $out, 'zola-el-post-title' ) && ! str_contains( $out, 'zola-el-post-title"><a' ), $out );
$out = $html( '[zola_query terms="zola-no-such-term" empty="Nothing in here"][zola_post_title][/zola_post_title][/zola_query]' );
zola_check( 'query: with no posts it says so', str_contains( $out, 'Nothing in here' ) && str_contains( $out, 'is-empty' ), $out );
$_GET['zb-query-99'] = '2';
zola_check( 'query: the page number comes from the address, as a number', 2 === zola_builder_loop_page( 'zb-query-99' ) );
$_GET['zb-query-99'] = '<x>';
zola_check( 'query: anything else is page one', 1 === zola_builder_loop_page( 'zb-query-99' ) );
unset( $_GET['zb-query-99'] );
$preview = zola_builder_render_preview( $tree( '[zola_query terms="zola-loop-test" count="3"][zola_card][zola_post_title][/zola_post_title][/zola_card][/zola_query]' ) );
zola_check( 'editor: only the first post\'s design can be picked', 3 === substr_count( $preview, 'zola-el-post-title' ) && 3 === substr_count( $preview, 'data-zb-id' ), $preview );
$card = zola_builder_get_element( 'zola_query' )['preset']['children'][0] ?? array();
zola_check( 'query: a new one starts with a card of picture, date, title, excerpt and link', 'zola_card' === ( $card['tag'] ?? '' ) && 'featured' === ( $card['children'][0]['atts']['source'] ?? '' ) && 4 === count( $card['children'][1]['children'] ?? array() ) );

// Outside a loop the dynamic elements show the post being viewed.
$GLOBALS['post'] = get_post( $dyn_made[0] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back below.
$out = zola_builder_render_html( '[zola_post_title level="1" link=""][/zola_post_title][zola_post_terms look="plain" link=""][/zola_post_terms]' );
zola_check( 'post title: outside a loop it is the post viewed, its markup as text', str_contains( $out, '<h1 class="zola-el-heading zola-el-post-title">Alpha &lt;b&gt;one&lt;/b&gt;</h1>' ) || str_contains( $out, '>Alpha one</h1>' ), $out );
zola_check( 'post terms: plain names, unlinked', str_contains( $out, 'zola-el-post-terms--plain' ) && str_contains( $out, '<span class="zola-el-post-terms__term">Loop test</span>' ), $out );
$out = $html( '[zola_post_content][/zola_post_content]' );
zola_check( 'post content: never prints the content it sits in', ! str_contains( $out, 'zola-el-post-content entry-content' ), $out );
$out = $html( '[zola_query terms="zola-loop-test" count="1"][zola_post_content][/zola_post_content][/zola_query]' );
zola_check( 'post content: inside a loop it prints each post, rendered', str_contains( $out, '<div class="zola-el-post-content entry-content">' ) && str_contains( $out, 'Words of post 3' ) && ! str_contains( $out, '[zola_text' ), $out );
$GLOBALS['post'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

// Terms Query.
$out = $html( '[zola_terms_query taxonomy="category" include="zola-loop-test,uncategorized" order="count" top="1"][zola_post_title][/zola_post_title][zola_post_excerpt][/zola_post_excerpt][zola_post_read_more text="See them"][/zola_post_read_more][/zola_terms_query]' );
zola_check( 'terms query: each term with its name, description and archive', str_contains( $out, '>Loop test</a></h2>' ) && str_contains( $out, '>Posts made by the loop checks.</p>' ) && str_contains( $out, 'See them<span class="screen-reader-text">: Loop test</span>' ), $out );
zola_check( 'terms query: terms with no posts are left out by default', ! str_contains( $out, 'Uncategorized' ) || get_category_by_slug( 'uncategorized' )->count > 0, $out );
zola_check( 'terms query: a made-up taxonomy falls back to categories', str_contains( $html( '[zola_terms_query taxonomy="nope" include="zola-loop-test"][zola_post_title][/zola_post_title][/zola_terms_query]' ), 'Loop test' ) );
$out = $html( '[zola_terms_query include="zola-loop-test"][zola_post_date][/zola_post_date][zola_post_author][/zola_post_author][/zola_terms_query]' );
zola_check( 'terms query: elements that need a post print nothing for a term', ! str_contains( $out, '<time' ) && ! str_contains( $out, 'zola-el-post-author' ), $out );

// The panel.
$listed = array_column( array_filter( zola_builder_registry_for_ui(), static fn( array $el ): bool => 'dynamic' === $el['group'] ), 'tag' );
zola_check( 'dynamic: the loops and the post elements are listed under Dynamic content', ! array_diff( array( 'zola_query', 'zola_terms_query', 'zola_post_title', 'zola_post_excerpt', 'zola_post_date', 'zola_post_date_badge', 'zola_post_author', 'zola_post_terms', 'zola_post_read_more', 'zola_post_content' ), $listed ), implode( ',', $listed ) );
zola_check( 'dynamic: a textarea option keeps its lines', "a\nb" === zola_builder_sanitize_value( array( 'type' => 'textarea' ), "a\r\nb<script>" ) || "a\nb" === str_replace( "\r", '', zola_builder_sanitize_value( array( 'type' => 'textarea' ), "a\nb" ) ) );

// Search engines see each page of a Posts Query as a page of its own.
$dyn_page   = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Loop list', 'post_content' => '[zola_query pagination="numbers"][zola_post_title][/zola_post_title][/zola_query]' ) );
$dyn_made[] = $dyn_page;
$_GET['zb-query-1'] = '3';
$url = (string) zola_builder_canonical_list_page( get_permalink( $dyn_page ), get_post( $dyn_page ) );
$_GET['zb-query-2'] = '3';
$extra = (string) zola_builder_canonical_list_page( get_permalink( $dyn_page ), get_post( $dyn_page ) );
unset( $_GET['zb-query-1'], $_GET['zb-query-2'] );
zola_check( 'query: a later page keeps its number in the canonical address, and only lists the page has', str_contains( $url, 'zb-query-1=3' ) && ! str_contains( $extra, 'zb-query-2' ), $url . ' ' . $extra );
$kept = zola_builder_serialize_tree( zola_builder_sanitize_tree( array( array( 'tag' => 'zola_repeater', 'atts' => array( 'items' => "A | \"quoted\" [x] & <b>\nB | b" ), 'children' => array( array( 'tag' => 'zola_heading', 'content' => '{1}' ) ) ) ) ) );
$back = $tree( $kept )[0]['atts']['items'] ?? '';
zola_check( 'repeater: its lines, quotes and brackets survive saving', "A | \"quoted\" [x] & \nB | b" === $back, $kept . ' => ' . $back );
