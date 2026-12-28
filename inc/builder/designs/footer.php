<?php
/**
 * Zola Builder designs: the end of every page.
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

$links  = static fn( string $title, array $names, array $atts = array() ): array => $el( 'menu', $atts + array( 'menu' => 'own', 'title' => $title ), zola_builder_menu_links( ...$names ) );
$follow = static fn( array $atts = array() ): array => $el( 'follow', $atts + array( 'size' => '36px', 'url_facebook' => 'https://www.facebook.com/', 'url_instagram' => 'https://www.instagram.com/', 'url_line' => 'https://line.me/' ) );
$lists  = array(
	$links( __( 'Company', 'zola' ), array( __( 'About us', 'zola' ), __( 'Our work', 'zola' ), __( 'Jobs', 'zola' ), __( 'Blog', 'zola' ) ) ),
	$links( __( 'Help', 'zola' ), array( __( 'Questions', 'zola' ), __( 'Delivery', 'zola' ), __( 'Returns', 'zola' ), __( 'Contact', 'zola' ) ) ),
);
$legal  = array( __( 'Privacy', 'zola' ), __( 'Terms', 'zola' ) );
$line   = array( 'color' => '#ffffff/20' );
$about  = __( 'A small team that plans, builds and looks after things that last.', 'zola' );
$reach  = array( __( '99 Garden Road, Bangkok 10110', 'zola' ), __( '02 123 4567, weekdays 9:00–18:00', 'zola' ) );
$end    = static fn( array $rule = array() ): array => array(
	$el( 'divider', $rule + array( 'mt' => '40px', 'mb' => '20px' ) ),
	$el( 'flex', array( 'justify' => 'space-between', 'gap' => '12px' ), array( $el( 'copyright' ), $links( '', $legal, array( 'direction' => 'row', 'gap' => '20px', 'label' => __( 'Privacy and terms', 'zola' ) ) ) ) ),
);

return array(
	'footer-columns' => array(
		'title' => __( 'Logo and three lists', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'padding' => '72px 28px' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '4', 'span_t' => '12' ), 'in' => array( $el( 'site_logo' ), $text( $about, array( 'mt' => '16px', 'mb' => '20px' ) ), $follow() ) ),
				array( 'atts' => array( 'span' => '2', 'span_t' => '4', 'span_m' => '6' ), 'in' => array( $lists[0] ) ),
				array( 'atts' => array( 'span' => '2', 'span_t' => '4', 'span_m' => '6' ), 'in' => array( $lists[1] ) ),
				array( 'atts' => array( 'span' => '4', 'span_t' => '4' ), 'in' => array( $el( 'list', array( 'icon' => 'map-pin', 'gap' => '12px' ), array( $el( 'list_item', array(), $reach[0] ), $el( 'list_item', array( 'icon' => 'phone' ), $reach[1] ), $el( 'list_item', array( 'icon' => 'mail', 'link' => 'mailto:hello@example.com' ), 'hello@example.com' ) ) ) ) ),
			), array( 'gap' => '40px' ) ),
			...$end( $line ),
		) ),
	),
	'footer-light'   => array(
		'title' => __( 'Light, with a letter to sign up for', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4', 'padding' => '72px 28px' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '5', 'span_t' => '12' ), 'in' => array(
					$el( 'heading', array( 'level' => '2', 'size' => '24px', 'mb' => '8px' ), __( 'One good letter a month', 'zola' ) ),
					$text( __( 'What we made, what we learned, and a discount now and then.', 'zola' ), array( 'mb' => '16px' ) ),
					$el( 'form', array( 'title' => __( 'Newsletter', 'zola' ), 'button' => __( 'Sign up', 'zola' ) ) + zola_form_one_line() ),
				) ),
				array( 'atts' => array( 'span' => '3', 'span_t' => '6', 'span_m' => '6' ), 'in' => array( $lists[0] ) ),
				array( 'atts' => array( 'span' => '2', 'span_t' => '6', 'span_m' => '6' ), 'in' => array( $lists[1] ) ),
				array( 'atts' => array( 'span' => '2', 'span_t' => '12' ), 'in' => array( $follow() ) ),
			), array( 'gap' => '40px' ) ),
			...$end(),
		) ),
	),
	'footer-center'  => array(
		'title' => __( 'Everything in the middle', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:paper', 'padding' => '64px 32px' ), array(
			$el( 'divider', array( 'mb' => '56px' ) ),
			$el( 'flex', array( 'direction' => 'column', 'gap' => '24px' ), array(
				$el( 'site_logo', array( 'height' => '48px' ) ),
				$links( '', array( __( 'About us', 'zola' ), __( 'Our work', 'zola' ), __( 'Blog', 'zola' ), __( 'Contact', 'zola' ) ), array( 'direction' => 'row', 'gap' => '28px', 'label' => __( 'Footer navigation', 'zola' ) ) ),
				$follow( array( 'align' => 'center' ) ),
				$el( 'copyright' ),
			) ),
		) ),
	),
	'footer-action'  => array(
		'title' => __( 'With a call to action on top', 'zola' ),
		'tree'  => array(
			$el( 'section', array( 'bg' => 'global:accent', 'padding' => '56px' ), array(
				$el( 'flex', array( 'justify' => 'space-between', 'gap' => '24px' ), array(
					$el( 'heading', array( 'level' => '2', 'size' => '32px', 'size_m' => '26px', 'mb' => '0px' ), __( 'Shall we begin?', 'zola' ) ),
					$el( 'button', array( 'link' => '#', 'size' => 'large', 'bg' => '#ffffff' ), __( 'Book a call', 'zola' ) ),
				) ),
			) ),
			$el( 'section', array( 'bg' => 'global:ink', 'padding' => '56px 28px' ), array(
				$cols( array(
					array( 'atts' => array( 'span' => '6', 'span_t' => '12' ), 'in' => array( $el( 'site_logo' ), $text( $about, array( 'mt' => '16px' ) ) ) ),
					array( 'atts' => array( 'span' => '3', 'span_t' => '6', 'span_m' => '6' ), 'in' => array( $lists[0] ) ),
					array( 'atts' => array( 'span' => '3', 'span_t' => '6', 'span_m' => '6' ), 'in' => array( $lists[1] ) ),
				), array( 'gap' => '40px' ) ),
				...$end( $line ),
			) ),
		),
	),
	'footer-contact' => array(
		'title' => __( 'Large contact details', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'padding' => '80px 28px' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '7', 'span_t' => '12' ), 'in' => array(
					$el( 'paragraph', array( 'mb' => '8px' ), __( 'Write to us', 'zola' ) ),
					$el( 'text', array( 'size' => '44px', 'size_t' => '36px', 'size_m' => '26px', 'font' => 'heading', 'weight' => '700' ), '<p><a href="mailto:hello@example.com">hello@example.com</a></p>' ),
				) ),
				array( 'atts' => array( 'span' => '5', 'span_t' => '12' ), 'in' => array( $text( $reach[0] ), $text( $reach[1] ), $follow( array( 'mt' => '20px' ) ) ) ),
			), array( 'gap' => '40px', 'valign' => 'bottom' ) ),
			...$end( $line ),
		) ),
	),
	'footer-line'    => array(
		'title' => __( 'One line', 'zola' ),
		'tree'  => $el( 'section', array( 'padding' => '20px', 'bg' => 'global:ink/4' ), array(
			$el( 'flex', array( 'justify' => 'space-between', 'gap' => '12px' ), array( $el( 'copyright' ), $links( '', $legal, array( 'direction' => 'row', 'gap' => '20px', 'label' => __( 'Privacy and terms', 'zola' ) ) ), $follow( array( 'shape' => 'plain', 'size' => '30px' ) ) ) ),
		) ),
	),
);
