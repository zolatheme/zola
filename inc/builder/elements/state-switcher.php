<?php
/**
 * Zola Builder element: State Switcher — a row of choices (Monthly / Yearly,
 * For homes / For businesses) that swaps what shows below it.
 *
 * The choices are real radio buttons and the swap is done in CSS, so it needs
 * no script and works with the arrow keys. A browser that cannot do the swap
 * shows every state, one after another.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The most states one switcher swaps between: the CSS has a rule for each. */
const ZOLA_BUILDER_SWITCHER_MAX = 6;

/** Register the State Switcher element and each state. */
function zola_builder_register_state_switcher_element(): void {
	$state = static fn( string $title, string $text ): array => array(
		'tag'      => 'zola_state',
		'atts'     => array( 'title' => $title ),
		'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html( $text ) . '</p>' ) ),
	);
	zola_builder_register_element( 'zola_switcher', array(
		'title'     => __( 'State Switcher', 'zola' ),
		'icon'      => 'toggle-left',
		'group'     => 'interactive',
		'container' => true,
		'options'   => array(
			'label' => array( 'type' => 'text', 'label' => __( 'What the choice is, for screen readers', 'zola' ), 'default' => __( 'Show prices for', 'zola' ) ),
			'color' => array( 'type' => 'color', 'label' => __( 'Chosen color', 'zola' ) ),
			'align' => array( 'type' => 'select', 'label' => __( 'Align the choices', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
		),
		'children'  => array( 'zola_state' ),
		'styles'    => array( 'zola-builder-switcher' ),
		/* translators: %d: how many states one switcher can hold. */
		'help'      => sprintf( __( 'Up to %d states. The editor shows them all; the page shows the chosen one.', 'zola' ), ZOLA_BUILDER_SWITCHER_MAX ),
		'preset'    => array(
			'children' => array(
				$state( __( 'Monthly', 'zola' ), __( 'Pay each month and stop whenever you like.', 'zola' ) ),
				$state( __( 'Yearly', 'zola' ), __( 'Pay for the year and get two months free.', 'zola' ) ),
			),
		),
		'render'    => 'zola_builder_render_switcher',
	) );

	zola_builder_register_element( 'zola_state', array(
		'title'     => __( 'State', 'zola' ),
		'icon'      => 'toggle-right',
		'group'     => 'interactive',
		'listed'    => false,
		'container' => true,
		'options'   => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Choice text', 'zola' ) ),
		),
		'parents'   => array( 'zola_switcher' ),
		'preset'    => array(
			'atts'     => array( 'title' => __( 'New state', 'zola' ) ),
			'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ),
		),
		'render'    => 'zola_builder_render_state',
	) );
}
add_action( 'init', 'zola_builder_register_state_switcher_element', 9 );

function zola_builder_render_switcher( array $atts, string $inner, string $tag, array $node ): string {
	$style = zola_builder_style( array( '--zb-switcher-color' => zola_builder_color( $atts['color'] ), '--zb-switcher-on' => zola_builder_letters_on( $atts['color'] ) ) );
	$name  = wp_unique_id( 'zola-switch-' );
	$items = '';
	foreach ( array_slice( $node['children'], 0, ZOLA_BUILDER_SWITCHER_MAX ) as $index => $child ) {
		$title  = (string) ( $child['atts']['title'] ?? '' );
		$items .= sprintf(
			'<label class="zola-el-switcher__choice"><input type="radio" name="%1$s"%2$s><span>%3$s</span></label>',
			esc_attr( $name ),
			0 === $index ? ' checked' : '',
			esc_html( '' === $title ? (string) ( $index + 1 ) : $title )
		);
	}
	return sprintf(
		'<div class="zola-el-switcher%1$s"%2$s><div class="zola-el-switcher__choices zola-el-switcher__choices--%3$s" role="radiogroup" aria-label="%4$s">%5$s</div>%6$s</div>',
		zola_builder_is_preview() ? ' zola-el-switcher--all' : '',
		zola_builder_style_attr( $style ),
		esc_attr( $atts['align'] ),
		esc_attr( $atts['label'] ),
		$items,
		$inner
	);
}

function zola_builder_render_state( array $atts, string $inner ): string {
	// The title shows only in the editor, where every state is on view at once.
	$title = zola_builder_is_preview() && '' !== $atts['title'] ? '<p class="zola-el-state__title">' . esc_html( $atts['title'] ) . '</p>' : '';
	return '<div class="zola-el-state">' . $title . $inner . '</div>';
}
