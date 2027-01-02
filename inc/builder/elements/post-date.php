<?php
/**
 * Zola Builder element: Post Date — when the post shown was published or last
 * changed, as a <time> element.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Post Date element. */
function zola_builder_register_post_date_element(): void {
	zola_builder_register_element( 'zola_post_date', array(
		'title'   => __( 'Post Date', 'zola' ),
		'icon'    => 'calendar',
		'group'   => 'dynamic',
		'bundles' => array( 'typography' ),
		'styles'  => array( 'zola-builder-loop' ),
		'options' => array(
			'which'  => array( 'type' => 'select', 'label' => __( 'Which date', 'zola' ), 'default' => 'published', 'choices' => array( 'published' => __( 'Published', 'zola' ), 'modified' => __( 'Last updated', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'published' => 'calendar', 'modified' => 'refresh' ) ),
			'format' => array( 'type' => 'text', 'label' => __( 'Date format (empty for the site\'s, as in Settings > General)', 'zola' ) ),
			'before' => array( 'type' => 'text', 'label' => __( 'Text before the date', 'zola' ) ),
			'icon'   => array( 'type' => 'toggle', 'label' => __( 'Show a calendar icon', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_post_date',
	) );
}
add_action( 'init', 'zola_builder_register_post_date_element', 9 );

function zola_builder_render_post_date( array $atts ): string {
	$post = zola_builder_dynamic_post();
	if ( ! $post ) {
		return zola_builder_dynamic_placeholder( 'zola-el-post-date', __( 'Post date', 'zola' ) );
	}
	$modified = 'modified' === $atts['which'];
	$format   = '' === $atts['format'] ? (string) get_option( 'date_format' ) : $atts['format'];
	$shown    = $modified ? get_the_modified_date( $format, $post ) : get_the_date( $format, $post );
	$machine  = $modified ? get_the_modified_date( DATE_W3C, $post ) : get_the_date( DATE_W3C, $post );
	$parts    = zola_builder_bundle_parts( 'zola_post_date', $atts );
	$html     = '' === $atts['icon'] ? '' : zola_icon( 'calendar' );
	$html    .= '' === $atts['before'] ? '' : '<span class="zola-el-post-date__before">' . esc_html( $atts['before'] ) . '</span> ';
	$html    .= '<time datetime="' . esc_attr( (string) $machine ) . '">' . esc_html( (string) $shown ) . '</time>';
	return '<p class="zola-el-dyn zola-el-post-date' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $html . '</p>';
}
