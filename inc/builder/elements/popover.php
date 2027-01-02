<?php
/**
 * Zola Builder element: Popover — a button that opens a small panel over the
 * page, for a size guide, a note or the small print.
 *
 * It uses the browser's own popover: no script, it closes with Esc or a
 * click outside, and the keyboard focus goes back to the button. A browser
 * without popovers shows the panel under the button instead.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Popover element. */
function zola_builder_register_popover_element(): void {
	zola_builder_register_element( 'zola_popover', array(
		'title'     => __( 'Popover', 'zola' ),
		'icon'      => 'tooltip',
		'group'     => 'interactive',
		'container' => true,
		'options'   => array(
			'label' => array( 'type' => 'text', 'label' => __( 'Button text', 'zola' ), 'default' => __( 'Size guide', 'zola' ) ),
			'icon'  => array( 'type' => 'icon', 'label' => __( 'Button icon', 'zola' ), 'default' => 'info-circle' ),
			'look'  => array( 'type' => 'select', 'label' => __( 'Button look', 'zola' ), 'default' => 'link', 'choices' => array( 'link' => __( 'Underlined text', 'zola' ), 'button' => __( 'Button', 'zola' ), 'outline' => __( 'Outlined button', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'link' => 'underline', 'button' => 'hand-click', 'outline' => 'rectangle' ) ),
			'title' => array( 'type' => 'text', 'label' => __( 'Title in the panel', 'zola' ) ),
			'width' => array( 'type' => 'length', 'label' => __( 'Panel width', 'zola' ), 'default' => '480px' ),
			'align' => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
		),
		'styles'    => array( 'zola-builder-popover' ),
		'drop_hint' => false,
		'help'      => __( 'In the editor the panel shows under its button, so you can edit it.', 'zola' ),
		'preset'    => array(
			'atts'     => array( 'title' => __( 'Size guide', 'zola' ) ),
			'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Measure around the fullest part of your chest and pick the size that fits that number.', 'zola' ) . '</p>' ) ),
		),
		'render'    => 'zola_builder_render_popover',
	) );
}
add_action( 'init', 'zola_builder_register_popover_element', 9 );

function zola_builder_render_popover( array $atts, string $inner ): string {
	$label = '' === $atts['label'] ? __( 'More details', 'zola' ) : $atts['label'];
	$id    = wp_unique_id( 'zola-popover-' );
	$icon  = '' === $atts['icon'] ? '' : zola_icon( $atts['icon'] );
	$title = '' === $atts['title'] ? '' : '<p class="zola-el-popover__title" id="' . esc_attr( $id ) . '-title">' . esc_html( $atts['title'] ) . '</p>';
	$named = '' === $atts['title'] ? ' aria-label="' . esc_attr( $label ) . '"' : ' aria-labelledby="' . esc_attr( $id ) . '-title"';
	$style = zola_builder_style( array( '--zb-popover-width' => zola_sanitize_css_length( $atts['width'] ) ) );
	$class = 'zola-el-popover zola-el-popover--' . $atts['align'] . ' zola-el-popover--' . $atts['look'];

	if ( zola_builder_is_preview() ) {
		return sprintf(
			'<div class="%1$s zola-el-popover--open"%2$s><span class="zola-el-popover__open">%3$s<span>%4$s</span></span><div class="zola-el-popover__panel">%5$s<div class="zola-el-popover__body">%6$s</div></div></div>',
			esc_attr( $class ),
			zola_builder_style_attr( $style ),
			$icon,
			esc_html( $label ),
			$title,
			$inner
		);
	}

	return sprintf(
		'<div class="%1$s"%2$s><button type="button" class="zola-el-popover__open" popovertarget="%3$s">%4$s<span>%5$s</span></button><div class="zola-el-popover__panel" id="%3$s" popover role="dialog"%6$s><div class="zola-el-popover__head">%7$s<button type="button" class="zola-el-popover__close" popovertarget="%3$s" popovertargetaction="hide" aria-label="%8$s">%9$s</button></div><div class="zola-el-popover__body">%10$s</div></div></div>',
		esc_attr( $class ),
		zola_builder_style_attr( $style ),
		esc_attr( $id ),
		$icon,
		esc_html( $label ),
		$named,
		$title,
		esc_attr__( 'Close', 'zola' ),
		zola_icon( 'x' ),
		$inner
	);
}
