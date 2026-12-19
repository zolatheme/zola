<?php
/**
 * Zola Builder element: Age Gate — asks visitors to confirm their age before
 * they see the page, and remembers the answer for a number of days.
 *
 * It is a modal window the script opens; search engines and visitors with no
 * script see the page itself. The answer is kept in the visitor's own browser
 * (localStorage), so no cookie is set and nothing is sent anywhere.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Age Gate element. */
function zola_builder_register_age_gate_element(): void {
	zola_builder_register_element( 'zola_age_gate', array(
		'title'   => __( 'Age Gate', 'zola' ),
		'icon'    => 'user-shield',
		'group'   => 'interactive',
		'options' => array(
			'age'   => array( 'type' => 'number', 'label' => __( 'Lowest age', 'zola' ), 'default' => '20', 'min' => 1, 'max' => 99 ),
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ), 'default' => __( 'Are you old enough to visit?', 'zola' ) ),
			'yes'   => array( 'type' => 'text', 'label' => __( 'Yes button (%d is the age)', 'zola' ), 'default' => __( 'I am %d or older', 'zola' ) ),
			'no'    => array( 'type' => 'text', 'label' => __( 'No button', 'zola' ), 'default' => __( 'I am younger', 'zola' ) ),
			'leave' => array( 'type' => 'url', 'label' => __( 'Where the No button leads (empty: a short message)', 'zola' ) ),
			'sorry' => array( 'type' => 'text', 'label' => __( 'Message for younger visitors', 'zola' ), 'default' => __( 'Sorry, this site is only for adults.', 'zola' ) ),
			'days'  => array( 'type' => 'number', 'label' => __( 'Days to remember the answer', 'zola' ), 'default' => '30', 'min' => 0, 'max' => 365 ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-el-age-gate__text' ),
		'styles'  => array( 'zola-builder-age-gate' ),
		'scripts' => array( 'zola-builder-interactive' ),
		'help'    => __( 'Visitors see this in a window over the page until they answer. Put it once on each page that needs it.', 'zola' ),
		'preset'  => array( 'content' => '<p>' . esc_html__( 'This site sells drinks with alcohol. Please confirm your age to go on.', 'zola' ) . '</p>' ),
		'render'  => 'zola_builder_render_age_gate',
	) );
}
add_action( 'init', 'zola_builder_register_age_gate_element', 9 );

function zola_builder_render_age_gate( array $atts, string $inner ): string {
	$age   = max( 1, (int) $atts['age'] );
	$id    = wp_unique_id( 'zola-age-' );
	$yes   = str_contains( $atts['yes'], '%d' ) ? str_replace( '%d', (string) $age, $atts['yes'] ) : $atts['yes'];
	$yes   = '' === trim( $yes ) ? __( 'Yes', 'zola' ) : $yes;
	$no    = '' === trim( $atts['no'] ) ? __( 'No', 'zola' ) : $atts['no'];
	$title = '' === $atts['title'] ? '' : '<h2 class="zola-el-age-gate__title" id="' . esc_attr( $id ) . '-title">' . esc_html( $atts['title'] ) . '</h2>';
	$text  = '' === trim( $inner ) ? '' : '<div class="zola-el-age-gate__text">' . zola_builder_rich( $inner ) . '</div>';
	$leave = esc_url( $atts['leave'] );
	$no    = '' === $leave
		? '<button type="button" class="zola-el-age-gate__no" data-age-no>' . esc_html( $no ) . '</button>'
		: '<a class="zola-el-age-gate__no" href="' . $leave . '" rel="nofollow">' . esc_html( $no ) . '</a>';
	$body  = $title . $text
		. '<div class="zola-el-age-gate__actions"><button type="button" class="zola-el-age-gate__yes" data-age-yes>' . esc_html( $yes ) . '</button>' . $no . '</div>'
		. '<p class="zola-el-age-gate__sorry" role="alert" hidden>' . esc_html( $atts['sorry'] ) . '</p>';

	if ( zola_builder_is_preview() ) {
		return '<div class="zola-el-age-gate zola-el-age-gate--preview"><div class="zola-el-age-gate__box">' . $body . '</div></div>';
	}
	return sprintf(
		'<dialog class="zola-el-age-gate" data-days="%1$d"%2$s><div class="zola-el-age-gate__box">%3$s</div></dialog>',
		min( 365, max( 0, (int) $atts['days'] ) ),
		'' === $atts['title'] ? ' aria-label="' . esc_attr__( 'Confirm your age', 'zola' ) . '"' : ' aria-labelledby="' . esc_attr( $id ) . '-title"',
		$body
	);
}
