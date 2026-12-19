<?php
/**
 * Zola Builder element: Tabs and each tab.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Tabs element and each tab. */
function zola_builder_register_tabs_element(): void {
	zola_builder_register_element( 'zola_tabs', array(
		'title'     => __( 'Tabs', 'zola' ),
		'icon'      => 'tabs',
		'group'     => 'interactive',
		'container' => true,
		'options'   => array(
			'align' => array( 'type' => 'select', 'label' => __( 'Align the tabs', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
		),
		'children'  => array( 'zola_tab' ),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_tab', 'atts' => array( 'title' => __( 'First tab', 'zola' ) ), 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ) ),
				array( 'tag' => 'zola_tab', 'atts' => array( 'title' => __( 'Second tab', 'zola' ) ), 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ) ),
			),
		),
		'render'    => 'zola_builder_render_tabs',
	) );

	zola_builder_register_element( 'zola_tab', array(
		'title'     => __( 'Tab', 'zola' ),
		'icon'      => 'app-window',
		'group'     => 'interactive',
		'listed'    => false,
		'container' => true,
		'options'   => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
		),
		'parents'   => array( 'zola_tabs' ),
		'preset'    => array(
			'atts'     => array( 'title' => __( 'New tab', 'zola' ) ),
			'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ),
		),
		'render'    => 'zola_builder_render_tab',
	) );
}
add_action( 'init', 'zola_builder_register_tabs_element', 9 );

/**
 * The buttons are printed here so nothing moves when the script starts; the
 * script in theme.js adds the behavior and the ARIA roles. Without it, every
 * panel shows with its title.
 */
function zola_builder_render_tabs( array $atts, string $inner, string $tag, array $node ): string {
	$buttons = '';
	foreach ( $node['children'] as $index => $child ) {
		$buttons .= sprintf( '<button type="button" class="zola-el-tabs__button%s">%s</button>', 0 === $index ? ' is-active' : '', esc_html( $child['atts']['title'] ?? '' ) );
	}
	return sprintf( '<div class="zola-el-tabs"><div class="zola-el-tabs__list zola-el-tabs__list--%s">%s</div>%s</div>', esc_attr( $atts['align'] ), $buttons, $inner );
}

function zola_builder_render_tab( array $atts, string $inner ): string {
	return '<div class="zola-el-tab"><p class="zola-el-tab__title">' . esc_html( $atts['title'] ) . '</p>' . $inner . '</div>';
}
