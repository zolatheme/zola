<?php
/**
 * Zola Builder designs: how something works, step by step.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$el    = 'zola_builder_part';
$cols  = 'zola_builder_part_columns';
$text  = 'zola_builder_part_text';
$intro = 'zola_builder_part_intro';

$all = array(
	array( __( 'Tell us', 'zola' ), __( 'A short call about what you need and when.', 'zola' ), 'phone-call', 'cafe' ),
	array( __( 'Choose', 'zola' ), __( 'You get two or three ways to do it, each with a price.', 'zola' ), 'list-check', 'desk' ),
	array( __( 'Relax', 'zola' ), __( 'We do the work and call you when it is ready.', 'zola' ), 'mood-smile', 'room' ),
);

return array(
	'steps-numbers' => array(
		'title' => __( 'Large numbers', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'Three steps, that is all', 'zola' ) ),
			array( $cols( array_map( static fn( int $n, array $step ): array => array(
				$el( 'paragraph', array( 'font' => 'heading', 'weight' => '800', 'size' => '64px', 'color' => 'global:accent', 'leading' => '1', 'mb' => '12px' ), '0' . ( $n + 1 ) ),
				$el( 'heading', array( 'level' => '3', 'size' => '24px', 'mb' => '8px' ), $step[0] ),
				$text( $step[1] ),
			), array_keys( $all ), $all ), array( 'gap' => '48px', 'gap_m' => '32px' ) ) )
		) ),
	),
	'steps-cards'   => array(
		'title' => __( 'Cards with icons', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:accent/6' ), array_merge(
			$intro( __( 'How it works', 'zola' ), __( 'From the first call to the last screw in about two weeks.', 'zola' ) ),
			array( $cols( array_map( static fn( int $n, array $step ): array => array( 'atts' => array( 'bg' => 'global:paper', 'radius' => '16px', 'padding' => '32px', 'shadow' => 'soft' ), 'in' => array(
				/* translators: %d: the number of a step. */
				$el( 'badge', array( 'look' => 'soft', 'mb' => '20px' ), sprintf( __( 'Step %d', 'zola' ), $n + 1 ) ),
				$el( 'icon', array( 'icon' => $step[2], 'size' => '36px', 'color' => 'global:accent', 'mb' => '12px' ) ),
				$el( 'heading', array( 'level' => '3', 'size' => '22px', 'mb' => '8px' ), $step[0] ),
				$text( $step[1] ),
			) ), array_keys( $all ), $all ), array( 'gap' => '24px' ) ) )
		) ),
	),
	'steps-images'  => array(
		'title' => __( 'Steps with pictures', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'From an idea to a finished room', 'zola' ) ),
			array( $cols( array_map( static fn( int $n, array $step ): array => array(
				$el( 'image', array( 'id' => 'art:' . $step[3], 'alt' => '', 'ratio' => '4/3', 'radius' => '16px', 'mb' => '20px' ) ),
				$el( 'heading', array( 'level' => '3', 'size' => '22px', 'mb' => '8px' ), ( $n + 1 ) . '. ' . $step[0] ),
				$text( $step[1] ),
			), array_keys( $all ), $all ), array( 'gap' => '32px' ), array( 'span_t' => '4' ) ) )
		) ),
	),
);
