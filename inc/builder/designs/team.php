<?php
/**
 * Zola Builder designs: the people behind it.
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

$all = array(
	array( __( 'Nicha P.', 'zola' ), __( 'Founder', 'zola' ), __( 'Answers the phone herself on Mondays.', 'zola' ), 'art:person-1' ),
	array( __( 'Tom B.', 'zola' ), __( 'Workshop', 'zola' ), __( 'Can fix anything with a screw in it.', 'zola' ), 'art:person-2' ),
	array( __( 'Fah R.', 'zola' ), __( 'Design', 'zola' ), __( 'Draws everything twice, once by hand.', 'zola' ), 'art:person-3' ),
	array( __( 'Anna L.', 'zola' ), __( 'Deliveries', 'zola' ), __( 'Knows every road, and most of the dogs.', 'zola' ), 'art:person-4' ),
);

return array(
	'team'       => array(
		'title' => __( 'Four round pictures', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'The people you will talk to', 'zola' ) ),
			array( $cols( array_map( static fn( array $one ): array => array( $el( 'team', array( 'id' => $one[3], 'name' => $one[0], 'role' => $one[1] ), '<p>' . esc_html( $one[2] ) . '</p>' ) ), $all ), array(), array( 'span_m' => '6' ) ) )
		) ),
	),
	'team-cards' => array(
		'title' => __( 'Pictures with the name on them', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '4', 'span_t' => '12' ), 'in' => array_merge(
					$intro( __( 'Small enough to know everyone', 'zola' ), __( 'We work from one long table, and there is always a free chair.', 'zola' ), '', 'left' ),
					array( $el( 'button', array( 'link' => '#', 'style' => 'soft' ), __( 'Come and work with us', 'zola' ) ) )
				) ),
				array( 'atts' => array( 'span' => '8', 'span_t' => '12' ), 'in' => array(
					$el( 'grid', array( 'columns' => '2', 'columns_m' => '2', 'gap' => '16px' ), array_map( static fn( array $one ): array => $el( 'image', array( 'id' => $one[3], 'alt' => $one[0], 'radius' => '16px', 'ratio' => '4/3', 'caption' => 'over', 'caption_text' => $one[0] . ', ' . $one[1] ) ), $all ) ),
				) ),
			), array( 'gap' => '56px', 'gap_m' => '24px', 'valign' => 'center' ) ),
		) ),
	),
);
