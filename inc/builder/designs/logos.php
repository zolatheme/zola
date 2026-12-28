<?php
/**
 * Zola Builder designs: partners and customers.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$el    = 'zola_builder_part';

$marks = array_map( static fn( int $n ): array => $el( 'logo', array( 'image' => 'art:mark-' . $n, 'height' => '36px', 'height_m' => '28px' ) ), range( 1, 5 ) );

return array(
	'logos'      => array(
		'title' => __( 'In a row', 'zola' ),
		'tree'  => $el( 'section', array( 'padding' => '56px' ), array(
			$el( 'paragraph', array( 'align' => 'center', 'size' => '15px', 'mb' => '28px' ), __( 'We are proud to work with', 'zola' ) ),
			$el( 'flex', array( 'justify' => 'space-between', 'justify_m' => 'center', 'gap' => '32px' ), $marks ),
		) ),
	),
	'logos-move' => array(
		'title' => __( 'Passing by', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4', 'padding' => '40px', 'width' => 'full' ), array(
			$el( 'marquee', array( 'gap' => '72px' ), $marks ),
		) ),
	),
);
