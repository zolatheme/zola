<?php
/**
 * Zola Builder designs: the window that shows a product over a list.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$el      = 'zola_builder_part';
$title   = $el( 'product_title', array( 'level' => '2', 'size' => '28px', 'link' => 'always' ) );
$price   = $el( 'product_price', array( 'saving' => '1' ) );
$full    = $el( 'product_view', array( 'text' => __( 'View full details', 'zola' ) ) );
$row     = array( 'gap' => '36px', 'gap_t' => '28px', 'gap_m' => '20px' );
$gallery = static fn( array $atts = array() ): array => $el( 'product_gallery', array( 'lightbox' => '' ) + $atts );
$window  = static fn( array $inside ): array => $el( 'section', array( 'width' => 'full', 'padding' => '32px' ), $inside );

return array(
	'quickview-classic' => array(
		'title' => __( 'Gallery beside the details', 'zola' ),
		'tree'  => $window( array( $el( 'row', $row, array(
			$el( 'col', array( 'span' => '6', 'span_t' => '6' ), array( $gallery() ) ),
			$el( 'col', array( 'span' => '6', 'span_t' => '6' ), array( $title, $el( 'product_rating', array( 'count' => '1' ) ), $price, $el( 'product_short_description' ), $el( 'product_add_to_cart' ), $full ) ),
		) ) ) ),
	),
	'quickview-buy'     => array(
		'title' => __( 'Offers and Buy now', 'zola' ),
		'tree'  => $window( array( $el( 'row', $row, array(
			$el( 'col', array( 'span' => '5', 'span_t' => '5' ), array( $gallery( array( 'ratio' => '3/4', 'thumbs' => 'none' ) ) ) ),
			$el( 'col', array( 'span' => '7', 'span_t' => '7' ), array( $title, $price, $el( 'product_offers' ), $el( 'product_deal_tiers' ), $el( 'product_add_to_cart', array( 'full' => '1' ) ), $el( 'product_buy_now', array( 'look' => 'outline', 'full' => '1' ) ), $full ) ),
		) ) ) ),
	),
	'quickview-short'   => array(
		'title' => __( 'Short, one column', 'zola' ),
		'tree'  => $window( array( $gallery( array( 'ratio' => '4/3', 'thumbs' => 'none' ) ), $title, $price, $el( 'product_add_to_cart' ) ) ),
	),
);
