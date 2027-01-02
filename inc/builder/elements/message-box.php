<?php
/**
 * Zola Builder element: Message Box — a note that stands out from the text
 * around it: information, a success, a warning or a problem.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Message Box element. */
function zola_builder_register_message_box_element(): void {
	zola_builder_register_element( 'zola_message_box', array(
		'title'   => __( 'Message Box', 'zola' ),
		'icon'    => 'info-square-rounded',
		'options' => array(
			'kind'  => array( 'type' => 'select', 'label' => __( 'Kind', 'zola' ), 'default' => 'info', 'choices' => array( 'info' => __( 'Information', 'zola' ), 'success' => __( 'Success', 'zola' ), 'warning' => __( 'Warning', 'zola' ), 'error' => __( 'Problem', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'info' => 'info-circle', 'success' => 'circle-check', 'warning' => 'alert-triangle', 'error' => 'circle-x' ) ),
			'icon'  => array( 'type' => 'icon', 'label' => __( 'Icon (the kind\'s own if empty)', 'zola' ) ),
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-el-message__text' ),
		'styles'  => array( 'zola-builder-message-box' ),
		'preset'  => array(
			'atts'    => array( 'title' => __( 'Good to know', 'zola' ) ),
			'content' => '<p>' . esc_html__( 'Orders placed before 2 pm leave the same day.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_message_box',
	) );
}
add_action( 'init', 'zola_builder_register_message_box_element', 9 );

function zola_builder_render_message_box( array $atts, string $inner ): string {
	$text  = trim( zola_builder_rich( $inner ) );
	$title = esc_html( $atts['title'] );
	if ( '' === $text . $title ) {
		return '';
	}
	$own  = array( 'info' => 'info-circle', 'success' => 'circle-check', 'warning' => 'alert-triangle', 'error' => 'circle-x' );
	$icon = zola_icon( '' === $atts['icon'] ? $own[ $atts['kind'] ] : $atts['icon'], array( 'class' => 'zola-el-message__icon' ) );
	$html = '<div class="zola-el-message zola-el-message--' . esc_attr( $atts['kind'] ) . '">' . $icon . '<div class="zola-el-message__body">';
	if ( '' !== $title ) {
		$html .= '<p class="zola-el-message__title">' . $title . '</p>';
	}
	return $html . '<div class="zola-el-message__text">' . $text . '</div></div></div>';
}
