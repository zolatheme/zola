<?php
/**
 * Zola Builder element: Video.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Video element. */
function zola_builder_register_video_element(): void {
	zola_builder_register_element( 'zola_video', array(
		'title'   => __( 'Video', 'zola' ),
		'icon'    => 'format-video',
		'group'   => 'media',
		'options' => array(
			'url'      => array( 'type' => 'url', 'label' => __( 'YouTube or Vimeo address, or a link to a video file', 'zola' ), 'library' => 'video' ),
			'poster'   => array( 'type' => 'image', 'label' => __( 'Cover image', 'zola' ) ),
			'label'    => array( 'type' => 'text', 'label' => __( 'What the video is about', 'zola' ) ),
			'ratio'    => array( 'type' => 'select', 'label' => __( 'Video shape', 'zola' ), 'default' => '16/9', 'choices' => array( '16/9' => __( 'Widescreen (16:9)', 'zola' ), '4/3' => __( 'Standard (4:3)', 'zola' ), '1/1' => __( 'Square (1:1)', 'zola' ), '9/16' => __( 'Upright (9:16)', 'zola' ), '21/9' => __( 'Cinema (21:9)', 'zola' ) ) ),
			'width'    => array( 'type' => 'length', 'label' => __( 'Max width', 'zola' ), 'responsive' => true ),
			'align'    => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'radius'   => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
			'controls' => array( 'type' => 'toggle', 'label' => __( 'Show the player controls (video file)', 'zola' ), 'default' => '1' ),
			'loop'     => array( 'type' => 'toggle', 'label' => __( 'Play again when it ends (video file)', 'zola' ) ),
			'muted'    => array( 'type' => 'toggle', 'label' => __( 'Start with the sound off (video file)', 'zola' ) ),
			'autoplay' => array( 'type' => 'toggle', 'label' => __( 'Start playing on its own, without sound (video file)', 'zola' ) ),
			'lightbox' => array( 'type' => 'toggle', 'label' => __( 'Play it in a window over the page (YouTube or Vimeo)', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_video',
	) );
}
add_action( 'init', 'zola_builder_register_video_element', 9 );

/**
 * A video, either from YouTube or Vimeo or a file the site serves itself.
 *
 * Nothing is fetched from YouTube or Vimeo until the visitor asks for the
 * video: the cover image stands in for the player, and the script in theme.js
 * puts the real player in its place on the first click (or the lightbox plays
 * it in a window over the page). With no script the cover is a plain link to
 * the video's own page, so it still works.
 */
function zola_builder_render_video( array $atts ): string {
	$source = zola_builder_video_source( $atts['url'] );
	if ( '' === $source['kind'] ) {
		return '';
	}

	$style = zola_builder_style( zola_builder_device_vars( 'width', $atts, 'width' ) + array(
		'--zb-radius' => $atts['radius'],
		'--zb-ratio'  => $atts['ratio'],
	) );

	return sprintf(
		'<div class="zola-el-video zola-el-video--%s zola-el-at-%s"%s>%s</div>',
		'file' === $source['kind'] ? 'file' : 'embed',
		esc_attr( $atts['align'] ),
		zola_builder_style_attr( $style ),
		'file' === $source['kind'] ? zola_builder_video_file( $atts, $source ) : zola_builder_video_cover( $atts, $source )
	);
}

/**
 * Work out what an address points at.
 *
 * Returns the kind ( youtube, vimeo, file or an empty string ), the address of
 * the player to put on the page, and the address of the video's own page. The
 * player address is built from the id this reads out of the link, never from
 * the link itself.
 *
 * @param string $url Address the visitor typed into the options panel.
 * @return array{kind:string,embed:string,page:string}
 */
function zola_builder_video_source( string $url ): array {
	$none = array( 'kind' => '', 'embed' => '', 'page' => '' );
	$url  = trim( $url );
	if ( '' === $url || ! in_array( strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true ) ) {
		return $none;
	}
	$host = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );

	$video = '';
	if ( 'youtu.be' === $host ) {
		$video = trim( $path, '/' );
	} elseif ( in_array( $host, array( 'youtube.com', 'm.youtube.com', 'youtube-nocookie.com' ), true ) ) {
		$video = isset( $query['v'] ) && is_string( $query['v'] ) ? $query['v'] : '';
		if ( '' === $video && preg_match( '~^/(?:embed|shorts|live|v)/([^/?#]+)~', $path, $found ) ) {
			$video = $found[1];
		}
	}
	if ( '' !== $video && preg_match( '/^[A-Za-z0-9_-]{11}$/', $video ) ) {
		return array(
			// youtube-nocookie.com so the visitor is not tracked before the video starts.
			'kind'  => 'youtube',
			'embed' => 'https://www.youtube-nocookie.com/embed/' . $video . '?autoplay=1&rel=0',
			'page'  => 'https://www.youtube.com/watch?v=' . $video,
		);
	}

	if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) && preg_match( '~/(\d{6,})(?:/|$)~', $path . '/', $found ) ) {
		return array(
			// dnt=1 asks Vimeo not to track the visitor either.
			'kind'  => 'vimeo',
			'embed' => 'https://player.vimeo.com/video/' . $found[1] . '?autoplay=1&dnt=1',
			'page'  => 'https://vimeo.com/' . $found[1],
		);
	}

	if ( preg_match( '/\.(mp4|webm|ogv|ogg|mov|m4v)$/i', $path ) ) {
		return array( 'kind' => 'file', 'embed' => '', 'page' => $url );
	}

	return $none;
}

