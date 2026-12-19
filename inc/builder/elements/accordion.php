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
	zola_builder_register_element( 'zola_accordion', array(
		'title'     => __( 'Accordion', 'zola' ),
		'icon'      => 'layout-list',
		'group'     => 'interactive',
		'container' => true,
		'options'   => array(
			'single' => array( 'type' => 'toggle', 'label' => __( 'Only one open at a time', 'zola' ) ),
		),
		'children'  => array( 'zola_accordion_item' ),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_accordion_item', 'atts' => array( 'title' => __( 'First question', 'zola' ) ), 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write the answer here.', 'zola' ) . '</p>' ) ) ),
				array( 'tag' => 'zola_accordion_item', 'atts' => array( 'title' => __( 'Second question', 'zola' ) ), 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write the answer here.', 'zola' ) . '</p>' ) ) ),
			),
		),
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

/** Accordion items share a name when only one may be open; the browser does the rest. */
function zola_builder_render_accordion( array $atts, string $inner ): string {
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
	return '<div class="zola-el-accordion">' . $inner . '</div>';
}

function zola_builder_render_accordion_item( array $atts, string $inner ): string {
	return sprintf(
		'<details class="zola-el-accordion__item"%s><summary class="zola-el-accordion__title">%s</summary><div class="zola-el-accordion__body">%s</div></details>',
		'' === $atts['open'] ? '' : ' open',
		esc_html( $atts['title'] ),
		$inner
	);
}
