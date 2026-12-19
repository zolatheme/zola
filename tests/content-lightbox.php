<?php
/**
 * Checks for the lightbox: the links the Image, Gallery and Video elements
 * make for it, the files it loads only where it is used, and its window.
 * Included by content.php, which defines $html.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$lightbox_reset = static function (): void {
	wp_dequeue_style( 'zola-lightbox' );
	wp_dequeue_script( 'zola-lightbox' );
	remove_action( 'wp_footer', 'zola_lightbox_window', 5 );
};
$lightbox_used  = static fn(): bool => in_array( 'zola-lightbox', wp_styles()->queue, true ) && in_array( 'zola-lightbox', wp_scripts()->queue, true ) && 5 === has_action( 'wp_footer', 'zola_lightbox_window' );
$lightbox_image = static fn( array $atts ): string => zola_builder_render_image( zola_builder_parse_atts( zola_builder_get_element( 'zola_image' )['options'], $atts ) );

// Nothing changes, and nothing loads, while the option is off.
$lightbox_reset();
$picture = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 2, 'fields' => 'ids' ) );
$out     = $html( '[zola_video url="https://youtu.be/dQw4w9WgXcQ"]' ) . $lightbox_image( array( 'src' => 'https://example.com/a.jpg' ) );
if ( $picture ) {
	$out .= $html( '[zola_gallery ids="' . implode( ',', $picture ) . '" link="1"]' );
}
zola_check( 'lightbox: off by default, so links and pages stay as they were', ! str_contains( $out, 'data-zola-lightbox' ) && ! str_contains( $out, '<figure class="zola-el-image zola-el-at-left"><a' ) && ! $lightbox_used() && ! wp_style_is( 'zola-lightbox', 'enqueued' ), $out );

// Gallery.
if ( $picture ) {
	$out   = $html( '[zola_gallery ids="' . implode( ',', $picture ) . '" lightbox="1"]' );
	$links = substr_count( $out, 'data-zola-lightbox="image"' );
	zola_check( 'lightbox: a gallery links every picture to its file, as one set', count( $picture ) === $links && str_contains( $out, '<div class="zola-el-gallery" data-zola-lightbox-group' ) && str_contains( $out, 'href="' . esc_url( (string) wp_get_attachment_url( $picture[0] ) ) . '"' ), $out );
	zola_check( 'lightbox: every gallery link has a name', count( $picture ) === substr_count( $out, ' aria-label="' ), $out );
	zola_check( 'lightbox: the first link on a page loads its script, stylesheet and window', $lightbox_used() );
}

// Image.
$lightbox_reset();
$out = $lightbox_image( array( 'src' => 'https://example.com/a.jpg', 'alt' => 'Say "hi" <b>now</b>', 'lightbox' => '1' ) );
zola_check( 'lightbox: an image by address opens that address', str_contains( $out, '<a href="https://example.com/a.jpg" aria-label="' ) && str_contains( $out, 'data-zola-lightbox="image"' ) && $lightbox_used(), $out );
// Text options lose their tags when they are cleaned; what is left is escaped.
zola_check( 'lightbox: the alt text is cleaned and escaped wherever it goes', ! str_contains( $out, '<b>' ) && str_contains( $out, 'data-alt="Say &quot;hi&quot; now"' ) && str_contains( $out, 'aria-label="' . esc_attr( sprintf( __( 'Show larger: %s', 'zola' ), 'Say "hi" now' ) ) . '"' ), $out );
$out = $lightbox_image( array( 'src' => 'https://example.com/a.jpg', 'lightbox' => '1' ) );
zola_check( 'lightbox: an image with no alt text still has a link name', str_contains( $out, 'aria-label="' . esc_attr( __( 'Show the picture larger', 'zola' ) ) . '"' ), $out );
$lightbox_reset();
$out = $lightbox_image( array( 'src' => 'https://example.com/a.jpg', 'lightbox' => '1', 'link' => 'https://example.com/page' ) );
zola_check( 'lightbox: an image with a link of its own keeps that link', str_contains( $out, '<a href="https://example.com/page">' ) && ! str_contains( $out, 'data-zola-lightbox' ) && ! $lightbox_used(), $out );
if ( $picture ) {
	$out    = $lightbox_image( array( 'id' => (string) $picture[0], 'lightbox' => '1' ) );
	$srcset = wp_get_attachment_image_srcset( $picture[0], 'full' );
	zola_check( 'lightbox: a picture from the library opens its full file, at the size that fits', str_contains( $out, 'href="' . esc_url( (string) wp_get_attachment_url( $picture[0] ) ) . '"' ) && ( ! $srcset || str_contains( $out, 'data-srcset="' . esc_attr( $srcset ) . '"' ) ), $out );
}

// Video.
$out = $html( '[zola_video url="https://youtu.be/dQw4w9WgXcQ" lightbox="1" ratio="9/16"]' );
zola_check( 'lightbox: a YouTube or Vimeo cover plays in the window, in its shape', str_contains( $out, 'data-zola-lightbox="video" data-ratio="9/16"' ) && str_contains( $out, 'data-embed="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ' ) && str_contains( $out, 'href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"' ), $out );
$out = $html( '[zola_video url="https://example.com/clip.mp4" lightbox="1"]' );
zola_check( 'lightbox: a video file keeps its own player', str_contains( $out, '<video ' ) && ! str_contains( $out, 'data-zola-lightbox' ), $out );
zola_check( 'lightbox: a shape that is not two numbers is left out', ' data-zola-lightbox="video"' === zola_lightbox_video_attrs( '16/9;x' ) );
$theme_js = (string) file_get_contents( ZOLA_DIR . '/assets/js/theme.js' );
zola_check( 'lightbox: the page script leaves lightbox videos to the lightbox', str_contains( $theme_js, '.zola-el-video__start:not([data-zola-lightbox])' ) );

// The window and its files.
ob_start();
zola_lightbox_window();
$window = (string) ob_get_clean();
zola_check( 'lightbox: the window starts closed, with named buttons in the site language', str_starts_with( $window, '<dialog class="zola-lightbox" aria-label="' . esc_attr( __( 'Larger view', 'zola' ) ) . '"' ) && ! str_contains( $window, ' open' ) && 3 === substr_count( $window, '<button type="button"' ) && str_contains( $window, 'aria-label="' . esc_attr( __( 'Close', 'zola' ) ) . '"' ), $window );
zola_check( 'lightbox: the counter follows the site language', str_contains( $window, 'data-count="' . esc_attr( __( '%1$d of %2$d', 'zola' ) ) . '"' ), $window );
$path = (string) wp_styles()->get_data( 'zola-lightbox', 'path' );
zola_check( 'lightbox: its stylesheet is small and printed inline', is_readable( $path ) && filesize( $path ) < 4096, $path );
zola_check( 'lightbox: its script waits for the page', 'defer' === wp_scripts()->get_data( 'zola-lightbox', 'strategy' ) && 1 === wp_scripts()->get_data( 'zola-lightbox', 'group' ) );
$lightbox_reset();
