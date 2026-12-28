<?php
/**
 * Zola Builder designs: numbers worth showing.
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
$intro = 'zola_builder_part_intro';

$all   = array(
	array( '250', '+', __( 'Projects finished', 'zola' ) ),
	array( '98', '%', __( 'Happy customers', 'zola' ) ),
	array( '12', '', __( 'Years of experience', 'zola' ) ),
	array( '24', '', __( 'People on the team', 'zola' ) ),
);
$count = static fn( array $item, string $align = 'center' ): array => $el( 'counter', array( 'number' => $item[0], 'suffix' => $item[1], 'align' => $align ), $item[2] );

return array(
	'stats'       => array(
		'title' => __( 'Three in a row', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4' ), array(
			$cols( array_map( static fn( array $item ): array => array( $count( $item ) ), array_slice( $all, 0, 3 ) ), array(), array( 'span_t' => '4' ) ),
		) ),
	),
	'stats-color' => array(
		'title' => __( 'Four on the main color', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:accent', 'padding' => '64px' ), array(
			$cols( array_map( static fn( array $item ): array => array( $count( $item ) ), $all ), array(), array( 'span_m' => '6' ) ),
		) ),
	),
	'stats-text'  => array(
		'title' => __( 'Numbers beside words', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				$intro( __( 'Small team, steady hands', 'zola' ), __( 'We take on few jobs at a time, so each of them gets the attention it needs.', 'zola' ), '', 'left' ),
				array( $el( 'grid', array( 'columns' => '2', 'columns_m' => '2', 'gap' => '20px' ), array_map( static fn( array $item ): array => $el( 'card', array( 'bg' => 'global:accent/8', 'radius' => '16px', 'padding' => '28px', 'padding_m' => '18px' ), array( $count( $item, 'left' ) ) ), $all ) ) ),
			), array( 'gap' => '64px', 'gap_m' => '16px', 'valign' => 'center' ) ),
		) ),
	),
	'stats-bars'  => array(
		'title' => __( 'Bars that fill', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array( $el( 'image', array( 'id' => 'art:desk', 'alt' => __( 'A desk with a laptop, a lamp and a plant', 'zola' ), 'radius' => '16px' ) ) ),
				array_merge(
					$intro( __( 'What we spend our days on', 'zola' ), '', '', 'left' ),
					array_map( static fn( array $bar ): array => $el( 'progress', array( 'label' => $bar[0], 'value' => $bar[1], 'mb' => '20px' ) ), array(
						array( __( 'Listening', 'zola' ), '90' ),
						array( __( 'Building', 'zola' ), '75' ),
						array( __( 'Testing', 'zola' ), '60' ),
					) )
				),
			), array( 'gap' => '64px', 'gap_m' => '32px', 'valign' => 'center' ) ),
		) ),
	),
);
