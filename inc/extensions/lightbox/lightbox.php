<?php
/**
 * Lightbox: pictures and videos from Zola Builder elements, shown larger in a
 * window over the page.
 *
 * An element that offers it adds zola_lightbox_image_attrs() or
 * zola_lightbox_video_attrs() to its link, which still leads to the file or
 * the video's own page when there is no script. The first such link on a
 * page loads assets/js/extensions/lightbox.js and its small stylesheet
 * (printed inline), and prints the window once at the end of the page, with
 * its labels in the site's language. Pages without one load nothing.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the lightbox's script and stylesheet. */
function zola_lightbox_register_assets(): void {
	$style  = '/assets/css/extensions/lightbox.css';
	$script = '/assets/js/extensions/lightbox.js';
	wp_register_style( 'zola-lightbox', ZOLA_URI . $style, array(), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-lightbox', 'path', ZOLA_DIR . $style );
	wp_register_script( 'zola-lightbox', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_lightbox_register_assets', 5 );

/** Load the lightbox on this page, and print its window at the end of the page (once). */
function zola_lightbox_use(): void {
	if ( ! wp_script_is( 'zola-lightbox', 'registered' ) ) {
		zola_lightbox_register_assets();
	}
	wp_enqueue_style( 'zola-lightbox' );
	wp_enqueue_script( 'zola-lightbox' );
	if ( ! has_action( 'wp_footer', 'zola_lightbox_window' ) ) {
		add_action( 'wp_footer', 'zola_lightbox_window', 5 );
	}
}

/**
 * Attributes that make a link to a picture open in the lightbox. The link's
 * own address is the picture shown; for a picture from the media library the
 * browser picks the size that fits the screen.
 *
 * @param int    $id      Attachment id, or 0 for a picture given by its address.
 * @param string $alt     What the picture shows.
 * @param string $caption Text shown under the picture.
 */
function zola_lightbox_image_attrs( int $id, string $alt = '', string $caption = '' ): string {
	zola_lightbox_use();
	$attrs  = ' data-zola-lightbox="image"';
	$srcset = $id ? wp_get_attachment_image_srcset( $id, 'full' ) : false;
	if ( $srcset ) {
		$attrs .= ' data-srcset="' . esc_attr( $srcset ) . '"';
	}
	if ( '' !== $alt ) {
		$attrs .= ' data-alt="' . esc_attr( $alt ) . '"';
	}
	if ( '' !== $caption ) {
		$attrs .= ' data-caption="' . esc_attr( $caption ) . '"';
	}
	return $attrs;
}

/**
 * Attributes that make a video cover play its video in the lightbox. The
 * cover already carries the player address (data-embed) and title.
 *
 * @param string $ratio The video's shape, such as 16/9.
 */
function zola_lightbox_video_attrs( string $ratio ): string {
	zola_lightbox_use();
	return ' data-zola-lightbox="video"' . ( preg_match( '~^\d{1,2}/\d{1,2}$~', $ratio ) ? ' data-ratio="' . esc_attr( $ratio ) . '"' : '' );
}

/** The window pictures and videos open in, printed once at the end of a page that has one. */
function zola_lightbox_window(): void {
	$icon = static fn( string $path ): string => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $path . '"/></svg>';
	printf(
		'<dialog class="zola-lightbox" aria-label="%1$s" data-count="%2$s"><div class="zola-lightbox__stage"></div><p class="zola-lightbox__caption" hidden></p><p class="zola-lightbox__count" aria-live="polite" hidden></p><button type="button" class="zola-lightbox__button zola-lightbox__prev" aria-label="%3$s" hidden>%6$s</button><button type="button" class="zola-lightbox__button zola-lightbox__next" aria-label="%4$s" hidden>%7$s</button><button type="button" class="zola-lightbox__button zola-lightbox__close" aria-label="%5$s">%8$s</button></dialog>',
		esc_attr__( 'Larger view', 'zola' ),
		/* translators: 1: the number of the picture shown, 2: how many there are. */
		esc_attr__( '%1$d of %2$d', 'zola' ),
		esc_attr__( 'Previous picture', 'zola' ),
		esc_attr__( 'Next picture', 'zola' ),
		esc_attr__( 'Close', 'zola' ),
		$icon( 'M15 5l-7 7 7 7' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		$icon( 'M9 5l7 7-7 7' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		$icon( 'M6 6l12 12M18 6L6 18' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
	);
}
