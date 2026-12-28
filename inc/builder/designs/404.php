<?php
/**
 * Zola Builder designs: the page for an address that does not exist.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$el    = 'zola_builder_part';
$text  = 'zola_builder_part_text';

$home = $el( 'button', array( 'link' => home_url( '/' ), 'align' => 'center' ), __( 'Go to the homepage', 'zola' ) );

return array(
	'404-search'  => array(
		'title' => __( 'With a search box', 'zola' ),
		'tree'  => $el( 'section', array( 'width' => 'content', 'padding' => '120px', 'padding_m' => '72px' ), array(
			$el( 'paragraph', array( 'align' => 'center', 'font' => 'heading', 'weight' => '800', 'size' => '96px', 'color' => 'global:accent', 'leading' => '1', 'mb' => '12px' ), '404' ),
			$el( 'heading', array( 'level' => '1', 'align' => 'center' ), __( 'This page could not be found', 'zola' ) ),
			$text( __( 'It may have moved. Try a search, or go back to the homepage.', 'zola' ), array( 'align' => 'center' ) ),
			$el( 'flex', array( 'justify' => 'center', 'mb' => '20px' ), array( $el( 'search_form' ) ) ),
			$home,
		) ),
	),
	'404-picture' => array(
		'title' => __( 'With a picture', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'color' => '#ffffff', 'bg_image' => 'art:hills', 'overlay' => 'global:ink', 'overlay_opacity' => '55', 'min_height' => '70vh', 'padding' => '96px', 'width' => 'content' ), array(
			$el( 'heading', array( 'level' => '1', 'align' => 'center', 'size' => '56px', 'size_m' => '36px' ), __( 'You have walked off the path', 'zola' ) ),
			$text( __( 'Nothing grows here. The way back is easy to find.', 'zola' ), array( 'align' => 'center', 'size' => '18px', 'mb' => '28px' ) ),
			$home,
		) ),
	),
);
