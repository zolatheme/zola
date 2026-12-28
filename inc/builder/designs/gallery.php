<?php
/**
 * Zola Builder designs: pictures and pieces of work.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$el    = 'zola_builder_part';
$intro = 'zola_builder_part_intro';

$work = array(
	array( 'room', __( 'A calm living room', 'zola' ), __( 'Homes', 'zola' ) ),
	array( 'cafe', __( 'The corner café', 'zola' ), __( 'Shops', 'zola' ) ),
	array( 'city', __( 'Offices on the tenth floor', 'zola' ), __( 'Offices', 'zola' ) ),
	array( 'plants', __( 'A garden indoors', 'zola' ), __( 'Homes', 'zola' ) ),
	array( 'workshop', __( 'A workshop for six', 'zola' ), __( 'Offices', 'zola' ) ),
	array( 'food', __( 'A kitchen you can see', 'zola' ), __( 'Shops', 'zola' ) ),
);

return array(
	'gallery'        => array(
		'title' => __( 'Pictures that open larger', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'A look around', 'zola' ) ),
			array( $el( 'gallery', array( 'ids' => implode( ',', array_map( static fn( array $one ): string => 'art:' . $one[0], $work ) ), 'columns' => '3', 'columns_m' => '2', 'gap' => '12px', 'ratio' => '4/3', 'radius' => '12px', 'lightbox' => '1' ) ) )
		) ),
	),
	'gallery-mosaic' => array(
		'title' => __( 'One large, two small, with words', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$el( 'banner_grid', array( 'layout' => '2-1', 'height' => '560px' ), array_map( static fn( array $one ): array => $el( 'banner', array( 'image' => 'art:' . $one[0], 'color' => '#ffffff', 'overlay' => '#000000', 'overlay_opacity' => '40', 'radius' => '16px', 'position' => 'bottom-left', 'hover' => 'zoom', 'link' => '#', 'link_label' => $one[1] ), array(
				$el( 'paragraph', array( 'size' => '14px', 'mb' => '4px' ), $one[2] ),
				$el( 'heading', array( 'level' => '3', 'mb' => '0px' ), $one[1] ),
			) ), array_slice( $work, 0, 3 ) ) ),
		) ),
	),
	'gallery-work'   => array(
		'title' => __( 'Pieces of work, with names', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'Recent work', 'zola' ), __( 'Six jobs from the last twelve months.', 'zola' ), '', 'left' ),
			array( $el( 'grid', array( 'columns' => '3', 'columns_t' => '2', 'columns_m' => '1', 'gap' => '32px' ), array_map( static fn( array $one ): array => $el( 'card', array( 'padding' => '0px', 'link' => '#', 'link_label' => $one[1] ), array(
				$el( 'image', array( 'id' => 'art:' . $one[0], 'alt' => '', 'ratio' => '4/3', 'radius' => '14px', 'effect' => 'zoom', 'mb' => '14px' ) ),
				$el( 'heading', array( 'level' => '3', 'size' => '20px', 'mb' => '2px' ), $one[1] ),
				$el( 'paragraph', array( 'size' => '15px' ), $one[2] ),
			) ), $work ) ) )
		) ),
	),
	'gallery-slider' => array(
		'title' => __( 'Pictures that pass by', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'width' => 'full', 'padding' => '64px' ), array(
			$el( 'gallery', array( 'ids' => implode( ',', array_map( static fn( array $one ): string => 'art:' . $one[0], array_reverse( $work ) ) ), 'columns' => '3', 'columns_m' => '1', 'gap' => '16px', 'ratio' => '4/3', 'radius' => '14px', 'slides' => '1', 'autoplay' => '1', 'dots_color' => '#ffffff', 'arrows_show' => 'hover' ) ),
		) ),
	),
);
