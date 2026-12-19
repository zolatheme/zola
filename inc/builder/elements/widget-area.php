<?php
/**
 * Zola Builder element: Widget Area — the widgets of one of the site's
 * widget areas (Appearance → Widgets), placed anywhere in a page.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Two widget areas of the theme's own, for pages: they show only where a Widget Area element places them. */
function zola_builder_register_widget_areas(): void {
	foreach ( array( 1, 2 ) as $number ) {
		register_sidebar( array(
			/* translators: %d: 1 or 2. */
			'name'          => sprintf( esc_html__( 'Page widgets %d', 'zola' ), $number ),
			'id'            => 'zola-page-widgets-' . $number,
			'description'   => esc_html__( 'Shown where a Widget Area element in Zola Builder places it.', 'zola' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		) );
	}
}
add_action( 'widgets_init', 'zola_builder_register_widget_areas', 11 );

/** Register the Widget Area element. Widget areas are registered on widgets_init, which runs before this. */
function zola_builder_register_widget_area_element(): void {
	global $wp_registered_sidebars;
	$areas = array();
	foreach ( (array) $wp_registered_sidebars as $id => $sidebar ) {
		$areas[ $id ] = wp_strip_all_tags( (string) $sidebar['name'] );
	}
	zola_builder_register_element( 'zola_widgets', array(
		'title'   => __( 'Widget Area', 'zola' ),
		'icon'    => 'layout-sidebar-right',
		'group'   => 'layout',
		'help'    => __( 'Add widgets to the area chosen here under Appearance → Widgets.', 'zola' ),
		'options' => array(
			'area' => array( 'type' => 'select', 'label' => __( 'Widget area', 'zola' ), 'default' => isset( $areas['zola-page-widgets-1'] ) ? 'zola-page-widgets-1' : (string) array_key_first( $areas ), 'choices' => $areas ),
		),
		'render'  => 'zola_builder_render_widgets',
	) );
}
add_action( 'init', 'zola_builder_register_widget_area_element', 9 );

function zola_builder_render_widgets( array $atts ): string {
	if ( '' === $atts['area'] || ! is_active_sidebar( $atts['area'] ) ) {
		return '';
	}
	ob_start();
	dynamic_sidebar( $atts['area'] );
	$widgets = trim( (string) ob_get_clean() );
	return '' === $widgets ? '' : '<div class="zola-el-widgets">' . $widgets . '</div>';
}
