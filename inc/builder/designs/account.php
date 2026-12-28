<?php
/**
 * Zola Builder designs: whole pages of a customer's account.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$designs['account-side'] = array(
	'title' => __( 'Menu beside the content', 'zola' ),
	'tree'  => zola_builder_part( 'section', array(), array(
		zola_builder_part( 'account', array(), array(
			zola_builder_part( 'row', array( 'gap' => '56px', 'gap_t' => '32px', 'gap_m' => '24px' ), array(
				zola_builder_part( 'col', array( 'span' => '3', 'span_t' => '12' ), array( zola_builder_part( 'account_navigation' ) ) ),
				zola_builder_part( 'col', array( 'span' => '9', 'span_t' => '12' ), array( zola_builder_part( 'account_content' ) ) ),
			) ),
		) ),
	) ),
);
$designs['account-tabs'] = array(
	'title' => __( 'Menu as tabs above the content', 'zola' ),
	'tree'  => zola_builder_part( 'section', array( 'width' => 'content' ), array(
		zola_builder_part( 'account', array(), array(
			zola_builder_part( 'account_navigation', array( 'layout' => 'tabs' ) ),
			zola_builder_part( 'account_content', array( 'mt' => '32px' ) ),
		) ),
	) ),
);

return $designs;
