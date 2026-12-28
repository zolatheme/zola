<?php
/**
 * Zola Builder element: Announcement Bar — a line across the page for an offer
 * or some news, which a visitor can close for as many days as chosen.
 *
 * What was closed is kept in the visitor's browser. A few words of script right
 * behind the bar take it away before the page is drawn, so it never flashes.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Announcement Bar element. */
function zola_builder_register_announcement_element(): void {
	zola_builder_register_element( 'zola_announcement', array(
		'title'      => __( 'Announcement Bar', 'zola' ),
		'icon'       => 'speakerphone',
		'group'      => 'navigation',
		'bundles'    => array( 'colors' ),
		'styles'     => array( 'zola-builder-nav' ),
		'scripts'    => array( 'zola-builder-header' ),
		'options'    => array(
			'icon'    => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ) ),
			'align'   => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'size'    => array( 'type' => 'length', 'label' => __( 'Text size', 'zola' ) ),
			'padding' => array( 'type' => 'length', 'label' => __( 'Room above and below', 'zola' ), 'default' => '8px' ),
			'close'   => array( 'type' => 'toggle', 'label' => __( 'A button that closes it', 'zola' ), 'default' => '1' ),
			'days'    => array( 'type' => 'number', 'label' => __( 'Days it stays closed. A new text shows again.', 'zola' ), 'default' => '7', 'min' => 1, 'max' => 365, 'needs' => array( 'close' => array( '1' ) ) ),
			'bg'      => array( 'default' => 'global:accent' ),
		),
		'content'    => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-el-announcement__text' ),
		'preset'     => array( 'content' => '<p>' . esc_html__( 'Free delivery on orders over 1,000 baht this month.', 'zola' ) . '</p>' ),
		'render'     => 'zola_builder_render_announcement',
	) );
}
add_action( 'init', 'zola_builder_register_announcement_element', 9 );

function zola_builder_render_announcement( array $atts, string $inner ): string {
	$text = trim( zola_builder_rich( $inner ) );
	if ( '' === $text ) {
		return '';
	}
	$parts  = zola_builder_bundle_parts( 'zola_announcement', $atts );
	$style  = zola_builder_style( $parts['style'] + array( 'padding-block' => $atts['padding'], 'font-size' => $atts['size'] ) );
	$closes = '' !== $atts['close'] && ! zola_builder_is_preview();
	// The key follows the words, so a new message shows to those who closed the last one.
	$key  = 'zola-announcement-' . substr( md5( $text ), 0, 10 );
	$html = zola_icon( $atts['icon'], array( 'class' => 'zola-el-announcement__icon' ) ) . '<div class="zola-el-announcement__text">' . $text . '</div>';
	if ( '' !== $atts['close'] ) {
		$html .= '<button class="zola-el-announcement__close" type="button">' . zola_icon( 'x' ) . '<span class="screen-reader-text">' . esc_html__( 'Close', 'zola' ) . '</span></button>';
	}
	if ( $closes ) {
		$html .= wp_get_inline_script_tag( '(function(b){try{if(Date.now()-localStorage.getItem(b.dataset.zolaKey)<' . (int) $atts['days'] * DAY_IN_SECONDS . 'e3)b.hidden=true}catch(e){}})(document.currentScript.parentNode)' );
	}
	return '<div class="zola-el-announcement zola-el-announcement--' . esc_attr( $atts['align'] . $parts['class'] ) . '" role="region" aria-label="' . esc_attr__( 'Announcement', 'zola' ) . '"' . ( $closes ? ' data-zola-key="' . esc_attr( $key ) . '"' : '' ) . zola_builder_style_attr( $style ) . '>' . $html . '</div>';
}
