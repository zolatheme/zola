<?php
/**
 * Zola Builder element: Accordion Navigation — a menu stacked, each parent
 * opening and closing its links, with no script. The branch of the page
 * viewed starts open.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Accordion Navigation element. */
function zola_builder_register_accordion_nav_element(): void {
	zola_builder_register_element( 'zola_accordion_nav', array(
		'title'   => __( 'Accordion Navigation', 'zola' ),
		'icon'    => 'list-tree',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(
			'menu'  => array( 'type' => 'select', 'label' => __( 'Menu', 'zola' ), 'default' => '', 'choices' => zola_builder_menu_choices(), 'control' => 'menu' ),
			'depth' => array( 'type' => 'number', 'label' => __( 'Levels', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 4 ),
			'lines' => array( 'type' => 'toggle', 'label' => __( 'Lines between links', 'zola' ), 'default' => '1' ),
			'label' => array( 'type' => 'text', 'label' => __( 'Name, for screen readers', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_accordion_nav',
	) );
}
add_action( 'init', 'zola_builder_register_accordion_nav_element', 9 );

function zola_builder_render_accordion_nav( array $atts ): string {
	$tree = zola_builder_menu_tree( $atts['menu'] );
	if ( ! $tree ) {
		return zola_builder_dynamic_placeholder( 'zola-el-accordion-nav', __( 'Choose a menu', 'zola' ) );
	}
	$name = '' === $atts['label'] ? '' : ' aria-label="' . esc_attr( $atts['label'] ) . '"';
	return '<nav class="zola-el-accordion-nav' . ( '' === $atts['lines'] ? '' : ' zola-el-accordion-nav--lines' ) . '"' . $name . '><ul class="zola-el-accordion-nav__menu" role="list">' . zola_builder_menu_accordion( $tree, max( 1, min( 4, (int) $atts['depth'] ) ) ) . '</ul></nav>';
}
