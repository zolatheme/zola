<?php
/**
 * Zola Builder element: Countdown.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Countdown element. */
function zola_builder_register_countdown_element(): void {
	$align  = array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => array( 'left' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ) ), 'control' => 'buttons' );
	$assets = zola_builder_extra_assets();

	zola_builder_register_element( 'zola_countdown', array(
		'title'   => __( 'Countdown', 'zola' ),
		'icon'    => 'hourglass',
		'group'   => 'interactive',
		'options' => array(
			'date'    => array( 'type' => 'datetime', 'label' => __( 'Counts down to', 'zola' ) ),
			'seconds' => array( 'type' => 'toggle', 'label' => __( 'Show seconds', 'zola' ), 'default' => '1' ),
			'boxed'   => array( 'type' => 'toggle', 'label' => __( 'Numbers in boxes', 'zola' ), 'default' => '1' ),
			'align'   => $align,
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Shown when the time is up', 'zola' ), 'target' => 'zola-el-countdown__done' ),
		'preset'  => array(
			'atts'    => array( 'date' => wp_date( 'Y-m-d\T18:00', time() + WEEK_IN_SECONDS ) ),
			'content' => __( 'It has started.', 'zola' ),
		),
		'render'  => 'zola_builder_render_countdown',
	) + $assets );
}
add_action( 'init', 'zola_builder_register_countdown_element', 9 );

/**
 * The time left is printed when the page is made, so it shows with no script;
 * assets/js/builder/extra.js keeps it ticking from the visitor's clock, which
 * also puts it right on a page served from a cache.
 */
function zola_builder_render_countdown( array $atts, string $inner ): string {
	if ( '' === $atts['date'] ) {
		return '';
	}
	$end = date_create_immutable( $atts['date'], wp_timezone() );
	if ( ! $end ) {
		return '';
	}
	$left  = max( 0, $end->getTimestamp() - time() );
	$units = array(
		'days'    => array( intdiv( $left, DAY_IN_SECONDS ), __( 'Days', 'zola' ) ),
		'hours'   => array( intdiv( $left % DAY_IN_SECONDS, HOUR_IN_SECONDS ), __( 'Hours', 'zola' ) ),
		'minutes' => array( intdiv( $left % HOUR_IN_SECONDS, MINUTE_IN_SECONDS ), __( 'Minutes', 'zola' ) ),
		'seconds' => array( $left % MINUTE_IN_SECONDS, __( 'Seconds', 'zola' ) ),
	);
	if ( '' === $atts['seconds'] ) {
		unset( $units['seconds'] );
	}
	$cells = '';
	foreach ( $units as $unit => $value ) {
		$cells .= sprintf(
			'<span class="zola-el-countdown__unit"><span class="zola-el-countdown__number" data-unit="%s">%s</span> <span class="zola-el-countdown__label">%s</span></span>',
			esc_attr( $unit ),
			esc_html( 'days' === $unit ? (string) $value[0] : str_pad( (string) $value[0], 2, '0', STR_PAD_LEFT ) ),
			esc_html( $value[1] )
		);
	}
	/* translators: %s: date and time the countdown ends. */
	$label = sprintf( __( 'Time left until %s', 'zola' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end->getTimestamp() ) );
	return sprintf(
		'<div class="zola-el-countdown zola-el-countdown--%s%s%s" role="timer" aria-label="%s" data-end="%s"><time class="zola-el-countdown__units" datetime="%s"%s>%s</time><p class="zola-el-countdown__done"%s>%s</p></div>',
		esc_attr( $atts['align'] ),
		'' === $atts['boxed'] ? '' : ' zola-el-countdown--boxed',
		$left > 0 ? '' : ' is-done',
		esc_attr( $label ),
		esc_attr( (string) ( $end->getTimestamp() * 1000 ) ),
		esc_attr( $end->format( 'c' ) ),
		$left > 0 ? '' : ' hidden',
		$cells,
		$left > 0 ? ' hidden' : '',
		esc_html( $inner )
	);
}
