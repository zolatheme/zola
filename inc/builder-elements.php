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
		'bundles'   => array( 'background', 'spacing', 'shapes' ),
		'options'   => array(
			'width'   => array( 'type' => 'select', 'label' => __( 'Content width', 'zola' ), 'default' => 'wide', 'choices' => array( 'wide' => __( 'Wide', 'zola' ), 'content' => __( 'Reading width', 'zola' ), 'full' => __( 'Full width', 'zola' ) ) ),
			// The shared field takes all four sides; a section pads the top and bottom only.
			'padding' => array( 'type' => 'length', 'label' => __( 'Vertical padding', 'zola' ), 'default' => '72px' ),
		),
		'parents'   => array( '' ),
		'presets'   => array(
			'plain'  => array( 'label' => __( 'Plain', 'zola' ), 'atts' => array( 'bg' => '', 'color' => '' ) ),
			'light'  => array( 'label' => __( 'Light', 'zola' ), 'atts' => array( 'bg' => '#f5f6f8', 'color' => '' ) ),
			'dark'   => array( 'label' => __( 'Dark', 'zola' ), 'atts' => array( 'bg' => '#111827', 'color' => '#f9fafb' ) ),
			'accent' => array( 'label' => __( 'Accent', 'zola' ), 'atts' => array( 'bg' => '#1d4ed8', 'color' => '#ffffff' ) ),
		),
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
			'valign' => array( 'type' => 'select', 'label' => __( 'Vertical align', 'zola' ), 'default' => 'top', 'choices' => array( 'top' => __( 'Top', 'zola' ), 'center' => __( 'Center', 'zola' ), 'bottom' => __( 'Bottom', 'zola' ) ), 'control' => 'buttons' ),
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
		'title'      => __( 'Column', 'zola' ),
		'icon'       => 'table-col-after',
		'group'      => 'layout',
		'container'  => true,
		'bundles'    => array( 'colors', 'spacing', 'box' ),
		'var_prefix' => 'col',
		'options'    => array(
			'span' => array( 'type' => 'number', 'label' => __( 'Width (1-12)', 'zola' ), 'default' => '12', 'min' => 1, 'max' => 12, 'responsive' => true, 'mobile' => '12' ),
		),
		'parents'    => array( 'zola_row' ),
		'presets'    => array(
			'plain'   => array( 'label' => __( 'Plain', 'zola' ), 'atts' => array( 'bg' => '', 'color' => '', 'padding' => '', 'radius' => '', 'border_width' => '', 'border_color' => '' ) ),
			'card'    => array( 'label' => __( 'Card', 'zola' ), 'atts' => array( 'bg' => '#f5f6f8', 'color' => '', 'padding' => '24px', 'radius' => '12px', 'border_width' => '', 'border_color' => '' ) ),
			'outline' => array( 'label' => __( 'Outlined', 'zola' ), 'atts' => array( 'bg' => '', 'color' => '', 'padding' => '24px', 'radius' => '12px', 'border_width' => '1px', 'border_color' => '#e3e6eb' ) ),
			'dark'    => array( 'label' => __( 'Dark', 'zola' ), 'atts' => array( 'bg' => '#111827', 'color' => '#f9fafb', 'padding' => '24px', 'radius' => '12px', 'border_width' => '', 'border_color' => '' ) ),
		),
		'render'     => 'zola_builder_render_col',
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
			'align'     => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
		),
		'render'  => 'zola_builder_render_divider',
	) );

	/* ---------- content ---------- */

	zola_builder_register_element( 'zola_heading', array(
		'title'   => __( 'Heading', 'zola' ),
		'icon'    => 'heading',
		'bundles' => array( 'typography' ),
		'options' => array(
			'level' => array( 'type' => 'select', 'label' => __( 'Level', 'zola' ), 'default' => '2', 'choices' => array( '1' => 'H1' ) + zola_builder_choices( 'level' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Heading', 'zola' ) ),
		'preset'  => array( 'content' => __( 'Your heading', 'zola' ) ),
		'render'  => 'zola_builder_render_heading',
	) );

	zola_builder_register_element( 'zola_text', array(
		'title'   => __( 'Text', 'zola' ),
		'icon'    => 'editor-paragraph',
		'bundles' => array( 'typography' ),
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
			'align'        => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'circle'       => array( 'type' => 'toggle', 'label' => __( 'Circle behind the icon', 'zola' ) ),
			'circle_color' => array( 'type' => 'color', 'label' => __( 'Circle color', 'zola' ) ),
			'title'        => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
			'level'        => array( 'type' => 'select', 'label' => __( 'Title level', 'zola' ), 'default' => '3', 'choices' => zola_builder_choices( 'level' ) ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-icon-box__text' ),
		'styles'  => array( 'zola-builder-icon-box' ),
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
			'align' => array( 'type' => 'select', 'label' => __( 'Align the tabs', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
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

	zola_builder_register_element( 'zola_counter', array(
		'title'   => __( 'Counter', 'zola' ),
		'icon'    => 'chart-bar',
		'options' => array(
			'number' => array( 'type' => 'text', 'label' => __( 'Number', 'zola' ) ),
			'prefix' => array( 'type' => 'text', 'label' => __( 'Before the number', 'zola' ) ),
			'suffix' => array( 'type' => 'text', 'label' => __( 'After the number', 'zola' ) ),
			'align'  => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ), 'target' => 'zola-counter__label' ),
		'styles'  => array( 'zola-builder-counter' ),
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
		'styles'  => array( 'zola-builder-cta' ),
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
			'align'  => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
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

	zola_builder_register_element( 'zola_slider', array(
		'title'     => __( 'Slider', 'zola' ),
		'icon'      => 'images-alt2',
		'group'     => 'media',
		'container' => true,
		'options'   => array(
			'per_view' => array( 'type' => 'number', 'label' => __( 'Slides at a time', 'zola' ), 'default' => '1', 'min' => 1, 'max' => 6, 'responsive' => true, 'mobile' => '1' ),
			'gap'      => array( 'type' => 'length', 'label' => __( 'Space between slides', 'zola' ), 'default' => '24px', 'responsive' => true ),
			'arrows'   => array( 'type' => 'toggle', 'label' => __( 'Show the arrows', 'zola' ), 'default' => '1' ),
			'dots'     => array( 'type' => 'toggle', 'label' => __( 'Show the dots', 'zola' ), 'default' => '1' ),
			'loop'     => array( 'type' => 'toggle', 'label' => __( 'Start again after the last slide', 'zola' ), 'default' => '1' ),
			'autoplay' => array( 'type' => 'toggle', 'label' => __( 'Move on its own', 'zola' ) ),
			'interval' => array( 'type' => 'number', 'label' => __( 'Seconds between slides', 'zola' ), 'default' => '5', 'min' => 2, 'max' => 30, 'control' => 'range' ),
		),
		'children'  => array( 'zola_slide' ),
		'preset'    => array(
			'children' => array(
				array(
					'tag'      => 'zola_slide',
					'children' => array(
						array( 'tag' => 'zola_heading', 'content' => __( 'First slide', 'zola' ) ),
						array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ),
					),
				),
				array(
					'tag'      => 'zola_slide',
					'children' => array(
						array( 'tag' => 'zola_heading', 'content' => __( 'Second slide', 'zola' ) ),
						array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ),
					),
				),
			),
		),
		'render'    => 'zola_builder_render_slider',
	) );

	zola_builder_register_element( 'zola_slide', array(
		'title'      => __( 'Slide', 'zola' ),
		'icon'       => 'format-image',
		'group'      => 'media',
		'listed'     => false,
		'container'  => true,
		'bundles'    => array( 'background', 'spacing', 'box' ),
		'var_prefix' => 'slide',
		'options'    => array(
			'valign' => array( 'type' => 'select', 'label' => __( 'Vertical align', 'zola' ), 'default' => 'top', 'choices' => array( 'top' => __( 'Top', 'zola' ), 'center' => __( 'Center', 'zola' ), 'bottom' => __( 'Bottom', 'zola' ) ), 'control' => 'buttons' ),
		),
		'parents'    => array( 'zola_slider' ),
		'presets'    => array(
			'plain'  => array( 'label' => __( 'Plain', 'zola' ), 'atts' => array( 'bg' => '', 'color' => '', 'padding' => '' ) ),
			'light'  => array( 'label' => __( 'Light', 'zola' ), 'atts' => array( 'bg' => '#f5f6f8', 'color' => '', 'padding' => '32px' ) ),
			'dark'   => array( 'label' => __( 'Dark', 'zola' ), 'atts' => array( 'bg' => '#111827', 'color' => '#f9fafb', 'padding' => '32px' ) ),
			'accent' => array( 'label' => __( 'Accent', 'zola' ), 'atts' => array( 'bg' => '#1d4ed8', 'color' => '#ffffff', 'padding' => '32px' ) ),
		),
		'preset'     => array(
			'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ),
		),
		'render'     => 'zola_builder_render_slide',
	) );

	zola_builder_register_element( 'zola_video', array(
		'title'   => __( 'Video', 'zola' ),
		'icon'    => 'format-video',
		'group'   => 'media',
		'options' => array(
			'url'      => array( 'type' => 'url', 'label' => __( 'YouTube or Vimeo address, or a link to a video file', 'zola' ), 'library' => 'video' ),
			'poster'   => array( 'type' => 'image', 'label' => __( 'Cover image', 'zola' ) ),
			'label'    => array( 'type' => 'text', 'label' => __( 'What the video is about', 'zola' ) ),
			'ratio'    => array( 'type' => 'select', 'label' => __( 'Video shape', 'zola' ), 'default' => '16/9', 'choices' => array( '16/9' => __( 'Widescreen (16:9)', 'zola' ), '4/3' => __( 'Standard (4:3)', 'zola' ), '1/1' => __( 'Square (1:1)', 'zola' ), '9/16' => __( 'Upright (9:16)', 'zola' ), '21/9' => __( 'Cinema (21:9)', 'zola' ) ) ),
			'width'    => array( 'type' => 'length', 'label' => __( 'Max width', 'zola' ), 'responsive' => true ),
			'align'    => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
			'radius'   => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
			'controls' => array( 'type' => 'toggle', 'label' => __( 'Show the player controls (video file)', 'zola' ), 'default' => '1' ),
			'loop'     => array( 'type' => 'toggle', 'label' => __( 'Play again when it ends (video file)', 'zola' ) ),
			'muted'    => array( 'type' => 'toggle', 'label' => __( 'Start with the sound off (video file)', 'zola' ) ),
			'autoplay' => array( 'type' => 'toggle', 'label' => __( 'Start playing on its own, without sound (video file)', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_video',
	) );

	zola_builder_register_element( 'zola_posts', array(
		'title'   => __( 'Posts', 'zola' ),
		'icon'    => 'grid-view',
		'options' => array(
			'type'       => array( 'type' => 'select', 'label' => __( 'What to show', 'zola' ), 'default' => 'post', 'choices' => zola_builder_post_type_choices() ),
			'terms'      => array( 'type' => 'text', 'label' => __( 'Only these categories or tags (slugs, separated by commas)', 'zola' ) ),
			'count'      => array( 'type' => 'number', 'label' => __( 'How many at a time', 'zola' ), 'default' => '6', 'min' => 1, 'max' => 24, 'control' => 'range' ),
			'columns'    => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 6, 'responsive' => true, 'mobile' => '1' ),
			'layout'     => array( 'type' => 'select', 'label' => __( 'Layout', 'zola' ), 'default' => 'grid', 'choices' => array( 'grid' => __( 'Grid', 'zola' ), 'list' => __( 'List', 'zola' ), 'cover' => __( 'Cover', 'zola' ) ), 'control' => 'buttons' ),
			'order'      => array( 'type' => 'select', 'label' => __( 'Order', 'zola' ), 'default' => 'new', 'choices' => array( 'new' => __( 'Newest first', 'zola' ), 'old' => __( 'Oldest first', 'zola' ), 'title' => __( 'By title', 'zola' ), 'random' => __( 'Shuffled', 'zola' ), 'menu' => __( 'The order set in WordPress', 'zola' ) ) ),
			'skip'       => array( 'type' => 'number', 'label' => __( 'Skip the first', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 50 ),
			'pagination' => array( 'type' => 'select', 'label' => __( 'When there are more', 'zola' ), 'default' => 'none', 'choices' => array( 'none' => __( 'Show nothing more', 'zola' ), 'more' => __( 'A Load more button', 'zola' ), 'numbers' => __( 'Page numbers', 'zola' ), 'prev_next' => __( 'Newer and older links', 'zola' ) ) ),
		),
		'render'  => 'zola_builder_render_posts',
	) );

	zola_builder_register_element( 'zola_products', array(
		'title'   => __( 'Products', 'zola' ),
		'icon'    => 'cart',
		// Content keeps the element either way; the editor only offers it where there is a shop.
		'listed'  => class_exists( 'WooCommerce' ),
		'options' => array(
			'show'       => array( 'type' => 'select', 'label' => __( 'Which products', 'zola' ), 'default' => 'all', 'choices' => array( 'all' => __( 'All', 'zola' ), 'featured' => __( 'Featured', 'zola' ), 'sale' => __( 'On sale', 'zola' ) ), 'control' => 'buttons' ),
			'terms'      => array( 'type' => 'text', 'label' => __( 'Only these product categories or tags (slugs, separated by commas)', 'zola' ) ),
			'count'      => array( 'type' => 'number', 'label' => __( 'How many at a time', 'zola' ), 'default' => '8', 'min' => 1, 'max' => 24, 'control' => 'range' ),
			'columns'    => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '4', 'min' => 1, 'max' => 6, 'responsive' => true, 'mobile' => '2' ),
			'order'      => array( 'type' => 'select', 'label' => __( 'Order', 'zola' ), 'default' => 'new', 'choices' => array( 'new' => __( 'Newest first', 'zola' ), 'old' => __( 'Oldest first', 'zola' ), 'title' => __( 'By title', 'zola' ), 'cheap' => __( 'Price, lowest first', 'zola' ), 'dear' => __( 'Price, highest first', 'zola' ), 'sales' => __( 'Best selling', 'zola' ), 'rating' => __( 'Best rated', 'zola' ), 'random' => __( 'Shuffled', 'zola' ), 'menu' => __( 'The order set in WordPress', 'zola' ) ) ),
			'skip'       => array( 'type' => 'number', 'label' => __( 'Skip the first', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 50 ),
			'pagination' => array( 'type' => 'select', 'label' => __( 'When there are more', 'zola' ), 'default' => 'none', 'choices' => array( 'none' => __( 'Show nothing more', 'zola' ), 'more' => __( 'A Load more button', 'zola' ), 'numbers' => __( 'Page numbers', 'zola' ), 'prev_next' => __( 'Newer and older links', 'zola' ) ) ),
		),
		'render'  => 'zola_builder_render_products',
	) );
}
add_action( 'init', 'zola_builder_register_core_elements', 9 );

/**
 * The stylesheets of the Icon Box, Testimonial, Counter and Call to Action.
 * Each is small, loads only on pages that use its element, and is printed
 * inline in the head, so it costs no request of its own.
 */
function zola_builder_register_element_styles(): void {
	foreach ( array( 'icon-box', 'testimonial', 'counter', 'cta' ) as $name ) {
		$file = '/assets/css/elements/' . $name . '.css';
		wp_register_style( 'zola-builder-' . $name, ZOLA_URI . $file, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $file ) );
		wp_style_add_data( 'zola-builder-' . $name, 'path', ZOLA_DIR . $file );
	}
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_element_styles', 5 );

/** The post types a visitor can be shown, for the Posts element. */
function zola_builder_post_type_choices(): array {
	$choices = array();
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
		if ( 'attachment' !== $type->name ) {
			$choices[ $type->name ] = $type->labels->name;
		}
	}
	return $choices ? $choices : array( 'post' => __( 'Posts', 'zola' ) );
}

/* ---------- renderers ---------- */

function zola_builder_render_section( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_section', $atts );
	return sprintf(
		'<section class="zola-el-section%s alignfull"%s>%s<div class="zola-el-section__inner zola-el-section__inner--%s">%s</div></section>',
		$parts['class'],
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		$parts['media'],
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
	$parts = zola_builder_bundle_parts( 'zola_col', $atts );
	$style = zola_builder_style( zola_builder_device_vars( 'span', $atts, 'span' ) + $parts['style'] );
	return sprintf( '<div class="zola-el-col%s"%s>%s</div>', $parts['class'], zola_builder_style_attr( $style ), $inner );
}

function zola_builder_render_spacer( array $atts ): string {
	return '<div class="zola-el-spacer" aria-hidden="true"' . zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'height', $atts, 'height' ) ) ) . '></div>';
}

function zola_builder_render_divider( array $atts ): string {
	$style = zola_builder_style( array(
		'border-top' => ( '' === $atts['thickness'] ? '1px' : $atts['thickness'] ) . ' ' . $atts['style'] . ' ' . ( '' === $atts['color'] ? 'var(--zola-line, #d9dce3)' : zola_builder_color( $atts['color'] ) ),
		'width'      => $atts['width'],
	) );
	return '<hr class="zola-el-divider zola-el-at-' . esc_attr( $atts['align'] ) . '"' . zola_builder_style_attr( $style ) . '>';
}

function zola_builder_render_heading( array $atts, string $inner ): string {
	if ( '' === $inner ) {
		return '';
	}
	$parts = zola_builder_bundle_parts( 'zola_heading', $atts );
	return sprintf(
		'<h%1$d class="zola-el-heading%2$s"%3$s>%4$s</h%1$d>',
		(int) $atts['level'],
		$parts['class'],
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		$inner
	);
}

function zola_builder_render_text( array $atts, string $inner ): string {
	$html  = do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $inner ) ) ) );
	$parts = zola_builder_bundle_parts( 'zola_text', $atts );
	return '<div class="zola-el-text' . $parts['class'] . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $html . '</div>';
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

/** Wrap an element's text: a paragraph, or a div when the text has paragraphs or lists of its own. */
function zola_builder_text_wrap( string $html, string $class ): string {
	$tag = preg_match( '/<(?:p|ul|ol|div|h[1-6]|blockquote|figure|table|pre)\b/i', $html ) ? 'div' : 'p';
	return '<' . $tag . ' class="' . esc_attr( $class ) . '">' . $html . '</' . $tag . '>';
}

/** A picture from the media library, or nothing when the id is not an image. */
function zola_builder_attachment_image( string $id, string $size, array $attr ): string {
	$id = absint( $id );
	return $id && wp_attachment_is_image( $id ) ? (string) wp_get_attachment_image( $id, $size, false, $attr ) : '';
}

function zola_builder_render_icon_box( array $atts, string $inner ): string {
	$width = zola_sanitize_css_length( $atts['icon_width'] );
	$title = esc_html( $atts['title'] );
	$text  = trim( wp_kses_post( $inner ) );
	$icon  = zola_builder_attachment_image( $atts['id'], 'medium', array(
		'class'    => 'zola-icon-box__img',
		'alt'      => '',
		'loading'  => 'lazy',
		'decoding' => 'async',
		// The picture shows at the icon's width (72px unless set), so the browser picks a file near that size.
		'sizes'    => preg_match( '/^\d+(\.\d+)?(px|r?em|vw)$/', $width ) ? $width : ( '' === $width ? '72px' : '100vw' ),
	) );
	if ( '' === $icon . $title . $text ) {
		return '';
	}

	$circle = '' !== $atts['circle'];
	$class  = 'zola-icon-box zola-icon-box--' . $atts['layout'] . ' zola-icon-box--align-' . $atts['align'] . ( $circle ? ' zola-icon-box--circle' : '' );
	$style  = zola_builder_style( array(
		'--zola-icon-w'  => $width,
		'--zola-icon-bg' => $circle ? zola_builder_color( $atts['circle_color'] ) : '',
	) );

	$html = '<div class="' . esc_attr( $class ) . '"' . zola_builder_style_attr( $style ) . '>';
	if ( '' !== $icon ) {
		$html .= '<div class="zola-icon-box__icon">' . $icon . '</div>';
	}
	if ( '' !== $title . $text ) {
		$html .= '<div class="zola-icon-box__content">';
		if ( '' !== $title ) {
			$html .= sprintf( '<h%1$d class="zola-icon-box__title">%2$s</h%1$d>', (int) $atts['level'], $title );
		}
		if ( '' !== $text ) {
			$html .= zola_builder_text_wrap( $text, 'zola-icon-box__text' );
		}
		$html .= '</div>';
	}
	return $html . '</div>';
}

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

/** A number that counts up when it scrolls into view (theme.js); it shows as written without script. */
function zola_builder_render_counter( array $atts, string $inner ): string {
	$number = $atts['number'];
	$label  = trim( wp_kses_post( $inner ) );
	if ( '' === $number . $label ) {
		return '';
	}

	$html = '<div class="zola-counter zola-counter--align-' . esc_attr( $atts['align'] ) . '">';
	if ( '' !== $number ) {
		$count = (string) preg_replace( '/[^0-9.]/', '', $number );
		$data  = is_numeric( $count ) ? ' data-count="' . esc_attr( $count ) . '" data-display="' . esc_attr( $number ) . '"' : '';
		$html .= '<div class="zola-counter__value">';
		$html .= '' !== $atts['prefix'] ? '<span class="zola-counter__prefix">' . esc_html( $atts['prefix'] ) . '</span>' : '';
		$html .= '<span class="zola-counter__number"' . $data . '>' . esc_html( $number ) . '</span>';
		$html .= '' !== $atts['suffix'] ? '<span class="zola-counter__suffix">' . esc_html( $atts['suffix'] ) . '</span>' : '';
		$html .= '</div>';
	}
	if ( '' !== $label ) {
		$html .= '<div class="zola-counter__label">' . $label . '</div>';
	}
	return $html . '</div>';
}

function zola_builder_render_cta( array $atts, string $inner ): string {
	$heading = esc_html( $atts['heading'] );
	$text    = trim( wp_kses_post( $inner ) );
	$target  = '' !== $atts['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '';
	$buttons = '';
	foreach ( array( 'primary', 'secondary' ) as $variant ) {
		$href = esc_url( $atts[ $variant . '_link' ] );
		if ( '' !== $atts[ $variant ] && '' !== $href ) {
			$buttons .= '<a class="zola-cta__button zola-cta__button--' . $variant . '" href="' . $href . '"' . $target . '>' . esc_html( $atts[ $variant ] ) . '</a>';
		}
	}
	if ( '' === $heading . $text . $buttons ) {
		return '';
	}

	$style = zola_builder_style( array(
		'background-color' => zola_builder_color( $atts['bg'] ),
		'color'            => zola_builder_color( $atts['color'] ),
	) );
	$class = 'zola-cta zola-cta--' . $atts['layout'] . ( '' !== $atts['color'] ? ' zola-el-colored' : '' );
	$html  = '<div class="' . esc_attr( $class ) . '"' . zola_builder_style_attr( $style ) . '>';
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

/**
 * A slider is a strip of slides that snaps as it scrolls, so swiping and
 * scrolling work with no script at all. The script in theme.js adds the
 * arrows, the dots and moving on its own; CSS hides those until it runs.
 */
function zola_builder_render_slider( array $atts, string $inner ): string {
	$count = zola_builder_slider_count( $inner );
	if ( $count > 0 ) {
		$tags  = new WP_HTML_Tag_Processor( $inner );
		$index = 0;
		while ( $tags->next_tag( array( 'class_name' => 'zola-el-slide' ) ) ) {
			// Slides of a slider inside this one already carry their label.
			if ( null !== $tags->get_attribute( 'aria-roledescription' ) ) {
				continue;
			}
			++$index;
			$tags->set_attribute( 'role', 'group' );
			$tags->set_attribute( 'aria-roledescription', __( 'slide', 'zola' ) );
			/* translators: 1: number of this slide, 2: how many slides there are. */
			$tags->set_attribute( 'aria-label', sprintf( __( '%1$d of %2$d', 'zola' ), $index, $count ) );
		}
		$inner = $tags->get_updated_html();
	}

	$style = zola_builder_style( zola_builder_device_vars( 'per', $atts, 'per_view' ) + zola_builder_device_vars( 'slider-gap', $atts, 'gap' ) );
	$data  = '' === $atts['loop'] ? '' : ' data-loop="1"';
	if ( '' !== $atts['autoplay'] ) {
		$data .= ' data-interval="' . max( 2, (int) $atts['interval'] ) . '"';
	}

	return sprintf(
		'<div class="zola-el-slider%s" role="group" aria-roledescription="%s" aria-label="%s"%s%s><div class="zola-el-slider__track" tabindex="0">%s</div>%s</div>',
		'' === $atts['autoplay'] ? '' : ' zola-el-slider--autoplay',
		esc_attr__( 'carousel', 'zola' ),
		esc_attr__( 'Slider', 'zola' ),
		$data,
		zola_builder_style_attr( $style ),
		$inner,
		$count > 1 ? zola_builder_slider_controls( $atts, $count ) : ''
	);
}

/** How many slides this slider has of its own, leaving out those of a slider inside it. */
function zola_builder_slider_count( string $inner ): int {
	$count = 0;
	$tags  = new WP_HTML_Tag_Processor( $inner );
	while ( $tags->next_tag( array( 'class_name' => 'zola-el-slide' ) ) ) {
		if ( null === $tags->get_attribute( 'aria-roledescription' ) ) {
			++$count;
		}
	}
	return $count;
}

/** The arrows, the dots and the pause button. They stay hidden until the script runs. */
function zola_builder_slider_controls( array $atts, int $count ): string {
	$html = '';
	if ( '' !== $atts['arrows'] ) {
		foreach ( array( 'prev' => __( 'Previous slide', 'zola' ), 'next' => __( 'Next slide', 'zola' ) ) as $way => $label ) {
			$html .= sprintf(
				'<button type="button" class="zola-el-slider__arrow zola-el-slider__arrow--%s" aria-label="%s"></button>',
				esc_attr( $way ),
				esc_attr( $label )
			);
		}
	}

	$row = '';
	if ( '' !== $atts['dots'] ) {
		$dots = '';
		for ( $i = 1; $i <= $count; $i++ ) {
			/* translators: %d: number of the slide the button goes to. */
			$label = sprintf( __( 'Go to slide %d', 'zola' ), $i );
			$dots .= sprintf(
				'<button type="button" class="zola-el-slider__dot%s" aria-label="%s"%s></button>',
				1 === $i ? ' is-active' : '',
				esc_attr( $label ),
				1 === $i ? ' aria-current="true"' : ''
			);
		}
		$row .= '<div class="zola-el-slider__dots">' . $dots . '</div>';
	}
	if ( '' !== $atts['autoplay'] ) {
		$row .= sprintf(
			'<button type="button" class="zola-el-slider__pause" aria-label="%1$s" aria-pressed="false" data-pause="%1$s" data-play="%2$s"></button>',
			esc_attr__( 'Pause the slider', 'zola' ),
			esc_attr__( 'Start the slider', 'zola' )
		);
	}

	return '' === $row ? $html : $html . '<div class="zola-el-slider__controls">' . $row . '</div>';
}

function zola_builder_render_slide( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_slide', $atts );
	return sprintf(
		'<div class="zola-el-slide zola-el-slide--v-%s%s"%s>%s<div class="zola-el-slide__inner">%s</div></div>',
		esc_attr( $atts['valign'] ),
		$parts['class'],
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		$parts['media'],
		$inner
	);
}

/**
 * A video, either from YouTube or Vimeo or a file the site serves itself.
 *
 * Nothing is fetched from YouTube or Vimeo until the visitor asks for the
 * video: the cover image stands in for the player, and the script in theme.js
 * puts the real player in its place on the first click. With no script the
 * cover is a plain link to the video's own page, so it still works.
 */
function zola_builder_render_video( array $atts ): string {
	$source = zola_builder_video_source( $atts['url'] );
	if ( '' === $source['kind'] ) {
		return '';
	}

	$style = zola_builder_style( zola_builder_device_vars( 'width', $atts, 'width' ) + array(
		'--zb-radius' => $atts['radius'],
		'--zb-ratio'  => $atts['ratio'],
	) );

	return sprintf(
		'<div class="zola-el-video zola-el-video--%s zola-el-at-%s"%s>%s</div>',
		'file' === $source['kind'] ? 'file' : 'embed',
		esc_attr( $atts['align'] ),
		zola_builder_style_attr( $style ),
		'file' === $source['kind'] ? zola_builder_video_file( $atts, $source ) : zola_builder_video_cover( $atts, $source )
	);
}

/**
 * Work out what an address points at.
 *
 * Returns the kind ( youtube, vimeo, file or an empty string ), the address of
 * the player to put on the page, and the address of the video's own page. The
 * player address is built from the id this reads out of the link, never from
 * the link itself.
 *
 * @param string $url Address the visitor typed into the options panel.
 * @return array{kind:string,embed:string,page:string}
 */
function zola_builder_video_source( string $url ): array {
	$none = array( 'kind' => '', 'embed' => '', 'page' => '' );
	$url  = trim( $url );
	if ( '' === $url || ! in_array( strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true ) ) {
		return $none;
	}
	$host = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );

	$video = '';
	if ( 'youtu.be' === $host ) {
		$video = trim( $path, '/' );
	} elseif ( in_array( $host, array( 'youtube.com', 'm.youtube.com', 'youtube-nocookie.com' ), true ) ) {
		$video = isset( $query['v'] ) && is_string( $query['v'] ) ? $query['v'] : '';
		if ( '' === $video && preg_match( '~^/(?:embed|shorts|live|v)/([^/?#]+)~', $path, $found ) ) {
			$video = $found[1];
		}
	}
	if ( '' !== $video && preg_match( '/^[A-Za-z0-9_-]{11}$/', $video ) ) {
		return array(
			// youtube-nocookie.com so the visitor is not tracked before the video starts.
			'kind'  => 'youtube',
			'embed' => 'https://www.youtube-nocookie.com/embed/' . $video . '?autoplay=1&rel=0',
			'page'  => 'https://www.youtube.com/watch?v=' . $video,
		);
	}

	if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) && preg_match( '~/(\d{6,})(?:/|$)~', $path . '/', $found ) ) {
		return array(
			// dnt=1 asks Vimeo not to track the visitor either.
			'kind'  => 'vimeo',
			'embed' => 'https://player.vimeo.com/video/' . $found[1] . '?autoplay=1&dnt=1',
			'page'  => 'https://vimeo.com/' . $found[1],
		);
	}

	if ( preg_match( '/\.(mp4|webm|ogv|ogg|mov|m4v)$/i', $path ) ) {
		return array( 'kind' => 'file', 'embed' => '', 'page' => $url );
	}

	return $none;
}

/** The cover that stands in for a YouTube or Vimeo player until the visitor clicks it. */
function zola_builder_video_cover( array $atts, array $source ): string {
	$poster = absint( $atts['poster'] );
	$image  = $poster && wp_attachment_is_image( $poster )
		? wp_get_attachment_image( $poster, 'large', false, array(
			'class' => 'zola-el-video__poster',
			'alt'   => '',
			'sizes' => zola_builder_image_sizes(),
		) )
		: '';
	if ( '' === $atts['label'] ) {
		$label = __( 'Play the video', 'zola' );
		$title = __( 'Video', 'zola' );
	} else {
		/* translators: %s: what the video is about, as the editor filled it in. */
		$label = sprintf( __( 'Play the video: %s', 'zola' ), $atts['label'] );
		$title = $atts['label'];
	}

	return sprintf(
		'<a class="zola-el-video__start" href="%s" aria-label="%s" data-embed="%s" data-title="%s">%s<span class="zola-el-video__play" aria-hidden="true"></span></a>',
		esc_url( $source['page'] ),
		esc_attr( $label ),
		esc_url( $source['embed'] ),
		esc_attr( $title ),
		$image
	);
}

/** A video file the site serves itself, played by the browser's own player. */
/**
 * A list of posts, laid out with the theme's own post cards.
 *
 * The query is built from the element's stored options only. The address can
 * change nothing but which page of the list is shown, and the Load more button
 * asks for the next page by the element's position in the content, so no query
 * can be sent in from outside.
 */
function zola_builder_render_posts( array $atts ): string {
	static $seen = 0;
	$index = ++$seen;
	$var   = 'zb-posts-' . $index;
	$page  = isset( $_GET[ $var ] ) ? max( 1, absint( wp_unslash( $_GET[ $var ] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A page number on a public list.
	$pages = 0;
	$cards = zola_builder_posts_cards( $atts, $page, $pages );
	$style = zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'cols', $atts, 'columns' ) ) );

	if ( '' === $cards ) {
		return '<div class="zola-el-posts"' . $style . '><p class="zola-el-posts__empty">' . esc_html__( 'Nothing to show here yet.', 'zola' ) . '</p></div>';
	}
	return sprintf(
		'<div class="zola-el-posts"%s><div class="post-grid post-grid--%s">%s</div>%s</div>',
		$style,
		esc_attr( $atts['layout'] ),
		$cards,
		zola_builder_posts_nav( $atts, $var, $page, $pages, $index )
	);
}

/**
 * The cards for one page of the list, and how many pages there are in all.
 *
 * @param array $atts  The element's clean options.
 * @param int   $page  Which page to render, from 1.
 * @param int   $pages Set to the number of pages the list has.
 */
function zola_builder_posts_cards( array $atts, int $page, int &$pages ): string {
	$count = max( 1, (int) $atts['count'] );
	$skip  = max( 0, (int) $atts['skip'] );
	$type  = post_type_exists( $atts['type'] ) ? $atts['type'] : 'post';
	$order = array(
		'new'    => array( 'orderby' => 'date', 'order' => 'DESC' ),
		'old'    => array( 'orderby' => 'date', 'order' => 'ASC' ),
		'title'  => array( 'orderby' => 'title', 'order' => 'ASC' ),
		'random' => array( 'orderby' => 'rand', 'order' => 'ASC' ),
		'menu'   => array( 'orderby' => 'menu_order title', 'order' => 'ASC' ),
	);
	$args = array(
		'post_type'           => $type,
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'offset'              => $skip + ( $page - 1 ) * $count,
		'ignore_sticky_posts' => true,
		'has_password'        => false,
	) + ( $order[ $atts['order'] ] ?? $order['new'] );

	$slugs = array_values( array_filter( array_map( 'sanitize_title', explode( ',', $atts['terms'] ) ) ) );
	if ( $slugs ) {
		$taxonomies = array( 'relation' => 'OR' );
		foreach ( get_object_taxonomies( $type, 'objects' ) as $taxonomy ) {
			if ( $taxonomy->public ) {
				$taxonomies[] = array( 'taxonomy' => $taxonomy->name, 'field' => 'slug', 'terms' => $slugs );
			}
		}
		if ( count( $taxonomies ) > 1 ) {
			$args['tax_query'] = $taxonomies; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_tax_query -- The slugs come from the element, not the request.
		}
	}

	$query = new WP_Query( $args );
	$pages = (int) ceil( max( 0, (int) $query->found_posts - $skip ) / $count );
	// Pictures are fetched for the width of one card: the element's share of the page divided by its columns.
	$columns = array( 'desktop' => max( 1, (int) $atts['columns'] ) );
	$columns['tablet'] = max( 1, (int) ( '' === $atts['columns_t'] ? $columns['desktop'] : $atts['columns_t'] ) );
	$columns['mobile'] = max( 1, (int) ( '' === $atts['columns_m'] ? $columns['tablet'] : $atts['columns_m'] ) );
	if ( 'list' === $atts['layout'] ) {
		$columns = array_map( static fn( int $count ): int => $count * 3, $columns ); // The picture takes about a third of a list card.
	}
	$html  = '';
	while ( $query->have_posts() ) {
		$query->the_post();
		ob_start();
		// The first card of the first page holds the image the visitor sees first.
		get_template_part( 'template-parts/content', 'card', array(
			'prioritize_image' => 1 === $page && '' === $html,
			'sizes'            => zola_builder_image_sizes( $columns ),
		) );
		$html .= (string) ob_get_clean();
	}
	wp_reset_postdata();
	return $html;
}

/**
 * To search engines, each page of a Posts or Products list is a page of its
 * own: its canonical address keeps the list's page number, so the cards on
 * later pages are not taken for copies of the first. Only lists the post
 * really has count, so a made-up address cannot invent pages.
 */
function zola_builder_canonical_list_page( $url, $post ) {
	if ( ! is_string( $url ) || ! $post instanceof WP_Post ) {
		return $url;
	}
	$lists = array_count_values( array_column( array_filter( zola_builder_tokenize( $post->post_content ), static fn( array $token ): bool => ! $token['close'] ), 'tag' ) );
	$keep  = array();
	foreach ( array( 'posts', 'products' ) as $kind ) {
		for ( $index = 1; $index <= ( $lists[ 'zola_' . $kind ] ?? 0 ); $index++ ) {
			$page = isset( $_GET[ 'zb-' . $kind . '-' . $index ] ) ? absint( $_GET[ 'zb-' . $kind . '-' . $index ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only a page number.
			if ( $page > 1 ) {
				$keep[ 'zb-' . $kind . '-' . $index ] = $page;
			}
		}
	}
	return $keep ? add_query_arg( $keep, $url ) : $url;
}
add_filter( 'get_canonical_url', 'zola_builder_canonical_list_page', 10, 2 );

/**
 * Page numbers, newer/older links, or a Load more button under a list.
 *
 * Shared by the Posts and Products elements, which both read a page number from
 * the address and both ask the same route for one more page of cards.
 *
 * @param array  $atts  The element's clean options.
 * @param string $var   The name the page number has in the address.
 * @param int    $page  Which page is shown, from 1.
 * @param int    $pages How many pages the list has.
 * @param int    $index Which list of its kind this is in the content, from 1.
 * @param string $kind  posts or products.
 */
function zola_builder_posts_nav( array $atts, string $var, int $page, int $pages, int $index, string $kind = 'posts' ): string {
	if ( $pages < 2 || 'none' === $atts['pagination'] ) {
		return '';
	}
	$hash = '' === $atts['anchor'] ? '' : '#' . $atts['anchor'];
	$link = static fn( int $to, string $text ): string => sprintf(
		'<a class="page-numbers" href="%s">%s</a>',
		esc_url( add_query_arg( $var, $to ) . $hash ),
		esc_html( $text )
	);

	if ( 'more' === $atts['pagination'] ) {
		if ( $page >= $pages ) {
			return '';
		}
		// Without JavaScript this is a plain link to the next page; the script
		// in theme.js turns it into a button that adds the next cards below.
		return sprintf(
			'<p class="zola-el-posts__more-line" aria-live="polite"><a class="zola-el-posts__more zola-el-button zola-el-button--secondary" href="%s" data-url="%s" data-var="%s" data-index="%d" data-page="%d" data-pages="%d">%s</a></p>',
			esc_url( add_query_arg( $var, $page + 1 ) . $hash ),
			esc_url( rest_url( 'zola/v1/list/' . $kind . '/' . get_the_ID() ) ),
			esc_attr( $var ),
			$index,
			$page,
			$pages,
			esc_html__( 'Load more', 'zola' )
		);
	}

	$links = '';
	if ( 'numbers' === $atts['pagination'] ) {
		$links = (string) paginate_links( array(
			'base'      => esc_url_raw( add_query_arg( $var, '%#%' ) ) . $hash,
			'format'    => '',
			'current'   => $page,
			'total'     => $pages,
			'mid_size'  => 1,
			'type'      => 'plain',
			'prev_text' => esc_html__( 'Newer', 'zola' ),
			'next_text' => esc_html__( 'Older', 'zola' ),
		) );
	} else {
		$links .= $page > 1 ? $link( $page - 1, __( 'Newer', 'zola' ) ) : '';
		$links .= $page < $pages ? $link( $page + 1, __( 'Older', 'zola' ) ) : '';
	}
	$label = 'products' === $kind ? __( 'Products navigation', 'zola' ) : __( 'Posts navigation', 'zola' );
	return '' === $links ? '' : '<nav class="zola-el-posts__nav nav-links" aria-label="' . esc_attr( $label ) . '">' . $links . '</nav>';
}

/**
 * A list of products, laid out with the shop plugin's own product cards.
 *
 * Like the Posts element, the query is built from the element's stored options
 * only: the address can change nothing but which page of the list is shown.
 */
function zola_builder_render_products( array $atts ): string {
	static $seen = 0;
	$index = ++$seen;
	$var   = 'zb-products-' . $index;
	$style = zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'cols', $atts, 'columns' ) ) );

	if ( ! function_exists( 'wc_get_template_part' ) ) {
		// The page keeps the element when the shop plugin is off; only someone who can edit is told why it is empty.
		$why = current_user_can( 'edit_posts' ) ? '<p class="zola-el-products__empty">' . esc_html__( 'Products need the shop plugin, which is not active.', 'zola' ) . '</p>' : '';
		return '<div class="zola-el-products">' . $why . '</div>';
	}

	$page  = isset( $_GET[ $var ] ) ? max( 1, absint( wp_unslash( $_GET[ $var ] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A page number on a public list.
	$pages = 0;
	$cards = zola_builder_products_cards( $atts, $page, $pages );

	if ( '' === $cards ) {
		return '<div class="zola-el-products"' . $style . '><p class="zola-el-products__empty">' . esc_html__( 'No products to show here yet.', 'zola' ) . '</p></div>';
	}
	return sprintf(
		'<div class="zola-el-products woocommerce"%s><ul class="products columns-%d">%s</ul>%s</div>',
		$style,
		max( 1, (int) $atts['columns'] ),
		$cards,
		zola_builder_posts_nav( $atts, $var, $page, $pages, $index, 'products' )
	);
}

/**
 * The product cards for one page of the list, and how many pages there are in all.
 *
 * Products the shop hides from its catalogue are left out, and so are products
 * that are out of stock when the shop is set to hide those.
 *
 * @param array $atts  The element's clean options.
 * @param int   $page  Which page to render, from 1.
 * @param int   $pages Set to the number of pages the list has.
 */
function zola_builder_products_cards( array $atts, int $page, int &$pages ): string {
	if ( ! function_exists( 'wc_get_template_part' ) ) {
		return '';
	}
	$count = max( 1, (int) $atts['count'] );
	$skip  = max( 0, (int) $atts['skip'] );
	$order = array(
		'new'    => array( 'orderby' => 'date', 'order' => 'DESC' ),
		'old'    => array( 'orderby' => 'date', 'order' => 'ASC' ),
		'title'  => array( 'orderby' => 'title', 'order' => 'ASC' ),
		'cheap'  => array( 'orderby' => 'meta_value_num', 'order' => 'ASC', 'meta_key' => '_price' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- The shop plugin keeps the price in meta and indexes it.
		'dear'   => array( 'orderby' => 'meta_value_num', 'order' => 'DESC', 'meta_key' => '_price' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- The shop plugin keeps the price in meta and indexes it.
		'sales'  => array( 'orderby' => 'meta_value_num', 'order' => 'DESC', 'meta_key' => 'total_sales' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- The shop plugin keeps the sales count in meta.
		'rating' => array( 'orderby' => 'meta_value_num', 'order' => 'DESC', 'meta_key' => '_wc_average_rating' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- The shop plugin keeps the rating in meta.
		'random' => array( 'orderby' => 'rand', 'order' => 'ASC' ),
		'menu'   => array( 'orderby' => 'menu_order title', 'order' => 'ASC' ),
	);
	$args = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'offset'              => $skip + ( $page - 1 ) * $count,
		'ignore_sticky_posts' => true,
		'has_password'        => false,
		'tax_query'           => zola_builder_products_tax_query( $atts ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_tax_query -- The terms come from the element, not the request.
	) + ( $order[ $atts['order'] ] ?? $order['new'] );

	if ( 'sale' === $atts['show'] ) {
		// 0 keeps the list empty when nothing is on sale, instead of showing everything.
		$args['post__in'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
	}

	$query = new WP_Query( $args );
	$pages = (int) ceil( max( 0, (int) $query->found_posts - $skip ) / $count );
	if ( ! $query->have_posts() ) {
		wp_reset_postdata();
		return '';
	}

	// The shop plugin's card template reads the column count and the page from the loop.
	wc_setup_loop( array(
		'columns'      => max( 1, (int) $atts['columns'] ),
		'name'         => 'zola_products',
		'is_shortcode' => true,
		'is_search'    => false,
		'is_paginated' => 'none' !== $atts['pagination'],
		'is_filtered'  => false,
		'total'        => (int) $query->found_posts,
		'total_pages'  => $pages,
		'per_page'     => $count,
		'current_page' => $page,
	) );
	ob_start();
	while ( $query->have_posts() ) {
		$query->the_post();
		wc_get_template_part( 'content', 'product' );
	}
	$html = (string) ob_get_clean();
	wc_reset_loop();
	wp_reset_postdata();
	return $html;
}

/** Which products the shop lets a visitor see, narrowed to the chosen categories or tags. */
function zola_builder_products_tax_query( array $atts ): array {
	$hidden = array( 'exclude-from-catalog' );
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$hidden[] = 'outofstock';
	}
	$query = array(
		'relation' => 'AND',
		array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => $hidden, 'operator' => 'NOT IN' ),
	);
	if ( 'featured' === $atts['show'] ) {
		$query[] = array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => array( 'featured' ) );
	}

	$slugs = array_values( array_filter( array_map( 'sanitize_title', explode( ',', $atts['terms'] ) ) ) );
	if ( $slugs ) {
		$terms = array( 'relation' => 'OR' );
		foreach ( array( 'product_cat', 'product_tag' ) as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				$terms[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $slugs );
			}
		}
		if ( count( $terms ) > 1 ) {
			$query[] = $terms;
		}
	}
	return $query;
}

function zola_builder_video_file( array $atts, array $source ): string {
	$auto  = '' !== $atts['autoplay'];
	$flags = ' preload="metadata" playsinline';
	if ( $auto || '' !== $atts['muted'] ) {
		$flags .= ' muted';
	}
	if ( '' !== $atts['loop'] ) {
		$flags .= ' loop';
	}
	// A video that starts on its own must stay stoppable, so the controls stay.
	if ( $auto || '' !== $atts['controls'] ) {
		$flags .= ' controls';
	}
	if ( $auto ) {
		// theme.js starts it, and leaves it alone for anyone who asked for less movement.
		$flags .= ' data-autoplay="1"';
	}

	$poster = absint( $atts['poster'] );
	$cover  = $poster && wp_attachment_is_image( $poster ) ? (string) wp_get_attachment_image_url( $poster, 'large' ) : '';

	return sprintf(
		'<video class="zola-el-video__media" src="%s"%s%s%s></video>',
		esc_url( $source['page'] ),
		'' === $atts['label'] ? '' : ' aria-label="' . esc_attr( $atts['label'] ) . '"',
		'' === $cover ? '' : ' poster="' . esc_url( $cover ) . '"',
		$flags
	);
}
