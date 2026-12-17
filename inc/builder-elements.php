<?php
/**
 * Core elements for the Zola Builder.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Option choices used by more than one element. */
function zola_builder_choices( string $name ): array {
	switch ( $name ) {
		case 'align':
			return array( 'left' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ), 'right' => __( 'Right', 'zola' ) );
		case 'align_or_default':
			return array( '' => __( 'Default', 'zola' ) ) + zola_builder_choices( 'align' );
		default: // Heading levels.
			return array( '2' => 'H2', '3' => 'H3', '4' => 'H4', '5' => 'H5', '6' => 'H6' );
	}
}

/** Register the core Zola Builder elements. */
function zola_builder_register_core_elements(): void {

	/* ---------- layout ---------- */

	zola_builder_register_element( 'zola_section', array(
		'title'     => __( 'Section', 'zola' ),
		'icon'      => 'align-wide',
		'group'     => 'layout',
		'container' => true,
		'options'   => array(
			'bg'              => array( 'type' => 'color', 'label' => __( 'Background', 'zola' ) ),
			'color'           => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
			'bg_image'        => array( 'type' => 'image', 'label' => __( 'Background image', 'zola' ) ),
			'overlay'         => array( 'type' => 'color', 'label' => __( 'Overlay color', 'zola' ) ),
			'overlay_opacity' => array( 'type' => 'number', 'label' => __( 'Overlay opacity (0-100)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 100 ),
			'padding'         => array( 'type' => 'length', 'label' => __( 'Vertical padding', 'zola' ), 'default' => '72px', 'responsive' => true ),
			'min_height'      => array( 'type' => 'length', 'label' => __( 'Minimum height', 'zola' ), 'responsive' => true ),
			'width'           => array( 'type' => 'select', 'label' => __( 'Content width', 'zola' ), 'default' => 'wide', 'choices' => array( 'wide' => __( 'Wide', 'zola' ), 'content' => __( 'Reading width', 'zola' ), 'full' => __( 'Full width', 'zola' ) ) ),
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
		'group'     => 'layout',
		'container' => true,
		'options'   => array(
			'gap'    => array( 'type' => 'length', 'label' => __( 'Column gap', 'zola' ), 'default' => '24px', 'responsive' => true ),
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
		'group'     => 'layout',
		'container' => true,
		'options'   => array(
			'span'    => array( 'type' => 'number', 'label' => __( 'Width (1-12)', 'zola' ), 'default' => '12', 'min' => 1, 'max' => 12, 'responsive' => true, 'mobile' => '12' ),
			'bg'      => array( 'type' => 'color', 'label' => __( 'Background', 'zola' ) ),
			'color'   => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
			'padding' => array( 'type' => 'length', 'label' => __( 'Padding', 'zola' ), 'responsive' => true ),
			'radius'  => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
		),
		'parents'   => array( 'zola_row' ),
		'render'    => 'zola_builder_render_col',
	) );

	zola_builder_register_element( 'zola_spacer', array(
		'title'   => __( 'Spacer', 'zola' ),
		'icon'    => 'image-flip-vertical',
		'group'   => 'layout',
		'options' => array(
			'height' => array( 'type' => 'length', 'label' => __( 'Height', 'zola' ), 'default' => '40px', 'responsive' => true ),
		),
		'render'  => 'zola_builder_render_spacer',
	) );

	zola_builder_register_element( 'zola_divider', array(
		'title'   => __( 'Divider', 'zola' ),
		'icon'    => 'minus',
		'group'   => 'layout',
		'options' => array(
			'style'     => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'default' => 'solid', 'choices' => array( 'solid' => __( 'Solid', 'zola' ), 'dashed' => __( 'Dashed', 'zola' ), 'dotted' => __( 'Dotted', 'zola' ) ) ),
			'color'     => array( 'type' => 'color', 'label' => __( 'Color', 'zola' ) ),
			'thickness' => array( 'type' => 'length', 'label' => __( 'Thickness', 'zola' ), 'default' => '1px' ),
			'width'     => array( 'type' => 'length', 'label' => __( 'Width', 'zola' ), 'default' => '100%' ),
			'align'     => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ) ),
		),
		'render'  => 'zola_builder_render_divider',
	) );

	/* ---------- content ---------- */

	zola_builder_register_element( 'zola_heading', array(
		'title'   => __( 'Heading', 'zola' ),
		'icon'    => 'heading',
		'options' => array(
			'level' => array( 'type' => 'select', 'label' => __( 'Level', 'zola' ), 'default' => '2', 'choices' => array( '1' => 'H1' ) + zola_builder_choices( 'level' ) ),
			'align' => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'choices' => zola_builder_choices( 'align_or_default' ), 'responsive' => true ),
			'size'  => array( 'type' => 'length', 'label' => __( 'Text size', 'zola' ), 'responsive' => true ),
			'color' => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Heading', 'zola' ) ),
		'preset'  => array( 'content' => __( 'Your heading', 'zola' ) ),
		'render'  => 'zola_builder_render_heading',
	) );

	zola_builder_register_element( 'zola_text', array(
		'title'   => __( 'Text', 'zola' ),
		'icon'    => 'editor-paragraph',
		'options' => array(
			'align' => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'choices' => zola_builder_choices( 'align_or_default' ), 'responsive' => true ),
			'size'  => array( 'type' => 'length', 'label' => __( 'Text size', 'zola' ), 'responsive' => true ),
			'color' => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ) ),
		'preset'  => array( 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ),
		'render'  => 'zola_builder_render_text',
	) );

	zola_builder_register_element( 'zola_button', array(
		'title'   => __( 'Button', 'zola' ),
		'icon'    => 'button',
		'options' => array(
			'link'    => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'style'   => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'default' => 'primary', 'choices' => array( 'primary' => __( 'Primary', 'zola' ), 'secondary' => __( 'Secondary', 'zola' ) ) ),
			'size'    => array( 'type' => 'select', 'label' => __( 'Size', 'zola' ), 'choices' => array( '' => __( 'Default', 'zola' ), 'small' => __( 'Small', 'zola' ), 'large' => __( 'Large', 'zola' ) ) ),
			'align'   => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'choices' => array( '' => __( 'In line with other buttons', 'zola' ) ) + zola_builder_choices( 'align' ) + array( 'full' => __( 'Full width', 'zola' ) ) ),
			'new_tab' => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ), 'target' => 'zola-el-button' ),
		'preset'  => array( 'atts' => array( 'link' => '#' ), 'content' => __( 'Button', 'zola' ) ),
		'render'  => 'zola_builder_render_button',
	) );

	zola_builder_register_element( 'zola_icon_box', array(
		'title'   => __( 'Icon Box', 'zola' ),
		'icon'    => 'star-empty',
		'options' => array(
			'id'           => array( 'type' => 'image', 'label' => __( 'Icon image', 'zola' ) ),
			'icon_width'   => array( 'type' => 'length', 'label' => __( 'Icon width', 'zola' ), 'default' => '72px' ),
			'layout'       => array( 'type' => 'select', 'label' => __( 'Icon position', 'zola' ), 'default' => 'top', 'choices' => array( 'top' => __( 'Top', 'zola' ), 'left' => __( 'Left', 'zola' ), 'right' => __( 'Right', 'zola' ) ) ),
			'align'        => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ) ),
			'circle'       => array( 'type' => 'toggle', 'label' => __( 'Circle behind the icon', 'zola' ) ),
			'circle_color' => array( 'type' => 'color', 'label' => __( 'Circle color', 'zola' ) ),
			'title'        => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
			'level'        => array( 'type' => 'select', 'label' => __( 'Title level', 'zola' ), 'default' => '3', 'choices' => zola_builder_choices( 'level' ) ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-icon-box__text' ),
		'styles'  => array( 'zola-icon-box-style' ),
		'preset'  => array(
			'atts'    => array( 'title' => __( 'A good reason', 'zola' ) ),
			'content' => '<p>' . esc_html__( 'Explain it in one or two sentences.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_icon_box',
	) );

	zola_builder_register_element( 'zola_accordion', array(
		'title'     => __( 'Accordion', 'zola' ),
		'icon'      => 'list-view',
		'container' => true,
		'options'   => array(
			'single' => array( 'type' => 'toggle', 'label' => __( 'Only one open at a time', 'zola' ) ),
		),
		'children'  => array( 'zola_accordion_item' ),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_accordion_item', 'atts' => array( 'title' => __( 'First question', 'zola' ) ), 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write the answer here.', 'zola' ) . '</p>' ) ) ),
				array( 'tag' => 'zola_accordion_item', 'atts' => array( 'title' => __( 'Second question', 'zola' ) ), 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write the answer here.', 'zola' ) . '</p>' ) ) ),
			),
		),
		'render'    => 'zola_builder_render_accordion',
	) );

	zola_builder_register_element( 'zola_accordion_item', array(
		'title'     => __( 'Accordion Item', 'zola' ),
		'icon'      => 'arrow-down-alt2',
		'listed'    => false,
		'container' => true,
		'options'   => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
			'open'  => array( 'type' => 'toggle', 'label' => __( 'Open at first', 'zola' ) ),
		),
		'parents'   => array( 'zola_accordion' ),
		'preset'    => array(
			'atts'     => array( 'title' => __( 'New question', 'zola' ) ),
			'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write the answer here.', 'zola' ) . '</p>' ) ),
		),
		'render'    => 'zola_builder_render_accordion_item',
	) );

	zola_builder_register_element( 'zola_tabs', array(
		'title'     => __( 'Tabs', 'zola' ),
		'icon'      => 'index-card',
		'container' => true,
		'options'   => array(
			'align' => array( 'type' => 'select', 'label' => __( 'Align the tabs', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ) ),
		),
		'children'  => array( 'zola_tab' ),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_tab', 'atts' => array( 'title' => __( 'First tab', 'zola' ) ), 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ) ),
				array( 'tag' => 'zola_tab', 'atts' => array( 'title' => __( 'Second tab', 'zola' ) ), 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ) ),
			),
		),
		'render'    => 'zola_builder_render_tabs',
	) );

	zola_builder_register_element( 'zola_tab', array(
		'title'     => __( 'Tab', 'zola' ),
		'icon'      => 'media-default',
		'listed'    => false,
		'container' => true,
		'options'   => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
		),
		'parents'   => array( 'zola_tabs' ),
		'preset'    => array(
			'atts'     => array( 'title' => __( 'New tab', 'zola' ) ),
			'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ),
		),
		'render'    => 'zola_builder_render_tab',
	) );

	zola_builder_register_element( 'zola_testimonial', array(
		'title'   => __( 'Testimonial', 'zola' ),
		'icon'    => 'format-quote',
		'options' => array(
			'name'   => array( 'type' => 'text', 'label' => __( 'Name', 'zola' ) ),
			'role'   => array( 'type' => 'text', 'label' => __( 'Role or company', 'zola' ) ),
			'id'     => array( 'type' => 'image', 'label' => __( 'Photo', 'zola' ) ),
			'rating' => array( 'type' => 'number', 'label' => __( 'Stars (0 hides them)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 5 ),
			'align'  => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ) ),
			'card'   => array( 'type' => 'toggle', 'label' => __( 'Show as a card', 'zola' ) ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Quote', 'zola' ), 'target' => 'zola-testimonial__quote' ),
		'styles'  => array( 'zola-testimonial-style' ),
		'preset'  => array(
			'atts'    => array( 'name' => __( 'Customer name', 'zola' ), 'role' => __( 'Company', 'zola' ) ),
			'content' => '<p>' . esc_html__( 'What this customer says about you.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_testimonial',
	) );

	zola_builder_register_element( 'zola_counter', array(
		'title'   => __( 'Counter', 'zola' ),
		'icon'    => 'chart-bar',
		'options' => array(
			'number' => array( 'type' => 'text', 'label' => __( 'Number', 'zola' ) ),
			'prefix' => array( 'type' => 'text', 'label' => __( 'Before the number', 'zola' ) ),
			'suffix' => array( 'type' => 'text', 'label' => __( 'After the number', 'zola' ) ),
			'align'  => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ), 'target' => 'zola-counter__label' ),
		'styles'  => array( 'zola-counter-style' ),
		'preset'  => array( 'atts' => array( 'number' => '100', 'suffix' => '+' ), 'content' => __( 'What is counted', 'zola' ) ),
		'render'  => 'zola_builder_render_counter',
	) );

	zola_builder_register_element( 'zola_cta', array(
		'title'   => __( 'Call to Action', 'zola' ),
		'icon'    => 'megaphone',
		'options' => array(
			'heading'        => array( 'type' => 'text', 'label' => __( 'Heading', 'zola' ) ),
			'level'          => array( 'type' => 'select', 'label' => __( 'Heading level', 'zola' ), 'default' => '2', 'choices' => zola_builder_choices( 'level' ) ),
			'primary'        => array( 'type' => 'text', 'label' => __( 'First button label', 'zola' ) ),
			'primary_link'   => array( 'type' => 'url', 'label' => __( 'First button link', 'zola' ) ),
			'secondary'      => array( 'type' => 'text', 'label' => __( 'Second button label', 'zola' ) ),
			'secondary_link' => array( 'type' => 'url', 'label' => __( 'Second button link', 'zola' ) ),
			'new_tab'        => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ) ),
			'layout'         => array( 'type' => 'select', 'label' => __( 'Layout', 'zola' ), 'default' => 'inline', 'choices' => array( 'inline' => __( 'Buttons beside the text', 'zola' ), 'stacked' => __( 'Buttons below the text', 'zola' ) ) ),
			'bg'             => array( 'type' => 'color', 'label' => __( 'Background', 'zola' ) ),
			'color'          => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-cta__description' ),
		'styles'  => array( 'zola-call-to-action-style' ),
		'preset'  => array(
			'atts'    => array( 'heading' => __( 'Ready to start?', 'zola' ), 'primary' => __( 'Contact us', 'zola' ), 'primary_link' => '#' ),
			'content' => '<p>' . esc_html__( 'Tell visitors what happens next.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_cta',
	) );

	/* ---------- media ---------- */

	zola_builder_register_element( 'zola_image', array(
		'title'   => __( 'Image', 'zola' ),
		'icon'    => 'format-image',
		'group'   => 'media',
		'options' => array(
			'id'     => array( 'type' => 'image', 'label' => __( 'Image', 'zola' ) ),
			'src'    => array( 'type' => 'url', 'label' => __( 'Or image URL', 'zola' ) ),
			'alt'    => array( 'type' => 'text', 'label' => __( 'Alt text', 'zola' ) ),
			'link'   => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
			'width'  => array( 'type' => 'length', 'label' => __( 'Max width', 'zola' ), 'responsive' => true ),
			'align'  => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ) ),
			'radius' => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_image',
	) );

	zola_builder_register_element( 'zola_gallery', array(
		'title'   => __( 'Gallery', 'zola' ),
		'icon'    => 'format-gallery',
		'group'   => 'media',
		'options' => array(
			'ids'     => array( 'type' => 'images', 'label' => __( 'Images', 'zola' ) ),
			'columns' => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 8, 'responsive' => true, 'mobile' => '2' ),
			'gap'     => array( 'type' => 'length', 'label' => __( 'Space between images', 'zola' ), 'default' => '12px' ),
			'ratio'   => array( 'type' => 'select', 'label' => __( 'Image shape', 'zola' ), 'default' => '1/1', 'choices' => array( '1/1' => __( 'Square', 'zola' ), '4/3' => __( 'Landscape', 'zola' ), '3/4' => __( 'Portrait', 'zola' ), '' => __( 'Original', 'zola' ) ) ),
			'radius'  => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
			'link'    => array( 'type' => 'toggle', 'label' => __( 'Open the full image on click', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_gallery',
	) );
}
add_action( 'init', 'zola_builder_register_core_elements', 5 );

/* ---------- renderers ---------- */

function zola_builder_render_section( array $atts, string $inner ): string {
	$style = zola_builder_style( array(
		'background-color' => $atts['bg'],
		'color'            => $atts['color'],
	) + zola_builder_device_vars( 'pad', $atts, 'padding' ) + zola_builder_device_vars( 'min', $atts, 'min_height' ) );
	$media = zola_block_background( array(
		'mediaId'        => $atts['bg_image'],
		'overlayColor'   => $atts['overlay'],
		'overlayOpacity' => $atts['overlay_opacity'],
	) );
	return sprintf(
		'<section class="zola-el-section%s%s alignfull"%s>%s<div class="zola-el-section__inner zola-el-section__inner--%s">%s</div></section>',
		'' === $atts['color'] ? '' : ' zola-el-colored',
		'' === $media ? '' : ' zola-el-section--media',
		zola_builder_style_attr( $style ),
		$media,
		esc_attr( $atts['width'] ),
		$inner
	);
}

function zola_builder_render_row( array $atts, string $inner ): string {
	return sprintf(
		'<div class="zola-el-row zola-el-row--v-%s alignwide"%s>%s</div>',
		esc_attr( $atts['valign'] ),
		zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'gap', $atts, 'gap' ) ) ),
		$inner
	);
}

function zola_builder_render_col( array $atts, string $inner ): string {
	$style = zola_builder_style( zola_builder_device_vars( 'span', $atts, 'span' ) + array(
		'background-color' => $atts['bg'],
		'color'            => $atts['color'],
		'border-radius'    => $atts['radius'],
	) + zola_builder_device_vars( 'col-pad', $atts, 'padding' ) );
	return sprintf( '<div class="zola-el-col%s"%s>%s</div>', '' === $atts['color'] ? '' : ' zola-el-colored', zola_builder_style_attr( $style ), $inner );
}

function zola_builder_render_spacer( array $atts ): string {
	return '<div class="zola-el-spacer" aria-hidden="true"' . zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'height', $atts, 'height' ) ) ) . '></div>';
}

