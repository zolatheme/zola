<?php
/**
 * Zola Builder — where an element lies when it leaves its place: over what is
 * around it, in front or behind, and what a container cuts off. Also what a
 * container hands down to the elements inside it.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The spots an element can be laid over its container, from its edges. */
function zola_builder_spots(): array {
	return array(
		'top-left'      => __( 'Top left', 'zola' ),
		'top-center'    => __( 'Top center', 'zola' ),
		'top-right'     => __( 'Top right', 'zola' ),
		'middle-left'   => __( 'Middle left', 'zola' ),
		'middle-center' => __( 'In the middle', 'zola' ),
		'middle-right'  => __( 'Middle right', 'zola' ),
		'bottom-left'   => __( 'Bottom left', 'zola' ),
		'bottom-center' => __( 'Bottom center', 'zola' ),
		'bottom-right'  => __( 'Bottom right', 'zola' ),
	);
}

/**
 * The options in the panel's Position group.
 *
 * @param bool $container Whether it holds other elements.
 * @param bool $over      Whether it can be laid over its container: not an element with a "place" of its own.
 */
function zola_builder_place_options( bool $container, bool $over ): array {
	$needs   = array( 'place' => array( 'over' ) );
	$options = array_map( static fn( array $field ): array => $field + array( 'group' => 'place' ), array_filter( array(
		'place'      => array( 'type' => 'select', 'label' => __( 'It lies', 'zola' ), 'choices' => array( '' => __( 'In its place', 'zola' ), 'over' => __( 'Over what is around it', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'layout-rows', 'over' => 'stack-2' ) ),
		'place_spot' => array( 'type' => 'select', 'label' => __( 'From where', 'zola' ), 'default' => 'top-right', 'choices' => zola_builder_spots(), 'control' => 'spots', 'needs' => $needs ),
		'place_x'    => array( 'type' => 'offset', 'label' => __( 'Across', 'zola' ), 'placeholder' => '0px', 'responsive' => true, 'needs' => $needs ),
		'place_y'    => array( 'type' => 'offset', 'label' => __( 'Up and down', 'zola' ), 'placeholder' => '0px', 'responsive' => true, 'needs' => $needs ),
		'z'          => array( 'type' => 'number', 'label' => __( 'In front (the higher number lies on top)', 'zola' ), 'min' => 0, 'max' => 99, 'placeholder' => '0' ),
		'overflow'   => $container ? array( 'type' => 'select', 'label' => __( 'What reaches past its edges', 'zola' ), 'choices' => array( '' => __( 'Shows', 'zola' ), 'clip' => __( 'Is cut off', 'zola' ), 'clip-x' => __( 'Is cut off at the sides', 'zola' ), 'clip-y' => __( 'Is cut off above and below', 'zola' ) ) ) : null,
	) ) );
	return $over ? $options : array_diff_key( $options, array_flip( array( 'place', 'place_spot', 'place_x', 'place_y' ) ) );
}

/** What those options put on an element. */
function zola_builder_place( array $atts ): array {
	$value = static fn( string $key ): string => (string) ( $atts[ $key ] ?? '' );
	$class = array();
	$style = array();
	if ( 'over' === $value( 'place' ) ) {
		$class = array_merge( array( 'zola-over' ), array_map( static fn( string $edge ): string => 'zola-over--' . $edge, explode( '-', $atts['place_spot'] ) ) );
		$style = zola_builder_device_vars( 'at-x', $atts, 'place_x' ) + zola_builder_device_vars( 'at-y', $atts, 'place_y' );
	}
	if ( '' !== $value( 'z' ) ) {
		$class[]         = 'zola-z';
		$style['--zb-z'] = (string) (int) $atts['z'];
	}
	if ( '' !== $value( 'overflow' ) ) {
		$class[] = 'zola-' . $atts['overflow'];
	}
	return array( 'class' => $class, 'style' => zola_builder_style( $style ) );
}

/** Whether something inside is laid over this container, which then holds it in place. */
function zola_builder_holds( array $children ): bool {
	foreach ( $children as $child ) {
		if ( 'over' === ( $child['atts']['place'] ?? '' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * The elements inside a container with what it hands down to them: its
 * animation, played on them one after another, and for a Row the order of its
 * columns on small screens. What an element sets itself stays.
 */
function zola_builder_hand_down( array $atts, array $children ): array {
	$motion = '' !== (string) ( $atts['animation'] ?? '' ) && '' !== (string) ( $atts['animation_each'] ?? '' );
	$turned = array( 'tablet' => array( 'order_t', 'order_m' ), 'mobile' => array( 'order_m' ) )[ $atts['turned'] ?? '' ] ?? array();
	if ( ! $motion && ! $turned ) {
		return $children;
	}
	$index = 0;
	$count = count( $children );
	foreach ( $children as $key => $child ) {
		if ( '' === $child['tag'] ) {
			continue;
		}
		if ( $motion && '' === (string) ( $child['atts']['animation'] ?? '' ) ) {
			$child['atts'] = zola_builder_part_motion( $atts, $index ) + $child['atts'];
		}
		$child['atts'] += array_fill_keys( $turned, (string) ( $count - $index ) );
		$children[ $key ] = $child;
		++$index;
	}
	return $children;
}
