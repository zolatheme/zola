<?php
/**
 * Zola Builder element: Accordion and its items.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Accordion element and its items. */
function zola_builder_register_accordion_element(): void {
	$boxes = array( 'look' => array( 'boxes', 'filled' ) );
	$mark  = array( 'mark' => array( '', 'plus', 'caret' ) );
	zola_builder_register_element( 'zola_accordion', array(
		'title'     => __( 'Accordion', 'zola' ),
		'icon'      => 'layout-list',
		'group'     => 'interactive',
		'container' => true,
		'options'   => array(
			'single'     => array( 'type' => 'toggle', 'label' => __( 'Only one open at a time', 'zola' ) ),
			'faq'        => array( 'type' => 'toggle', 'label' => __( 'These are questions and answers (tells search engines)', 'zola' ) ),
			'look'       => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'choices' => array( '' => __( 'Lines between', 'zola' ), 'boxes' => __( 'Outlined boxes', 'zola' ), 'filled' => __( 'Filled boxes', 'zola' ), 'plain' => __( 'Nothing between', 'zola' ) ) ),
			'gap'        => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'needs' => array( 'look' => array( 'boxes', 'filled', 'plain' ) ) ),
			'radius'     => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ), 'placeholder' => '10px', 'needs' => $boxes ),
			'line_color' => array( 'type' => 'color', 'label' => __( 'Line color', 'zola' ), 'needs' => array( 'look' => array( '', 'boxes' ) ) ),
			'bg'         => array( 'type' => 'color', 'label' => __( 'Background', 'zola' ), 'needs' => $boxes ),
			'on_bg'      => array( 'type' => 'color', 'label' => __( 'Background of an open one', 'zola' ), 'needs' => $boxes ),
			'size'       => array( 'type' => 'length', 'label' => __( 'Text size of the titles', 'zola' ) ),
			'color'      => array( 'type' => 'color', 'label' => __( 'Title color', 'zola' ) ),
			'on_color'   => array( 'type' => 'color', 'label' => __( 'Title color of an open one', 'zola' ) ),
			'mark'       => array( 'type' => 'select', 'label' => __( 'Sign that it opens', 'zola' ), 'choices' => array( '' => __( 'Angle', 'zola' ), 'plus' => __( 'Plus', 'zola' ), 'caret' => __( 'Triangle', 'zola' ), 'none' => __( 'None', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'chevron-down', 'plus' => 'plus', 'caret' => 'player-play', 'none' => 'x' ) ),
			'mark_at'    => array( 'type' => 'select', 'label' => __( 'Where the sign is', 'zola' ), 'choices' => array( '' => __( 'At the end', 'zola' ), 'start' => __( 'Before the title', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'arrow-bar-to-right', 'start' => 'arrow-bar-to-left' ), 'needs' => $mark ),
			'mark_size'  => array( 'type' => 'length', 'label' => __( 'Size of the sign', 'zola' ), 'needs' => $mark ),
			'mark_color' => array( 'type' => 'color', 'label' => __( 'Color of the sign', 'zola' ), 'needs' => $mark ),
		),
		'children'  => array( 'zola_accordion_item' ),
		'styles'    => array( 'zola-builder-accordion' ),
		'starts'    => zola_builder_accordion_starts(),
		'render'    => 'zola_builder_render_accordion',
	) );

	zola_builder_register_element( 'zola_accordion_item', array(
		'title'     => __( 'Accordion Item', 'zola' ),
		'icon'      => 'list-details',
		'group'     => 'interactive',
		'listed'    => false,
		'container' => true,
		'options'   => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
			'open'  => array( 'type' => 'toggle', 'label' => __( 'Open at first', 'zola' ) ),
			'icon'  => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ) ),
		),
		'parents'   => array( 'zola_accordion' ),
		'preset'    => array(
			'atts'     => array( 'title' => __( 'New question', 'zola' ) ),
			'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write the answer here.', 'zola' ) . '</p>' ) ),
		),
		'render'    => 'zola_builder_render_accordion_item',
	) );
}
add_action( 'init', 'zola_builder_register_accordion_element', 9 );

/** What a new accordion can start as. */
function zola_builder_accordion_starts(): array {
	$item = static fn( string $title, string $text, array $atts = array() ): array => array( 'tag' => 'zola_accordion_item', 'atts' => array( 'title' => $title ) + $atts, 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html( $text ) . '</p>' ) ) );
	$some = array( $item( __( 'First question', 'zola' ), __( 'Write the answer here.', 'zola' ) ), $item( __( 'Second question', 'zola' ), __( 'Write the answer here.', 'zola' ) ) );
	return array(
		'lines' => array( 'label' => __( 'Lines between', 'zola' ), 'icon' => 'layout-list', 'children' => $some ),
		'boxes' => array( 'label' => __( 'Boxes', 'zola' ), 'icon' => 'layout-rows', 'atts' => array( 'look' => 'boxes', 'single' => '1' ), 'children' => $some ),
		'faq'   => array(
			'label'    => __( 'Questions and answers', 'zola' ),
			'icon'     => 'help-circle',
			'atts'     => array( 'faq' => '1', 'look' => 'filled', 'mark' => 'plus', 'single' => '1' ),
			'children' => array(
				$item( __( 'How long does delivery take?', 'zola' ), __( 'Say how many days, and to where.', 'zola' ), array( 'open' => '1' ) ),
				$item( __( 'Can I return what I bought?', 'zola' ), __( 'Say within how many days and how.', 'zola' ) ),
				$item( __( 'How can I pay?', 'zola' ), __( 'Name every way to pay.', 'zola' ) ),
				$item( __( 'How do I reach you?', 'zola' ), __( 'Name the ways and the hours.', 'zola' ) ),
			),
		),
		'icons' => array( 'label' => __( 'With icons', 'zola' ), 'icon' => 'list-details', 'atts' => array( 'look' => 'plain', 'mark' => 'caret', 'mark_at' => 'start' ), 'children' => array( $item( __( 'Delivery', 'zola' ), __( 'Write your text here.', 'zola' ), array( 'icon' => 'truck-delivery' ) ), $item( __( 'Payment', 'zola' ), __( 'Write your text here.', 'zola' ), array( 'icon' => 'credit-card' ) ) ) ),
	);
}

