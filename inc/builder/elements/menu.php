<?php
/**
 * Zola Builder element: Menu — links as a plain list, across or stacked (for a
 * footer, a sidebar, a top bar, a column of a mega menu): those of one of the
 * site's menus, or links typed in here as Menu Links.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Menu element and its Menu Link. */
function zola_builder_register_menu_element(): void {
	$site = array( 'menu' => array_values( array_diff( array_map( 'strval', array_keys( zola_builder_menu_choices() ) ), array( 'own' ) ) ) );
	zola_builder_register_element( 'zola_menu', array(
		'title'     => __( 'Menu', 'zola' ),
		'icon'      => 'list',
		'group'     => 'navigation',
		'container' => true,
		'children'  => array( 'zola_menu_link' ),
		'drop_hint' => false,
		'styles'    => array( 'zola-builder-nav' ),
		'options'   => array(
			'menu'       => array( 'type' => 'select', 'label' => __( 'Menu', 'zola' ), 'default' => '', 'choices' => array( 'own' => __( 'Links of its own, added here', 'zola' ) ) + zola_builder_menu_choices(), 'control' => 'menu' ),
			'title'      => array( 'type' => 'text', 'label' => __( 'Title above the links', 'zola' ) ),
			'direction'  => array( 'type' => 'select', 'label' => __( 'Direction', 'zola' ), 'default' => 'column', 'choices' => array( 'row' => __( 'Side by side', 'zola' ), 'column' => __( 'Stacked', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'row' => 'layout-columns', 'column' => 'layout-rows' ), 'responsive' => true ),
			'depth'      => array( 'type' => 'number', 'label' => __( 'Levels', 'zola' ), 'default' => '1', 'min' => 1, 'max' => 3, 'needs' => $site ),
			'gap'        => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '8px' ),
			'divider'    => array( 'type' => 'toggle', 'label' => __( 'Lines between links', 'zola' ) ),
			'link_color' => array( 'type' => 'color', 'label' => __( 'Link color', 'zola' ) ),
			'label'      => array( 'type' => 'text', 'label' => __( 'Name, for screen readers (the title if empty)', 'zola' ) ),
		),
		'starts'    => array(
			'own'  => array( 'label' => __( 'Links of its own', 'zola' ), 'icon' => 'link', 'atts' => array( 'menu' => 'own', 'title' => __( 'Shop', 'zola' ) ), 'children' => zola_builder_menu_links( __( 'New arrivals', 'zola' ), __( 'Best sellers', 'zola' ), __( 'Gift cards', 'zola' ) ) ),
			'site' => array( 'label' => __( 'A menu of the site', 'zola' ), 'icon' => 'menu-2' ),
		),
		'render'    => 'zola_builder_render_menu',
	) );

	zola_builder_register_element( 'zola_menu_link', array(
		'title'   => __( 'Menu Link', 'zola' ),
		'icon'    => 'link',
		'group'   => 'navigation',
		'listed'  => false,
		'options' => array(
			'link'      => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'icon'      => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ) ),
			'tag'       => array( 'type' => 'text', 'label' => __( 'Tag beside it, such as New or Sale', 'zola' ) ),
			'tag_color' => array( 'type' => 'color', 'label' => __( 'Color of the tag', 'zola' ) ),
			'new_tab'   => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-el-menu__words', 'link' => 'link' ),
		'parents' => array( 'zola_menu' ),
		'preset'  => array( 'atts' => array( 'link' => '#' ), 'content' => __( 'A new link', 'zola' ) ),
		'render'  => 'zola_builder_render_menu_link',
	) );
}
add_action( 'init', 'zola_builder_register_menu_element', 9 );

/** Menu Links with these words, for a Menu to start with. */
function zola_builder_menu_links( string ...$words ): array {
	return array_map( static fn( string $text ): array => array( 'tag' => 'zola_menu_link', 'atts' => array( 'link' => '#' ), 'content' => $text ), $words );
}

function zola_builder_render_menu( array $atts, string $inner ): string {
	if ( 'own' !== $atts['menu'] ) {
		$tree = zola_builder_menu_tree( $atts['menu'] );
		if ( ! $tree ) {
			return zola_builder_dynamic_placeholder( 'zola-el-menu', __( 'Choose a menu', 'zola' ) );
		}
		$inner = zola_builder_menu_list( $tree, max( 1, min( 3, (int) $atts['depth'] ) ), 'zola-el-menu', false );
	}
	$name  = '' === $atts['label'] ? $atts['title'] : $atts['label'];
	$style = zola_builder_style( zola_builder_device_vars( 'menu-dir', $atts, 'direction' ) + array(
		'--zb-menu-gap'   => $atts['gap'],
		'--zb-menu-color' => zola_builder_color( $atts['link_color'] ),
	) );
	return '<nav class="zola-el-menu' . ( '' === $atts['divider'] ? '' : ' zola-el-menu--divided' ) . '"' . ( '' === $name ? '' : ' aria-label="' . esc_attr( $name ) . '"' ) . zola_builder_style_attr( $style ) . '>'
		. ( '' === $atts['title'] ? '' : '<p class="zola-el-menu__title">' . esc_html( $atts['title'] ) . '</p>' )
		. '<ul class="zola-el-menu__list" role="list">' . $inner . '</ul></nav>';
}

function zola_builder_render_menu_link( array $atts, string $inner ): string {
	if ( '' === $inner ) {
		return '';
	}
	$url   = esc_url( $atts['link'] );
	$words = ( '' === $atts['icon'] ? '' : zola_icon( $atts['icon'], array( 'class' => 'zola-menu-icon' ) ) )
		. '<span class="zola-el-menu__words">' . $inner . '</span>'
		. zola_menu_tag_html( array( 'tag' => $atts['tag'], 'color' => $atts['tag_color'] ) );
	return '<li class="zola-el-menu__item">' . ( '' === $url
		? '<span class="zola-el-menu__link">' . $words . '</span>'
		: '<a class="zola-el-menu__link" href="' . $url . '"' . ( '' === $atts['new_tab'] ? '' : ' target="_blank" rel="noopener"' ) . '>' . $words . '</a>' ) . '</li>';
}