function zola_builder_render_divider( array $atts ): string {
	$style = zola_builder_style( array(
		'border-top' => ( '' === $atts['thickness'] ? '1px' : $atts['thickness'] ) . ' ' . $atts['style'] . ' ' . ( '' === $atts['color'] ? 'var(--zola-line, #d9dce3)' : $atts['color'] ),
		'width'      => $atts['width'],
	) );
	return '<hr class="zola-el-divider zola-el-at-' . esc_attr( $atts['align'] ) . '"' . zola_builder_style_attr( $style ) . '>';
}

function zola_builder_render_heading( array $atts, string $inner ): string {
	if ( '' === $inner ) {
		return '';
	}
	$style = zola_builder_style( array( 'color' => $atts['color'] ) + zola_builder_device_vars( 'align', $atts, 'align' ) + zola_builder_device_vars( 'size', $atts, 'size' ) );
	return sprintf( '<h%1$d class="zola-el-heading%2$s"%3$s>%4$s</h%1$d>', (int) $atts['level'], zola_builder_size_class( $atts ), zola_builder_style_attr( $style ), $inner );
}

/** A class for each device that has its own text size; the others keep the theme's. */
function zola_builder_size_class( array $atts ): string {
	$class = '';
	foreach ( array( '', '_t', '_m' ) as $suffix ) {
		$class .= '' === $atts[ 'size' . $suffix ] ? '' : ' zola-size' . str_replace( '_', '-', $suffix );
	}
	return $class;
}

