<?php
/**
 * Zola Builder element: Navigation — a menu as a bar with dropdowns, which
 * turns into a menu button and a side panel on smaller screens.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Navigation element. */
function zola_builder_register_navigation_element(): void {
	zola_builder_register_element( 'zola_navigation', array(
		'title'      => __( 'Navigation', 'zola' ),
		'icon'       => 'menu-2',
		'group'      => 'navigation',
		'styles'     => array( 'zola-builder-nav' ),
		'bundles'    => array( 'colors' ),
		'var_prefix' => 'nav',
		'options'    => array(
			'menu'     => array( 'type' => 'select', 'label' => __( 'Menu', 'zola' ), 'default' => '', 'choices' => zola_builder_menu_choices() ),
			'depth'    => array( 'type' => 'number', 'label' => __( 'Levels', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 4 ),
			'look'     => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'plain', 'choices' => array( 'plain' => __( 'Plain', 'zola' ), 'underline' => __( 'Underline', 'zola' ), 'pills' => __( 'Pills', 'zola' ) ), 'control' => 'buttons' ),
			'gap'      => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '8px' ),
			'collapse' => array( 'type' => 'select', 'label' => __( 'Becomes a menu button', 'zola' ), 'default' => 'tablet', 'choices' => array( 'tablet' => __( 'On tablets and phones', 'zola' ), 'mobile' => __( 'On phones', 'zola' ), 'never' => __( 'Never', 'zola' ) ) ),
			'side'     => array( 'type' => 'select', 'label' => __( 'The menu panel opens from', 'zola' ), 'default' => 'left', 'choices' => array( 'left' => __( 'The left', 'zola' ), 'right' => __( 'The right', 'zola' ) ), 'control' => 'buttons' ),
			'label'    => array( 'type' => 'text', 'label' => __( 'Name, for screen readers', 'zola' ), 'default' => __( 'Main menu', 'zola' ) ),
		),
		'render'     => 'zola_builder_render_navigation',
	) );
}
add_action( 'init', 'zola_builder_register_navigation_element', 9 );

function zola_builder_render_navigation( array $atts ): string {
	$tree = zola_builder_menu_tree( $atts['menu'] );
	if ( ! $tree ) {
		return zola_builder_dynamic_placeholder( 'zola-el-nav', __( 'Choose a menu', 'zola' ) );
	}
	$depth = max( 1, min( 4, (int) $atts['depth'] ) );
	$label = '' === $atts['label'] ? __( 'Main menu', 'zola' ) : $atts['label'];
	$parts = zola_builder_bundle_parts( 'zola_navigation', $atts );
	$class = 'zola-el-nav zola-el-nav--' . $atts['look'] . ' zola-el-nav--collapse-' . $atts['collapse'] . $parts['class'];
	$style = zola_builder_style( $parts['style'] + array( '--zb-nav-gap' => $atts['gap'] ) );
	$html  = '<ul class="zola-el-nav__menu" role="list">' . zola_builder_menu_list( $tree, $depth, 'zola-el-nav' ) . '</ul>';
	if ( 'never' !== $atts['collapse'] && ! zola_builder_is_preview() ) {
		$id    = wp_unique_id( 'zola-nav-panel-' );
		$html .= zola_builder_panel_button( $id, 'menu-2', __( 'Menu', 'zola' ), true, 'zola-el-nav__toggle' );
		$html .= zola_builder_panel( $id, '<ul class="zola-el-accordion-nav__menu" role="list">' . zola_builder_menu_accordion( $tree, $depth ) . '</ul>', $label, $atts['side'] );
	}
	return '<nav class="' . esc_attr( $class ) . '" aria-label="' . esc_attr( $label ) . '"' . zola_builder_style_attr( $style ) . '>' . $html . '</nav>';
}
