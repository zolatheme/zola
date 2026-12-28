<?php
/**
 * Zola Builder designs: the page visitors see while a site is being made.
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

$date = wp_date( 'Y-m-d\TH:i', time() + 30 * DAY_IN_SECONDS );

return array(
	'soon-count'   => array(
		'title' => __( 'Counting down', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'linear-gradient(135deg, global:ink 0%, global:accent 100%)', 'color' => '#ffffff', 'min_height' => '100vh', 'padding' => '64px', 'width' => 'content' ), array(
			$el( 'heading', array( 'level' => '1', 'align' => 'center', 'size' => '56px', 'size_m' => '36px', 'tracking' => '-0.02em' ), __( 'Something good is on its way', 'zola' ) ),
			$text( __( 'We open next month. Until then, you can write to us at hello@example.com.', 'zola' ), array( 'align' => 'center', 'size' => '18px', 'mb' => '32px' ) ),
			$el( 'countdown', array( 'date' => $date, 'align' => 'center' ) ),
		) ),
	),
	'soon-picture' => array(
		'title' => __( 'Beside a picture', 'zola' ),
		'tree'  => $el( 'section', array( 'min_height' => '100vh', 'padding' => '64px' ), array(
			$cols( array(
				array(
					$el( 'site_logo', array( 'mb' => '40px' ) ),
					$el( 'heading', array( 'level' => '1', 'size' => '48px', 'size_m' => '34px', 'tracking' => '-0.02em' ), __( 'We are painting the walls', 'zola' ) ),
					$text( __( 'The new site opens soon. Leave your email and you will hear it first.', 'zola' ), array( 'mb' => '20px' ) ),
					$el( 'form', array( 'title' => __( 'Tell me when it opens', 'zola' ), 'button' => __( 'Tell me when it opens', 'zola' ) ) + zola_form_one_line() ),
				),
				array( $el( 'image', array( 'id' => 'art:workshop', 'alt' => __( 'Tools on a wall above a workbench', 'zola' ), 'radius' => '20px' ) ) ),
			), array( 'gap' => '64px', 'gap_m' => '32px', 'valign' => 'center' ) ),
		) ),
	),
);
