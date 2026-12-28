<?php
/**
 * Zola Builder designs: what opens over a page.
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

return array(
	'popup-letter' => array(
		'title' => __( 'Ask for an email address', 'zola' ),
		'tree'  => $el( 'section', array( 'padding' => '0px', 'width' => 'full' ), array(
			$el( 'icon', array( 'icon' => 'mail-opened', 'size' => '40px', 'color' => 'global:accent', 'align' => 'center', 'mb' => '12px' ) ),
			$el( 'heading', array( 'align' => 'center', 'size' => '28px', 'mb' => '8px' ), /* xgettext:no-php-format */ __( '10% off your first order', 'zola' ) ),
			$text( __( 'Sign up for our monthly letter and we will send you the code.', 'zola' ), array( 'align' => 'center', 'mb' => '20px' ) ),
			$el( 'form', array( 'title' => __( 'Newsletter', 'zola' ), 'ask_name' => 'none', 'message' => 'none', 'columns' => 'stack', 'button' => __( 'Send me the code', 'zola' ) ) ),
		) ),
	),
	'popup-offer'  => array(
		'title' => __( 'An offer with a picture', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'color' => '#ffffff', 'bg_image' => 'art:plants', 'overlay' => '#000000', 'overlay_opacity' => '60', 'padding' => '72px', 'padding_m' => '56px', 'width' => 'full' ), array(
			$el( 'heading', array( 'align' => 'center', 'size' => '40px', 'size_m' => '30px', 'mb' => '8px' ), __( 'Spring is on sale', 'zola' ) ),
			$text( __( 'Up to half price until Sunday.', 'zola' ), array( 'align' => 'center', 'mb' => '24px' ) ),
			$el( 'button', array( 'link' => '#', 'align' => 'center', 'size' => 'large', 'bg' => '#ffffff' ), __( 'See the sale', 'zola' ) ),
		) ),
	),
	'popup-note'   => array(
		'title' => __( 'A short note', 'zola' ),
		'tree'  => $el( 'section', array( 'padding' => '0px', 'width' => 'full' ), array(
			$el( 'heading', array( 'size' => '24px', 'mb' => '8px' ), __( 'Closed for the holidays', 'zola' ) ),
			$text( __( 'We are away from 30 December to 2 January. Orders leave again on the 3rd.', 'zola' ) ),
		) ),
	),
);
