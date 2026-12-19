<?php
/**
 * Checks for the deeper theme options: Customizer > Single posts, the boxed
 * layout, the floating back-to-top button and Customizer > Advanced (code on
 * every page, the maintenance page, the emoji and embed switches). Included by
 * content.php. Settings change through theme_mod filters only; the two posts
 * made here are deleted.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$opt_made = array();
register_shutdown_function( static function () use ( &$opt_made ): void {
	foreach ( $opt_made as $id ) {
		wp_delete_post( $id, true );
	}
} );
$opt_mod = static function ( string $key, $value ): callable {
	$filter = static fn() => $value;
	add_filter( 'theme_mod_' . $key, $filter );
	return static fn() => remove_filter( 'theme_mod_' . $key, $filter );
};

/* ---------- single posts ---------- */

foreach ( array( 'Options earlier post', 'Options later post' ) as $i => $title ) {
	$opt_made[] = wp_insert_post( array(
		'post_type'    => 'post',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_author'  => 1,
		'post_content' => '<p>Words of the post.</p>',
		'post_date'    => wp_date( 'Y-m-d H:i:s', time() - ( 2 - $i ) * 60 ),
	) );
}
$opt_single = static function () use ( $opt_made ): string {
	global $post;
	$post = get_post( $opt_made[1] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The template part reads the global post.
	setup_postdata( $post );
	ob_start();
	get_template_part( 'template-parts/posts/single' );
	$out = (string) ob_get_clean();
	wp_reset_postdata();
	return $out;
};

$out = $opt_single();
$opt_head = static fn( string $html ): string => (string) strstr( $html, '</header>', true );
zola_check( 'single: the date line shows by default', str_contains( $opt_head( $out ), '<p class="eyebrow"' ) );
zola_check( 'single: no author box or post links by default', ! str_contains( $out, 'author-box' ) && ! str_contains( $out, 'post-navigation' ) );

$undo = array( $opt_mod( 'zola_single_meta', false ), $opt_mod( 'zola_single_author', true ), $opt_mod( 'zola_single_nav', true ) );
$out  = $opt_single();
array_map( static fn( $f ) => $f(), $undo );
zola_check( 'single: the date line can be hidden', ! str_contains( $opt_head( $out ), '<p class="eyebrow"' ) && str_contains( $opt_head( $out ), '<h1' ), $out );
zola_check( 'single: the author box names the author and links to their posts', str_contains( $out, '<aside class="author-box"' ) && str_contains( $out, esc_url( get_author_posts_url( 1 ) ) ) && str_contains( $out, 'author-box__avatar' ) );
zola_check( 'single: the previous post is linked with its title', str_contains( $out, 'post-navigation' ) && str_contains( $out, 'Options earlier post' ) && str_contains( $out, esc_url( get_permalink( $opt_made[0] ) ) ), $out );
zola_check( 'single: an unknown part is off', ! zola_single_option( 'sidebar' ) && zola_single_option( 'image' ) );

// Newer than everything else, these two would stand first in the lists later checks look at.
foreach ( $opt_made as $id ) {
	wp_delete_post( $id, true );
}
$opt_made = array();

/* ---------- boxed layout ---------- */

zola_check( 'boxed: full width by default, no class and no colour', ! zola_is_boxed_layout() && ! in_array( 'zola-boxed', zola_body_classes( array() ), true ) && ! str_contains( zola_css_variables( zola_get_typography_settings() ), '--zola-boxed-background' ) );
$undo = array( $opt_mod( 'zola_layout_style', 'boxed' ), $opt_mod( 'zola_boxed_background', '#123456' ) );
$css  = zola_css_variables( zola_get_typography_settings() );
zola_check( 'boxed: the body class and the background colour', in_array( 'zola-boxed', zola_body_classes( array() ), true ) && str_contains( $css, '--zola-boxed-background:#123456' ), $css );
array_map( static fn( $f ) => $f(), $undo );
$undo = array( $opt_mod( 'zola_layout_style', 'boxed' ), $opt_mod( 'zola_boxed_background', 'red;}body{display:none' ) );
$css  = zola_css_variables( zola_get_typography_settings() );
array_map( static fn( $f ) => $f(), $undo );
zola_check( 'boxed: a colour that is not one falls back', str_contains( $css, '--zola-boxed-background:#eef0f3' ) && ! str_contains( $css, 'display:none' ) );

/* ---------- back to top ---------- */

ob_start();
zola_back_to_top_button();
zola_check( 'to top: no floating button by default', '' === ob_get_clean() );
$undo = $opt_mod( 'zola_back_to_top_button', true );
ob_start();
zola_back_to_top_button();
$out = (string) ob_get_clean();
$undo();
zola_check( 'to top: a named link to #top with an icon', str_contains( $out, '<a href="#top" class="zola-to-top" aria-label="' ) && str_contains( $out, '<svg' ), $out );
zola_check( 'to top: printed in the footer', 5 === has_action( 'wp_footer', 'zola_back_to_top_button' ) );

/* ---------- code on every page ---------- */

$undo = $opt_mod( 'zola_code_head', '<script>window.zolaTagged=1</script>' );
ob_start();
zola_print_page_code( 'zola_code_head' );
$out = (string) ob_get_clean();
$undo();
zola_check( 'code: the head code is printed as typed', str_contains( $out, '<script>window.zolaTagged=1</script>' ) );
ob_start();
zola_print_page_code( 'zola_code_footer' );
zola_check( 'code: nothing is printed while empty', '' === ob_get_clean() );
$opt_user = get_current_user_id();
wp_set_current_user( 0 );
zola_check( 'code: someone who may not post any HTML loses the script', ! str_contains( zola_sanitize_page_code( '<script>alert(1)</script><p>x</p>' ), '<script' ) && '' === zola_sanitize_page_code( array( 'x' ) ) );
wp_set_current_user( $opt_user );

/* ---------- maintenance ---------- */

zola_check( 'maintenance: open by default', 'off' === zola_maintenance_mode() && ! zola_maintenance_applies() );
$undo = $opt_mod( 'zola_maintenance', 'gone' );
zola_check( 'maintenance: a value outside the choices means open', 'off' === zola_maintenance_mode() );
$undo();
$undo = $opt_mod( 'zola_maintenance', 'maintenance' );
wp_set_current_user( 0 );
$applies_visitor = zola_maintenance_applies();
$page            = zola_maintenance_page();
remove_filter( 'wp_robots', 'wp_robots_no_robots' );
remove_filter( 'pre_get_document_title', 'zola_maintenance_title' );
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) ( $admins[0] ?? 0 ) );
$applies_admin = zola_maintenance_applies();
wp_set_current_user( $opt_user );
$undo();
zola_check( 'maintenance: visitors get the page, editors the site', $applies_visitor && ! $applies_admin );
zola_check( 'maintenance: the page has its heading, a title and asks not to be indexed', str_contains( $page, '<h1>We will be back soon</h1>' ) || str_contains( $page, '<h1>' . esc_html__( 'We will be back soon', 'zola' ) . '</h1>' ) );
zola_check( 'maintenance: noindex and one main heading', (bool) preg_match( '~<meta name=.robots. content=.[^"\']*noindex~', $page ) && 1 === substr_count( $page, '<h1' ) && str_contains( $page, '<meta name="description"' ), substr( $page, 0, 1500 ) );
zola_check( 'maintenance: runs before templates', 1 === has_action( 'template_redirect', 'zola_maintenance_redirect' ) );