/**
 * The questions of the page's accordions that hold some, for search engines.
 * They are gathered while the page is drawn and printed once in the footer,
 * since a page may say only once that it answers questions.
 *
 * @param array<string,string>|null $add More of them, question => answer.
 */
function zola_builder_faq( ?array $add = null ): array {
	static $questions = array();
	if ( null !== $add ) {
		if ( ! $questions ) {
			add_action( 'wp_footer', 'zola_builder_print_faq' );
		}
		$questions = $add + $questions;
	}
	return $questions;
}

function zola_builder_print_faq(): void {
	$data = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => array_map( static fn( string|int $question, string $answer ): array => array(
			'@type'          => 'Question',
			'name'           => (string) $question,
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $answer ),
		), array_keys( zola_builder_faq() ), zola_builder_faq() ),
	);
	wp_print_inline_script_tag( (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), array( 'type' => 'application/ld+json' ) );
}

/** The title and the words of each item that has both, question => answer. */
function zola_builder_accordion_questions( array $items ): array {
	$questions = array();
	foreach ( $items as $item ) {
		$question = trim( (string) ( $item['atts']['title'] ?? '' ) );
		$answer   = zola_builder_plain_text( zola_builder_serialize_tree( $item['children'] ) );
		if ( '' !== $question && '' !== $answer && zola_builder_conditions_met( $item['atts'] ) ) {
			$questions[ $question ] = $answer;
		}
	}
	return $questions;
}

/** Accordion items share a name when only one may be open; the browser does the rest. */
function zola_builder_render_accordion( array $atts, string $inner, string $tag, array $node ): string {
	if ( '' !== $atts['faq'] && ! zola_builder_is_preview() ) {
		zola_builder_faq( zola_builder_accordion_questions( $node['children'] ) );
	}
	if ( '' !== $atts['single'] ) {
		$name = wp_unique_id( 'zola-accordion-' );
		$tags = new WP_HTML_Tag_Processor( $inner );
		$open = false;
		while ( $tags->next_tag( array( 'class_name' => 'zola-el-accordion__item' ) ) ) {
			// Items of an accordion inside this one already have their own name.
			if ( null !== $tags->get_attribute( 'name' ) ) {
				continue;
			}
			$tags->set_attribute( 'name', $name );
			if ( $tags->get_attribute( 'open' ) && $open ) {
				$tags->remove_attribute( 'open' );
			}
			$open = $open || $tags->get_attribute( 'open' );
		}
		$inner = $tags->get_updated_html();
	}
	$class = 'zola-el-accordion';
	foreach ( array( $atts['look'], $atts['mark'], $atts['mark_at'] ) as $part ) {
		$class .= '' === $part ? '' : ' zola-el-accordion--' . $part;
	}
	$style = zola_builder_style( array(
		'--zb-acc-gap'        => $atts['gap'],
		'--zb-acc-radius'     => $atts['radius'],
		'--zb-acc-line'       => zola_builder_color( $atts['line_color'] ),
		'--zb-acc-bg'         => zola_builder_color( $atts['bg'] ),
		'--zb-acc-on-bg'      => zola_builder_color( $atts['on_bg'] ),
		// Words that read on those backgrounds, whatever the page's own color is.
		'--zb-acc-text'       => zola_builder_letters_on( $atts['bg'] ),
		'--zb-acc-on-text'    => zola_builder_letters_on( '' === $atts['on_bg'] ? $atts['bg'] : $atts['on_bg'] ),
		'--zb-acc-size'       => $atts['size'],
		'--zb-acc-title'      => zola_builder_color( $atts['color'] ),
		'--zb-acc-on'         => zola_builder_color( $atts['on_color'] ),
		'--zb-acc-icon'       => $atts['mark_size'],
		'--zb-acc-icon-color' => zola_builder_color( $atts['mark_color'] ),
	) );
	return '<div class="' . esc_attr( $class ) . '"' . zola_builder_style_attr( $style ) . '>' . $inner . '</div>';
}

function zola_builder_render_accordion_item( array $atts, string $inner ): string {
	return sprintf(
		'<details class="zola-el-accordion__item"%s><summary class="zola-el-accordion__title">%s%s</summary><div class="zola-el-accordion__body">%s</div></details>',
		'' === $atts['open'] ? '' : ' open',
		zola_icon( $atts['icon'], array( 'class' => 'zola-el-accordion__icon' ) ),
		esc_html( $atts['title'] ),
		$inner
	);
}
