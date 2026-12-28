<?php
/**
 * Starter site: a café or a restaurant.
 * Read by zola_starter_sites() each time, so the words are in the language
 * asked for. What each part means is told there.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'       => __( 'Café or restaurant', 'zola' ),
	'description' => __( 'For a place where people eat and drink: the menu with prices, opening hours, and how to find you.', 'zola' ),
	'look'        => array( 'zola_accent_color' => '#8a4b2a', 'zola_secondary_color' => '#2f6f73', 'zola_ink_color' => '#2b1d14', 'zola_headline_color' => '#2b1d14', 'zola_paper_color' => '#fffaf3', 'zola_divider_color' => '#e8dccb', 'zola_typography_headlines_font_family' => 'georgia', 'zola_button_radius' => 40 ),
	'parts'       => array(
		'header' => array( 'header-floating', 'words' => array( __( 'Book a table', 'zola' ) ) ),
		'footer' => array( 'footer-center', 'words' => array( null, null, __( 'Menu', 'zola' ) ), 'links' => array( 'about', 'menu', '', 'contact' ) ),
		'404'    => array( '404-picture', 'pictures' => array( 'cafe' ) ),
	),
	'menu'        => array( array( 'home' ), array( 'menu' ), array( 'about' ), array( 'contact' ) ),
	'pages'       => array(
		'home'    => array( 'title' => __( 'Home', 'zola' ), 'front' => true, 'sections' => array(
			array( 'hero', 'words' => array( __( 'Coffee worth getting up for', 'zola' ), __( 'Open from seven, on the corner of Garden Road.', 'zola' ), __( 'See the menu', 'zola' ), __( 'Book a table', 'zola' ) ), 'pictures' => array( 'cafe' ), 'links' => array( 'menu' ) ),
			array( 'image-text', 'words' => array( __( 'Fresh bread and fruit on a table', 'zola' ), __( 'Made here, every morning', 'zola' ), __( 'The first of us comes in at four to light the oven. By seven the bread is out, and so is the cat.', 'zola' ), __( 'Our beans come from three farms in the north. We know the farmers, and they know how we like it.', 'zola' ), __( 'Read our story', 'zola' ) ), 'pictures' => array( 'food' ), 'links' => array( 'about' ) ),
			array( 'pricing-list', 'set' => array( 'section' => array( 'bg' => 'global:ink/4' ) ) ),
			array( 'testimonials-one', 'words' => array( null, __( 'I came in out of the rain three years ago. I have been here every morning since, whatever the weather.', 'zola' ), __( 'Malee S., the table by the window', 'zola' ) ), 'pictures' => array( 'person-1' ) ),
			array( 'gallery-slider' ),
			array( 'contact-map', 'words' => array( null, __( 'Come early for the window seats. Bicycles can be left in the yard.', 'zola' ), null, null, null, __( 'Every day 7:00–18:00, closed on Mondays', 'zola' ) ) ),
		) ),
		'menu'    => array( 'title' => __( 'Menu', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Menu', 'zola' ), __( 'Short on purpose. When something runs out, it runs out.', 'zola' ) ) ),
			array( 'pricing-list', 'words' => array( __( 'All day', 'zola' ) ) ),
			array( 'pricing-list', 'set' => array( 'section' => array( 'bg' => 'global:ink/4' ) ), 'words' => array(
				__( 'From eleven', 'zola' ), __( 'Ask what the soup is. It depends on the market.', 'zola' ),
				__( 'Lunch', 'zola' ),
				__( 'Soup of the day', 'zola' ), __( 'With bread from this morning', 'zola' ),
				__( 'Green papaya salad', 'zola' ), __( 'As hot as you dare', 'zola' ),
				__( 'Rice with basil and egg', 'zola' ), __( 'The one everybody has', 'zola' ),
				__( 'Something sweet', 'zola' ),
				__( 'Lemon cake', 'zola' ), __( 'Our grandmother’s, with less sugar', 'zola' ),
				__( 'Coconut ice cream', 'zola' ), __( 'Two scoops, with peanuts', 'zola' ),
				__( 'Mango and sticky rice', 'zola' ), __( 'From March until the mangoes are gone', 'zola' ),
			) ),
		) ),
		'about'   => array( 'title' => __( 'About us', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'About us', 'zola' ), __( 'Two sisters, one oven and forty chairs, none of them alike.', 'zola' ) ) ),
			array( 'text-two', 'words' => array( __( 'We wanted a place to stay a while', 'zola' ), __( 'So we opened one. No loud music, no hurry, and nobody takes your cup before you have finished.', 'zola' ), __( 'You are welcome to come with a book, a baby or a dog.', 'zola' ) ) ),
			array( 'gallery' ),
			array( 'text-quote', 'words' => array( __( 'If you have been here twice, you have been here often.', 'zola' ), __( 'Written on the wall behind the counter', 'zola' ) ) ),
		) ),
		'contact' => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Book a table', 'zola' ), __( 'Tell us the day, the time and how many you are. We write back within the hour.', 'zola' ) ) ),
			array( 'contact', 'words' => array( null, __( 'More than eight people? Call us, and we push the tables together.', 'zola' ), null, __( '02 123 4567, every day but Monday', 'zola' ) ) ),
		) ),
	),
);
