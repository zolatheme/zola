<?php
/**
 * Zola Builder element: List — lines of text, each after an icon from the
 * theme's set, a number or a bullet, and its child List Item.
 *
 * The list's icon reaches its items as a CSS mask in a custom property, so
 * an item draws the icon of its list unless it names one of its own.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the List element and its List Item. */
function zola_builder_register_list_element(): void {
	$icons   = array( 'type' => array( '' ) );
	$numbers = array( 'type' => array( 'number' ) );
	zola_builder_register_element( 'zola_list', array(
		'title'     => __( 'List', 'zola' ),
		'icon'      => 'list',
		'container' => true,
		'options'   => array(
			'type'       => array( 'type' => 'select', 'label' => __( 'Before each line', 'zola' ), 'choices' => array( '' => __( 'An icon', 'zola' ), 'number' => __( 'A number', 'zola' ), 'bullet' => __( 'A bullet', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'list-check', 'number' => 'list-numbers', 'bullet' => 'list' ) ),
			'icon'       => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ), 'default' => 'check', 'needs' => $icons ),
			'number'     => array( 'type' => 'select', 'label' => __( 'Numbers', 'zola' ), 'choices' => array( '' => '1, 2, 3', 'decimal-leading-zero' => '01, 02, 03', 'lower-alpha' => 'a, b, c', 'upper-alpha' => 'A, B, C', 'lower-roman' => 'i, ii, iii', 'upper-roman' => 'I, II, III', 'thai' => '๑, ๒, ๓' ), 'needs' => $numbers ),
			'after'      => array( 'type' => 'select', 'label' => __( 'After the number', 'zola' ), 'choices' => array( '' => __( 'A full stop', 'zola' ), 'bracket' => __( 'A bracket', 'zola' ), 'none' => __( 'Nothing', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'point', 'bracket' => 'parentheses', 'none' => 'x' ), 'needs' => $numbers ),
			'start'      => array( 'type' => 'number', 'label' => __( 'Start at', 'zola' ), 'default' => '1', 'min' => 1, 'max' => 999, 'needs' => $numbers ),
			'bullet'     => array( 'type' => 'select', 'label' => __( 'Bullet', 'zola' ), 'choices' => array( '' => __( 'Dot', 'zola' ), 'ring' => __( 'Ring', 'zola' ), 'square' => __( 'Square', 'zola' ), 'dash' => __( 'Dash', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'point', 'ring' => 'circle', 'square' => 'square', 'dash' => 'minus' ), 'needs' => array( 'type' => array( 'bullet' ) ) ),
			'mark'       => array( 'type' => 'select', 'label' => __( 'Behind the icon or number', 'zola' ), 'choices' => array( '' => __( 'Nothing', 'zola' ), 'circle' => __( 'Circle', 'zola' ), 'square' => __( 'Square', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'x', 'circle' => 'circle', 'square' => 'square' ), 'needs' => array( 'type' => array( '', 'number' ) ) ),
			'mark_bg'    => array( 'type' => 'color', 'label' => __( 'Color behind it', 'zola' ), 'needs' => array( 'mark' => array( 'circle', 'square' ), 'type' => array( '', 'number' ) ) ),
			'icon_color' => array( 'type' => 'color', 'label' => __( 'Icon or number color', 'zola' ) ),
			'icon_size'  => array( 'type' => 'length', 'label' => __( 'Icon or number size', 'zola' ), 'default' => '1.15em' ),
			'layout'     => array( 'type' => 'select', 'label' => __( 'Layout', 'zola' ), 'default' => 'stack', 'choices' => array( 'stack' => __( 'One under another', 'zola' ), 'inline' => __( 'In a line', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'inline' => 'layout-columns', 'stack' => 'layout-rows' ) ),
			'columns'    => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '1', 'min' => 1, 'max' => 4, 'responsive' => true, 'mobile' => '1', 'needs' => array( 'layout' => array( 'stack' ) ) ),
			'gap'        => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '10px' ),
			'divider'    => array( 'type' => 'toggle', 'label' => __( 'Line between items', 'zola' ) ),
		),
		'children'  => array( 'zola_list_item' ),
		'styles'    => array( 'zola-builder-list' ),
		'starts'    => zola_builder_list_starts(),
		'render'    => 'zola_builder_render_list',
	) );

	zola_builder_register_element( 'zola_list_item', array(
		'title'   => __( 'List Item', 'zola' ),
		'icon'    => 'list-check',
		'listed'  => false,
		'options' => array(
			'icon' => array( 'type' => 'icon', 'label' => __( 'Icon of its own (the list\'s if empty)', 'zola' ) ),
			'link' => array( 'type' => 'url', 'label' => __( 'Link', 'zola' ) ),
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-el-list__text' ),
		'parents' => array( 'zola_list' ),
		'preset'  => array( 'content' => __( 'A new line', 'zola' ) ),
		'render'  => 'zola_builder_render_list_item',
	) );
}
add_action( 'init', 'zola_builder_register_list_element', 9 );

/** What a new list can start as. */
function zola_builder_list_starts(): array {
	$items = static fn( string ...$lines ): array => array_map( static fn( string $text ): array => array( 'tag' => 'zola_list_item', 'content' => $text ), $lines );
	$good  = $items( __( 'Free delivery on every order', 'zola' ), __( 'Thirty days to change your mind', 'zola' ), __( 'Help from real people', 'zola' ) );
	return array(
		'checks'  => array( 'label' => __( 'Check marks', 'zola' ), 'icon' => 'list-check', 'children' => $good ),
		'circles' => array( 'label' => __( 'Checks in circles', 'zola' ), 'icon' => 'circle-check', 'atts' => array( 'mark' => 'circle', 'gap' => '14px' ), 'children' => $good ),
		'steps'   => array( 'label' => __( 'Steps', 'zola' ), 'icon' => 'list-numbers', 'atts' => array( 'type' => 'number', 'after' => 'none', 'mark' => 'circle', 'gap' => '18px' ), 'children' => $items( __( 'Choose what you like', 'zola' ), __( 'Pay the way that suits you', 'zola' ), __( 'Get it at your door', 'zola' ) ) ),
		'bullets' => array( 'label' => __( 'Bullets', 'zola' ), 'icon' => 'list', 'atts' => array( 'type' => 'bullet' ), 'children' => $good ),
	);
}

function zola_builder_render_list( array $atts, string $inner ): string {
	$number  = 'number' === $atts['type'];
	$columns = 'stack' === $atts['layout'] && max( (int) $atts['columns'], (int) $atts['columns_t'], (int) $atts['columns_m'] ) > 1;
	$class   = 'zola-el-list zola-el-list--' . $atts['layout'] . ( '' === $atts['divider'] ? '' : ' zola-el-list--divided' );
	$class  .= $columns ? ' zola-el-list--columns' : '';
	$class  .= '' === $atts['type'] ? '' : ' zola-el-list--' . $atts['type'];
	$class  .= 'bullet' === $atts['type'] || '' === $atts['mark'] ? '' : ' zola-el-list--mark zola-el-list--in-' . $atts['mark'];
	$class  .= 'bullet' === $atts['type'] && '' !== $atts['bullet'] ? ' zola-el-list--' . $atts['bullet'] : '';
	$style   = zola_builder_style( array(
		'--zb-list-icon'   => '' === $atts['type'] ? zola_icon_css_url( $atts['icon'] ) : '',
		'--zb-list-color'  => zola_builder_color( $atts['icon_color'] ),
		'--zb-list-behind' => zola_builder_color( $atts['mark_bg'] ),
		'--zb-list-on'     => '' === $atts['icon_color'] ? zola_builder_letters_on( $atts['mark_bg'] ) : '',
		'--zb-list-size'   => zola_sanitize_css_length( $atts['icon_size'] ),
		'--zb-list-gap'    => zola_sanitize_css_length( $atts['gap'] ),
		'--zb-list-number' => $number ? $atts['number'] : '',
		'--zb-list-after'  => $number ? array( 'bracket' => '")"', 'none' => '""' )[ $atts['after'] ] ?? '' : '',
		'counter-reset'    => $number && (int) $atts['start'] > 1 ? 'zola-list ' . ( (int) $atts['start'] - 1 ) : '',
	) + ( $columns ? zola_builder_device_vars( 'list-cols', $atts, 'columns' ) : array() ) );
	$tag     = $number ? 'ol' : 'ul';
	// role="list" keeps the list a list for screen readers that drop it when its bullets are hidden.
	return '<' . $tag . ' class="' . esc_attr( $class ) . '" role="list"' . ( $number && (int) $atts['start'] > 1 ? ' start="' . (int) $atts['start'] . '"' : '' ) . zola_builder_style_attr( $style ) . '>' . $inner . '</' . $tag . '>';
}

function zola_builder_render_list_item( array $atts, string $inner ): string {
	if ( '' === $inner ) {
		return '';
	}
	$own  = zola_icon_css_url( $atts['icon'] );
	$text = '<span class="zola-el-list__text">' . $inner . '</span>';
	$url  = esc_url( $atts['link'] );
	if ( '' !== $url ) {
		$text = '<a class="zola-el-list__link" href="' . $url . '">' . $text . '</a>';
	}
	return '<li class="zola-el-list__item"' . zola_builder_style_attr( '' === $own ? '' : '--zb-list-icon:' . $own ) . '><span class="zola-el-list__icon" aria-hidden="true"></span>' . $text . '</li>';
}
