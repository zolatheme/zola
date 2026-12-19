<?php
/**
 * Zola Builder element: Navigation Card — a link drawn as a card: an icon, a
 * title and a line about where it leads (for menus, help pages, landing
 * pages).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Navigation Card element. */
function zola_builder_register_nav_card_element(): void {
	zola_builder_register_element( 'zola_nav_card', array(
		'title'      => __( 'Navigation Card', 'zola' ),
		'icon'       => 'layout-cards',
		'group'      => 'navigation',
		'styles'     => array( 'zola-builder-nav' ),
		'bundles'    => array( 'colors', 'box' ),
		'var_prefix' => 'navcard',
		'options'    => array(
			'icon'  => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ), 'default' => 'arrow-right' ),
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ), 'default' => __( 'Help center', 'zola' ) ),
			'text'  => array( 'type' => 'text', 'label' => __( 'Line about it', 'zola' ), 'default' => __( 'Answers to the questions we hear most.', 'zola' ) ),
			'link'  => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
		),
		'preset'     => array( 'atts' => array( 'border_width' => '1px', 'border_color' => '#e3e6eb', 'radius' => '12px' ) ),
		'render'     => 'zola_builder_render_nav_card',
	) );
}
add_action( 'init', 'zola_builder_register_nav_card_element', 9 );

function zola_builder_render_nav_card( array $atts ): string {
	$parts = zola_builder_bundle_parts( 'zola_nav_card', $atts );
	$url   = esc_url( $atts['link'] );
	$tag   = '' === $url ? 'div' : 'a';
	$inner = ( '' === $atts['icon'] ? '' : '<span class="zola-el-nav-card__icon">' . zola_icon( $atts['icon'] ) . '</span>' )
		. '<span class="zola-el-nav-card__body"><span class="zola-el-nav-card__title">' . esc_html( $atts['title'] ) . '</span>'
		. ( '' === $atts['text'] ? '' : '<span class="zola-el-nav-card__text">' . esc_html( $atts['text'] ) . '</span>' ) . '</span>';
	return '<' . $tag . ' class="zola-el-nav-card' . esc_attr( $parts['class'] ) . '"' . ( '' === $url ? '' : ' href="' . $url . '"' ) . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $inner . '</' . $tag . '>';
}
