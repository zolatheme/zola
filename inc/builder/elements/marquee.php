<?php
/**
 * Zola Builder element: Marquee — a line of text, pictures or logos that
 * scrolls by on its own.
 *
 * The line moves with CSS only (a transform), pauses on hover and with its
 * own pause button, and stands still, wrapped, for visitors who ask for
 * less motion. The second copy that makes the loop seamless is hidden from
 * screen readers and keyboards.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Marquee element. */
function zola_builder_register_marquee_element(): void {
	// Plain words, not headings, so the page keeps its order of headings.
	$word = static fn( string $text ): array => array( 'tag' => 'zola_paragraph', 'atts' => array( 'size' => '28px' ), 'content' => $text );
	zola_builder_register_element( 'zola_marquee', array(
		'title'     => __( 'Marquee', 'zola' ),
		'icon'      => 'marquee-2',
		'group'     => 'media',
		'container' => true,
		'options'   => array(
			'speed'     => array( 'type' => 'number', 'label' => __( 'Seconds for one round (more is slower)', 'zola' ), 'default' => '30', 'min' => 5, 'max' => 180 ),
			'direction' => array( 'type' => 'select', 'label' => __( 'Direction', 'zola' ), 'default' => 'start', 'choices' => array( 'start' => __( 'Toward the start', 'zola' ), 'end' => __( 'Toward the end', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'start' => 'arrow-left', 'end' => 'arrow-right' ) ),
			'gap'       => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '48px' ),
			'fade'      => array( 'type' => 'toggle', 'label' => __( 'Fade out at the edges', 'zola' ), 'default' => '1' ),
		),
		// A line of words, pictures or logos: nothing that has to be read or pressed while it moves.
		'children'  => array( 'zola_paragraph', 'zola_heading', 'zola_text', 'zola_image', 'zola_logo', 'zola_icon', 'zola_button', 'zola_rating' ),
		'styles'    => array( 'zola-builder-marquee' ),
		'preset'    => array( 'children' => array( $word( __( 'Free delivery', 'zola' ) ), $word( __( 'New every week', 'zola' ) ), $word( __( 'Made to last', 'zola' ) ) ) ),
		'render'    => 'zola_builder_render_marquee',
	) );
}
add_action( 'init', 'zola_builder_register_marquee_element', 9 );

function zola_builder_render_marquee( array $atts, string $inner ): string {
	if ( '' === trim( $inner ) ) {
		return '';
	}
	$style = zola_builder_style( array(
		'--zb-marquee-time' => (int) $atts['speed'] . 's',
		'--zb-marquee-gap'  => zola_sanitize_css_length( $atts['gap'] ),
	) );
	$class = 'zola-el-marquee zola-el-marquee--' . $atts['direction'] . ( '' === $atts['fade'] ? '' : ' zola-el-marquee--fade' );
	if ( zola_builder_is_preview() ) {
		// In the editor the line stands still and appears once, so each element can be picked.
		return '<div class="' . esc_attr( $class ) . ' zola-el-marquee--still"' . zola_builder_style_attr( $style ) . '><div class="zola-el-marquee__track"><div class="zola-el-marquee__group">' . $inner . '</div></div></div>';
	}
	return sprintf(
		'<div class="%1$s"%2$s><div class="zola-el-marquee__track"><div class="zola-el-marquee__group">%3$s</div><div class="zola-el-marquee__group" aria-hidden="true" inert>%4$s</div></div><label class="zola-el-marquee__pause"><input type="checkbox"><span class="screen-reader-text">%5$s</span>%6$s</label></div>',
		esc_attr( $class ),
		zola_builder_style_attr( $style ),
		$inner,
		zola_builder_marquee_copy( $inner ),
		esc_html__( 'Pause the moving line', 'zola' ),
		zola_icon( 'player-pause' )
	);
}

/** The second copy of the line: the same markup without ids, so nothing is named twice. */
function zola_builder_marquee_copy( string $html ): string {
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		$tags->remove_attribute( 'id' );
	}
	return $tags->get_updated_html();
}
