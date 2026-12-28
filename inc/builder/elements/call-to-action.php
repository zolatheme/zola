<?php
/**
 * Zola Builder element: Call to Action.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Call to Action element. */
function zola_builder_register_call_to_action_element(): void {
	zola_builder_register_element( 'zola_cta', array(
		'title'   => __( 'Call to Action', 'zola' ),
		'icon'    => 'speakerphone',
		'bundles' => array( 'colors' ),
		'options' => array(
			'heading'        => array( 'type' => 'text', 'label' => __( 'Heading', 'zola' ) ),
			'level'          => array( 'type' => 'select', 'label' => __( 'Heading level', 'zola' ), 'default' => '2', 'choices' => zola_builder_choices( 'level' ) ),
			'primary'        => array( 'type' => 'text', 'label' => __( 'First button label', 'zola' ) ),
			'primary_link'   => array( 'type' => 'url', 'label' => __( 'First button link', 'zola' ) ),
			'secondary'      => array( 'type' => 'text', 'label' => __( 'Second button label', 'zola' ) ),
			'secondary_link' => array( 'type' => 'url', 'label' => __( 'Second button link', 'zola' ) ),
			'new_tab'        => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ) ),
			'layout'         => array( 'type' => 'select', 'label' => __( 'Layout', 'zola' ), 'default' => 'inline', 'choices' => array( 'inline' => __( 'Buttons beside the text', 'zola' ), 'stacked' => __( 'Buttons below the text', 'zola' ) ) ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-cta__description' ),
		'styles'  => array( 'zola-builder-cta' ),
		'preset'  => array(
			'atts'    => array( 'heading' => __( 'Ready to start?', 'zola' ), 'primary' => __( 'Contact us', 'zola' ), 'primary_link' => '#' ),
			'content' => '<p>' . esc_html__( 'Tell visitors what happens next.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_cta',
	) );
}
add_action( 'init', 'zola_builder_register_call_to_action_element', 9 );

function zola_builder_render_cta( array $atts, string $inner ): string {
	$heading = esc_html( $atts['heading'] );
	$text    = trim( wp_kses_post( $inner ) );
	$target  = '' !== $atts['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '';
	$buttons = '';
	foreach ( array( 'primary', 'secondary' ) as $variant ) {
		$href = esc_url( $atts[ $variant . '_link' ] );
		if ( '' !== $atts[ $variant ] && '' !== $href ) {
			$buttons .= '<a class="zola-el-button zola-el-button--' . $variant . '" href="' . $href . '"' . $target . '>' . esc_html( $atts[ $variant ] ) . '</a>';
		}
	}
	if ( '' === $heading . $text . $buttons ) {
		return '';
	}

	$parts = zola_builder_bundle_parts( 'zola_cta', $atts );
	$html  = '<div class="' . esc_attr( 'zola-cta zola-cta--' . $atts['layout'] . $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>';
	if ( '' !== $heading . $text ) {
		$html .= '<div class="zola-cta__text">';
		if ( '' !== $heading ) {
			$html .= sprintf( '<h%1$d class="zola-cta__heading">%2$s</h%1$d>', (int) $atts['level'], $heading );
		}
		if ( '' !== $text ) {
			$html .= zola_builder_text_wrap( $text, 'zola-cta__description' );
		}
		$html .= '</div>';
	}
	if ( '' !== $buttons ) {
		$html .= '<div class="zola-cta__actions">' . $buttons . '</div>';
	}
	return $html . '</div>';
}
