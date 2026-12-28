<?php
/**
 * Zola Builder element: Menu — a menu's links as a plain list, across or
 * stacked (for a footer, a sidebar, a top bar).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Menu element. */
function zola_builder_register_menu_element(): void {
	zola_builder_register_element( 'zola_menu', array(
		'title'   => __( 'Menu', 'zola' ),
		'icon'    => 'list',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(
			'menu'      => array( 'type' => 'select', 'label' => __( 'Menu', 'zola' ), 'default' => '', 'choices' => zola_builder_menu_choices() ),
			'direction' => array( 'type' => 'select', 'label' => __( 'Direction', 'zola' ), 'default' => 'column', 'choices' => array( 'row' => __( 'Side by side', 'zola' ), 'column' => __( 'Stacked', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'row' => 'layout-columns', 'column' => 'layout-rows' ), 'responsive' => true ),
			'depth'     => array( 'type' => 'number', 'label' => __( 'Levels', 'zola' ), 'default' => '1', 'min' => 1, 'max' => 3 ),
			'gap'       => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '8px' ),
			'label'     => array( 'type' => 'text', 'label' => __( 'Name, for screen readers', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_menu',
	) );
}
add_action( 'init', 'zola_builder_register_menu_element', 9 );

function zola_builder_render_menu( array $atts ): string {
	$tree = zola_builder_menu_tree( $atts['menu'] );
	if ( ! $tree ) {
		return zola_builder_dynamic_placeholder( 'zola-el-menu', __( 'Choose a menu', 'zola' ) );
	}
	$style = zola_builder_style( zola_builder_device_vars( 'menu-dir', $atts, 'direction' ) + array( '--zb-menu-gap' => $atts['gap'] ) );
	$list  = '<ul class="zola-el-menu__list" role="list">' . zola_builder_menu_list( $tree, max( 1, min( 3, (int) $atts['depth'] ) ), 'zola-el-menu' ) . '</ul>';
	$name  = '' === $atts['label'] ? '' : ' aria-label="' . esc_attr( $atts['label'] ) . '"';
	return '<nav class="zola-el-menu"' . $name . zola_builder_style_attr( $style ) . '>' . $list . '</nav>';
}
