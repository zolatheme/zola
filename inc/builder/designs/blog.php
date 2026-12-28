<?php
/**
 * Zola Builder designs: the latest posts.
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

return array(
	'latest-posts'  => array(
		'title' => __( 'Three cards', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$el( 'section_title', array( 'style' => 'plain', 'link' => '#', 'link_text' => __( 'All posts', 'zola' ), 'mb' => '28px' ), __( 'Latest from the blog', 'zola' ) ),
			$el( 'posts', array( 'count' => '3', 'columns' => '3', 'pagination' => 'none' ) ),
		) ),
	),
	'posts-list'    => array(
		'title' => __( 'A list beside a heading', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '4', 'span_t' => '12' ), 'in' => $intro( __( 'Notes from the workshop', 'zola' ), __( 'What we are making, and what we got wrong along the way.', 'zola' ), '', 'left' ) ),
				array( 'atts' => array( 'span' => '8', 'span_t' => '12' ), 'in' => array( $el( 'posts', array( 'count' => '3', 'columns' => '1', 'layout' => 'list' ) ) ) ),
			), array( 'gap' => '56px', 'gap_m' => '16px' ) ),
		) ),
	),
	'posts-covers'  => array(
		'title' => __( 'Large pictures that slide', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'Worth reading', 'zola' ) ),
			array( $el( 'posts', array( 'count' => '6', 'columns' => '3', 'layout' => 'cover', 'slides' => '1', 'arrows_place' => 'under' ) ) )
		) ),
	),
);