/* ---------- WordPress extras ---------- */

$undo = array( $opt_mod( 'zola_disable_emoji', true ), $opt_mod( 'zola_disable_embeds', true ) );
$had  = array( has_action( 'wp_head', 'print_emoji_detection_script' ), has_action( 'wp_head', 'wp_oembed_add_discovery_links' ) );
zola_trim_wordpress_extras();
$gone = array( has_action( 'wp_head', 'print_emoji_detection_script' ), has_action( 'wp_head', 'wp_oembed_add_discovery_links' ) );
array_map( static fn( $f ) => $f(), $undo );
// Put them back for the checks that follow.
add_action( 'wp_head', 'print_emoji_detection_script', 7 );
add_action( 'wp_print_styles', 'print_emoji_styles' );
add_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
add_action( 'wp_head', 'wp_oembed_add_discovery_links', 4 );
add_action( 'wp_head', 'wp_oembed_add_discovery_links' );
add_action( 'wp_head', 'wp_oembed_add_host_js' );
add_action( 'admin_print_scripts', 'print_emoji_detection_script' );
add_action( 'admin_print_styles', 'print_emoji_styles' );
add_filter( 'the_content_feed', 'wp_staticize_emoji' );
add_filter( 'comment_text_rss', 'wp_staticize_emoji' );
add_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
remove_filter( 'emoji_svg_url', '__return_false' );
zola_check( 'extras: the emoji script and embed links can be left out', false !== $had[0] && false !== $had[1] && false === $gone[0] && false === $gone[1], wp_json_encode( array( $had, $gone ) ) );
