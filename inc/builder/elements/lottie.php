<?php
/**
 * Zola Builder element: Lottie — an animation from a Lottie JSON file, played
 * by the lottie-web player (MIT, light build, in assets/js/vendor/lottie),
 * which loads only when the animation scrolls into view.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Lottie element. */
function zola_builder_register_lottie_element(): void {
	zola_builder_register_element( 'zola_lottie', array(
		'title'   => __( 'Lottie', 'zola' ),
		'icon'    => 'player-play',
		'group'   => 'media',
		'styles'  => array( 'zola-builder-lottie' ),
		'scripts' => array( 'zola-builder-lottie' ),
		'help'    => __( 'Use a Lottie JSON file from your own site (administrators can upload .json files to the media library).', 'zola' ),
		'options' => array(
			'src'   => array( 'type' => 'url', 'label' => __( 'Animation file (.json)', 'zola' ), 'library' => 'any' ),
			'play'  => array( 'type' => 'select', 'label' => __( 'Plays', 'zola' ), 'default' => 'view', 'choices' => array( 'view' => __( 'When it scrolls into view', 'zola' ), 'hover' => __( 'When pointed at', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'view' => 'eye', 'hover' => 'pointer' ) ),
			'loop'  => array( 'type' => 'toggle', 'label' => __( 'Play again and again', 'zola' ), 'default' => '1' ),
			'speed' => array( 'type' => 'number', 'label' => __( 'Speed (%)', 'zola' ), 'default' => '100', 'min' => 25, 'max' => 300, 'control' => 'range' ),
			'ratio' => array( 'type' => 'select', 'label' => __( 'Shape', 'zola' ), 'default' => '1/1', 'choices' => array( '1/1' => __( 'Square', 'zola' ), '4/3' => '4:3', '16/9' => '16:9', '3/4' => __( 'Portrait', 'zola' ) ) ),
			'width' => array( 'type' => 'length', 'label' => __( 'Max width', 'zola' ), 'default' => '320px', 'responsive' => true ),
			'align' => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'label' => array( 'type' => 'text', 'label' => __( 'What it shows, for screen readers (empty if it only decorates)', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_lottie',
	) );
}
add_action( 'init', 'zola_builder_register_lottie_element', 9 );

/** The Lottie element's script and stylesheet. The player itself is loaded by that script, when needed. */
function zola_builder_register_lottie_assets(): void {
	$script = '/assets/js/builder/lottie.js';
	wp_register_script( 'zola-builder-lottie', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script( 'zola-builder-lottie', 'zolaLottie', array(
		'player' => ZOLA_URI . '/assets/js/vendor/lottie/lottie_light.min.js?ver=5.13.0',
		'pause'  => __( 'Pause the animation', 'zola' ),
		'play'   => __( 'Play the animation', 'zola' ),
	) );
	$style = '/assets/css/builder/elements/lottie.css';
	wp_register_style( 'zola-builder-lottie', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-builder-lottie', 'path', ZOLA_DIR . $style );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_lottie_assets', 5 );

function zola_builder_render_lottie( array $atts ): string {
	$src   = esc_url( $atts['src'] );
	$style = zola_builder_style( zola_builder_device_vars( 'lottie-w', $atts, 'width' ) + array( '--zb-lottie-ratio' => $atts['ratio'] ) );
	$class = 'zola-el-lottie zola-el-at-' . $atts['align'];
	if ( '' === $src ) {
		return zola_builder_is_preview() ? '<div class="' . esc_attr( $class ) . ' zola-el-lottie--empty"' . zola_builder_style_attr( $style ) . '><span>' . esc_html( zola_builder_note( __( 'Choose a Lottie file', 'zola' ) ) ) . '</span></div>' : '';
	}
	$named = '' !== $atts['label'];
	$pause = '' !== $atts['loop'] && 'view' === $atts['play'];
	return sprintf(
		'<div class="%s"%s><div class="zola-el-lottie__player" data-src="%s" data-play="%s" data-loop="%s" data-speed="%s"%s></div>%s</div>',
		esc_attr( $class ),
		zola_builder_style_attr( $style ),
		$src,
		esc_attr( $atts['play'] ),
		'' === $atts['loop'] ? '0' : '1',
		esc_attr( (string) ( max( 25, min( 300, (int) $atts['speed'] ) ) / 100 ) ),
		$named ? ' role="img" aria-label="' . esc_attr( $atts['label'] ) . '"' : ' aria-hidden="true"',
		// An animation that keeps going gets a button to stop it.
		$pause ? '<button class="zola-el-lottie__toggle" type="button" hidden aria-pressed="false"><span class="screen-reader-text">' . esc_html__( 'Pause the animation', 'zola' ) . '</span></button>' : ''
	);
}

/** Administrators may upload Lottie animations (.json) to the media library. */
function zola_lottie_upload_mimes( array $mimes ): array {
	if ( current_user_can( 'manage_options' ) ) {
		$mimes['json'] = 'application/json';
	}
	return $mimes;
}
add_filter( 'upload_mimes', 'zola_lottie_upload_mimes' );

/**
 * WordPress reads a .json file as plain text, so it would refuse it. Let an
 * administrator's .json through when the file really holds JSON.
 *
 * @param array  $data     What WordPress found: ext, type, proper_filename.
 * @param string $file     The uploaded file's path.
 * @param string $filename Its name.
 */
function zola_lottie_check_json( $data, $file, $filename ) {
	if ( ! is_array( $data ) || ! empty( $data['ext'] ) || ! str_ends_with( strtolower( (string) $filename ), '.json' ) || ! current_user_can( 'manage_options' ) ) {
		return $data;
	}
	$text = is_readable( $file ) && filesize( $file ) <= 5 * MB_IN_BYTES ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local upload.
	$json = '' === $text ? null : json_decode( $text, true );
	if ( is_array( $json ) && isset( $json['layers'] ) ) {
		return array( 'ext' => 'json', 'type' => 'application/json', 'proper_filename' => false );
	}
	return $data;
}
add_filter( 'wp_check_filetype_and_ext', 'zola_lottie_check_json', 10, 3 );
