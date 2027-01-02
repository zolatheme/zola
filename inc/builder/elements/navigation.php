<?php
/**
 * Zola Builder element: Navigation — a menu as a bar with dropdowns and mega
 * menus, which turns into a menu button and a side panel on smaller screens,
 * or as an upright list whose submenus open beside it.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Navigation element. */
function zola_builder_register_navigation_element(): void {
	$bar = array( 'direction' => array( '' ) );
	zola_builder_register_element( 'zola_navigation', array(
		'title'      => __( 'Navigation', 'zola' ),
		'icon'       => 'menu-2',
		'group'      => 'navigation',
		'styles'     => array( 'zola-builder-nav' ),
		'scripts'    => array( 'zola-builder-header' ),
		'bundles'    => array( 'colors', 'letters' ),
		'var_prefix' => 'nav',
		'options'    => array(
			'menu'        => array( 'type' => 'select', 'label' => __( 'Menu', 'zola' ), 'default' => '', 'choices' => zola_builder_menu_choices(), 'control' => 'menu' ),
			'direction'   => array( 'type' => 'select', 'label' => __( 'Direction', 'zola' ), 'choices' => array( '' => __( 'A bar', 'zola' ), 'upright' => __( 'Upright, opening beside it', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'layout-columns', 'upright' => 'layout-rows' ) ),
			'depth'       => array( 'type' => 'number', 'label' => __( 'Levels', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 4 ),
			'look'        => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'plain', 'choices' => array( 'plain' => __( 'Plain', 'zola' ), 'underline' => __( 'Underline', 'zola' ), 'pills' => __( 'Pills', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'plain' => 'letter-t', 'underline' => 'underline', 'pills' => 'capsule-horizontal' ) ),
			'size'        => array( 'type' => 'length', 'label' => __( 'Text size', 'zola' ) ),
			'gap'         => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '8px' ),
			'collapse'    => array( 'type' => 'select', 'label' => __( 'Becomes a menu button', 'zola' ), 'default' => 'tablet', 'choices' => array( 'tablet' => __( 'On tablets and phones', 'zola' ), 'mobile' => __( 'On phones', 'zola' ), 'never' => __( 'Never', 'zola' ) ), 'needs' => $bar ),
			'side'        => array( 'type' => 'select', 'label' => __( 'The menu panel opens from', 'zola' ), 'default' => 'left', 'choices' => array( 'left' => __( 'The left', 'zola' ), 'right' => __( 'The right', 'zola' ) ), 'control' => 'buttons', 'needs' => $bar ),
			'label'       => array( 'type' => 'text', 'label' => __( 'Name, for screen readers', 'zola' ), 'default' => __( 'Main menu', 'zola' ) ),
			'drop_bg'     => array( 'type' => 'color', 'label' => __( 'Background', 'zola' ), 'group' => 'dropdown' ),
			'drop_color'  => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ), 'group' => 'dropdown' ),
			'drop_width'  => array( 'type' => 'length', 'label' => __( 'Least width', 'zola' ), 'placeholder' => '220px', 'group' => 'dropdown' ),
			'drop_pad'    => array( 'type' => 'length', 'label' => __( 'Padding', 'zola' ), 'placeholder' => '8px', 'group' => 'dropdown' ),
			'drop_radius' => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ), 'placeholder' => '10px', 'group' => 'dropdown' ),
			'drop_line'   => array( 'type' => 'color', 'label' => __( 'Border color', 'zola' ), 'group' => 'dropdown' ),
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
	$depth   = max( 1, min( 4, (int) $atts['depth'] ) );
	$label   = '' === $atts['label'] ? __( 'Main menu', 'zola' ) : $atts['label'];
	$parts   = zola_builder_bundle_parts( 'zola_navigation', $atts );
	$upright = 'upright' === $atts['direction'];
	$folds   = ! $upright && 'never' !== $atts['collapse'];
	$class   = 'zola-el-nav zola-el-nav--' . $atts['look'] . ( $upright ? ' zola-el-nav--upright' : '' ) . ( $folds ? ' zola-el-nav--collapse-' . $atts['collapse'] : '' ) . $parts['class'];
	$style   = zola_builder_style( $parts['style'] + array(
		'--zb-nav-gap'     => $atts['gap'],
		'--zb-drop-bg'     => zola_builder_color( $atts['drop_bg'] ),
		'--zb-drop-color'  => '' === $atts['drop_color'] ? zola_builder_letters_on( $atts['drop_bg'] ) : zola_builder_color( $atts['drop_color'] ),
		'--zb-drop-w'      => $atts['drop_width'],
		'--zb-drop-pad'    => $atts['drop_pad'],
		'--zb-drop-radius' => $atts['drop_radius'],
		'--zb-drop-line'   => zola_builder_color( $atts['drop_line'] ),
		'font-size'        => $atts['size'],
	) );
	$html    = '<ul class="zola-el-nav__menu" role="list">' . zola_builder_menu_list( $tree, $depth, 'zola-el-nav' ) . '</ul>';
	if ( $folds && ! zola_builder_is_preview() ) {
		$id    = wp_unique_id( 'zola-nav-panel-' );
		$html .= zola_builder_panel_button( $id, 'menu-2', __( 'Menu', 'zola' ), true, 'zola-el-nav__toggle' );
		$html .= zola_builder_panel( $id, '<ul class="zola-el-accordion-nav__menu" role="list">' . zola_builder_menu_accordion( $tree, $depth ) . '</ul>', $label, $atts['side'] );
	}
	return '<nav class="' . esc_attr( $class ) . '" aria-label="' . esc_attr( $label ) . '"' . zola_builder_style_attr( $style ) . '>' . $html . '</nav>';
}
