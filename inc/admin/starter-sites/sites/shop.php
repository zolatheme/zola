<?php
/**
 * Starter site: a shop for the home.
 * Read by zola_starter_sites() each time, so the words are in the language
 * asked for. What each part means is told there.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'       => __( 'Shop', 'zola' ),
	'description' => __( 'For an online shop: products and categories to begin with, a sale, and answers about delivery and returns.', 'zola' ),
	'needs'       => 'shop',
	'look'        => array( 'zola_accent_color' => '#a03e1a', 'zola_secondary_color' => '#2f6f73', 'zola_ink_color' => '#25323e', 'zola_button_radius' => 6 ),
	'parts'       => array(
		'header' => array( 'header-search' ),
		'footer' => array(
			'footer-columns',
			'words' => array( __( 'Good things for the home, chosen one by one.', 'zola' ), null, null, __( 'All products', 'zola' ), __( 'My account', 'zola' ) ),
			'links' => array( 'about', 'shop', 'myaccount', '', 'help', 'help', 'help', 'contact', '', '' ),
		),
		'404'    => array( '404-search' ),
	),
	'menu'        => array(
		array( 'home' ),
		array( 'shop', 'title' => __( 'Shop', 'zola' ), 'tag' => __( 'Sale', 'zola' ), 'mega' => array(
			'mega-picture',
			'words' => array(
				__( 'By room', 'zola' ), null, __( 'Living room', 'zola' ), __( 'Kitchen', 'zola' ), __( 'Furniture', 'zola' ), __( 'On the go', 'zola' ),
				__( 'Good to know', 'zola' ), __( 'All products', 'zola' ), __( 'Delivery and returns', 'zola' ), __( 'My account', 'zola' ), __( 'Your cart', 'zola' ),
			),
			'links' => array( 'category:' . __( 'Living room', 'zola' ), 'category:' . __( 'Kitchen', 'zola' ), 'category:' . __( 'Furniture', 'zola' ), 'category:' . __( 'On the go', 'zola' ), 'shop', 'help', 'myaccount', 'cart', 'shop' ),
		) ),
		array( 'about' ),
		array( 'help' ),
		array( 'contact' ),
	),
	'pages'       => array(
		'home'    => array( 'title' => __( 'Home', 'zola' ), 'front' => true, 'header' => 'solid', 'sections' => array(
			array( 'hero-slides', 'links' => array( 'shop', 'shop' ) ),
			array( 'products-categories' ),
			array( 'new-products' ),
			array( 'features-dark', 'icons' => array( 'truck-delivery', 'arrow-back-up', 'credit-card', 'headset' ), 'words' => array(
				__( 'Free delivery', 'zola' ), __( 'On orders over 1,000 baht.', 'zola' ),
				__( 'Thirty days to return', 'zola' ), __( 'Changed your mind? Send it back.', 'zola' ),
				__( 'Pay as you like', 'zola' ), __( 'By card, by QR code or at your door.', 'zola' ),
				__( 'People who answer', 'zola' ), __( 'Every weekday, by phone or in writing.', 'zola' ),
			) ),
			array( 'products-sale' ),
			array( 'testimonials-slider', 'words' => array(
				__( 'What people say', 'zola' ),
				null, __( 'Bought a chair', 'zola' ), __( 'Even nicer than in the picture, and it arrived two days early.', 'zola' ),
				null, __( 'Bought two lamps', 'zola' ), __( 'One came with a scratch. A new one was here the next morning, no questions asked.', 'zola' ),
				null, __( 'Bought a basket', 'zola' ), __( 'My plants look better in it than I do in my best dress.', 'zola' ),
				null, __( 'Bought six mugs', 'zola' ), __( 'Three moves and two grandchildren later, I still have all six.', 'zola' ),
			) ),
			array( 'cta-newsletter' ),
		) ),
		'about'   => array( 'title' => __( 'About us', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'About us', 'zola' ), __( 'A small shop that only sells what we have at home ourselves.', 'zola' ) ) ),
			array( 'image-text', 'words' => array( null, null, null, null, __( 'See the shop', 'zola' ) ), 'links' => array( 'shop' ) ),
			array( 'team' ),
		) ),
		'help'    => array( 'title' => __( 'Help', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Help', 'zola' ), __( 'Delivery, returns and everything in between.', 'zola' ) ) ),
			array( 'faq-side', 'set' => array( 'section' => array( 'bg' => '' ) ), 'words' => array(
				null, null, null,
				__( 'When will my order arrive?', 'zola' ), __( 'Two to four working days after you order. You get a message with a number to follow it.', 'zola' ),
				__( 'What does delivery cost?', 'zola' ), __( '50 baht, and nothing at all when you order for more than 1,000.', 'zola' ),
				__( 'How do I send something back?', 'zola' ), __( 'Write to us within thirty days. We tell you where to send it, and you have your money back within a week.', 'zola' ),
				__( 'Can I pay at the door?', 'zola' ), __( 'Yes, anywhere in Thailand. Have the exact amount ready, and the driver will thank you.', 'zola' ),
			) ),
		) ),
		'contact' => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array(
			array( 'hero-title', 'words' => array( __( 'Contact', 'zola' ), __( 'A question about an order? Have its number at hand.', 'zola' ) ) ),
			array( 'contact' ),
		) ),
	),
	'products'    => array(
		array( 'title' => __( 'Lounge chair', 'zola' ), 'category' => __( 'Furniture', 'zola' ), 'picture' => 'chair', 'price' => 4900, 'text' => __( 'A low chair with a deep seat, for long books and short naps.', 'zola' ) ),
		array( 'title' => __( 'Bedside lamp', 'zola' ), 'category' => __( 'Furniture', 'zola' ), 'picture' => 'lamp', 'price' => 1490, 'sale' => 1190, 'text' => __( 'Warm light, a linen shade and a foot of solid oak.', 'zola' ) ),
		array( 'title' => __( 'Stoneware mug', 'zola' ), 'category' => __( 'Kitchen', 'zola' ), 'picture' => 'mug', 'price' => 290, 'text' => __( 'Thick enough to keep coffee warm to the last sip.', 'zola' ) ),
		array( 'title' => __( 'Wall clock', 'zola' ), 'category' => __( 'Living room', 'zola' ), 'picture' => 'clock', 'price' => 990, 'sale' => 690, 'text' => __( 'Does not tick. Tells the time, and nothing else.', 'zola' ) ),
		array( 'title' => __( 'Striped cushion', 'zola' ), 'category' => __( 'Living room', 'zola' ), 'picture' => 'cushion', 'price' => 490, 'text' => __( 'Woven by hand. The cover comes off and goes in the wash.', 'zola' ) ),
		array( 'title' => __( 'Plant basket', 'zola' ), 'category' => __( 'Living room', 'zola' ), 'picture' => 'basket', 'price' => 650, 'sale' => 520, 'text' => __( 'Made of water hyacinth, with a lining that keeps the floor dry.', 'zola' ) ),
		array( 'title' => __( 'Canvas bag', 'zola' ), 'category' => __( 'On the go', 'zola' ), 'picture' => 'bag', 'price' => 890, 'text' => __( 'Holds a week of vegetables, or a weekend away.', 'zola' ) ),
		array( 'title' => __( 'Steel bottle', 'zola' ), 'category' => __( 'On the go', 'zola' ), 'picture' => 'bottle', 'price' => 590, 'text' => __( 'Cold for a day, hot for a night. Fits every cup holder.', 'zola' ) ),
	),
);
