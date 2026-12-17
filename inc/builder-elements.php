<?php
/**
 * Core elements for the Zola Builder.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the core Zola Builder elements. */
function zola_builder_register_core_elements(): void {

	zola_builder_register_element( 'zola_section', array(
		'title'     => __( 'Section', 'zola' ),
		'icon'      => 'align-wide',
		'container' => true,
		'options'   => array(
			'bg'      => array( 'type' => 'color',  'label' => __( 'Background', 'zola' ), 'default' => '' ),
			'color'   => array( 'type' => 'color',  'label' => __( 'Text color', 'zola' ), 'default' => '' ),
			'padding' => array( 'type' => 'length', 'label' => __( 'Vertical padding', 'zola' ), 'default' => '72px' ),
			'width'   => array( 'type' => 'select', 'label' => __( 'Content width', 'zola' ), 'default' => 'wide', 'choices' => array( 'wide' => __( 'Wide', 'zola' ), 'content' => __( 'Reading width', 'zola' ), 'full' => __( 'Full width', 'zola' ) ) ),
		),
		'parents'   => array( '' ),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_row', 'children' => array( array( 'tag' => 'zola_col' ) ) ),
			),
		),
		'render'    => 'zola_builder_render_section',
	) );

	zola_builder_register_element( 'zola_row', array(
		'title'     => __( 'Row', 'zola' ),
		'icon'      => 'columns',
		'container' => true,
		'options'   => array(
			'gap'    => array( 'type' => 'length', 'label' => __( 'Column gap', 'zola' ), 'default' => '24px' ),
			'valign' => array( 'type' => 'select', 'label' => __( 'Vertical align', 'zola' ), 'default' => 'top', 'choices' => array( 'top' => __( 'Top', 'zola' ), 'center' => __( 'Center', 'zola' ), 'bottom' => __( 'Bottom', 'zola' ) ) ),
		),
		'children'  => array( 'zola_col' ),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_col', 'atts' => array( 'span' => '6' ) ),
				array( 'tag' => 'zola_col', 'atts' => array( 'span' => '6' ) ),
			),
		),
		'render'    => 'zola_builder_render_row',
	) );

	zola_builder_register_element( 'zola_col', array(
		'title'     => __( 'Column', 'zola' ),
		'icon'      => 'table-col-after',
		'container' => true,
		'options'   => array(
			'span' => array( 'type' => 'number', 'label' => __( 'Width (1-12)', 'zola' ), 'default' => '12', 'min' => 1, 'max' => 12 ),
		),
		'parents'   => array( 'zola_row' ),
		'render'    => 'zola_builder_render_col',
	) );

	zola_builder_register_element( 'zola_text', array(
		'title'     => __( 'Text', 'zola' ),
		'icon'      => 'editor-paragraph',
		'container' => false,
		'options'   => array(
			'align' => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => '', 'choices' => array( '' => __( 'Default', 'zola' ), 'left' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ), 'right' => __( 'Right', 'zola' ) ) ),
		),
		'content'   => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ) ),
		'preset'    => array( 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ),
		'render'    => 'zola_builder_render_text',
	) );

	zola_builder_register_element( 'zola_button', array(
		'title'     => __( 'Button', 'zola' ),
		'icon'      => 'button',
		'container' => false,
		'options'   => array(
			'link'    => array( 'type' => 'url',    'label' => __( 'Link', 'zola' ), 'default' => '' ),
			'style'   => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'default' => 'primary', 'choices' => array( 'primary' => __( 'Primary', 'zola' ), 'secondary' => __( 'Secondary', 'zola' ) ) ),
			'new_tab' => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ), 'default' => '' ),
		),
		'content'   => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ) ),
		'preset'    => array( 'atts' => array( 'link' => '#' ), 'content' => __( 'Button', 'zola' ) ),
		'render'    => 'zola_builder_render_button',
	) );

	zola_builder_register_element( 'zola_image', array(
		'title'     => __( 'Image', 'zola' ),
		'icon'      => 'format-image',
		'container' => false,
		'options'   => array(
			'id'    => array( 'type' => 'image',  'label' => __( 'Image', 'zola' ), 'default' => '' ),
			'src'   => array( 'type' => 'url',    'label' => __( 'Or image URL', 'zola' ), 'default' => '' ),
			'alt'   => array( 'type' => 'text',   'label' => __( 'Alt text', 'zola' ), 'default' => '' ),
			'link'  => array( 'type' => 'url',    'label' => __( 'Link', 'zola' ), 'default' => '' ),
			'width' => array( 'type' => 'length', 'label' => __( 'Max width', 'zola' ), 'default' => '' ),
		),
		'render'    => 'zola_builder_render_image',
	) );
}
add_action( 'init', 'zola_builder_register_core_elements', 5 );

