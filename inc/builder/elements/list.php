<?php
/**
 * Zola Builder element: List — lines of text, each after an icon from the
 * theme's set, and its child List Item.
 *
 * The list's icon reaches its items as a CSS mask in a custom property, so
 * an item draws the icon of its list unless it names one of its own.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the List element and its List Item. */
function zola_builder_register_list_element(): void {
	$item = static fn( string $text ): array => array( 'tag' => 'zola_list_item', 'content' => $text );
	zola_builder_register_element( 'zola_list', array(
		'title'     => __( 'List', 'zola' ),
		'icon'      => 'list',
		'container' => true,
		'options'   => array(
			'icon'       => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ), 'default' => 'check' ),
			'icon_color' => array( 'type' => 'color', 'label' => __( 'Icon color', 'zola' ) ),
			'icon_size'  => array( 'type' => 'length', 'label' => __( 'Icon size', 'zola' ), 'default' => '1.15em' ),
			'layout'     => array( 'type' => 'select', 'label' => __( 'Layout', 'zola' ), 'default' => 'stack', 'choices' => array( 'stack' => __( 'One under another', 'zola' ), 'inline' => __( 'In a line', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'inline' => 'layout-columns', 'stack' => 'layout-rows' ) ),
			'gap'        => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '10px' ),
			'divider'    => array( 'type' => 'toggle', 'label' => __( 'Line between items', 'zola' ) ),
		),
		'children'  => array( 'zola_list_item' ),
		'styles'    => array( 'zola-builder-list' ),
		'preset'    => array(
			'children' => array( $item( __( 'Free delivery on every order', 'zola' ) ), $item( __( 'Thirty days to change your mind', 'zola' ) ), $item( __( 'Help from real people', 'zola' ) ) ),
		),
		'render'    => 'zola_builder_render_list',
	) );

	zola_builder_register_element( 'zola_list_item', array(
		'title'   => __( 'List Item', 'zola' ),
		'icon'    => 'list-check',
		'listed'  => false,
		'options' => array(
			'icon' => array( 'type' => 'icon', 'label' => __( 'Icon of its own (the list\'s if empty)', 'zola' ) ),
			'link' => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-el-list__text' ),
		'parents' => array( 'zola_list' ),
		'preset'  => array( 'content' => __( 'A new line', 'zola' ) ),
		'render'  => 'zola_builder_render_list_item',
	) );
}
add_action( 'init', 'zola_builder_register_list_element', 9 );

function zola_builder_render_list( array $atts, string $inner ): string {
	$class  = 'zola-el-list zola-el-list--' . $atts['layout'] . ( '' === $atts['divider'] ? '' : ' zola-el-list--divided' );
	$style  = zola_builder_style( array(
		'--zb-list-icon'  => zola_icon_css_url( $atts['icon'] ),
		'--zb-list-color' => zola_builder_color( $atts['icon_color'] ),
		'--zb-list-size'  => zola_sanitize_css_length( $atts['icon_size'] ),
		'--zb-list-gap'   => zola_sanitize_css_length( $atts['gap'] ),
	) );
	// role="list" keeps the list a list for screen readers that drop it when its bullets are hidden.
	return '<ul class="' . esc_attr( $class ) . '" role="list"' . zola_builder_style_attr( $style ) . '>' . $inner . '</ul>';
}

function zola_builder_render_list_item( array $atts, string $inner ): string {
	if ( '' === $inner ) {
		return '';
	}
	$own  = zola_icon_css_url( $atts['icon'] );
	$text = '<span class="zola-el-list__text">' . $inner . '</span>';
	$url  = esc_url( $atts['link'] );
	if ( '' !== $url ) {
		$text = '<a class="zola-el-list__link" href="' . $url . '">' . $text . '</a>';
	}
	return '<li class="zola-el-list__item"' . zola_builder_style_attr( '' === $own ? '' : '--zb-list-icon:' . $own ) . '><span class="zola-el-list__icon" aria-hidden="true"></span>' . $text . '</li>';
}
