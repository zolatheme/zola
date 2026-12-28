<?php
/**
 * Zola Builder element: Dark Mode Button — changes the site between light and
 * dark. It works while the site styles let the visitor choose
 * (inc/functions/palette.php) and takes the place of the button in the corner.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Dark Mode Button element. */
function zola_builder_register_scheme_switch_element(): void {
	zola_builder_register_element( 'zola_scheme_switch', array(
		'title'   => __( 'Dark Mode Button', 'zola' ),
		'icon'    => 'moon',
		'group'   => 'navigation',
		'help'    => __( 'It shows while Styles > Colors lets the visitor choose between light and dark.', 'zola' ),
		'options' => array(
			'size'  => array( 'type' => 'length', 'label' => __( 'Icon size', 'zola' ), 'placeholder' => '20px' ),
			'color' => array( 'type' => 'color', 'label' => __( 'Color', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_scheme_switch',
	) );
}
add_action( 'init', 'zola_builder_register_scheme_switch_element', 9 );

function zola_builder_render_scheme_switch( array $atts ): string {
	if ( 'switch' !== zola_color_scheme() && ! zola_builder_is_preview() ) {
		return '';
	}
	return zola_color_scheme_button( 'zola-el-scheme', zola_builder_style_attr( zola_builder_style( array( 'font-size' => $atts['size'], 'color' => zola_builder_color( $atts['color'] ) ) ) ) );
}
