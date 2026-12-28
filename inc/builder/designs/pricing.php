<?php
/**
 * Zola Builder designs: prices.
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

$list  = static fn( array $lines ): string => '<ul>' . implode( '', array_map( static fn( string $line ): string => '<li>' . esc_html( $line ) . '</li>', $lines ) ) . '</ul>';
$plans = array(
	array( __( 'Starter', 'zola' ), 490, array( __( 'One website', 'zola' ), __( 'Help by email', 'zola' ), __( 'A backup every week', 'zola' ) ) ),
	array( __( 'Business', 'zola' ), 990, array( __( 'Five websites', 'zola' ), __( 'Help by phone', 'zola' ), __( 'A backup every night', 'zola' ) ) ),
	array( __( 'Premium', 'zola' ), 1990, array( __( 'As many as you like', 'zola' ), __( 'A person of your own', 'zola' ), __( 'A backup every hour', 'zola' ) ) ),
);
$table = static fn( array $plan, int $months, bool $best ): array => $el( 'price_table', array(
	'title'    => $plan[0],
	'price'    => number_format_i18n( $plan[1] * $months ),
	'period'   => 1 === $months ? __( '/ month', 'zola' ) : __( '/ year', 'zola' ),
	'featured' => $best ? '1' : '',
	'badge'    => $best ? __( 'Most popular', 'zola' ) : '',
	/* translators: %s: the name of a price plan. */
	'button'   => sprintf( __( 'Choose %s', 'zola' ), $plan[0] ),
	'link'     => '#',
), $list( $plan[2] ) );
$three = static fn( int $months ): array => $cols( array_map( static fn( int $n, array $plan ): array => array( $table( $plan, $months, 1 === $n ) ), array_keys( $plans ), $plans ), array( 'gap' => '24px', 'valign' => 'center' ) );

// A price beside its name, as on a menu.
$dish  = static fn( string $name, string $price, string $about ): array => array(
	$el( 'flex', array( 'justify' => 'space-between', 'gap' => '16px', 'wrap' => '' ), array(
		$el( 'heading', array( 'level' => '4', 'size' => '18px', 'mb' => '0px' ), $name ),
		$el( 'paragraph', array( 'weight' => '600' ), $price ),
	) ),
	zola_builder_part_text( $about, array( 'size' => '15px', 'mb' => '20px' ) ),
);
$menu  = static fn( string $title, array $dishes ): array => array_merge( array( $el( 'heading', array( 'level' => '3', 'size' => '24px', 'color' => 'global:accent', 'mb' => '20px' ), $title ) ), ...array_map( static fn( array $one ): array => $dish( ...$one ), $dishes ) );

return array(
	'pricing'        => array(
		'title' => __( 'Three plans', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4' ), array_merge(
			$intro( __( 'Simple prices', 'zola' ), __( 'No fees that appear later. Change or stop whenever you like.', 'zola' ) ),
			array( $three( 1 ) )
		) ),
	),
	'pricing-switch' => array(
		'title' => __( 'By month or by year', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'Pay by the month or by the year', 'zola' ), __( 'Twelve months for the price of ten.', 'zola' ) ),
			array( $el( 'switcher', array( 'label' => __( 'Show prices for', 'zola' ) ), array(
				$el( 'state', array( 'title' => __( 'By the month', 'zola' ) ), array( $three( 1 ) ) ),
				$el( 'state', array( 'title' => __( 'By the year', 'zola' ) ), array( $three( 10 ) ) ),
			) ) )
		) ),
	),
	'pricing-one'    => array(
		'title' => __( 'One price, with what is in it', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$el( 'card', array( 'radius' => '24px', 'border_width' => '1px', 'border_color' => 'global:divider', 'padding' => '56px', 'padding_m' => '24px' ), array(
				$cols( array(
					array( 'atts' => array( 'span' => '7', 'span_t' => '12' ), 'in' => array_merge(
						$intro( __( 'One price for all of it', 'zola' ), __( 'We never could choose which part to leave out, so nothing is.', 'zola' ), '', 'left' ),
						array( $el( 'list', array( 'icon' => 'circle-check', 'icon_color' => 'global:accent', 'columns' => '2', 'columns_m' => '1', 'gap' => '12px' ), array_map( static fn( string $line ): array => $el( 'list_item', array(), $line ), array_merge( $plans[1][2], $plans[2][2] ) ) ) )
					) ),
					array( 'atts' => array( 'span' => '5', 'span_t' => '12', 'bg' => 'global:ink', 'radius' => '16px', 'padding' => '40px', 'padding_m' => '24px' ), 'in' => array(
						$el( 'paragraph', array( 'align' => 'center' ), __( 'Everything, every month', 'zola' ) ),
						$el( 'paragraph', array( 'align' => 'center', 'font' => 'heading', 'size' => '56px', 'weight' => '800', 'leading' => '1.1', 'mb' => '20px' ), '฿990' ),
						$el( 'button', array( 'link' => '#', 'align' => 'full', 'size' => 'large' ), __( 'Start your free month', 'zola' ) ),
						$el( 'paragraph', array( 'align' => 'center', 'size' => '14px', 'mt' => '16px' ), __( 'Free for the first month. No card needed.', 'zola' ) ),
					) ),
				), array( 'gap' => '48px', 'gap_m' => '28px', 'valign' => 'center' ) ),
			) ),
		) ),
	),
	'pricing-list'   => array(
		'title' => __( 'A menu with prices', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'On the menu', 'zola' ), __( 'Everything is made here, every morning.', 'zola' ) ),
			array( $cols( array(
				$menu( __( 'Coffee and tea', 'zola' ), array(
					array( __( 'Flat white', 'zola' ), '฿85', __( 'Two shots, and milk from the farm down the road', 'zola' ) ),
					array( __( 'Cold brew', 'zola' ), '฿95', __( 'Eighteen hours in the cold, served over ice', 'zola' ) ),
					array( __( 'Thai tea', 'zola' ), '฿75', __( 'Strong, sweet and very orange', 'zola' ) ),
				) ),
				$menu( __( 'From the oven', 'zola' ), array(
					array( __( 'Butter croissant', 'zola' ), '฿70', __( 'Folded by hand the day before', 'zola' ) ),
					array( __( 'Banana bread', 'zola' ), '฿80', __( 'Warm, with a little sea salt', 'zola' ) ),
					array( __( 'Sourdough toast', 'zola' ), '฿140', __( 'With egg, tomato and herbs from the roof', 'zola' ) ),
				) ),
			), array( 'gap' => '64px', 'gap_m' => '24px' ) ) )
		) ),
	),
);
