<?php
/**
 * Zola Builder element: Testimonial.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Testimonial element. */
function zola_builder_register_testimonial_element(): void {
	zola_builder_register_element( 'zola_testimonial', array(
		'title'   => __( 'Testimonial', 'zola' ),
		'icon'    => 'format-quote',
		'options' => array(
			'name'   => array( 'type' => 'text', 'label' => __( 'Name', 'zola' ) ),
			'role'   => array( 'type' => 'text', 'label' => __( 'Role or company', 'zola' ) ),
			'id'     => array( 'type' => 'image', 'label' => __( 'Photo', 'zola' ) ),
			'rating' => array( 'type' => 'number', 'label' => __( 'Stars (0 hides them)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 5, 'control' => 'range' ),
			'align'  => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'card'   => array( 'type' => 'toggle', 'label' => __( 'Show as a card', 'zola' ) ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Quote', 'zola' ), 'target' => 'zola-testimonial__quote' ),
		'styles'  => array( 'zola-builder-testimonial' ),
		'preset'  => array(
			'atts'    => array( 'name' => __( 'Customer name', 'zola' ), 'role' => __( 'Company', 'zola' ) ),
			'content' => '<p>' . esc_html__( 'What this customer says about you.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_testimonial',
	) );
}
add_action( 'init', 'zola_builder_register_testimonial_element', 9 );

function zola_builder_render_testimonial( array $atts, string $inner ): string {
	$rating = min( 5, max( 0, (int) $atts['rating'] ) );
	$quote  = trim( wp_kses_post( $inner ) );
	$name   = esc_html( $atts['name'] );
	$role   = esc_html( $atts['role'] );
	$avatar = zola_builder_attachment_image( $atts['id'], 'thumbnail', array(
		'class'    => 'zola-testimonial__avatar',
		'alt'      => $atts['name'],
		'loading'  => 'lazy',
		'decoding' => 'async',
	) );
	if ( '' === $quote . $name . $avatar && 0 === $rating ) {
		return '';
	}

	$class = 'zola-testimonial zola-testimonial--align-' . $atts['align'] . ( '' !== $atts['card'] ? ' zola-testimonial--card' : '' );
	$html  = '<div class="' . esc_attr( $class ) . '">';
	if ( $rating > 0 ) {
		/* translators: %d: the number of stars, from 1 to 5. */
		$label = sprintf( __( 'Rated %d out of 5', 'zola' ), $rating );
		$html .= '<div class="zola-testimonial__stars" role="img" aria-label="' . esc_attr( $label ) . '">' . str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) . '</div>';
	}
	if ( '' !== $quote ) {
		$html .= '<blockquote class="zola-testimonial__quote">' . $quote . '</blockquote>';
	}
	if ( '' !== $avatar . $name . $role ) {
		$html .= '<div class="zola-testimonial__person">' . $avatar;
		if ( '' !== $name . $role ) {
			$html .= '<div class="zola-testimonial__meta">';
			$html .= '' !== $name ? '<cite class="zola-testimonial__name">' . $name . '</cite>' : '';
			$html .= '' !== $role ? '<span class="zola-testimonial__role">' . $role . '</span>' : '';
			$html .= '</div>';
		}
		$html .= '</div>';
	}
	return $html . '</div>';
}
