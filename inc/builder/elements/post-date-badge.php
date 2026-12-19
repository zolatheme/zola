<?php
/**
 * Zola Builder element: Post Date Badge — the day and month the post shown was
 * published, stacked in a small box (often laid over its picture).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Post Date Badge element. */
function zola_builder_register_post_date_badge_element(): void {
	zola_builder_register_element( 'zola_post_date_badge', array(
		'title'      => __( 'Post Date Badge', 'zola' ),
		'icon'       => 'calendar-event',
		'group'      => 'dynamic',
		'bundles'    => array( 'colors', 'box' ),
		'var_prefix' => 'badge',
		'styles'     => array( 'zola-builder-loop' ),
		'options'    => array(
			'place' => array( 'type' => 'select', 'label' => __( 'Where', 'zola' ), 'default' => '', 'choices' => array( '' => __( 'In the flow', 'zola' ), 'top-left' => __( 'Over the top left corner', 'zola' ), 'top-right' => __( 'Over the top right corner', 'zola' ) ) ),
		),
		'render'     => 'zola_builder_render_post_date_badge',
	) );
}
add_action( 'init', 'zola_builder_register_post_date_badge_element', 9 );

function zola_builder_render_post_date_badge( array $atts ): string {
	$post = zola_builder_dynamic_post();
	if ( ! $post ) {
		return zola_builder_dynamic_placeholder( 'zola-el-date-badge', __( 'Date badge', 'zola' ) );
	}
	$parts = zola_builder_bundle_parts( 'zola_post_date_badge', $atts );
	$class = 'zola-el-date-badge' . $parts['class'] . ( '' === $atts['place'] ? '' : ' zola-el-date-badge--' . $atts['place'] );
	return sprintf(
		'<time class="%s" datetime="%s"%s><span class="zola-el-date-badge__day">%s</span> <span class="zola-el-date-badge__month">%s</span></time>',
		esc_attr( $class ),
		esc_attr( (string) get_the_date( DATE_W3C, $post ) ),
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		esc_html( (string) get_the_date( 'j', $post ) ),
		esc_html( (string) get_the_date( 'M', $post ) )
	);
}
