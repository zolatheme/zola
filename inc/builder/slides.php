<?php
/**
 * Zola Builder — things that slide: the options, the markup and the files
 * shared by the Slider element and the lists that can be shown as one
 * (Gallery, Posts, Products and every query).
 *
 * A slider is a strip that snaps as it scrolls, so swiping and scrolling work
 * with no script at all. assets/js/builder/slider.js adds the arrows, the
 * dots, fading and moving on its own; CSS hides the buttons until it can run.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the stylesheet and the script, loaded only where something slides. */
function zola_builder_register_slider_assets(): void {
	$style  = '/assets/css/builder/elements/slider.css';
	$script = '/assets/js/builder/slider.js';
	wp_register_style( 'zola-builder-slider', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-builder-slider', 'path', ZOLA_DIR . $style );
	wp_register_script( 'zola-builder-slider', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_slider_assets', 5 );

/** How a slider moves: the options every one of them has. */
function zola_builder_slider_motion_options(): array {
	return array(
		'peek'     => array( 'type' => 'length', 'label' => __( 'Show this much of the next one', 'zola' ), 'placeholder' => '0px', 'responsive' => true ),
		'peek_at'  => array( 'type' => 'select', 'label' => __( 'Shown', 'zola' ), 'choices' => array( '' => __( 'After it', 'zola' ), 'both' => __( 'On both sides', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'arrow-right', 'both' => 'arrows-horizontal' ) ),
		'loop'     => array( 'type' => 'toggle', 'label' => __( 'Start again after the last slide', 'zola' ), 'default' => '1' ),
		'autoplay' => array( 'type' => 'toggle', 'label' => __( 'Move on its own', 'zola' ) ),
		'interval' => array( 'type' => 'number', 'label' => __( 'Seconds between slides', 'zola' ), 'default' => '5', 'min' => 2, 'max' => 30, 'control' => 'range', 'needs' => array( 'autoplay' => array( '1' ) ) ),
		'drag'     => array( 'type' => 'toggle', 'label' => __( 'Drag it with the mouse', 'zola' ) ),
		'free'     => array( 'type' => 'toggle', 'label' => __( 'Stop anywhere, not only at a slide', 'zola' ) ),
	);
}

/** The arrows and the dots, in the group of the options panel named. */
function zola_builder_slider_button_options( string $group ): array {
	$arrows = array( 'arrows' => array( '1' ) );
	$dots   = array( 'dots' => array( '1' ) );
	return array_map( static fn( array $field ): array => $field + array( 'group' => $group ), array(
		'arrows'       => array( 'type' => 'toggle', 'label' => __( 'Show the arrows', 'zola' ), 'default' => '1' ),
		'arrows_style' => array( 'type' => 'select', 'label' => __( 'Arrows', 'zola' ), 'choices' => array( '' => __( 'In a circle', 'zola' ), 'square' => __( 'In a square', 'zola' ), 'outline' => __( 'In a ring', 'zola' ), 'plain' => __( 'Only the arrow', 'zola' ), 'bar' => __( 'As tall as the slider', 'zola' ) ), 'needs' => $arrows ),
		'arrows_icon'  => array( 'type' => 'select', 'label' => __( 'Arrow', 'zola' ), 'choices' => array( '' => __( 'Angle', 'zola' ), 'arrow' => __( 'With a line', 'zola' ), 'narrow' => __( 'Long and thin', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'chevron-right', 'arrow' => 'arrow-right', 'narrow' => 'arrow-narrow-right' ), 'needs' => $arrows ),
		'arrows_place' => array( 'type' => 'select', 'label' => __( 'Where the arrows are', 'zola' ), 'choices' => array( '' => __( 'Over the edges', 'zola' ), 'beside' => __( 'Beside the slides', 'zola' ), 'top' => __( 'Above, at the end', 'zola' ), 'under' => __( 'Below, with the dots between them', 'zola' ), 'corner' => __( 'Together in the bottom corner', 'zola' ) ), 'needs' => $arrows ),
		'arrows_show'  => array( 'type' => 'select', 'label' => __( 'The arrows show', 'zola' ), 'choices' => array( '' => __( 'Always', 'zola' ), 'hover' => __( 'With the pointer on it', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'eye', 'hover' => 'pointer' ), 'needs' => $arrows ),
		'arrows_size'  => array( 'type' => 'length', 'label' => __( 'Arrow button size', 'zola' ), 'placeholder' => '40px', 'needs' => $arrows ),
		'arrows_color' => array( 'type' => 'color', 'label' => __( 'Arrow color', 'zola' ), 'needs' => $arrows ),
		'arrows_bg'    => array( 'type' => 'color', 'label' => __( 'Color behind the arrows', 'zola' ), 'needs' => array( 'arrows' => array( '1' ), 'arrows_style' => array( '', 'square', 'bar' ) ) ),
		'dots'         => array( 'type' => 'toggle', 'label' => __( 'Show the dots', 'zola' ), 'default' => '1' ),
		'dots_style'   => array( 'type' => 'select', 'label' => __( 'Dots', 'zola' ), 'choices' => array( '' => __( 'Dots', 'zola' ), 'pill' => __( 'Dots, the current one longer', 'zola' ), 'lines' => __( 'Short lines', 'zola' ), 'bar' => __( 'One line that fills', 'zola' ), 'numbers' => __( 'Numbers', 'zola' ), 'count' => __( 'Which of how many (2 / 5)', 'zola' ) ), 'needs' => $dots ),
		'dots_place'   => array( 'type' => 'select', 'label' => __( 'Where the dots are', 'zola' ), 'choices' => array( '' => __( 'Below the slides', 'zola' ), 'over' => __( 'Over the slides', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'layout-bottombar', 'over' => 'stack-2' ), 'needs' => $dots ),
		'dots_color'   => array( 'type' => 'color', 'label' => __( 'Color of the current one', 'zola' ), 'needs' => $dots ),
		'dots_rest'    => array( 'type' => 'color', 'label' => __( 'Color of the others', 'zola' ), 'needs' => $dots ),
	) );
}

/** For a list that can be shown as a slider: the switch, and what the slider looks like. */
function zola_builder_slides_options(): array {
	$slides  = static fn( array $field ): array => array( 'needs' => array( 'slides' => array( '1' ) ) + ( $field['needs'] ?? array() ), 'group' => 'slides' ) + $field;
	$options = array_diff_key( zola_builder_slider_motion_options() + zola_builder_slider_button_options( 'slides' ), array_flip( array( 'free', 'peek_at', 'dots_rest' ) ) );
	return array( 'slides' => array( 'type' => 'toggle', 'label' => __( 'Show it as a slider', 'zola' ) ) ) + array_map( $slides, $options );
}

/** Whether this list is shown as a slider. */
function zola_builder_slides( array $atts ): bool {
	return '' !== (string) ( $atts['slides'] ?? '' );
}

/**
 * A slider around its track.
 *
 * @param string $track The track: one tag, with the slides as its children.
 * @param array  $atts  The options above, clean. One left out counts as empty.
 * @param int    $count How many slides there are.
 * @param array  $style More "prop => value" pairs for the slider: --zb-per and --zb-slider-gap, per device.
 * @param string $class More classes.
 */
function zola_builder_slider( string $track, array $atts, int $count, array $style, string $class = '' ): string {
	$value  = static fn( string $key ): string => (string) ( $atts[ $key ] ?? '' );
	$fade   = 'fade' === $value( 'effect' );
	$up     = ! $fade && 'vertical' === $value( 'direction' );
	$arrows = '' !== $value( 'arrows' ) && $count > 1;
	$dots   = '' !== $value( 'dots' ) && $count > 1;

	$class .= $fade ? ' zola-el-slider--fade' : '';
	$class .= $up ? ' zola-el-slider--vertical' : '';
	$class .= '' === $value( 'free' ) || $fade ? '' : ' zola-el-slider--free';
	$class .= '' === $value( 'dim' ) || $fade ? '' : ' zola-el-slider--dim';
	$class .= '' === $value( 'peek' ) . $value( 'peek_t' ) . $value( 'peek_m' ) || $fade ? '' : ' zola-el-slider--peek' . ( 'both' === $value( 'peek_at' ) ? ' zola-el-slider--peek-both' : '' );
	if ( $arrows ) {
		$class .= ' zola-el-slider--arrows-' . ( '' === $value( 'arrows_place' ) ? 'over' : $atts['arrows_place'] );
		$class .= '' === $value( 'arrows_style' ) ? '' : ' zola-el-slider--arrows-' . $atts['arrows_style'];
		$class .= '' === $value( 'arrows_show' ) ? '' : ' zola-el-slider--arrows-hover';
	}
	if ( $dots ) {
		$class .= '' === $value( 'dots_style' ) ? '' : ' zola-el-slider--dots-' . $atts['dots_style'];
		$class .= '' === $value( 'dots_place' ) ? '' : ' zola-el-slider--dots-over';
	}

	if ( ! $fade ) {
		$style += zola_builder_device_vars( 'slider-peek', $atts + array( 'peek' => '', 'peek_t' => '', 'peek_m' => '' ), 'peek' );
	}
	if ( $up ) {
		$style += zola_builder_device_vars( 'slider-height', $atts, 'height' );
	}
	$icon   = array( 'arrow' => 'arrow-right', 'narrow' => 'arrow-narrow-right' )[ $value( 'arrows_icon' ) ] ?? '';
	$style += array(
		'--zb-arrow-icon'  => $arrows && '' !== $icon ? zola_icon_css_url( $icon ) : '',
		'--zb-arrow-size'  => $arrows ? $value( 'arrows_size' ) : '',
		'--zb-arrow-color' => $arrows ? zola_builder_color( $value( 'arrows_color' ) ) : '',
		'--zb-arrow-bg'    => $arrows ? zola_builder_color( $value( 'arrows_bg' ) ) : '',
		'--zb-dot-on'      => $dots ? zola_builder_color( $value( 'dots_color' ) ) : '',
		'--zb-dot-off'     => $dots ? zola_builder_color( $value( 'dots_rest' ) ) : '',
	);

	$data = '' === $value( 'loop' ) ? '' : ' data-loop="1"';
	if ( '' !== $value( 'autoplay' ) ) {
		$class .= ' zola-el-slider--autoplay';
		$data  .= ' data-interval="' . max( 2, (int) $value( 'interval' ) ) . '"';
	}
	$data .= '' === $value( 'drag' ) ? '' : ' data-drag="1"';

	return sprintf(
		'<div class="zola-el-slider%s" role="group" aria-roledescription="%s" aria-label="%s"%s%s>%s%s</div>',
		esc_attr( $class ),
		esc_attr__( 'carousel', 'zola' ),
		esc_attr__( 'Slider', 'zola' ),
		$data,
		zola_builder_style_attr( zola_builder_style( $style ) ),
		$track,
		$count > 1 ? zola_builder_slider_controls( $atts, $count ) : ''
	);
}

/**
 * A list shown as a slider, or the list as it is when it is not one.
 *
 * @param string $list  The list: one tag, with the items as its children.
 * @param string $item  A class every item has, to count them.
 * @param array  $atts  The element's clean options. Its columns are how many show at a time.
 * @param string $gap   The space between the items, when an option sets it.
 * @param string $phone How many show at a time on a phone when no number was chosen for it.
 */
function zola_builder_list_slider( string $list, string $item, array $atts, string $gap = '', string $phone = '1' ): string {
	if ( ! zola_builder_slides( $atts ) ) {
		return $list;
	}
	$tags = new WP_HTML_Tag_Processor( $list );
	$tags->next_tag();
	$tags->add_class( 'zola-el-slider__track' );
	$tags->set_attribute( 'tabindex', '0' );
	$count = 0;
	while ( $tags->next_tag( array( 'class_name' => $item ) ) ) {
		++$count;
	}
	wp_enqueue_style( 'zola-builder-slider' );
	wp_enqueue_script( 'zola-builder-slider' );
	return zola_builder_slider( $tags->get_updated_html(), $atts, $count, array_filter( zola_builder_device_vars( 'per', $atts, 'columns' ) ) + array( '--zb-per-m' => $phone, '--zb-slider-gap' => $gap ), ' zola-el-slider--list' );
}

/** The arrows, the dots and the pause button. They stay hidden until the script runs. */
function zola_builder_slider_controls( array $atts, int $count ): string {
	$html = '';
	if ( '' !== (string) ( $atts['arrows'] ?? '' ) ) {
		foreach ( array( 'prev' => __( 'Previous slide', 'zola' ), 'next' => __( 'Next slide', 'zola' ) ) as $way => $label ) {
			$html .= sprintf(
				'<button type="button" class="zola-el-slider__arrow zola-el-slider__arrow--%s" aria-label="%s"></button>',
				esc_attr( $way ),
				esc_attr( $label )
			);
		}
	}

	$row = '';
	if ( '' !== (string) ( $atts['dots'] ?? '' ) && 'count' === ( $atts['dots_style'] ?? '' ) ) {
		$row .= '<p class="zola-el-slider__count"><span class="zola-el-slider__now">1</span> / ' . $count . '</p>';
	} elseif ( '' !== (string) ( $atts['dots'] ?? '' ) ) {
		$dots = '';
		for ( $i = 1; $i <= $count; $i++ ) {
			/* translators: %d: number of the slide the button goes to. */
			$label = sprintf( __( 'Go to slide %d', 'zola' ), $i );
			$dots .= sprintf(
				'<button type="button" class="zola-el-slider__dot%s" aria-label="%s"%s></button>',
				1 === $i ? ' is-active' : '',
				esc_attr( $label ),
				1 === $i ? ' aria-current="true"' : ''
			);
		}
		$row .= '<div class="zola-el-slider__dots">' . $dots . '</div>';
	}
	if ( '' !== (string) ( $atts['autoplay'] ?? '' ) ) {
		$row .= sprintf(
			'<button type="button" class="zola-el-slider__pause" aria-label="%1$s" aria-pressed="false" data-pause="%1$s" data-play="%2$s"></button>',
			esc_attr__( 'Pause the slider', 'zola' ),
			esc_attr__( 'Start the slider', 'zola' )
		);
	}

	return '' === $row ? $html : $html . '<div class="zola-el-slider__controls">' . $row . '</div>';
}
