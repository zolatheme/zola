<?php
/**
 * Zola Builder element: Estimated Delivery — "Order within 3 hours, get it
 * Tue 24 – Thu 26 Dec". Worked out in the visitor's browser from the days and
 * cut-off time set here, or from the shop's own (Zola > Shop rules), so a page served from a cache never shows yesterday's
 * dates; without the script it says the number of days.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Estimated Delivery element. */
function zola_builder_register_estimated_delivery_element(): void {
	zola_builder_register_element( 'zola_estimated_delivery', array(
		'title'   => __( 'Estimated Delivery', 'zola' ),
		'icon'    => 'calendar-event',
		'group'   => 'shop',
		'styles'  => array( 'zola-builder-shop' ),
		'scripts' => array( 'zola-builder-shop' ),
		'help'    => zola_builder_has_shop() ? __( 'The shop\'s days, holidays and times for each product are set in Zola > Shop rules > Delivery dates.', 'zola' ) : '',
		'options' => array(
			'source'   => array( 'type' => 'select', 'label' => __( 'Days', 'zola' ), 'default' => 'own', 'choices' => array( 'own' => __( 'Set here', 'zola' ), 'shop' => __( 'Of the product, from Shop rules', 'zola' ) ) ),
			'min'      => array( 'type' => 'number', 'label' => __( 'Fewest days', 'zola' ), 'default' => '2', 'min' => 0, 'max' => 60, 'needs' => array( 'source' => array( 'own' ) ) ),
			'max'      => array( 'type' => 'number', 'label' => __( 'Most days', 'zola' ), 'default' => '4', 'min' => 0, 'max' => 90, 'needs' => array( 'source' => array( 'own' ) ) ),
			'cutoff'   => array( 'type' => 'number', 'label' => __( 'Orders after this hour ship the next day (0–23, site time)', 'zola' ), 'default' => '14', 'min' => 0, 'max' => 23, 'needs' => array( 'source' => array( 'own' ) ) ),
			'weekends' => array( 'type' => 'toggle', 'label' => __( 'Count only working days (Monday to Friday)', 'zola' ), 'default' => '1', 'needs' => array( 'source' => array( 'own' ) ) ),
			'text'     => array( 'type' => 'text', 'label' => __( 'Words ({dates} is where the dates go)', 'zola' ), 'default' => __( 'Get it {dates}', 'zola' ) ),
			'timer'    => array( 'type' => 'toggle', 'label' => __( 'Say how long is left to order for these dates', 'zola' ), 'default' => '1' ),
		),
		'render'  => 'zola_builder_render_estimated_delivery',
	) );
}
add_action( 'init', 'zola_builder_register_estimated_delivery_element', 9 );

function zola_builder_render_estimated_delivery( array $atts ): string {
	$min      = max( 0, (int) $atts['min'] );
	$max      = max( $min, (int) $atts['max'] );
	$off      = '' === $atts['weekends'] ? array() : array( 0, 6 );
	$holidays = array();
	$cutoff   = sprintf( '%02d:00', max( 0, min( 23, (int) $atts['cutoff'] ) ) );
	if ( 'shop' === $atts['source'] ) {
		$product = zola_builder_product();
		$window  = $product ? zola_delivery_window( $product ) : null;
		if ( ! $product ) {
			return zola_builder_no_product( 'zola-el-delivery' );
		}
		if ( ! $window ) {
			return zola_builder_dynamic_placeholder( 'zola-el-delivery', __( 'No delivery rule is for this product.', 'zola' ) );
		}
		$shop     = zola_delivery_settings();
		$min      = $window['min'];
		$max      = $window['max'];
		$off      = $shop['off'];
		$holidays = $shop['holidays'];
		$cutoff   = $shop['cutoff'];
	}
	$text = '' === trim( $atts['text'] ) || ! str_contains( $atts['text'], '{dates}' ) ? __( 'Get it {dates}', 'zola' ) : $atts['text'];
	/* translators: 1: fewest days, 2: most days. */
	$days = $min === $max ? sprintf( _n( 'in %d day', 'in %d days', $max, 'zola' ), $max ) : sprintf( __( 'in %1$d–%2$d days', 'zola' ), $min, $max );
	if ( $off ) {
		/* translators: 1: fewest days, 2: most days. */
		$days = $min === $max ? sprintf( _n( 'in %d working day', 'in %d working days', $max, 'zola' ), $max ) : sprintf( __( 'in %1$d–%2$d working days', 'zola' ), $min, $max );
	}
	$offset = (int) round( (float) wp_timezone()->getOffset( new DateTimeImmutable( 'now', wp_timezone() ) ) / 60 );
	$parts  = explode( '{dates}', esc_html( $text ), 2 );
	return '<p class="zola-el-delivery" data-zola-delivery data-min="' . $min . '" data-max="' . $max . '" data-cutoff="' . esc_attr( $cutoff ) . '" data-off="' . esc_attr( implode( ',', $off ) ) . '"' . ( $holidays ? ' data-holidays="' . esc_attr( implode( ',', $holidays ) ) . '"' : '' ) . ' data-offset="' . $offset . '" data-lang="' . esc_attr( str_replace( '_', '-', get_locale() ) ) . '"'
		. ( '' !== $atts['timer'] && '' !== $cutoff ? ' data-timer="' . esc_attr( __( 'Order within {time}', 'zola' ) ) . '" data-hours="' . esc_attr( __( '{h} h {m} min', 'zola' ) ) . '"' : '' ) . '>'
		. zola_icon( 'truck-delivery', array( 'class' => 'zola-el-delivery__icon' ) ) . '<span class="zola-el-delivery__text">' . $parts[0] . '<strong class="zola-el-delivery__dates">' . esc_html( $days ) . '</strong>' . ( $parts[1] ?? '' ) . '</span><span class="zola-el-delivery__timer"></span></p>';
}