function zola_builder_render_text( array $atts, string $inner ): string {
	$html  = do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $inner ) ) ) );
	$style = zola_builder_style( array( 'color' => $atts['color'] ) + zola_builder_device_vars( 'align', $atts, 'align' ) + zola_builder_device_vars( 'size', $atts, 'size' ) );
	$class = 'zola-el-text' . zola_builder_size_class( $atts ) . ( '' === $atts['color'] ? '' : ' zola-el-colored' );
	return '<div class="' . $class . '"' . zola_builder_style_attr( $style ) . '>' . $html . '</div>';
}

function zola_builder_render_button( array $atts, string $inner ): string {
	$url = esc_url( $atts['link'] );
	if ( '' === $inner || '' === $url ) {
		return '';
	}
	$button = sprintf(
		'<a class="zola-el-button zola-el-button--%s%s" href="%s"%s>%s</a>',
		esc_attr( $atts['style'] ),
		'' === $atts['size'] ? '' : ' zola-el-button--' . esc_attr( $atts['size'] ),
		$url,
		'' === $atts['new_tab'] ? '' : ' target="_blank" rel="noopener noreferrer"',
		$inner
	);
	return '' === $atts['align'] ? $button : '<div class="zola-el-button-line zola-el-button-line--' . esc_attr( $atts['align'] ) . '">' . $button . '</div>';
}

