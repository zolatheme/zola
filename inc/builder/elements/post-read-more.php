<?php
/**
 * Zola Builder element: Post Read More — a link to the post shown. Screen
 * readers also hear the post's title, so every link in a list says where it
 * goes.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Post Read More element. */
function zola_builder_register_post_read_more_element(): void {
	zola_builder_register_element( 'zola_post_read_more', array(
		'title'   => __( 'Post Read More', 'zola' ),
		'icon'    => 'arrow-right',
		'group'   => 'dynamic',
		'styles'  => array( 'zola-builder-loop' ),
		'options' => array(
			'text' => array( 'type' => 'text', 'label' => __( 'Link text', 'zola' ), 'default' => __( 'Continue reading', 'zola' ) ),
			'look' => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'link', 'choices' => array( 'link' => __( 'Link', 'zola' ), 'primary' => __( 'Button', 'zola' ), 'secondary' => __( 'Outline button', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'link' => 'link', 'primary' => 'hand-click', 'secondary' => 'rectangle' ) ),
			'icon' => array( 'type' => 'toggle', 'label' => __( 'Show an arrow', 'zola' ), 'default' => '1' ),
		),
		'render'  => 'zola_builder_render_post_read_more',
	) );
}
add_action( 'init', 'zola_builder_register_post_read_more_element', 9 );

function zola_builder_render_post_read_more( array $atts ): string {
	$link = zola_builder_item_link();
	if ( '' === $link ) {
		return zola_builder_dynamic_placeholder( 'zola-el-read-more', __( 'Continue reading', 'zola' ) );
	}
	$text  = '' === $atts['text'] ? __( 'Continue reading', 'zola' ) : $atts['text'];
	$title = zola_builder_item_title();
	$class = 'zola-el-read-more' . ( 'link' === $atts['look'] ? '' : ' zola-el-button zola-el-button--' . $atts['look'] );
	return sprintf(
		'<p class="zola-el-dyn zola-el-read-more-line"><a class="%s" href="%s">%s%s%s</a></p>',
		esc_attr( $class ),
		esc_url( $link ),
		esc_html( $text ),
		'' === $title ? '' : '<span class="screen-reader-text">: ' . esc_html( $title ) . '</span>',
		'' === $atts['icon'] ? '' : zola_icon( 'arrow-right' )
	);
}
