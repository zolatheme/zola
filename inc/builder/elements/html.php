<?php
/**
 * Zola Builder element: HTML — markup of your own, such as a booking widget
 * or an embed code from another service.
 *
 * It follows WordPress' own rule for raw markup: people who may post
 * unfiltered HTML (administrators and editors on a single site) keep it as
 * typed; for everyone else it is cleaned as post content is when saved.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the HTML element. */
function zola_builder_register_html_element(): void {
	zola_builder_register_element( 'zola_html', array(
		'title'   => __( 'HTML', 'zola' ),
		'icon'    => 'code',
		'help'    => __( 'Scripts do not run in the editor; view the page to see them work.', 'zola' ),
		'content' => array( 'type' => 'html', 'label' => __( 'HTML code', 'zola' ) ),
		'render'  => 'zola_builder_render_html_element',
	) );
}
add_action( 'init', 'zola_builder_register_html_element', 9 );

function zola_builder_render_html_element( array $atts, string $inner ): string {
	return '' === trim( $inner ) ? '' : '<div class="zola-el-html">' . $inner . '</div>';
}
