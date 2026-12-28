<?php
/**
 * Zola Builder designs: what makes a product or a service worth choosing.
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

$box = static fn( array $item, array $atts = array() ): array => $el( 'icon_box', $atts + array( 'icon' => $item[0], 'icon_width' => '44px', 'icon_color' => 'global:accent', 'title' => $item[1] ), '<p>' . esc_html( $item[2] ) . '</p>' );
$all = array(
	array( 'bolt', __( 'Quick to start', 'zola' ), __( 'Most people are ready within a day.', 'zola' ) ),
	array( 'shield-check', __( 'Safe by default', 'zola' ), __( 'Your data stays yours, and is backed up every night.', 'zola' ) ),
	array( 'heart-handshake', __( 'People who answer', 'zola' ), __( 'No robots: someone who knows your name picks up.', 'zola' ) ),
	array( 'chart-line', __( 'Easy to follow', 'zola' ), __( 'One page shows how you are doing, in plain words.', 'zola' ) ),
	array( 'refresh', __( 'Always up to date', 'zola' ), __( 'New things arrive every month, at no extra cost.', 'zola' ) ),
	array( 'leaf', __( 'Light on the planet', 'zola' ), __( 'We use green power and send nothing by air.', 'zola' ) ),
);

return array(
	'features'       => array(
		'title' => __( 'Three reasons in a row', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'Why people choose us', 'zola' ), __( 'Three short reasons work better than ten long ones.', 'zola' ) ),
			array( $cols( array_map( static fn( array $item ): array => array( $box( $item, array( 'layout' => 'top', 'align' => 'center', 'circle' => '1', 'circle_color' => 'global:accent/12' ) ) ), array_slice( $all, 0, 3 ) ), array( 'gap' => '40px' ), array( 'span_t' => '4' ) ) )
		) ),
	),
	'features-cards' => array(
		'title' => __( 'Six cards', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4' ), array_merge(
			$intro( __( 'Everything you need, nothing you do not', 'zola' ), '', __( 'What you get', 'zola' ) ),
			array( $el( 'grid', array( 'columns' => '3', 'columns_t' => '2', 'columns_m' => '1', 'gap' => '20px' ), array_map( static fn( array $item ): array => $el( 'card', array( 'bg' => 'global:paper', 'radius' => '16px', 'padding' => '28px', 'hover' => 'lift' ), array( $box( $item, array( 'align' => 'left' ) ) ) ), $all ) ) )
		) ),
	),
	'features-side'  => array(
		'title' => __( 'Heading that stays, list beside it', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array( 'atts' => array( 'span' => '5', 'span_t' => '12', 'sticky' => '1' ), 'in' => array_merge(
					$intro( __( 'Small things that make a big difference', 'zola' ), __( 'We look after the details so that you never have to think about them.', 'zola' ), '', 'left' ),
					array( $el( 'button', array( 'link' => '#' ), __( 'See everything we do', 'zola' ) ) )
				) ),
				array( 'atts' => array( 'span' => '7', 'span_t' => '12' ), 'in' => array_map( static fn( array $item ): array => $box( $item, array( 'layout' => 'left', 'align' => 'left', 'circle' => '1', 'circle_color' => 'global:accent/12', 'mb' => '28px' ) ), array_slice( $all, 0, 5 ) ) ),
			), array( 'gap' => '72px', 'gap_m' => '24px' ) ),
		) ),
	),
	'features-image' => array(
		'title' => __( 'Picture between two lists', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'Made for the phone in your hand', 'zola' ), __( 'All of it works with one thumb.', 'zola' ) ),
			array( $cols( array(
				array_map( static fn( array $item ): array => $box( $item, array( 'align' => 'right', 'mb' => '32px' ) ), array_slice( $all, 0, 3 ) ),
				array( $el( 'image', array( 'id' => 'art:phone', 'alt' => __( 'A phone showing a list of the day', 'zola' ), 'align' => 'center', 'width' => '340px' ) ) ),
				array_map( static fn( array $item ): array => $box( $item, array( 'align' => 'left', 'mb' => '32px' ) ), array_slice( $all, 3, 3 ) ),
			), array( 'gap' => '40px', 'valign' => 'center' ) ) )
		) ),
	),
	'features-dark'  => array(
		'title' => __( 'Four on a dark background', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'padding' => '80px', 'padding_m' => '56px' ), array(
			$cols( array_map( static fn( array $item ): array => array( $box( $item, array( 'align' => 'left', 'icon_color' => '#ffffff' ) ) ), array_slice( $all, 0, 4 ) ), array( 'gap' => '40px' ) ),
		) ),
	),
	'features-mixed' => array(
		'title' => __( 'Cards of different sizes', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'One tool, many small helpers', 'zola' ) ),
			array(
				$cols( array(
					array( 'atts' => array( 'span' => '7', 'span_t' => '12', 'bg' => 'global:accent/10', 'radius' => '20px', 'padding' => '36px', 'padding_m' => '24px' ), 'in' => array( $el( 'heading', array( 'level' => '3', 'mb' => '8px' ), __( 'Reports without the spreadsheet', 'zola' ) ), $text( __( 'Open the page and the numbers are there.', 'zola' ), array( 'mb' => '24px' ) ), $el( 'image', array( 'id' => 'art:screen', 'alt' => '', 'radius' => '12px', 'shadow' => 'soft' ) ) ) ),
					array( 'atts' => array( 'span' => '5', 'span_t' => '12', 'bg' => 'global:ink', 'radius' => '20px', 'padding' => '36px', 'padding_m' => '24px' ), 'in' => array( $el( 'heading', array( 'level' => '3', 'mb' => '8px' ), __( 'In your pocket', 'zola' ) ), $text( __( 'Answer a customer from the bus.', 'zola' ), array( 'mb' => '24px' ) ), $el( 'image', array( 'id' => 'art:phone', 'alt' => '', 'align' => 'center', 'width' => '230px' ) ) ) ),
				), array( 'gap' => '20px' ) ),
				$cols( array_map( static fn( array $item ): array => array( 'atts' => array( 'bg' => 'global:ink/4', 'radius' => '20px', 'padding' => '28px' ), 'in' => array( $box( $item, array( 'align' => 'left' ) ) ) ), array( $all[1], $all[2], $all[4] ) ), array( 'gap' => '20px', 'mt' => '20px' ), array( 'span_t' => '4' ) ),
			)
		) ),
	),
);
