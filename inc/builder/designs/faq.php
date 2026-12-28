<?php
/**
 * Zola Builder designs: questions and answers.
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

$answers = array_map( static fn( int $n, array $one ): array => $el( 'accordion_item', array( 'title' => $one[0], 'open' => 0 === $n ? '1' : '' ), array( $text( $one[1] ) ) ), range( 0, 3 ), array(
	array( __( 'How long does it take?', 'zola' ), __( 'Most jobs take two to three weeks. You get a date before we start, and we keep it.', 'zola' ) ),
	array( __( 'What does it cost?', 'zola' ), __( 'That depends on the size. After a short call you get a fixed price in writing.', 'zola' ) ),
	array( __( 'Can I change my mind?', 'zola' ), __( 'Yes. Until we begin you can stop at no cost, and afterwards you pay only for what is done.', 'zola' ) ),
	array( __( 'How do I get help later?', 'zola' ), __( 'Call or write on any weekday. The same people who did the work will answer.', 'zola' ) ),
) );

return array(
	'faq'      => array(
		'title' => __( 'One under another', 'zola' ),
		'tree'  => $el( 'section', array( 'width' => 'content' ), array_merge(
			$intro( __( 'Common questions', 'zola' ) ),
			array( $el( 'accordion', array( 'faq' => '1' ), $answers ) )
		) ),
	),
	'faq-side' => array(
		'title' => __( 'Beside a heading and a button', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '4', 'span_t' => '12' ), 'in' => array_merge(
					$intro( __( 'Before you ask', 'zola' ), __( 'If your question is not here, we are happy to answer it in person.', 'zola' ), '', 'left' ),
					array( $el( 'button', array( 'link' => '#' ), __( 'Ask us anything', 'zola' ) ) )
				) ),
				array( 'atts' => array( 'span' => '8', 'span_t' => '12' ), 'in' => array( $el( 'accordion', array( 'faq' => '1', 'look' => 'boxes', 'mark' => 'plus', 'gap' => '12px', 'radius' => '12px', 'bg' => 'global:paper' ), $answers ) ) ),
			), array( 'gap' => '56px', 'gap_m' => '24px' ) ),
		) ),
	),
);
