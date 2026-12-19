<?php
/**
 * Zola Builder element: Breadcrumbs — the way from the home page to the page
 * viewed, from the theme or the SEO plugin, marked up for search engines.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Breadcrumbs element. */
function zola_builder_register_breadcrumbs_element(): void {
	zola_builder_register_element( 'zola_breadcrumbs', array(
		'title'   => __( 'Breadcrumbs', 'zola' ),
		'icon'    => 'chevron-right',
		'group'   => 'navigation',
		'bundles' => array( 'typography' ),
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(),
		'render'  => 'zola_builder_render_breadcrumbs',
	) );
}
add_action( 'init', 'zola_builder_register_breadcrumbs_element', 9 );

function zola_builder_render_breadcrumbs( array $atts ): string {
	$html = zola_breadcrumbs_html();
	if ( '' === $html ) {
		return zola_builder_dynamic_placeholder( 'zola-el-breadcrumbs', __( 'Home › Section › This page', 'zola' ) );
	}
	$parts = zola_builder_bundle_parts( 'zola_breadcrumbs', $atts );
	return '<div class="zola-el-dyn zola-el-breadcrumbs' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $html . '</div>';
}
