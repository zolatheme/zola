<?php
/**
 * Zola Builder element: Off-Canvas Menu — a button that slides a panel in
 * from the side, holding a menu and any elements put inside it.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Off-Canvas Menu element. */
function zola_builder_register_offcanvas_element(): void {
	zola_builder_register_element( 'zola_offcanvas', array(
		'title'      => __( 'Off-Canvas Menu', 'zola' ),
		'icon'       => 'layout-sidebar',
		'group'      => 'navigation',
		'container'  => true,
		'styles'     => array( 'zola-builder-nav' ),
		'bundles'    => array( 'colors' ),
		'var_prefix' => 'panel',
		'help'       => __( 'Elements put inside show in the panel, under the menu.', 'zola' ),
		'options'    => array(
			'menu'       => array( 'type' => 'select', 'label' => __( 'Menu', 'zola' ), 'default' => '', 'choices' => array( 'none' => __( 'No menu', 'zola' ) ) + zola_builder_menu_choices(), 'control' => 'menu' ),
			'depth'      => array( 'type' => 'number', 'label' => __( 'Levels', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 4 ),
			'icon'       => array( 'type' => 'icon', 'label' => __( 'Button icon', 'zola' ), 'default' => 'menu-2' ),
			'text'       => array( 'type' => 'text', 'label' => __( 'Button text', 'zola' ), 'default' => __( 'Menu', 'zola' ) ),
			'show_text'  => array( 'type' => 'toggle', 'label' => __( 'Show the button text', 'zola' ) ),
			'side'       => array( 'type' => 'select', 'label' => __( 'Opens from', 'zola' ), 'default' => 'left', 'choices' => array( 'left' => __( 'The left', 'zola' ), 'right' => __( 'The right', 'zola' ) ), 'control' => 'buttons' ),
			'width'      => array( 'type' => 'length', 'label' => __( 'Panel width', 'zola' ), 'default' => '340px' ),
		),
		'render'     => 'zola_builder_render_offcanvas',
	) );
}
add_action( 'init', 'zola_builder_register_offcanvas_element', 9 );

function zola_builder_render_offcanvas( array $atts, string $inner ): string {
	$id    = wp_unique_id( 'zola-offcanvas-' );
	$text  = '' === $atts['text'] ? __( 'Menu', 'zola' ) : $atts['text'];
	$menu  = '';
	if ( 'none' !== $atts['menu'] ) {
		$tree = zola_builder_menu_tree( $atts['menu'] );
		$menu = $tree ? '<nav class="zola-el-accordion-nav" aria-label="' . esc_attr( $text ) . '"><ul class="zola-el-accordion-nav__menu" role="list">' . zola_builder_menu_accordion( $tree, max( 1, min( 4, (int) $atts['depth'] ) ) ) . '</ul></nav>' : '';
	}
	$parts = zola_builder_bundle_parts( 'zola_offcanvas', $atts );
	$style = zola_builder_style( $parts['style'] + array( '--zb-panel-w' => $atts['width'] ) );
	$open  = zola_builder_panel_button( $id, '' === $atts['icon'] ? 'menu-2' : $atts['icon'], $text, '' !== $atts['show_text'], 'zola-el-offcanvas__open' );
	return '<div class="zola-el-offcanvas">' . $open . zola_builder_panel( $id, $menu . $inner, $text, $atts['side'], $style ) . '</div>';
}