/** Render one of the theme's blocks, so an element and its block share markup and styles. */
function zola_builder_render_block( string $name, array $attributes ): string {
	return trim( render_block( array(
		'blockName'    => 'zola/' . $name,
		'attrs'        => $attributes,
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	) ) );
}

function zola_builder_render_icon_box( array $atts, string $inner ): string {
	return zola_builder_render_block( 'icon-box', array(
		'mediaId'     => (int) $atts['id'],
		'iconWidth'   => $atts['icon_width'],
		'layout'      => $atts['layout'],
		'textAlign'   => $atts['align'],
		'circle'      => '' !== $atts['circle'],
		'circleColor' => $atts['circle_color'],
		'title'       => esc_html( $atts['title'] ),
		'titleLevel'  => (int) $atts['level'],
		'text'        => $inner,
	) );
}

function zola_builder_render_testimonial( array $atts, string $inner ): string {
	return zola_builder_render_block( 'testimonial', array(
		'quote'      => $inner,
		'authorName' => esc_html( $atts['name'] ),
		'authorRole' => esc_html( $atts['role'] ),
		'mediaId'    => (int) $atts['id'],
		'rating'     => (int) $atts['rating'],
		'textAlign'  => $atts['align'],
		'card'       => '' !== $atts['card'],
	) );
}