/* ---------- renderers ---------- */

function zola_builder_render_section( array $atts, string $inner ): string {
	$width = in_array( $atts['width'], array( 'wide', 'content', 'full' ), true ) ? $atts['width'] : 'wide';
	$style = zola_builder_style( array(
		'--zb-pad'         => zola_sanitize_css_length( $atts['padding'] ),
		'background-color' => sanitize_hex_color( $atts['bg'] ),
		'color'            => sanitize_hex_color( $atts['color'] ),
	) );
	return sprintf(
		'<section class="zola-el-section%s alignfull"%s><div class="zola-el-section__inner zola-el-section__inner--%s">%s</div></section>',
		'' === $atts['color'] ? '' : ' zola-el-section--colored',
		zola_builder_style_attr( $style ),
		esc_attr( $width ),
		$inner
	);
}

function zola_builder_render_row( array $atts, string $inner ): string {
	$valign = in_array( $atts['valign'], array( 'top', 'center', 'bottom' ), true ) ? $atts['valign'] : 'top';
	$style  = zola_builder_style( array( '--zb-gap' => zola_sanitize_css_length( $atts['gap'] ) ) );
	return sprintf(
		'<div class="zola-el-row zola-el-row--v-%s alignwide"%s>%s</div>',
		esc_attr( $valign ),
		zola_builder_style_attr( $style ),
		$inner
	);
}

function zola_builder_render_col( array $atts, string $inner ): string {
	$span  = (int) $atts['span'];
	$span  = ( $span >= 1 && $span <= 12 ) ? $span : 12;
	$style = zola_builder_style( array( '--zb-span' => (string) $span ) );
	return sprintf( '<div class="zola-el-col"%s>%s</div>', zola_builder_style_attr( $style ), $inner );
}

function zola_builder_render_text( array $atts, string $inner ): string {
	$align = in_array( $atts['align'], array( 'left', 'center', 'right' ), true ) ? $atts['align'] : '';
	$class = 'zola-el-text' . ( $align ? ' zola-el-text--' . $align : '' );
	$html  = do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $inner ) ) ) );
	return sprintf( '<div class="%s">%s</div>', esc_attr( $class ), $html );
}

function zola_builder_render_button( array $atts, string $inner ): string {
	$label = trim( $inner );
	$url   = esc_url( $atts['link'] );
	if ( '' === $label || '' === $url ) {
		return '';
	}
	$style = in_array( $atts['style'], array( 'primary', 'secondary' ), true ) ? $atts['style'] : 'primary';
	$rel   = '' !== $atts['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '';
	return sprintf(
		'<a class="zola-el-button zola-el-button--%s" href="%s"%s>%s</a>',
		esc_attr( $style ),
		$url,
		$rel,
		esc_html( $label )
	);
}

function zola_builder_render_image( array $atts, string $inner ): string {
	$html = '';
	$id   = absint( $atts['id'] );
	$alt  = sanitize_text_field( $atts['alt'] );
	// No loading attribute: WordPress lazy-loads images itself, except the first ones on the page.
	if ( $id && wp_attachment_is_image( $id ) ) {
		$image = array( 'class' => 'zola-el-image__img', 'alt' => $alt );
		$share = zola_builder_width_share();
		if ( $share < 1 ) {
			// Columns stack below 600px; above that, do not download more than the column needs.
			$image['sizes'] = sprintf( '(max-width: 600px) 100vw, %dvw', (int) ceil( $share * 100 ) );
		}
		$html = wp_get_attachment_image( $id, 'large', false, $image );
	} elseif ( ! empty( $atts['src'] ) ) {
		$html = '<img class="zola-el-image__img" src="' . esc_url( $atts['src'] ) . '" alt="' . esc_attr( $alt ) . '">';
	}
	if ( '' === $html ) {
		return '';
	}
	$url = esc_url( $atts['link'] );
	if ( '' !== $url ) {
		$html = '<a href="' . $url . '">' . $html . '</a>';
	}
	$style = zola_builder_style( array( 'max-width' => zola_sanitize_css_length( $atts['width'] ) ) );
	return '<figure class="zola-el-image"' . zola_builder_style_attr( $style ) . '>' . $html . '</figure>';
}
