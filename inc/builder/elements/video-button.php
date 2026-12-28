<?php
/**
 * Zola Builder element: Video Button — a round play button that plays a
 * YouTube or Vimeo video in the lightbox. Nothing is asked of either site
 * until the visitor presses it; without a script it opens the video's page.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Video Button element. */
function zola_builder_register_video_button_element(): void {
	zola_builder_register_element( 'zola_video_button', array(
		'title'   => __( 'Video Button', 'zola' ),
		'icon'    => 'player-play',
		'group'   => 'media',
		'options' => array(
			'url'   => array( 'type' => 'url', 'label' => __( 'YouTube or Vimeo address', 'zola' ) ),
			'label' => array( 'type' => 'text', 'label' => __( 'What the video is about', 'zola' ) ),
			'text'  => array( 'type' => 'toggle', 'label' => __( 'Show that text next to the button', 'zola' ) ),
			'size'  => array( 'type' => 'length', 'label' => __( 'Size', 'zola' ), 'default' => '72px' ),
			'color' => array( 'type' => 'color', 'label' => __( 'Button color', 'zola' ) ),
			'ratio' => array( 'type' => 'select', 'label' => __( 'Video shape', 'zola' ), 'default' => '16/9', 'choices' => array( '16/9' => __( 'Wide (16:9)', 'zola' ), '4/3' => __( 'Classic (4:3)', 'zola' ), '1/1' => __( 'Square', 'zola' ), '9/16' => __( 'Upright (9:16)', 'zola' ) ) ),
			'pulse' => array( 'type' => 'toggle', 'label' => __( 'Gentle ring around it', 'zola' ), 'default' => '1' ),
			'align' => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
		),
		'styles'  => array( 'zola-builder-video-button' ),
		'preset'  => array( 'atts' => array( 'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'label' => __( 'Watch our story', 'zola' ), 'text' => '1' ) ),
		'render'  => 'zola_builder_render_video_button',
	) );
}
add_action( 'init', 'zola_builder_register_video_button_element', 9 );

function zola_builder_render_video_button( array $atts ): string {
	$source = zola_builder_video_source( $atts['url'] );
	if ( ! in_array( $source['kind'], array( 'youtube', 'vimeo' ), true ) ) {
		return '';
	}
	$about = '' === $atts['label'] ? __( 'Video', 'zola' ) : $atts['label'];
	/* translators: %s: what the video is about. */
	$name  = '' === $atts['label'] ? __( 'Play the video', 'zola' ) : sprintf( __( 'Play the video: %s', 'zola' ), $atts['label'] );
	$text  = '' !== $atts['text'] && '' !== $atts['label'];
	$style = zola_builder_style( array(
		'--zb-vb-size'  => zola_sanitize_css_length( $atts['size'] ),
		'--zb-vb-color' => zola_builder_color( $atts['color'] ),
		'--zb-vb-on'    => zola_builder_letters_on( $atts['color'] ),
	) );
	return sprintf(
		'<div class="zola-el-video-button zola-el-video-button--%1$s%2$s"%3$s><a class="zola-el-video-button__link" href="%4$s" data-embed="%5$s" data-title="%6$s"%7$s%8$s><span class="zola-el-video-button__play">%9$s</span>%10$s</a></div>',
		esc_attr( $atts['align'] ),
		'' === $atts['pulse'] ? '' : ' zola-el-video-button--pulse',
		zola_builder_style_attr( $style ),
		esc_url( $source['page'] ),
		esc_url( $source['embed'] ),
		esc_attr( $about ),
		$text ? '' : ' aria-label="' . esc_attr( $name ) . '"',
		zola_lightbox_video_attrs( $atts['ratio'] ),
		zola_icon( 'player-play-filled' ),
		$text ? '<span class="zola-el-video-button__text">' . esc_html( $atts['label'] ) . '</span>' : ''
	);
}
