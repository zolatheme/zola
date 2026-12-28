<?php
/**
 * Zola Builder designs: whole product pages, for the template of the product page.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$details = static fn( array $title = array() ): array => array(
	zola_builder_part( 'breadcrumbs' ),
	zola_builder_part( 'product_title', $title ),
	zola_builder_part( 'product_rating', array( 'count' => '1' ) ),
	zola_builder_part( 'product_price', array( 'saving' => '1' ) ),
	zola_builder_part( 'product_short_description' ),
	zola_builder_part( 'product_add_to_cart' ),
	zola_builder_part( 'product_meta' ),
);
$related = zola_builder_part( 'product_related', array( 'count' => '4', 'mt' => '64px' ), array(
	zola_builder_part( 'product_image' ),
	zola_builder_part( 'product_title', array( 'level' => '3' ) ),
	zola_builder_part( 'product_price' ),
	zola_builder_part( 'product_add_to_cart' ),
) );
$row  = array( 'gap' => '56px', 'gap_t' => '32px', 'gap_m' => '24px' );
$side = static fn( string $span ): array => array( 'span' => $span, 'span_t' => '6', 'sticky' => '1' );

$designs['product-classic'] = array(
	'title' => __( 'Gallery beside the details', 'zola' ),
	'tree'  => zola_builder_part( 'section', array(), array(
		zola_builder_part( 'row', $row, array(
			zola_builder_part( 'col', array( 'span' => '6' ), array( zola_builder_part( 'product_gallery' ) ) ),
			zola_builder_part( 'col', $side( '6' ), $details() ),
		) ),
		zola_builder_part( 'product_tabs', array( 'mt' => '56px' ) ),
		$related,
	) ),
);
$designs['product-right'] = array(
	'title' => __( 'Details beside the gallery', 'zola' ),
	'tree'  => zola_builder_part( 'section', array(), array(
		zola_builder_part( 'row', $row, array(
			zola_builder_part( 'col', $side( '5' ), $details() ),
			zola_builder_part( 'col', array( 'span' => '7', 'span_t' => '6' ), array( zola_builder_part( 'product_gallery', array( 'thumbs' => 'left' ) ) ) ),
		) ),
		zola_builder_part( 'product_tabs', array( 'mt' => '56px' ) ),
		$related,
	) ),
);
$designs['product-wide'] = array(
	'title' => __( 'Large gallery, questions below', 'zola' ),
	'tree'  => zola_builder_part( 'section', array(), array(
		zola_builder_part( 'row', $row, array(
			zola_builder_part( 'col', array( 'span' => '7', 'span_t' => '6' ), array( zola_builder_part( 'product_gallery', array( 'thumbs' => 'left', 'ratio' => '' ) ) ) ),
			zola_builder_part( 'col', $side( '5' ), array_merge( $details(), array( zola_builder_part( 'product_accordion' ) ) ) ),
		) ),
		$related,
	) ),
);
$designs['product-centered'] = array(
	'title' => __( 'Centered, one column', 'zola' ),
	'tree'  => zola_builder_part( 'section', array( 'width' => 'content' ), array_merge(
		array( zola_builder_part( 'product_gallery', array( 'ratio' => '4/3' ) ) ),
		$details( array( 'align' => 'center' ) ),
		array( zola_builder_part( 'product_accordion', array( 'mt' => '40px' ) ), $related )
	) ),
);

return $designs;
