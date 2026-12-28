<?php
/**
 * Starter site: a small studio that shows its work.
 * Read by zola_starter_sites() each time, so the words are in the language
 * asked for. What each part means is told there.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'       => __( 'Studio or portfolio', 'zola' ),
	'description' => __( 'For designers, architects and photographers: large pictures, few words, and your work first.', 'zola' ),
	'look'        => array( 'zola_accent_color' => '#9a3412', 'zola_secondary_color' => '#1c1917', 'zola_ink_color' => '#1c1917', 'zola_headline_color' => '#1c1917', 'zola_typography_headlines_font_family' => 'georgia', 'zola_button_radius' => 0 ),
	'parts'       => array(
		'header' => array( 'header-minimal' ),
		'footer' => array( 'footer-contact', 'links' => array( '', '' ) ),
		'404'    => array( '404-picture' ),
	),
	'menu'        => array( array( 'home' ), array( 'work' ), array( 'studio' ), array( 'contact' ) ),
	'pages'       => array(
		'home'    => array( 'title' => __( 'Home', 'zola' ), 'front' => true, 'sections' => array(
			array( 'hero-tall', 'words' => array( __( 'We design quiet places', 'zola' ), __( 'A studio of four, for homes, shops and the things in them.', 'zola' ), __( 'See our work', 'zola' ) ), 'pictures' => array( 'cafe' ), 'links' => array( 'work' ) ),
			array( 'text-two' ),
			array( 'gallery-mosaic', 'links' => array( 'work', 'work', 'work' ) ),
			array( 'testimonials-one', 'pictures' => array( 'person-1' ) ),
			array( 'cta-picture', 'pictures' => array( 'plants' ) ),
		) ),
		'work'    => array( 'title' => __( 'Our work', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Our work', 'zola' ), __( 'Six places, made with the people who use them.', 'zola' ) ) ),
			array( 'gallery-work', 'words' => array( __( 'From the last twelve months', 'zola' ), __( 'Point at one to see it closer.', 'zola' ) ), 'links' => array( '', '', '', '', '', '' ) ),
			array( 'text-quote' ),
			array( 'cta' ),
		) ),
		'studio'  => array( 'title' => __( 'The studio', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'The studio', 'zola' ), __( 'Four people around one long table, since 2012.', 'zola' ) ) ),
			array( 'steps-images' ),
			array( 'team-cards' ),
			array( 'logos' ),
		) ),
		'contact' => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Say hello', 'zola' ), __( 'Tell us about your place. We answer within a day.', 'zola' ) ) ),
			array( 'contact' ),
		) ),
	),
);
