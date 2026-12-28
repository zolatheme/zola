<?php
/**
 * Zola Builder designs: whole checkout pages.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$details = array(
	zola_builder_part( 'checkout_billing' ),
	zola_builder_part( 'checkout_shipping', array( 'mt' => '32px' ) ),
);
$order = static fn( array $extra = array() ): array => array_merge(
	array(
		zola_builder_part( 'heading', array( 'level' => '2', 'size' => '24px' ), __( 'Your order', 'zola' ) ),
		zola_builder_part( 'checkout_review' ),
		zola_builder_part( 'checkout_payment', array( 'mt' => '24px' ) ),
	),
	$extra
);
$row = array( 'gap' => '56px', 'gap_t' => '32px', 'gap_m' => '24px' );
$box = array( 'bg' => 'global:ink/4', 'radius' => '12px', 'padding' => '32px', 'padding_m' => '20px' );
// After an order: the thanks, the details beside a summary, and the way back to the shop.
$thanks = zola_builder_part( 'thankyou', array(), array(
	zola_builder_part( 'order_message', array( 'mb' => '24px' ) ),
	zola_builder_part( 'row', $row, array(
		zola_builder_part( 'col', array( 'span' => '7', 'span_t' => '12' ), array( zola_builder_part( 'order_details' ) ) ),
		zola_builder_part( 'col', array( 'span' => '5', 'span_t' => '12' ), array(
			zola_builder_part( 'card', $box, array(
				zola_builder_part( 'heading', array( 'level' => '2', 'size' => '24px' ), __( 'Your order', 'zola' ) ),
				zola_builder_part( 'order_overview', array( 'layout' => 'list' ) ),
				zola_builder_part( 'button', array( 'link' => (string) wc_get_page_permalink( 'shop' ), 'mt' => '24px' ), __( 'Continue shopping', 'zola' ) ),
			) ),
		) ),
	) ),
) );

$designs['checkout-two'] = array(
	'title' => __( 'Details beside the order', 'zola' ),
	'tree'  => zola_builder_part( 'section', array(), array(
		zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
		zola_builder_part( 'checkout', array(), array(
			zola_builder_part( 'row', $row, array(
				zola_builder_part( 'col', array( 'span' => '7', 'span_t' => '12' ), $details ),
				zola_builder_part( 'col', array( 'span' => '5', 'span_t' => '12', 'sticky' => '1' ), array(
					zola_builder_part( 'card', $box, $order() ),
				) ),
			) ),
			$thanks,
		) ),
	) ),
);
$designs['checkout-trust'] = array(
	'title' => __( 'Order with payment icons and free shipping', 'zola' ),
	'tree'  => zola_builder_part( 'section', array(), array(
		zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
		zola_builder_part( 'checkout', array(), array(
			zola_builder_part( 'row', $row, array(
				zola_builder_part( 'col', array( 'span' => '7', 'span_t' => '12' ), $details ),
				zola_builder_part( 'col', array( 'span' => '5', 'span_t' => '12', 'sticky' => '1' ), array(
					zola_builder_part( 'card', $box, $order( array(
						zola_builder_part( 'free_shipping', array( 'mt' => '24px' ) ),
						zola_builder_part( 'payment_icons', array( 'mt' => '16px' ) ),
					) ) ),
				) ),
			) ),
			$thanks,
		) ),
	) ),
);
$designs['checkout-one'] = array(
	'title' => __( 'One column', 'zola' ),
	'tree'  => zola_builder_part( 'section', array( 'width' => 'content' ), array(
		zola_builder_part( 'checkout_breadcrumbs', array( 'mb' => '32px' ) ),
		zola_builder_part( 'checkout', array(), array_merge( $details, array( zola_builder_part( 'card', $box + array( 'mt' => '40px' ), $order() ), $thanks ) ) ),
	) ),
);

return $designs;
