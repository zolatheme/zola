<?php
/**
 * Zola Builder — how elements move: the animation one plays when it comes into
 * view, played on the element or on its parts one after another, and the
 * parallax that lets it run ahead of the page or behind it.
 *
 * The movement itself is CSS (content.css). theme.js marks what is in view;
 * what follows the scrolling needs no script. Nothing moves on a device asking
 * for less motion, and without JavaScript everything simply shows.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The ways an element can come into view. */
function zola_builder_animation_choices(): array {
	return array(
		''       => __( 'None', 'zola' ),
		'fade'   => __( 'Fade in', 'zola' ),
		'up'     => __( 'Rise', 'zola' ),
		'down'   => __( 'Drop', 'zola' ),
		'left'   => __( 'From the left', 'zola' ),
		'right'  => __( 'From the right', 'zola' ),
		'zoom'   => __( 'Zoom in', 'zola' ),
		'shrink' => __( 'Zoom out', 'zola' ),
		'blur'   => __( 'Come into focus', 'zola' ),
		'flip'   => __( 'Tip up', 'zola' ),
		'turn'   => __( 'Swing round', 'zola' ),
	);
}

/**
 * The options in the panel's Animation group.
 *
 * @param bool $parts Whether the element has parts to play the animation on one after another.
 */
function zola_builder_motion_options( bool $parts ): array {
	$some  = array( 'animation' => array_values( array_filter( array_keys( zola_builder_animation_choices() ) ) ) );
	$timed = $some + array( 'animation_play' => array( '', 'again' ) );
	$range = static fn( string $label, string $default, int $min, int $max, array $needs ): array => array( 'type' => 'number', 'label' => $label, 'default' => $default, 'min' => $min, 'max' => $max, 'control' => 'range', 'needs' => $needs );
	return array_map( static fn( array $field ): array => $field + array( 'group' => 'motion' ), array_filter( array(
		'animation'       => array( 'type' => 'select', 'label' => __( 'Animation when it scrolls into view', 'zola' ), 'choices' => zola_builder_animation_choices() ),
		'animation_play'  => array( 'type' => 'select', 'label' => __( 'It plays', 'zola' ), 'choices' => array( '' => __( 'Once', 'zola' ), 'again' => __( 'Every time it comes into view', 'zola' ), 'scroll' => __( 'With the scrolling, forward and back', 'zola' ) ), 'needs' => $some ),
		'animation_each'  => $parts ? array( 'type' => 'toggle', 'label' => __( 'Play it on the parts inside, one after another', 'zola' ), 'needs' => $some ) : null,
		'animation_step'  => $parts ? $range( __( 'Time between the parts (ms)', 'zola' ), '120', 20, 600, $timed + array( 'animation_each' => array( '1' ) ) ) : null,
		'animation_far'   => $range( __( 'How far it comes (px)', 'zola' ), '24', 0, 300, array( 'animation' => array( 'up', 'down', 'left', 'right' ) ) ),
		'animation_time'  => $range( __( 'How long it takes (ms)', 'zola' ), '500', 100, 2000, $timed ),
		'animation_delay' => $range( __( 'Wait before it starts (ms)', 'zola' ), '0', 0, 2000, $timed ),
		'animation_ease'  => array( 'type' => 'select', 'label' => __( 'It moves', 'zola' ), 'choices' => array( '' => __( 'Smoothly', 'zola' ), 'even' => __( 'At an even speed', 'zola' ), 'spring' => __( 'With a little spring', 'zola' ) ), 'needs' => $timed ),
		'parallax'        => $range( __( 'Parallax (below 0 slower than the page, above 0 faster)', 'zola' ), '0', -10, 10, array() ),
	) ) );
}

/**
 * What the animation and parallax options put on an element.
 *
 * @return array{class: string[], style: string}
 */
function zola_builder_motion( array $atts ): array {
	$class = array();
	$style = '';
	$value = static fn( string $key ): string => (string) ( $atts[ $key ] ?? '' );
	if ( '' !== $value( 'animation' ) && '' === $value( 'animation_each' ) ) {
		// theme.js watches for zola-anim and adds is-visible once the element is in view.
		$scroll = 'scroll' === $value( 'animation_play' );
		$class  = array( $scroll ? 'zola-anim-scroll' : 'zola-anim', 'zola-anim--' . $atts['animation'] );
		if ( 'again' === $value( 'animation_play' ) ) {
			$class[] = 'zola-anim-again';
		}
		$vars = array( 'far' => array( '24', 'px' ) ) + ( $scroll ? array() : array( 'time' => array( '500', 'ms' ), 'delay' => array( '0', 'ms' ) ) );
		foreach ( $vars as $name => list( $still, $unit ) ) {
			$set    = $value( 'animation_' . $name );
			$style .= '' === $set || $still === $set ? '' : '--zb-anim-' . $name . ':' . (int) $set . $unit . ';';
		}
		if ( '' !== $value( 'animation_ease' ) && ! $scroll ) {
			$style .= '--zb-anim-ease:' . ( 'even' === $atts['animation_ease'] ? 'linear' : 'cubic-bezier(.34,1.56,.64,1)' ) . ';';
		}
	}
	$far = (int) $value( 'parallax' );
	if ( $far ) {
		$class[] = 'zola-parallax';
		$style  .= '--zb-parallax:' . $far * 12 . 'px;';
	}
	return array( 'class' => $class, 'style' => $style );
}

/** The animation of one part, when an element plays it on its parts one after another. */
function zola_builder_part_motion( array $atts, int $index ): array {
	$part = array_filter( array_intersect_key( $atts, array_flip( array( 'animation', 'animation_play', 'animation_far', 'animation_time', 'animation_ease' ) ) ), 'strlen' );
	// The wait stops growing, so the last of many parts still comes soon.
	return $part + array( 'animation_delay' => (string) ( (int) $atts['animation_delay'] + min( $index, 12 ) * (int) $atts['animation_step'] ) );
}

/** Play it on parts that are not elements of their own, such as the pictures of a Gallery: every tag with the class. */
function zola_builder_animate_parts( string $html, array $atts, string $part ): string {
	$tags  = new WP_HTML_Tag_Processor( $html );
	$index = 0;
	while ( $tags->next_tag( array( 'class_name' => $part ) ) ) {
		$motion = zola_builder_motion( zola_builder_part_motion( $atts, $index++ ) );
		array_map( array( $tags, 'add_class' ), $motion['class'] );
		zola_builder_add_style( $tags, $motion['style'] );
	}
	return $tags->get_updated_html();
}