/** The cover that stands in for a YouTube or Vimeo player until the visitor clicks it. */
function zola_builder_video_cover( array $atts, array $source ): string {
	$poster = absint( $atts['poster'] );
	$image  = $poster && wp_attachment_is_image( $poster )
		? wp_get_attachment_image( $poster, 'large', false, array(
			'class' => 'zola-el-video__poster',
			'alt'   => '',
			'sizes' => zola_builder_image_sizes(),
		) )
		: '';
	if ( '' === $atts['label'] ) {
		$label = __( 'Play the video', 'zola' );
		$title = __( 'Video', 'zola' );
	} else {
		/* translators: %s: what the video is about, as the editor filled it in. */
		$label = sprintf( __( 'Play the video: %s', 'zola' ), $atts['label'] );
		$title = $atts['label'];
	}

	return sprintf(
		'<a class="zola-el-video__start" href="%s" aria-label="%s" data-embed="%s" data-title="%s"%s>%s<span class="zola-el-video__play" aria-hidden="true"></span></a>',
		esc_url( $source['page'] ),
		esc_attr( $label ),
		esc_url( $source['embed'] ),
		esc_attr( $title ),
		'' !== $atts['lightbox'] ? zola_lightbox_video_attrs( $atts['ratio'] ) : '',
		$image
	);
}

/** A video file the site serves itself, played by the browser's own player. */
function zola_builder_video_file( array $atts, array $source ): string {
	$auto  = '' !== $atts['autoplay'];
	$flags = ' preload="metadata" playsinline';
	if ( $auto || '' !== $atts['muted'] ) {
		$flags .= ' muted';
	}
	if ( '' !== $atts['loop'] ) {
		$flags .= ' loop';
	}
	// A video that starts on its own must stay stoppable, so the controls stay.
	if ( $auto || '' !== $atts['controls'] ) {
		$flags .= ' controls';
	}
	if ( $auto ) {
		// theme.js starts it, and leaves it alone for anyone who asked for less movement.
		$flags .= ' data-autoplay="1"';
	}

	$poster = absint( $atts['poster'] );
	$cover  = $poster && wp_attachment_is_image( $poster ) ? (string) wp_get_attachment_image_url( $poster, 'large' ) : '';

	return sprintf(
		'<video class="zola-el-video__media" src="%s"%s%s%s></video>',
		esc_url( $source['page'] ),
		'' === $atts['label'] ? '' : ' aria-label="' . esc_attr( $atts['label'] ) . '"',
		'' === $cover ? '' : ' poster="' . esc_url( $cover ) . '"',
		$flags
	);
}
