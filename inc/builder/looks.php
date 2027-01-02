<?php
/**
 * Zola Builder — how elements look beyond a plain color: what lies behind
 * them (picture, video, pattern, overlay), how their letters are set and how
 * they change under the pointer. The options are in the bundles and the common
 * options (builder.php); this is what those turn into.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- behind the content ---------- */

/** The options of the background bundle, in the panel's Background group. */
function zola_builder_background_options(): array {
	return array_map( static fn( array $field ): array => $field + array( 'group' => 'background' ), array(
		'bg_image'        => array( 'type' => 'image', 'label' => __( 'Background image', 'zola' ) ),
		'bg_size'         => array( 'type' => 'select', 'label' => __( 'Picture size', 'zola' ), 'choices' => array( '' => _x( 'Fill', 'size of a picture', 'zola' ), 'contain' => __( 'Whole picture', 'zola' ), 'tile' => __( 'Repeat', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'arrows-maximize', 'contain' => 'photo', 'tile' => 'layout-grid' ) ),
		'bg_position'     => array( 'type' => 'select', 'label' => __( 'Keep in view when cropped', 'zola' ), 'choices' => array( '' => __( 'The middle', 'zola' ), 'top' => __( 'The top', 'zola' ), 'bottom' => __( 'The bottom', 'zola' ), 'left' => __( 'The left', 'zola' ), 'right' => __( 'The right', 'zola' ) ) ),
		'bg_fixed'        => array( 'type' => 'toggle', 'label' => __( 'The picture stays still while the page scrolls', 'zola' ) ),
		'bg_blur'         => array( 'type' => 'number', 'label' => __( 'Blur (px)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 40, 'control' => 'range' ),
		'bg_video'        => array( 'type' => 'url', 'label' => __( 'Background video (MP4 or WebM, silent)', 'zola' ), 'library' => 'video' ),
		// The overlay's opacity is an option of its own, below.
		'overlay'         => array( 'type' => 'color', 'alpha' => false, 'gradient' => true, 'label' => __( 'Overlay color', 'zola' ) ),
		'overlay_opacity' => array( 'type' => 'number', 'label' => __( 'Overlay opacity (0-100)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 100, 'control' => 'range' ),
		'pattern'         => array( 'type' => 'select', 'label' => __( 'Pattern', 'zola' ), 'choices' => zola_builder_pattern_choices() ),
		'pattern_color'   => array( 'type' => 'color', 'label' => __( 'Pattern color', 'zola' ) ),
		'pattern_size'    => array( 'type' => 'number', 'label' => __( 'Pattern size (px)', 'zola' ), 'default' => '24', 'min' => 6, 'max' => 120, 'control' => 'range' ),
	) );
}

/** The patterns that can lie over a background. Each is drawn by CSS in content.css, from its color and size. */
function zola_builder_pattern_choices(): array {
	return array(
		''         => __( 'None', 'zola' ),
		'dots'     => __( 'Dots', 'zola' ),
		'grid'     => __( 'Grid', 'zola' ),
		'lines'    => __( 'Lines', 'zola' ),
		'diagonal' => __( 'Diagonal lines', 'zola' ),
		'checks'   => __( 'Checks', 'zola' ),
		'crosses'  => __( 'Crosses', 'zola' ),
	);
}

/**
 * What lies behind an element with the background bundle, bottom to top: the
 * picture, the video over it, the overlay and the pattern. Nothing when none of
 * the picture, video and pattern is set: an overlay alone is just a color.
 *
 * @param array $atts The element's clean options.
 */
function zola_builder_background( array $atts ): string {
	$image = zola_builder_is_picture( $atts['bg_image'] );
	$video = esc_url( $atts['bg_video'] );
	if ( ! $image && '' === $video && '' === $atts['pattern'] ) {
		return '';
	}

	$html = '';
	$blur = (int) $atts['bg_blur'];
	// A blurred picture fades out at its edges, so it reaches a little past them.
	$look = array( 'filter' => $blur ? 'blur(' . $blur . 'px)' : '', 'inset' => $blur ? '-' . 2 * $blur . 'px' : '' );
	if ( $image && 'tile' === $atts['bg_size'] ) {
		$html = '<span class="zola-el-bg__tile"' . zola_builder_style_attr( zola_builder_style( array( 'background-image' => 'url(' . esc_url( zola_builder_picture_url( $atts['bg_image'] ) ) . ')' ) + $look ) ) . '></span>';
	} elseif ( $image ) {
		$look = zola_builder_style( array( 'object-fit' => $atts['bg_size'], 'object-position' => $atts['bg_position'], 'filter' => $look['filter'] ) + ( $blur ? array( 'inset' => $look['inset'], 'width' => 'calc(100% + ' . 4 * $blur . 'px)', 'height' => 'calc(100% + ' . 4 * $blur . 'px)' ) : array() ) );
		$html = zola_builder_picture( $atts['bg_image'], 'full', array(
			'class' => 'zola-el-bg__image',
			'alt'   => '',
			'sizes' => zola_builder_background_sizes( $atts ),
		) + ( '' === $look ? array() : array( 'style' => $look ) ) );
	}

	$pause = '';
	if ( '' !== $video ) {
		// The script starts it once it is near the screen, unless the visitor asked for less motion or to save data.
		$html .= '<video class="zola-el-bg__video" src="' . $video . '" muted loop playsinline ' . ( zola_builder_is_preview() ? 'autoplay' : 'preload="none"' ) . '></video>';
		if ( ! zola_builder_is_preview() ) {
			wp_enqueue_script( 'zola-builder-interactive' );
			$pause = '<button type="button" class="zola-el-bg__pause" aria-label="' . esc_attr__( 'Pause the background video', 'zola' ) . '" data-play="' . esc_attr__( 'Play the background video', 'zola' ) . '" hidden>' . zola_icon( 'player-pause' ) . zola_icon( 'player-play' ) . '</button>';
		}
	}

	$opacity = (int) $atts['overlay_opacity'];
	if ( $opacity && ( $image || '' !== $video ) ) {
		$gradient = zola_builder_gradient( $atts['overlay'] );
		$color    = zola_builder_color( $atts['overlay'] );
		$html    .= '<span class="zola-el-bg__overlay"' . zola_builder_style_attr( zola_builder_style( array(
			'background-color' => '' === $color && '' === $gradient ? '#000000' : $color,
			'background-image' => $gradient,
			'opacity'          => (string) ( $opacity / 100 ),
		) ) ) . '></span>';
	}
	if ( '' !== $atts['pattern'] ) {
		$html .= '<span class="zola-el-bg__pattern zola-el-bg__pattern--' . esc_attr( $atts['pattern'] ) . '"' . zola_builder_style_attr( zola_builder_style( array(
			'--zb-pattern'      => zola_builder_color( $atts['pattern_color'] ),
			'--zb-pattern-size' => (int) $atts['pattern_size'] . 'px',
		) ) ) . '></span>';
	}
	return '<div class="zola-el-bg' . ( '' === $atts['bg_fixed'] ? '' : ' zola-el-bg--fixed' ) . '" aria-hidden="true">' . $html . '</div>' . $pause;
}

/** The "sizes" of a background picture: the whole screen, or the part of it the element has. */
function zola_builder_background_sizes( array $atts ): string {
	$span = static fn( string $key, string $other ): float => 12 / max( 1, (int) ( '' === (string) ( $atts[ $key ] ?? '' ) ? $other : $atts[ $key ] ) );
	$wide = (string) ( $atts['span'] ?? '12' );
	$own  = array( 'desktop' => $span( 'span', '12' ), 'tablet' => $span( 'span_t', $wide ), 'mobile' => $span( 'span_m', '12' ) );
	return array( 1.0, 1.0, 1.0 ) === array_values( zola_builder_width_share() ) && 1.0 === (float) max( $own ) ? '100vw' : zola_builder_image_sizes( $own );
}

/* ---------- letters ---------- */

/** The options that say how an element's letters are set, in the panel's Text style group. */
function zola_builder_letter_options(): array {
	return array_map( static fn( array $field ): array => $field + array( 'group' => 'letters' ), array(
		'font'     => array( 'type' => 'select', 'label' => __( 'Font', 'zola' ), 'choices' => zola_font_choices_for_elements() ),
		'weight'   => array( 'type' => 'select', 'label' => __( 'Weight', 'zola' ), 'choices' => array( '' => __( 'Default', 'zola' ) ) + zola_font_weights() ),
		'leading'  => array( 'type' => 'select', 'label' => __( 'Line height', 'zola' ), 'choices' => array( '' => __( 'Default', 'zola' ) ) + zola_line_heights() ),
		'tracking' => array( 'type' => 'select', 'label' => __( 'Letter spacing', 'zola' ), 'choices' => array( '' => __( 'Default', 'zola' ) ) + zola_letter_spacings() ),
		'case'     => array( 'type' => 'select', 'label' => __( 'Capitals', 'zola' ), 'choices' => array( '' => __( 'Default', 'zola' ) ) + zola_letter_cases() ),
	) );
}

/** The styles those options stand for. */
function zola_builder_letters( array $atts ): array {
	return array(
		'font-family'    => '' === $atts['font'] ? '' : zola_font_css( $atts['font'] ),
		'font-weight'    => $atts['weight'],
		'line-height'    => $atts['leading'],
		'letter-spacing' => $atts['tracking'],
		'text-transform' => $atts['case'],
	);
}

/** Words with a gradient in them when that is their color: it runs from the first letter to the last, wherever they stand in their line. */
function zola_builder_gradient_words( string $color, string $html ): string {
	$gradient = zola_builder_gradient( $color );
	return '' === $gradient ? $html : '<span class="zola-el-gradient-text" style="' . esc_attr( '--zb-text-fill:' . $gradient ) . '">' . $html . '</span>';
}

/* ---------- under the pointer ---------- */

/** What every element can do under the pointer, in the panel's Hover group. */
function zola_builder_hover_options(): array {
	return array_map( static fn( array $field ): array => $field + array( 'group' => 'hover' ), array(
		'hover_on'      => array( 'type' => 'select', 'label' => __( 'Changes when the pointer is on', 'zola' ), 'choices' => array( '' => __( 'This element', 'zola' ), 'around' => __( 'The card or banner around it', 'zola' ) ) ),
		'hover_bg'      => array( 'type' => 'color', 'label' => __( 'Background', 'zola' ) ),
		'hover_color'   => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
		'hover_border'  => array( 'type' => 'color', 'label' => __( 'Border color', 'zola' ) ),
		'hover_shadow'  => array( 'type' => 'select', 'label' => __( 'Shadow', 'zola' ), 'choices' => zola_builder_shadow_choices() ),
		'hover_move'    => array( 'type' => 'number', 'label' => __( 'Move up or down (px)', 'zola' ), 'default' => '0', 'min' => -40, 'max' => 40, 'control' => 'range' ),
		'hover_scale'   => array( 'type' => 'number', 'label' => __( 'Size (%)', 'zola' ), 'default' => '100', 'min' => 80, 'max' => 130, 'control' => 'range' ),
		'hover_turn'    => array( 'type' => 'number', 'label' => __( 'Turn (degrees)', 'zola' ), 'default' => '0', 'min' => -15, 'max' => 15, 'control' => 'range' ),
		'hover_opacity' => array( 'type' => 'number', 'label' => __( 'Opacity (%)', 'zola' ), 'default' => '100', 'min' => 0, 'max' => 100, 'control' => 'range' ),
		'hover_time'    => array( 'type' => 'number', 'label' => __( 'How long it takes (ms)', 'zola' ), 'default' => '250', 'min' => 0, 'max' => 1500, 'control' => 'range' ),
	) );
}

/** The depths of shadow an element can have, each a class in content.css. */
function zola_builder_shadow_choices(): array {
	return array(
		''       => __( 'None', 'zola' ),
		'soft'   => __( 'Soft', 'zola' ),
		'medium' => __( 'Medium', 'zola' ),
		'strong' => __( 'Strong', 'zola' ),
	);
}

/**
 * What the hover options put on an element: classes that name what changes and
 * the variables that hold what it changes to. Both empty when nothing does.
 *
 * @return array{class: string[], style: string}
 */
function zola_builder_hover( array $atts ): array {
	$number = static fn( string $key, string $still ): string => $still === (string) ( $atts[ $key ] ?? $still ) ? '' : (string) (int) $atts[ $key ];
	$turn   = $number( 'hover_turn', '0' );
	$move   = $number( 'hover_move', '0' );
	$scale  = $number( 'hover_scale', '100' );
	$shown  = $number( 'hover_opacity', '100' );
	$bg     = (string) ( $atts['hover_bg'] ?? '' );
	$color  = (string) ( $atts['hover_color'] ?? '' );
	$to     = array_filter( array(
		'bg'      => zola_builder_color( $bg ),
		'color'   => '' === $color ? zola_builder_letters_on( $bg ) : zola_builder_color( $color ),
		'border'  => zola_builder_color( (string) ( $atts['hover_border'] ?? '' ) ),
		'shadow'  => '' === (string) ( $atts['hover_shadow'] ?? '' ) ? '' : 'var(--zola-shadow-' . $atts['hover_shadow'] . ')',
		'y'       => '' === $move ? '' : $move . 'px',
		'scale'   => '' === $scale ? '' : (string) ( (int) $scale / 100 ),
		'turn'    => '' === $turn ? '' : $turn . 'deg',
		'opacity' => '' === $shown ? '' : (string) ( (int) $shown / 100 ),
	), 'strlen' );
	if ( ! $to ) {
		return array( 'class' => array(), 'style' => '' );
	}
	$style = '';
	$class = array( 'zola-hover', 'around' === ( $atts['hover_on'] ?? '' ) ? 'zola-hover--around' : 'zola-hover--self' );
	foreach ( $to as $name => $value ) {
		$class[] = 'zola-hover-' . ( in_array( $name, array( 'y', 'scale', 'turn' ), true ) ? 'move' : $name );
		$style  .= '--zb-hover-' . $name . ':' . $value . ';';
	}
	return array( 'class' => array_unique( $class ), 'style' => $style . ( '250' === $atts['hover_time'] ? '' : '--zb-hover-time:' . (int) $atts['hover_time'] . 'ms;' ) );
}
