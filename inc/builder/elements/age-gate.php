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
		'bundles' => array( 'background' ),
		'options' => array(
			'look'  => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'box', 'choices' => array( 'box' => __( 'A box over the dimmed page', 'zola' ), 'cover' => __( 'The whole screen', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'box' => 'app-window', 'cover' => 'maximize' ) ),
			'logo'  => array( 'type' => 'toggle', 'label' => __( 'Show the site’s logo', 'zola' ) ),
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
		'help'    => __( 'Visitors see this in a window over the page until they answer. Put it once on each page that needs it; for the whole site or the shop, turn on Age gate in Zola > Settings > Modules.', 'zola' ),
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
	$logo  = '';
	if ( '' !== $atts['logo'] ) {
		$logo = zola_builder_picture( (string) absint( get_theme_mod( 'custom_logo', 0 ) ), 'medium', array( 'alt' => get_bloginfo( 'name' ), 'sizes' => '240px' ) );
		$logo = '<div class="zola-el-age-gate__logo">' . ( '' === $logo ? esc_html( get_bloginfo( 'name' ) ) : $logo ) . '</div>';
	}
	$parts = zola_builder_bundle_parts( 'zola_age_gate', $atts );
	$box   = '<div class="zola-el-age-gate__box' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $parts['media'];
	$class = 'zola-el-age-gate' . ( 'cover' === $atts['look'] ? ' zola-el-age-gate--cover' : '' );
	$body  = $box . '<div class="zola-el-age-gate__inside">' . $logo . $title . $text
		. '<div class="zola-el-age-gate__actions"><button type="button" class="zola-el-age-gate__yes" data-age-yes>' . esc_html( $yes ) . '</button>' . $no . '</div>'
		. '<p class="zola-el-age-gate__sorry" role="alert" hidden>' . esc_html( $atts['sorry'] ) . '</p></div></div>';

	if ( zola_builder_is_preview() ) {
		return '<div class="' . esc_attr( $class ) . ' zola-el-age-gate--preview">' . $body . '</div>';
	}
	$placed  =& zola_age_gate_placed();
	$placed  = true;
	$version = zola_age_gate_version();
	return sprintf(
		'<dialog class="%4$s" data-days="%1$d"%5$s%2$s>%3$s</dialog>',
		min( 365, max( 0, (int) $atts['days'] ) ),
		'' === $atts['title'] ? ' aria-label="' . esc_attr__( 'Confirm your age', 'zola' ) . '"' : ' aria-labelledby="' . esc_attr( $id ) . '-title"',
		$body,
		esc_attr( $class ),
		$version > 1 ? ' data-version="' . $version . '"' : ''
	);
}
