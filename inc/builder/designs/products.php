<?php
/**
 * Zola Builder designs: products of the shop.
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
$intro = 'zola_builder_part_intro';

$shop = (string) wc_get_page_permalink( 'shop' );

return array(
	'new-products'        => array(
		'title' => __( 'New in the shop', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$el( 'section_title', array( 'style' => 'plain', 'link' => $shop, 'link_text' => __( 'All products', 'zola' ), 'mb' => '28px' ), __( 'New in the shop', 'zola' ) ),
			$el( 'products', array( 'count' => '8' ) ),
		) ),
	),
	'products-slider'     => array(
		'title' => __( 'Best sellers that slide', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4' ), array_merge(
			$intro( __( 'What others buy', 'zola' ) ),
			array( $el( 'products', array( 'count' => '8', 'order' => 'sales', 'slides' => '1', 'arrows_place' => 'under' ) ) )
		) ),
	),
	'products-sale'       => array(
		'title' => __( 'On sale, beside a picture', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array( 'atts' => array( 'span' => '4', 'span_t' => '12' ), 'in' => array(
					$el( 'banner', array( 'image' => 'art:lamp', 'height' => '460px', 'height_m' => '300px', 'radius' => '16px', 'position' => 'bottom-left', 'color' => '#ffffff', 'overlay' => '#000000', 'overlay_opacity' => '35' ), array(
						$el( 'heading', array( 'mb' => '4px' ), __( 'Up to half price', 'zola' ) ),
						$el( 'paragraph', array( 'mb' => '16px' ), __( 'Until Sunday, while it lasts.', 'zola' ) ),
						$el( 'button', array( 'link' => $shop, 'bg' => '#ffffff' ), __( 'See the sale', 'zola' ) ),
					) ),
				) ),
				array( 'atts' => array( 'span' => '8', 'span_t' => '12' ), 'in' => array( $el( 'products', array( 'show' => 'sale', 'count' => '3', 'columns' => '3' ) ) ) ),
			), array( 'gap' => '32px', 'valign' => 'center' ) ),
		) ),
	),
	'products-categories' => array(
		'title' => __( 'Shop by category', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'Find your way around', 'zola' ) ),
			array( $el( 'product_categories', array( 'columns_m' => '2' ), zola_builder_part_inside( 'product_categories' ) ) )
		) ),
	),
);
