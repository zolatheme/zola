<?php
/**
 * Checks for Banner, Banner Grid, Lottie, Instagram and Cookie Notice.
 * Included by content.php, which defines $html and $tree. Instagram is never
 * asked: its answers are made up here.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$media_pic = (int) ( get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) )[0] ?? 0 );

// Banner.
$out = $html( '[zola_banner image="' . $media_pic . '" alt="A shop window" overlay="#000000" overlay_opacity="40" position="bottom-left" position_m="top-center" height="500px" height_m="300px" hover="zoom" link="https://example.com/sale" bg="#111111" color="#ffffff" focus="nope"][zola_heading]Big sale[/zola_heading][/zola_banner]' );
zola_check( 'banner: text placed per screen, height per screen', str_contains( $out, '--zb-banner-y:flex-end;--zb-banner-x:flex-start;--zb-banner-align:left;' ) && str_contains( $out, '--zb-banner-y-m:flex-start;--zb-banner-x-m:center;' ) && str_contains( $out, '--zb-banner-h:500px;' ) && str_contains( $out, '--zb-banner-h-m:300px;' ), $out );
zola_check( 'banner: one link over it, named by its heading', str_contains( $out, '<a class="zola-el-banner__link" href="https://example.com/sale" aria-label="Big sale"></a>' ) && str_contains( $out, 'zola-el-banner--linked' ), $out );
zola_check( 'banner: hover effect and colours', str_contains( $out, 'zola-el-banner--zoom' ) && str_contains( $out, 'background-color:#111111;color:#ffffff;' ), $out );
if ( $media_pic ) {
	zola_check( 'banner: its picture, with its words, cropped from a known spot', str_contains( $out, 'class="zola-el-banner__image"' ) && str_contains( $out, 'alt="A shop window"' ) && str_contains( $out, 'object-position:center' ) && ! str_contains( $out, 'nope' ), $out );
	zola_check( 'banner: the overlay over the picture', str_contains( $out, 'zola-el-banner__overlay" aria-hidden="true" style="background-color:#000000;opacity:0.4;"' ), $out );
}
$out = $html( '[zola_banner link="javascript:alert(1)" position="x-y" height="1px;}body{x:y"][zola_heading]A[/zola_heading][/zola_banner]' );
zola_check( 'banner: no unsafe link, place or length', ! str_contains( $out, 'javascript' ) && ! str_contains( $out, 'zola-el-banner__link' ) && ! str_contains( $out, 'body{' ) && str_contains( $out, '--zb-banner-y:center;' ), $out );
$preview = zola_builder_render_preview( $tree( '[zola_banner link="https://example.com"][zola_heading]A[/zola_heading][/zola_banner]' ) );
zola_check( 'editor: no link laid over the banner, so its text can be edited', ! str_contains( $preview, 'zola-el-banner__link' ), $preview );

// Banner Grid.
$out = $html( '[zola_banner_grid layout="1-3" height="600px" gap="20px"][zola_banner image="' . $media_pic . '"][zola_heading]A[/zola_heading][/zola_banner][zola_banner][zola_heading]B[/zola_heading][/zola_banner][/zola_banner_grid]' );
zola_check( 'banner grid: layout, height and gap', str_contains( $out, 'zola-el-banner-grid zola-el-banner-grid--1-3" style="--zb-bgrid-h:600px;--zb-bgrid-gap:20px;"' ) && 2 === substr_count( $out, 'class="zola-el-banner"' ) + substr_count( $out, 'class="zola-el-banner ' ), $out );
if ( $media_pic ) {
	zola_check( 'banner grid: pictures are fetched for half the width, the whole width on a phone', (bool) preg_match( '~sizes="(?:auto, )?\(max-width: 600px\) 100vw, \(max-width: 782px\) 50vw, 50vw"~', $out ), $out );
}
zola_check( 'banner grid: a made-up layout falls back', str_contains( $html( '[zola_banner_grid layout="9"][/zola_banner_grid]' ), 'zola-el-banner-grid--2-1' ) );
zola_check( 'banner grid: it holds only banners, and starts with three', array( 'zola_banner' ) === zola_builder_get_element( 'zola_banner_grid' )['children'] && 3 === count( zola_builder_get_element( 'zola_banner_grid' )['preset']['children'] ) );

// Lottie.
$out = $html( '[zola_lottie src="https://example.com/a.json" label="A cat" speed="900" ratio="16/9" play="hover" loop=""]' );
zola_check( 'lottie: the file, how it plays, kept in bounds', str_contains( $out, 'data-src="https://example.com/a.json" data-play="hover" data-loop="0" data-speed="3"' ) && str_contains( $out, 'role="img" aria-label="A cat"' ) && str_contains( $out, '--zb-lottie-ratio:16/9' ), $out );
zola_check( 'lottie: nothing to pause when it plays only when pointed at', ! str_contains( $out, 'zola-el-lottie__toggle' ), $out );
$out = $html( '[zola_lottie src="https://example.com/a.json"]' );
zola_check( 'lottie: a looping animation gets a pause button, and one with no words is hidden from screen readers', str_contains( $out, 'zola-el-lottie__toggle' ) && str_contains( $out, 'aria-hidden="true"' ), $out );
zola_check( 'lottie: no file, nothing on the page', '' === trim( wp_strip_all_tags( $html( '[zola_lottie src="javascript:alert(1)"]' ) ) ) && ! str_contains( $html( '[zola_lottie src="javascript:alert(1)"]' ), 'zola-el-lottie' ) );
zola_check( 'lottie: only its small loader is named; the player is fetched by it when needed', array( 'zola-builder-lottie' ) === zola_builder_get_element( 'zola_lottie' )['scripts'] );
$media_user = get_current_user_id();
wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );
$json = (string) tempnam( get_temp_dir(), 'zola-lottie' );
file_put_contents( $json, '{"v":"5.7.4","layers":[]}' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
$checked = zola_lottie_check_json( array( 'ext' => false, 'type' => false, 'proper_filename' => false ), $json, 'cat.json' );
file_put_contents( $json, '{"not":"lottie"}' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
$other = zola_lottie_check_json( array( 'ext' => false, 'type' => false, 'proper_filename' => false ), $json, 'cat.json' );
unlink( $json ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Our own temporary file.
$admin_may = isset( zola_lottie_upload_mimes( array() )['json'] );
wp_set_current_user( 0 );
$guest_may = isset( zola_lottie_upload_mimes( array() )['json'] );
wp_set_current_user( $media_user );
zola_check( 'lottie: an administrator may upload a Lottie file, and only a Lottie file', 'json' === $checked['ext'] && false === $other['ext'] && $admin_may && ! $guest_may, wp_json_encode( array( $checked, $other ) ) );

// Instagram, with made-up answers.
$asked  = array();
$answer = static function ( $pre, $args, $url ) use ( &$asked ) {
	$asked[] = $url;
	if ( str_contains( $url, 'refresh_access_token' ) ) {
		return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'access_token' => 'fresh-token' ) ), 'headers' => array(), 'cookies' => array() );
	}
	return array( 'response' => array( 'code' => 200 ), 'headers' => array(), 'cookies' => array(), 'body' => wp_json_encode( array( 'data' => array(
		array( 'media_type' => 'IMAGE', 'media_url' => 'https://scontent.cdninstagram.com/a.jpg', 'permalink' => 'https://www.instagram.com/p/a/', 'caption' => 'Our <b>new</b> cups' ),
		array( 'media_type' => 'VIDEO', 'media_url' => 'https://video.cdninstagram.com/v.mp4', 'thumbnail_url' => 'https://scontent.fbcdn.net/v.jpg', 'permalink' => 'https://www.instagram.com/reel/v/' ),
		array( 'media_type' => 'IMAGE', 'media_url' => 'https://evil.example.com/x.jpg', 'permalink' => 'https://www.instagram.com/p/x/' ),
		array( 'media_type' => 'IMAGE', 'media_url' => 'https://scontent.cdninstagram.com/b.jpg', 'permalink' => 'javascript:alert(1)' ),
	) ) ) );
};
add_filter( 'pre_http_request', $answer, 10, 3 );
// The token as the site would have it: what the theme writes is caught, so nothing is stored.
$token      = 'test-token';
$token_mods = 'theme_mods_' . get_option( 'stylesheet' );
$token_read = static function () use ( &$token ): string { return $token; };
$token_kept = static function ( $new, $old ) use ( &$token ) {
	$token = $new['zola_instagram_token'] ?? '';
	return $old;
};
add_filter( 'theme_mod_zola_instagram_token', $token_read );
add_filter( 'pre_update_option_' . $token_mods, $token_kept, 10, 2 );
$saved_flag = get_transient( 'zola_instagram_renewed' );
delete_transient( 'zola_instagram_renewed' );
delete_transient( 'zola_instagram_' . md5( 'test-token|6' ) );
$out = $html( '[zola_instagram profile="https://www.instagram.com/shop/"]' );
zola_check( 'instagram: the latest posts, each linked to its post', str_contains( $out, 'href="https://www.instagram.com/p/a/"' ) && str_contains( $out, 'src="https://scontent.cdninstagram.com/a.jpg"' ) && str_contains( $out, 'alt="Our new cups"' ), $out );
zola_check( 'instagram: a video shows its cover picture', str_contains( $out, 'src="https://scontent.fbcdn.net/v.jpg"' ) && ! str_contains( $out, '.mp4' ), $out );
zola_check( 'instagram: pictures only from Instagram, links only to Instagram', ! str_contains( $out, 'evil.example.com' ) && ! str_contains( $out, 'javascript' ) && 2 === substr_count( $out, '<img' ), $out );
zola_check( 'instagram: pictures are lazy and keep their place', 2 === substr_count( $out, 'loading="lazy"' ) && 2 === substr_count( $out, 'width="640" height="640"' ), $out );
zola_check( 'instagram: the profile button', str_contains( $out, 'href="https://www.instagram.com/shop/">' . esc_html( __( 'Follow us on Instagram', 'zola' ) ) . '</a>' ), $out );
zola_check( 'instagram: the token is renewed before it runs out', 'fresh-token' === get_theme_mod( 'zola_instagram_token' ) );
$count = count( $asked );
$token = 'test-token';
$html( '[zola_instagram]' );
zola_check( 'instagram: posts are kept for a while, not fetched for every visitor', $count === count( $asked ), (string) count( $asked ) );
zola_check( 'instagram: the token never goes into the page', ! str_contains( $out, 'test-token' ) && ! str_contains( $out, 'fresh-token' ) );
remove_filter( 'pre_http_request', $answer, 10 );
delete_transient( 'zola_instagram_' . md5( 'test-token|6' ) );
delete_transient( 'zola_instagram_' . md5( 'fresh-token|6' ) );
$token    = '';
$fallback = $media_pic ? $html( '[zola_instagram images="' . $media_pic . ',999999" profile="https://www.instagram.com/shop/"]' ) : '';
if ( $media_pic ) {
	zola_check( 'instagram: without an account, the pictures chosen, linked to the profile', 1 === substr_count( $fallback, '<img' ) && str_contains( $fallback, 'href="https://www.instagram.com/shop/"' ), $fallback );
}
zola_check( 'instagram: with nothing to show, nothing on the page', ! str_contains( $html( '[zola_instagram]' ), 'zola-el-instagram' ) );
zola_check( 'instagram: a token keeps only the signs a token has', 'abc-1.2_3script' === zola_instagram_sanitize_token( 'abc-1.2_3"><script>' ) );
remove_filter( 'theme_mod_zola_instagram_token', $token_read );
remove_filter( 'pre_update_option_' . $token_mods, $token_kept, 10 );
if ( $saved_flag ) {
	set_transient( 'zola_instagram_renewed', 1, WEEK_IN_SECONDS );
} else {
	delete_transient( 'zola_instagram_renewed' );
}

// Cookie Notice.
$out = $html( '[zola_cookie_notice look="box" place="right" accept="Fine" privacy="javascript:alert(1)"]<p>We use <b>cookies</b><script>x</script></p>[/zola_cookie_notice]' );
zola_check( 'cookie notice: a box over the page, hidden until the script sees no choice', str_contains( $out, 'zola-el-cookie--box zola-el-cookie--right' ) && str_contains( $out, ' hidden>' ) && str_contains( $out, 'data-inline="0"' ), $out );
zola_check( 'cookie notice: its own words, cleaned', str_contains( $out, 'We use <b>cookies</b>' ) && ! str_contains( $out, '<script' ), $out );
zola_check( 'cookie notice: kept where the site\'s notice keeps the choice', str_contains( $out, 'data-storage-key="' . esc_attr( zola_cookie_notice_storage()['key'] ) . '"' ) && str_contains( $out, '>Fine</button>' ) && ! str_contains( $out, 'javascript' ), $out );
zola_check( 'cookie notice: the site\'s own notice steps aside on that page', zola_cookie_notice_placed() );
$placed =& zola_cookie_notice_placed();
$placed = false;
$out = $html( '[zola_cookie_notice look="inline"][/zola_cookie_notice]' );
zola_check( 'cookie notice: a panel in the page stays and shows the choice made', str_contains( $out, 'data-inline="1"' ) && ! str_contains( $out, ' hidden>' ) && 2 === substr_count( $out, 'aria-pressed="false"' ) && ! zola_cookie_notice_placed(), $out );
$preview = zola_builder_render_preview( $tree( '[zola_cookie_notice][/zola_cookie_notice]' ) );
zola_check( 'editor: a notice over the page stands in the content', str_contains( $preview, 'zola-el-cookie--preview' ) && ! str_contains( $preview, ' hidden>' ), $preview );
