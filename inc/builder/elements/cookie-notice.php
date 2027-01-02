<?php
/**
 * Zola Builder element: Cookie Notice — the cookie choice designed in the
 * builder: a bar or a box over the page that goes once answered, or a panel in
 * the content (for the privacy page) that shows the choice made and lets the
 * visitor change it. It keeps the choice where the site's own notice does
 * (Customizer > Cookie Consent), and that notice steps aside on a page that
 * has one over it.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Cookie Notice element. */
function zola_builder_register_cookie_notice_element(): void {
	zola_builder_register_element( 'zola_cookie_notice', array(
		'title'      => __( 'Cookie Notice', 'zola' ),
		'icon'       => 'cookie',
		'group'      => 'interactive',
		'bundles'    => array( 'colors' ),
		'var_prefix' => 'cookie',
		'styles'     => array( 'zola-builder-cookie' ),
		'content'    => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ) ),
		'options'    => array(
			// The notice's background is a variable the theme's own notice reads, which takes a color only.
			'bg'      => array( 'gradient' => false ),
			'look'    => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'bar', 'choices' => array( 'bar' => __( 'A bar along the bottom', 'zola' ), 'box' => __( 'A box in a corner', 'zola' ), 'inline' => __( 'A panel in the page that stays', 'zola' ) ) ),
			'place'   => array( 'type' => 'select', 'label' => __( 'Corner', 'zola' ), 'default' => 'left', 'choices' => array( 'left' => __( 'Bottom left', 'zola' ), 'right' => __( 'Bottom right', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'left' => 'box-align-bottom-left', 'right' => 'box-align-bottom-right' ) ),
			'accept'  => array( 'type' => 'text', 'label' => __( 'Accept button', 'zola' ), 'default' => __( 'Accept', 'zola' ) ),
			'reject'  => array( 'type' => 'text', 'label' => __( 'Reject button', 'zola' ), 'default' => __( 'Reject', 'zola' ) ),
			'privacy' => array( 'type' => 'url', 'label' => __( 'Privacy policy link (the site\'s privacy page if empty)', 'zola' ) ),
		),
		'preset'     => array( 'content' => '<p>' . esc_html( zola_cookie_notice_default_text() ) . '</p>' ),
		'help'       => __( 'Put a bar or box on the pages that need it, or a panel on the privacy page so visitors can change their choice.', 'zola' ),
		'render'     => 'zola_builder_render_cookie_notice',
	) );
}
add_action( 'init', 'zola_builder_register_cookie_notice_element', 9 );

function zola_builder_render_cookie_notice( array $atts, string $inner ): string {
	$preview = zola_builder_is_preview();
	$inline  = 'inline' === $atts['look'];
	if ( ! $inline && ! $preview ) {
		$placed  =& zola_cookie_notice_placed();
		$placed  = true;
	}
	$storage = zola_cookie_notice_storage();
	$privacy = '' !== $atts['privacy'] ? $atts['privacy'] : zola_cookie_privacy_url();
	$parts   = zola_builder_bundle_parts( 'zola_cookie_notice', $atts );
	$style   = $parts['style'];
	if ( isset( $style['background-color'] ) && '' !== $style['background-color'] ) {
		$style['--zola-cookie-background'] = $style['background-color'];
	}
	unset( $style['background-color'] );
	$class  = 'zola-cookie-notice zola-cookie-notice--outline zola-el-cookie zola-el-cookie--' . $atts['look'] . $parts['class'];
	$class .= 'box' === $atts['look'] ? ' zola-el-cookie--' . $atts['place'] : '';
	// White words on the theme's dark notice, unless colours of its own were chosen.
	$class .= '' === $atts['color'] && '' === $atts['bg'] ? ' zola-cookie-notice--light' : '';
	// In the editor a notice over the page stands in the content, so it can be edited.
	$class .= $preview && ! $inline ? ' zola-el-cookie--preview' : '';

	$actions = '' === $privacy ? '' : '<a class="zola-cookie-notice__button" href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy policy', 'zola' ) . '</a>';
	foreach ( array( 'rejected' => $atts['reject'], 'accepted' => $atts['accept'] ) as $choice => $label ) {
		$text     = '' !== $label ? $label : ( 'accepted' === $choice ? __( 'Accept', 'zola' ) : __( 'Reject', 'zola' ) );
		$actions .= '<button class="zola-cookie-notice__button" type="button" data-zola-cookie-choice="' . esc_attr( $choice ) . '"' . ( $inline ? ' aria-pressed="false"' : '' ) . '>' . esc_html( $text ) . '</button>';
	}
	return sprintf(
		'<section class="%s" aria-label="%s" data-zola-cookie-notice data-version="%s" data-storage-key="%s" data-delay="%d" data-preview="%s" data-inline="%s"%s%s><div class="zola-cookie-notice__content">%s</div><div class="zola-cookie-notice__actions">%s</div></section>',
		esc_attr( $class ),
		esc_attr__( 'Cookie notice', 'zola' ),
		esc_attr( $storage['version'] ),
		esc_attr( $storage['key'] ),
		$storage['delay'],
		$preview ? '1' : '0',
		$inline || $preview ? '1' : '0',
		zola_builder_style_attr( zola_builder_style( $style ) ),
		$inline || $preview ? '' : ' hidden',
		zola_builder_rich( '' === trim( $inner ) ? '<p>' . esc_html( zola_cookie_notice_default_text() ) . '</p>' : $inner ),
		$actions
	);
}
