<?php
/**
 * Starter site: an app or a service people use online.
 * Read by zola_starter_sites() each time, so the words are in the language
 * asked for. What each part means is told there.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'       => __( 'App or online service', 'zola' ),
	'description' => __( 'For software and services people sign up for: what it does, what it costs, and what is new.', 'zola' ),
	'look'        => array( 'zola_accent_color' => '#4f46e5', 'zola_secondary_color' => '#0e7490', 'zola_ink_color' => '#1e1b4b', 'zola_headline_color' => '#1e1b4b', 'zola_button_radius' => 10 ),
	'parts'       => array(
		'header' => array( 'header-classic', 'words' => array( __( 'Try it free', 'zola' ) ) ),
		'footer' => array(
			'footer-light',
			'words' => array( null, __( 'What is new, what is next, and how others use it.', 'zola' ), null, __( 'The app', 'zola' ), __( 'Features', 'zola' ), __( 'Prices', 'zola' ), __( 'What is new', 'zola' ) ),
			'links' => array( 'features', 'prices', 'blog', '', 'prices', '', '', 'contact', '', '' ),
		),
		'404'    => array( '404-search' ),
	),
	'menu'        => array(
		array( 'home' ),
		array( 'features', 'mega' => array(
			'mega-cards',
			'icons' => array( 'chart-bar', 'shopping-cart', 'users', 'calendar', 'device-mobile', 'headset' ),
			'words' => array(
				__( 'Reports', 'zola' ), __( 'Your numbers, up to date', 'zola' ),
				__( 'Orders', 'zola' ), __( 'From every place you sell', 'zola' ),
				__( 'Customers', 'zola' ), __( 'Who they are and what they like', 'zola' ),
				__( 'Calendar', 'zola' ), __( 'Who does what, and when', 'zola' ),
				__( 'On your phone', 'zola' ), __( 'All of it, in your pocket', 'zola' ),
			),
			'links' => array( 'features', 'features', 'features', 'features', 'features' ),
		) ),
		array( 'prices' ),
		array( 'blog', 'tag' => __( 'New', 'zola' ) ),
		array( 'contact' ),
	),
	'pages'       => array(
		'home'     => array( 'title' => __( 'Home', 'zola' ), 'front' => true, 'sections' => array(
			array( 'hero-screen', 'links' => array( 'prices' ) ),
			array( 'logos-move' ),
			array( 'features-image' ),
			array( 'features-mixed' ),
			array( 'testimonials', 'words' => array(
				null, null,
				null, __( 'Café owner', 'zola' ), __( 'I used to count the till until midnight. Now I look at my phone and go home.', 'zola' ),
				null, null, __( 'We were up and running before lunch, and I am not good with computers.', 'zola' ),
				null, null, __( 'Every question I had was answered by the same friendly person.', 'zola' ),
			) ),
			array( 'cta', 'words' => array( __( 'See it with your own numbers', 'zola' ), __( 'Try it free', 'zola' ), __( 'Thirty days, everything included, no card needed.', 'zola' ) ), 'links' => array( 'prices' ) ),
		) ),
		'features' => array( 'title' => __( 'Features', 'zola' ), 'sections' => array(
			array( 'hero-title', 'set' => array( 'section' => array( 'bg' => '' ) ), 'words' => array( __( 'Features', 'zola' ), __( 'Everything in one place, and nothing in your way.', 'zola' ) ) ),
			array( 'features-cards' ),
			array( 'text-image', 'words' => array( __( 'Your day on one page', 'zola' ), __( 'Open it in the morning and you know what sold, what is running out and who is waiting for an answer.', 'zola' ), null, null, null, __( 'A screen with charts and a list of orders', 'zola' ) ), 'pictures' => array( 'screen' ) ),
			array( 'steps-numbers', 'words' => array(
				__( 'Start this afternoon', 'zola' ),
				__( 'Sign up', 'zola' ), __( 'A name and an email address are enough.', 'zola' ),
				__( 'Bring your things', 'zola' ), __( 'Your products and customers come over from a spreadsheet.', 'zola' ),
				__( 'Sell', 'zola' ), __( 'The first order is usually in before evening.', 'zola' ),
			) ),
			array( 'cta', 'words' => array( null, __( 'See the prices', 'zola' ), __( 'Every plan has all the features. You only pay for size.', 'zola' ) ), 'links' => array( 'prices' ) ),
		) ),
		'prices'   => array( 'title' => __( 'Prices', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Prices', 'zola' ), __( 'The first month is on us.', 'zola' ) ) ),
			array( 'pricing-switch' ),
			array( 'faq', 'words' => array(
				null,
				__( 'What happens after the free month?', 'zola' ), __( 'You choose a plan, or you do nothing and your account goes to sleep. We never charge you by surprise.', 'zola' ),
				__( 'Can I change my plan?', 'zola' ), __( 'At any time, up or down. You pay the difference for the days that are left.', 'zola' ),
				__( 'Whose data is it?', 'zola' ), __( 'Yours. You can download all of it whenever you like, and when you leave we delete our copy.', 'zola' ),
				__( 'Do you help me to get started?', 'zola' ), __( 'Yes, by phone or on your screen, for as long as it takes.', 'zola' ),
			) ),
		) ),
		'blog'     => array( 'title' => __( 'Blog', 'zola' ), 'posts' => true ),
		'contact'  => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Contact', 'zola' ), __( 'Ask for a demo, or ask us anything else.', 'zola' ) ) ),
			array( 'contact' ),
		) ),
	),
	'posts'       => array( 'meetings', 'desk', 'corner' ),
);