function zola_builder_render_counter( array $atts, string $inner ): string {
	return zola_builder_render_block( 'counter', array(
		'number'    => $atts['number'],
		'prefix'    => $atts['prefix'],
		'suffix'    => $atts['suffix'],
		'label'     => $inner,
		'textAlign' => $atts['align'],
	) );
}

function zola_builder_render_cta( array $atts, string $inner ): string {
	$html = zola_builder_render_block( 'call-to-action', array(
		'heading'       => esc_html( $atts['heading'] ),
		'headingLevel'  => (int) $atts['level'],
		'text'          => $inner,
		'primaryText'   => $atts['primary'],
		'primaryUrl'    => $atts['primary_link'],
		'secondaryText' => $atts['secondary'],
		'secondaryUrl'  => $atts['secondary_link'],
		'newTab'        => '' !== $atts['new_tab'],
		'layout'        => $atts['layout'],
	) );
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( '' === $atts['bg'] . $atts['color'] || ! $tags->next_tag() ) {
		return $html;
	}
	$tags->set_attribute( 'style', zola_builder_style( array( 'background-color' => $atts['bg'], 'color' => $atts['color'] ) ) );
	if ( '' !== $atts['color'] ) {
		$tags->add_class( 'zola-el-colored' );
	}
	return $tags->get_updated_html();
}

