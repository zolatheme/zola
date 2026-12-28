<?php
/**
 * Zola Builder designs: wide panels that open from an item of a menu.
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

$panel = static fn( array $in ): array => $el( 'section', array( 'padding' => '32px' ), $in );
$links = static fn( string $title, array $names ): array => $el( 'menu', array( 'menu' => 'own', 'title' => $title ), zola_builder_menu_links( ...$names ) );
$lists = array(
	$links( __( 'Rooms', 'zola' ), array( __( 'Living room', 'zola' ), __( 'Bedroom', 'zola' ), __( 'Kitchen', 'zola' ), __( 'Garden', 'zola' ) ) ),
	$links( __( 'Furniture', 'zola' ), array( __( 'Chairs', 'zola' ), __( 'Tables', 'zola' ), __( 'Shelves', 'zola' ), __( 'Lamps', 'zola' ) ) ),
	$links( __( 'Services', 'zola' ), array( __( 'Design', 'zola' ), __( 'Delivery', 'zola' ), __( 'Repairs', 'zola' ), __( 'Gift cards', 'zola' ) ) ),
	$links( __( 'Company', 'zola' ), array( __( 'About us', 'zola' ), __( 'Our work', 'zola' ), __( 'Blog', 'zola' ), __( 'Contact', 'zola' ) ) ),
);
// The first link of the first list shows what a tag looks like.
$lists[0]['children'][0]['atts']['tag'] = __( 'New', 'zola' );
$cards = array(
	array( 'home', __( 'For homes', 'zola' ), __( 'One room or the whole house', 'zola' ) ),
	array( 'building-store', __( 'For shops', 'zola' ), __( 'Open sooner and sell more', 'zola' ) ),
	array( 'briefcase', __( 'For offices', 'zola' ), __( 'Places people like to work in', 'zola' ) ),
	array( 'brush', __( 'Design', 'zola' ), __( 'Drawings and samples in a week', 'zola' ) ),
	array( 'tools-kitchen-2', __( 'Kitchens', 'zola' ), __( 'Measured, made and fitted', 'zola' ) ),
	array( 'headset', __( 'Help', 'zola' ), __( 'Answers from a person', 'zola' ) ),
);
$grid  = static fn( array $some, string $columns = '3' ): array => $el( 'grid', array( 'columns' => $columns, 'columns_t' => '2', 'columns_m' => '1', 'gap' => '8px' ), array_map( static fn( array $card ): array => $el( 'nav_card', array( 'icon' => $card[0], 'title' => $card[1], 'text' => $card[2], 'link' => '#', 'radius' => '12px' ) ), $some ) );

$designs = array(
	'mega-columns' => array(
		'title' => __( 'Four lists of links', 'zola' ),
		'tree'  => $panel( array( $cols( array_map( static fn( array $one ): array => array( $one ), $lists ), array(), array( 'span_t' => '3', 'span_m' => '6' ) ) ) ),
	),
	'mega-picture' => array(
		'title' => __( 'Lists beside a picture', 'zola' ),
		'tree'  => $panel( array( $cols( array(
			array( $lists[0] ),
			array( $lists[1] ),
			array( 'atts' => array( 'span' => '6', 'span_t' => '6', 'span_m' => '12' ), 'in' => array(
				$el( 'banner', array( 'image' => 'art:room', 'height' => '240px', 'radius' => '14px', 'position' => 'bottom-left', 'padding' => '24px', 'color' => '#ffffff', 'overlay' => '#000000', 'overlay_opacity' => '40', 'hover' => 'zoom', 'link' => '#', 'link_label' => __( 'See the new living room', 'zola' ) ), array(
					$el( 'heading', array( 'level' => '3', 'size' => '24px', 'mb' => '4px' ), __( 'The new living room', 'zola' ) ),
					$el( 'paragraph', array(), __( 'Twelve pieces that belong together.', 'zola' ) ),
				) ),
			) ),
		), array(), array( 'span' => '3', 'span_t' => '3', 'span_m' => '6' ) ) ) ),
	),
	'mega-cards'   => array(
		'title' => __( 'Cards with icons', 'zola' ),
		'tree'  => $panel( array( $grid( $cards ) ) ),
	),
	'mega-tabs'    => array(
		'title' => __( 'Tabs at the side', 'zola' ),
		'tree'  => $panel( array(
			$el( 'tabs', array( 'layout' => 'side', 'style' => 'pills', 'width' => '220px' ), array(
				$el( 'tab', array( 'title' => __( 'For homes', 'zola' ), 'icon' => 'home' ), array( $cols( array( array( $lists[0] ), array( $lists[1] ) ), array(), array( 'span_t' => '6', 'span_m' => '6' ) ) ) ),
				$el( 'tab', array( 'title' => __( 'For shops', 'zola' ), 'icon' => 'building-store' ), array( $grid( array_slice( $cards, 1, 4 ), '2' ) ) ),
				$el( 'tab', array( 'title' => __( 'Services', 'zola' ), 'icon' => 'heart-handshake' ), array( $cols( array( array( $lists[2] ), array( $lists[3] ) ), array(), array( 'span_t' => '6', 'span_m' => '6' ) ) ) ),
			) ),
		) ),
	),
);
if ( zola_builder_has_shop() ) {
	$designs['mega-products'] = array(
		'title' => __( 'Lists beside products', 'zola' ),
		'tree'  => $panel( array( $cols( array(
			array( 'atts' => array( 'span' => '3', 'span_t' => '4' ), 'in' => array( $lists[0] ) ),
			array( 'atts' => array( 'span' => '9', 'span_t' => '8' ), 'in' => array( $el( 'products', array( 'count' => '3', 'columns' => '3' ) ) ) ),
		) ) ) ),
	);
}

return $designs;
