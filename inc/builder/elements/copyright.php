<?php
/**
 * Zola Builder element: Copyright — the line at the end of a footer, whose
 * year is always this one.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Copyright element. */
function zola_builder_register_copyright_element(): void {
	zola_builder_register_element( 'zola_copyright', array(
		'title'   => __( 'Copyright', 'zola' ),
		'icon'    => 'copyright',
		'group'   => 'navigation',
		'bundles' => array( 'typography' ),
		'options' => array(
			'text' => array( 'type' => 'text', 'label' => __( 'Text. {year} is this year and {site} the name of the site.', 'zola' ), 'default' => '© {year} {site}' ),
			'size' => array( 'default' => '14px' ),
		),
		'render'  => 'zola_builder_render_copyright',
	) );
}
add_action( 'init', 'zola_builder_register_copyright_element', 9 );

function zola_builder_render_copyright( array $atts ): string {
	$parts = zola_builder_bundle_parts( 'zola_copyright', $atts );
	$text  = strtr( $atts['text'], array( '{year}' => wp_date( 'Y' ), '{site}' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	return '' === trim( $text ) ? '' : '<p class="zola-el-paragraph zola-el-copyright' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . esc_html( $text ) . '</p>';
}
