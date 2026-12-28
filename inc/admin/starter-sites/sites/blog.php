<?php
/**
 * Starter site: a blog or a small magazine.
 * Read by zola_starter_sites() each time, so the words are in the language
 * asked for. What each part means is told there.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'       => __( 'Blog or magazine', 'zola' ),
	'description' => __( 'For people who write: large pictures, a page to read in peace, and a letter to sign up for.', 'zola' ),
	'look'        => array( 'zola_accent_color' => '#a3243b', 'zola_secondary_color' => '#1f3b47', 'zola_ink_color' => '#1f2937', 'zola_typography_headlines_font_family' => 'georgia', 'zola_button_radius' => 4, 'zola_content_width' => 700 ),
	'parts'       => array(
		'header' => array( 'header-stacked' ),
		'footer' => array(
			'footer-light',
			'words' => array( null, __( 'The best of the month, and one thing that is only in the letter.', 'zola' ), null, __( 'Read on', 'zola' ), null, __( 'All stories', 'zola' ) ),
			'links' => array( 'about', 'blog', '', '', '', '', '', 'contact', '', '' ),
		),
		'404'    => array( '404-search' ),
	),
	'menu'        => array( array( 'home' ), array( 'blog' ), array( 'about' ), array( 'contact' ) ),
	'pages'       => array(
		'home'    => array( 'title' => __( 'Home', 'zola' ), 'front' => true, 'header' => 'solid', 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Notes on food, places and making things', 'zola' ), __( 'A new story every Thursday, since 2017.', 'zola' ) ) ),
			array( 'posts-covers', 'words' => array( __( 'New this month', 'zola' ) ), 'set' => array( 'posts' => array( 'count' => '5' ) ) ),
			array( 'cta-newsletter' ),
			array( 'latest-posts', 'words' => array( __( 'All stories', 'zola' ), __( 'You may have missed', 'zola' ) ), 'links' => array( 'blog' ), 'set' => array( 'posts' => array( 'skip' => '5', 'count' => '3', 'columns' => '3', 'pagination' => 'none' ) ) ),
		) ),
		'blog'    => array( 'title' => __( 'All stories', 'zola' ), 'posts' => true ),
		'about'   => array( 'title' => __( 'About', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'About', 'zola' ), __( 'One person, a camera and a kitchen table.', 'zola' ) ) ),
			array( 'image-text', 'words' => array( __( 'A desk with a laptop, a lamp and a plant', 'zola' ), __( 'Hello, I am Nicha', 'zola' ), __( 'I write about what I cook, where I go and what I break. It began as letters to my sister, who moved away.', 'zola' ), __( 'She still reads it. Now some eight thousand others do too.', 'zola' ), __( 'Read the stories', 'zola' ) ), 'pictures' => array( 'desk' ), 'links' => array( 'blog' ) ),
			array( 'text-quote', 'words' => array( __( 'Write as if one person will read it, and mean it.', 'zola' ), __( 'My sister, on the phone', 'zola' ) ) ),
		) ),
		'contact' => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Write to me', 'zola' ), __( 'I read everything, and answer most of it on Sundays.', 'zola' ) ) ),
			array( 'contact', 'words' => array( __( 'A story, a place, a recipe?', 'zola' ), __( 'If it is good, it may end up here, with your name on it.', 'zola' ) ) ),
		) ),
	),
	'posts'       => array( 'walk', 'bread', 'sea', 'corner', 'wood', 'plants', 'desk', 'meetings' ),
);