/** Accordion items share a name when only one may be open; the browser does the rest. */
function zola_builder_render_accordion( array $atts, string $inner ): string {
	if ( '' !== $atts['single'] ) {
		$name = wp_unique_id( 'zola-accordion-' );
		$tags = new WP_HTML_Tag_Processor( $inner );
		$open = false;
		while ( $tags->next_tag( array( 'class_name' => 'zola-el-accordion__item' ) ) ) {
			// Items of an accordion inside this one already have their own name.
			if ( null !== $tags->get_attribute( 'name' ) ) {
				continue;
			}
			$tags->set_attribute( 'name', $name );
			if ( $tags->get_attribute( 'open' ) && $open ) {
				$tags->remove_attribute( 'open' );
			}
			$open = $open || $tags->get_attribute( 'open' );
		}
		$inner = $tags->get_updated_html();
	}
	return '<div class="zola-el-accordion">' . $inner . '</div>';
}

function zola_builder_render_accordion_item( array $atts, string $inner ): string {
	return sprintf(
		'<details class="zola-el-accordion__item"%s><summary class="zola-el-accordion__title">%s</summary><div class="zola-el-accordion__body">%s</div></details>',
		'' === $atts['open'] ? '' : ' open',
		esc_html( $atts['title'] ),
		$inner
	);
}

