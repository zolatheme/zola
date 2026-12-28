<?php
/**
 * Zola Builder designs: the top of every page. A design is one or more rows.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$el    = 'zola_builder_part';

$row   = static fn( array $atts, array $in ): array => $el( 'header', $atts + array( 'bg' => 'global:paper' ), $in );
$col   = static fn( string $side, array $in, array $atts = array() ): array => $el( 'header_col', $atts + array( 'justify' => array( 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' )[ $side ] ), $in );
$call  = $el( 'button', array( 'link' => '#', 'size' => 'small', 'hide_mobile' => '1' ), __( 'Contact us', 'zola' ) );
$words = static fn( string $name ): array => $el( 'paragraph', array( 'size' => '14px' ), $name );
$shop  = zola_builder_has_shop() ? array( $el( 'account_item' ), $el( 'mini_cart' ) ) : array( $el( 'account_item' ) );
$phone = __( 'Call 02 123 4567', 'zola' );
$hours = __( 'Open weekdays 9:00–18:00', 'zola' );
$stays = array( 'sticky' => '1', 'shadow' => '1' );

return array(
	'header-classic'  => array(
		'title' => __( 'Logo, menu, search and a button', 'zola' ),
		'tree'  => $row( $stays, array( $el( 'site_logo' ), $el( 'navigation' ), $el( 'flex', array( 'gap' => '12px' ), array( $el( 'search' ), $call ) ) ) ),
	),
	'header-center'   => array(
		'title' => __( 'Logo in the middle', 'zola' ),
		'tree'  => $row( $stays, array(
			$col( 'left', array( $el( 'navigation' ) ) ),
			$col( 'center', array( $el( 'site_logo' ) ), array( 'grow' => 'fit' ) ),
			$col( 'right', array_merge( array( $el( 'search', array( 'hide_mobile' => '1' ) ) ), $shop ) ),
		) ),
	),
	'header-top-bar'  => array(
		'title' => __( 'With a bar above it', 'zola' ),
		'tree'  => array(
			$row( array( 'bg' => 'global:ink', 'padding' => '6px 0px', 'border' => '', 'clear' => '', 'hide_mobile' => '1' ), array(
				$el( 'flex', array( 'gap' => '16px' ), array( $words( $phone ), $el( 'divider', array( 'direction' => 'upright', 'height' => '14px' ) ), $words( $hours ) ) ),
				$el( 'follow', array( 'shape' => 'plain', 'size' => '26px', 'url_facebook' => 'https://www.facebook.com/', 'url_instagram' => 'https://www.instagram.com/', 'url_line' => 'https://line.me/' ) ),
			) ),
			$row( $stays, array( $el( 'site_logo' ), $el( 'navigation' ), $el( 'flex', array( 'gap' => '12px' ), array( $el( 'search' ), $call ) ) ) ),
		),
	),
	'header-stacked'  => array(
		'title' => __( 'Logo above the menu', 'zola' ),
		'tree'  => array(
			$row( array( 'border' => '', 'padding' => '24px 0px 8px' ), array( $col( 'left', array( $el( 'search' ) ) ), $col( 'center', array( $el( 'site_logo', array( 'height' => '52px' ) ) ), array( 'grow' => 'fit' ) ), $col( 'right', $shop ) ) ),
			$row( array( 'justify' => 'center', 'padding' => '4px 0px' ) + $stays, array( $el( 'navigation', array( 'look' => 'underline', 'gap' => '20px' ) ) ) ),
		),
	),
	'header-search'   => array(
		'title' => __( 'Large search box, menu below', 'zola' ),
		'tree'  => array(
			$el( 'announcement', array(), '<p>' . esc_html__( 'Free delivery on orders over 1,000 baht this month.', 'zola' ) . '</p>' ),
			$row( array( 'border' => '' ), array(
				$el( 'site_logo' ),
				$col( 'center', array( $el( 'search_form', array( 'width' => '620px', 'products' => zola_builder_has_shop() ? '1' : '' ) ) ), array( 'grow' => 'more', 'hide_mobile' => '1' ) ),
				$el( 'flex', array( 'gap' => '8px' ), $shop ),
			) ),
			$row( array( 'bg' => 'global:accent', 'padding' => '2px 0px', 'border' => '', 'justify' => 'flex-start' ) + $stays, array( $el( 'navigation', array( 'look' => 'pills' ) ) ) ),
		),
	),
	'header-dark'     => array(
		'title' => __( 'Dark, lower once scrolled', 'zola' ),
		'tree'  => $row( array( 'bg' => 'global:ink', 'border' => '', 'padding' => '22px 0px', 'sticky' => '1', 'stick' => 'shrink' ), array( $el( 'site_logo' ), $el( 'navigation', array( 'look' => 'underline' ) ), $el( 'button', array( 'link' => '#', 'size' => 'small', 'hide_mobile' => '1', 'radius' => '999px' ), __( 'Get started today', 'zola' ) ) ) ),
	),
	'header-floating' => array(
		'title' => __( 'A rounded bar that floats', 'zola' ),
		'tree'  => $row( array( 'bg' => '', 'border' => '', 'padding' => '14px 0px', 'sticky' => '1', 'stuck_hide' => '1' ), array(
			$el( 'flex', array( 'bg' => 'global:paper', 'radius' => '999px', 'shadow' => 'medium', 'padding' => '10px 14px 10px 26px', 'justify' => 'space-between', 'class' => 'zola-el-header__bar' ), array( $el( 'site_logo', array( 'height' => '32px', 'tone' => 'dark' ) ), $el( 'navigation' ), $el( 'button', array( 'link' => '#', 'size' => 'small', 'radius' => '999px', 'hide_mobile' => '1' ), __( 'Contact us', 'zola' ) ) ) ),
		) ),
	),
	'header-minimal'  => array(
		'title' => __( 'Only a logo and a menu button', 'zola' ),
		'tree'  => $row( array( 'border' => '', 'sticky' => '1', 'stick' => 'slide', 'shadow' => '1' ), array(
			$el( 'site_logo' ),
			$el( 'offcanvas', array( 'menu' => '', 'show_text' => '1', 'side' => 'right' ), array(
				$el( 'divider' ),
				$words( $phone ),
				$el( 'follow', array( 'mt' => '16px', 'url_facebook' => 'https://www.facebook.com/', 'url_instagram' => 'https://www.instagram.com/' ) ),
			) ),
		) ),
	),
);
