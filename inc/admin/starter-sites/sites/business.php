<?php
/**
 * Starter site: a company that builds, or gives any other service.
 * Read by zola_starter_sites() each time, so the words are in the language
 * asked for. What each part means is told there.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'       => __( 'Business', 'zola' ),
	'description' => __( 'For a company or a service: what you do, work you have done, and an easy way to ask for a price.', 'zola' ),
	'look'        => array( 'zola_accent_color' => '#0f766e', 'zola_secondary_color' => '#b45309', 'zola_ink_color' => '#16302e', 'zola_button_radius' => 8 ),
	'parts'       => array(
		'header' => array( 'header-top-bar' ),
		'footer' => array( 'footer-columns', 'links' => array( 'about', 'work', '', 'blog', 'services', '', '', 'contact', '', '' ) ),
		'404'    => array( '404-picture' ),
	),
	'menu'        => array(
		array( 'home' ),
		array( 'services', 'mega' => array( 'mega-cards', 'links' => array( 'services', 'services', 'services', 'services', 'services', 'contact' ) ) ),
		array( 'work' ),
		array( 'about' ),
		array( 'blog' ),
		array( 'contact' ),
	),
	'pages'       => array(
		'home'     => array( 'title' => __( 'Home', 'zola' ), 'front' => true, 'sections' => array(
			array( 'hero', 'words' => array( __( 'Homes and shops, built to last', 'zola' ), __( 'We draw it, build it and look after it, so you can get on with everything else.', 'zola' ), null, __( 'Ask for a price', 'zola' ) ), 'pictures' => array( 'city' ), 'links' => array( 'services' ) ),
			array( 'features', 'icons' => array( 'calendar-event', 'receipt', 'headset' ), 'words' => array(
				null, __( 'Most of our work comes from a friend of somebody we worked for.', 'zola' ),
				__( 'A date that holds', 'zola' ), __( 'We say when we finish, and then we do.', 'zola' ),
				__( 'One price, in writing', 'zola' ), __( 'What we agree on is what you pay.', 'zola' ),
			) ),
			array( 'image-text', 'links' => array( 'about' ) ),
			array( 'steps-cards' ),
			array( 'stats-color' ),
			array( 'testimonials' ),
			array( 'latest-posts', 'links' => array( 'blog' ) ),
			array( 'cta' ),
		) ),
		'services' => array( 'title' => __( 'Services', 'zola' ), 'sections' => array(
			array( 'hero-title' ),
			array( 'text-tabs', 'words' => array( null, null, null, null, __( 'Plan with us', 'zola' ), null, null, null, __( 'Build with us', 'zola' ), null, null, null, __( 'Ask about care', 'zola' ) ) ),
			array( 'cta-split', 'links' => array( 'work', 'work' ) ),
			array( 'faq-side' ),
		) ),
		'work'     => array( 'title' => __( 'Our work', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Our work', 'zola' ), __( 'A few of the jobs we are proud of, and what people say about them.', 'zola' ) ) ),
			array( 'gallery-work', 'links' => array( '', '', '', '', '', '' ) ),
			array( 'testimonials-one' ),
			array( 'cta-picture', 'pictures' => array( 'hills' ) ),
		) ),
		'about'    => array( 'title' => __( 'About us', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'About us', 'zola' ), __( 'Twenty-four people, four vans and one rule: do it properly.', 'zola' ) ) ),
			array( 'text-two' ),
			array( 'text-timeline' ),
			array( 'team' ),
			array( 'cta' ),
		) ),
		'blog'     => array( 'title' => __( 'Blog', 'zola' ), 'posts' => true ),
		'contact'  => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Contact', 'zola' ), __( 'Call, write or come by. The coffee is on from nine.', 'zola' ) ) ),
			array( 'contact' ),
		) ),
	),
	'posts'       => array( 'wood', 'corner', 'plants' ),
);