/**
 * The buttons are printed here so nothing moves when the script starts; the
 * script in theme.js adds the behavior and the ARIA roles. Without it, every
 * panel shows with its title.
 */
function zola_builder_render_tabs( array $atts, string $inner, string $tag, array $node ): string {
	$buttons = '';
	foreach ( $node['children'] as $index => $child ) {
		$buttons .= sprintf( '<button type="button" class="zola-el-tabs__button%s">%s</button>', 0 === $index ? ' is-active' : '', esc_html( $child['atts']['title'] ?? '' ) );
	}
	return sprintf( '<div class="zola-el-tabs"><div class="zola-el-tabs__list zola-el-tabs__list--%s">%s</div>%s</div>', esc_attr( $atts['align'] ), $buttons, $inner );
}

function zola_builder_render_tab( array $atts, string $inner ): string {
	return '<div class="zola-el-tab"><p class="zola-el-tab__title">' . esc_html( $atts['title'] ) . '</p>' . $inner . '</div>';
}

function zola_builder_render_image( array $atts ): string {
	$html = '';
	$id   = absint( $atts['id'] );
	// No loading attribute: WordPress lazy-loads images itself, except the first ones on the page.
	if ( $id && wp_attachment_is_image( $id ) ) {
		$html = wp_get_attachment_image( $id, 'large', false, array(
			'class' => 'zola-el-image__img',
			'alt'   => $atts['alt'],
			'sizes' => zola_builder_image_sizes(),
		) );
	} elseif ( '' !== $atts['src'] ) {
		$html = '<img class="zola-el-image__img" src="' . esc_url( $atts['src'] ) . '" alt="' . esc_attr( $atts['alt'] ) . '">';
	}
	if ( '' === $html ) {
		return '';
	}
	$url = esc_url( $atts['link'] );
	if ( '' !== $url ) {
		$html = '<a href="' . $url . '">' . $html . '</a>';
	}
	$style = zola_builder_style( zola_builder_device_vars( 'width', $atts, 'width' ) + array( '--zb-radius' => $atts['radius'] ) );
	return '<figure class="zola-el-image zola-el-at-' . esc_attr( $atts['align'] ) . '"' . zola_builder_style_attr( $style ) . '>' . $html . '</figure>';
}

function zola_builder_render_gallery( array $atts ): string {
	$tablet = '' === $atts['columns_t'] ? $atts['columns'] : $atts['columns_t'];
	$sizes  = zola_builder_image_sizes( array(
		'desktop' => (int) $atts['columns'],
		'tablet'  => (int) $tablet,
		'mobile'  => '' === $atts['columns_m'] ? 2 : (int) $atts['columns_m'],
	) );

	$items = '';
	foreach ( wp_parse_id_list( $atts['ids'] ) as $id ) {
		$image = wp_attachment_is_image( $id ) ? wp_get_attachment_image( $id, 'medium_large', false, array( 'class' => 'zola-el-gallery__img', 'sizes' => $sizes ) ) : '';
		if ( '' !== $image && '' !== $atts['link'] ) {
			/* translators: %s: image title. */
			$label = sprintf( __( 'Open image: %s', 'zola' ), get_the_title( $id ) );
			$image = '<a href="' . esc_url( (string) wp_get_attachment_url( $id ) ) . '" aria-label="' . esc_attr( $label ) . '">' . $image . '</a>';
		}
		$items .= $image;
	}
	if ( '' === $items ) {
		return '';
	}
	$style = zola_builder_style( zola_builder_device_vars( 'columns', $atts, 'columns' ) + array(
		'--zb-gallery-gap' => $atts['gap'],
		'--zb-ratio'       => $atts['ratio'],
		'--zb-radius'      => $atts['radius'],
	) );
	return '<div class="zola-el-gallery"' . zola_builder_style_attr( $style ) . '>' . $items . '</div>';
}
