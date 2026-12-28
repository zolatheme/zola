<?php
/**
 * Zola Builder designs: whole cart pages.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$row   = array( 'gap' => '56px', 'gap_t' => '32px', 'gap_m' => '24px' );
$box   = array( 'bg' => 'global:ink/4', 'radius' => '12px', 'padding' => '32px', 'padding_m' => '20px' );
$items = static fn( array $extra = array() ): array => array_merge(
	array( zola_builder_part( 'cart_items' ) ),
	$extra,
	array( zola_builder_part( 'cart_cross_sells', array( 'mt' => '48px' ) ) )
);
$side = static fn( array $before = array(), array $after = array() ): array => array(
	zola_builder_part( 'card', $box, array_merge( $before, array( zola_builder_part( 'cart_totals' ) ), $after ) ),
);
$two = static fn( array $items_list, array $side_list ): array => zola_builder_part( 'section', array(), array(
	zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
	zola_builder_part( 'cart', array(), array(
		zola_builder_part( 'row', $row, array(
			zola_builder_part( 'col', array( 'span' => '8', 'span_t' => '12' ), $items_list ),
			zola_builder_part( 'col', array( 'span' => '4', 'span_t' => '12', 'sticky' => '1' ), $side_list ),
		) ),
	) ),
) );

$designs['cart-two'] = array(
	'title' => __( 'Products beside the totals', 'zola' ),
	'tree'  => $two( $items(), $side() ),
);
$designs['cart-trust'] = array(
	'title' => __( 'Totals with free shipping, deals and payment icons', 'zola' ),
	'tree'  => $two(
		$items( array( zola_builder_part( 'cart_deals', array( 'mt' => '24px' ) ) ) ),
		$side( array( zola_builder_part( 'free_shipping', array( 'mb' => '24px' ) ) ), array( zola_builder_part( 'payment_icons', array( 'mt' => '16px' ) ) ) )
	),
);
$designs['cart-one'] = array(
	'title' => __( 'One column', 'zola' ),
	'tree'  => zola_builder_part( 'section', array( 'width' => 'content' ), array(
		zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
		zola_builder_part( 'cart', array(), array(
			zola_builder_part( 'cart_items' ),
			zola_builder_part( 'card', $box + array( 'mt' => '40px' ), array( zola_builder_part( 'cart_totals' ) ) ),
			zola_builder_part( 'cart_cross_sells', array( 'mt' => '48px' ) ),
		) ),
	) ),
);

return $designs;
