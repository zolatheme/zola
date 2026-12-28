<?php
/**
 * Zola Builder designs: the next step.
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
$intro = 'zola_builder_part_intro';

return array(
	'cta'            => array(
		'title' => __( 'Words beside a button', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$el( 'cta', array( 'heading' => __( 'Ready to start?', 'zola' ), 'primary' => __( 'Contact us', 'zola' ), 'primary_link' => '#', 'bg' => 'global:ink' ), '<p>' . esc_html__( 'Tell us what you have in mind and we will call you back tomorrow.', 'zola' ) . '</p>' ),
		) ),
	),
	'cta-picture'    => array(
		'title' => __( 'Over a picture', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'color' => '#ffffff', 'bg_image' => 'art:city', 'overlay' => 'global:ink', 'overlay_opacity' => '70', 'padding' => '120px', 'padding_m' => '72px', 'width' => 'content' ), array(
			$el( 'heading', array( 'align' => 'center', 'size' => '48px', 'size_m' => '32px', 'tracking' => '-0.02em' ), __( 'Your next chapter starts with a call', 'zola' ) ),
			$text( __( 'Ten minutes is enough to know whether we are right for each other.', 'zola' ), array( 'align' => 'center', 'size' => '18px', 'mb' => '28px' ) ),
			$el( 'button', array( 'link' => '#', 'align' => 'center', 'size' => 'large', 'icon' => 'phone' ), __( 'Book a call', 'zola' ) ),
		) ),
	),
	'cta-split'      => array(
		'title' => __( 'Two choices side by side', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array_map( static fn( array $side ): array => array( 'atts' => array( 'bg' => $side[0], 'radius' => '20px', 'padding' => '48px', 'padding_m' => '28px' ), 'in' => array(
				$el( 'icon', array( 'icon' => $side[1], 'size' => '40px', 'color' => '#ffffff', 'mb' => '16px' ) ),
				$el( 'heading', array( 'level' => '2', 'size' => '30px', 'size_m' => '24px', 'mb' => '8px' ), $side[2] ),
				$text( $side[3], array( 'mb' => '20px' ) ),
				$el( 'button', array( 'link' => '#', 'style' => 'underline', 'icon' => 'arrow-right', 'icon_at' => 'after' ), $side[4] ),
			) ), array(
				array( 'global:accent', 'home', __( 'For your home', 'zola' ), __( 'One room or the whole house, at a pace that suits your family.', 'zola' ), __( 'See work for homes', 'zola' ) ),
				array( 'global:ink', 'building-store', __( 'For your shop', 'zola' ), __( 'Open sooner, with everything where your customers expect it.', 'zola' ), __( 'See work for shops', 'zola' ) ),
			) ), array( 'gap' => '20px' ) ),
		) ),
	),
	'cta-newsletter' => array(
		'title' => __( 'Ask for an email address', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:accent/8' ), array(
			$cols( array(
				$intro( __( 'One good letter a month', 'zola' ), __( 'What we made, what we learned, and a discount now and then.', 'zola' ), '', 'left' ),
				array( $el( 'form', array( 'title' => __( 'Newsletter', 'zola' ), 'message' => 'none', 'consent' => '1', 'agree' => __( 'I would like to get news by email.', 'zola' ), 'button' => __( 'Send me the letter', 'zola' ), 'thanks' => __( 'Thank you. The next letter is yours too.', 'zola' ) ) ) ),
			), array( 'gap' => '56px', 'gap_m' => '16px', 'valign' => 'center' ) ),
		) ),
	),
	'cta-letter' => array(
		'title' => __( 'An email address in one line', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'color' => '#ffffff', 'width' => 'content' ), array(
			...$intro( __( 'New work, once a month', 'zola' ), __( 'Leave your email and see it before everyone else.', 'zola' ) ),
			$el( 'form', array( 'title' => __( 'Newsletter', 'zola' ), 'button' => __( 'Sign up', 'zola' ) ) + zola_form_one_line() ),
		) ),
	),
);
