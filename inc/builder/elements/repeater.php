<?php
/**
 * Zola Builder element: Repeater — one design, repeated for every line of a
 * list typed in its options. {1}, {2} … in the design's text stand for the
 * line's first, second … field (fields are separated by "|").
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Repeater element. */
function zola_builder_register_repeater_element(): void {
	$text = static fn( string $tag, string $content, array $atts = array() ): array => array( 'tag' => $tag, 'atts' => $atts, 'content' => $content );
	zola_builder_register_element( 'zola_repeater', array(
		'title'     => __( 'Repeater', 'zola' ),
		'icon'      => 'stack-2',
		'group'     => 'layout',
		'container' => true,
		'loop'      => true,
		'part'      => 'zola-el-query__item',
		'styles'    => array( 'zola-builder-loop' ),
		'help'      => __( 'Design one item; it is repeated for every line below. Write {1}, {2} … in its text where the line\'s fields go.', 'zola' ),
		'options'   => array(
			'items' => array(
				'type'    => 'textarea',
				'label'   => __( 'One item per line, fields separated by |', 'zola' ),
				'default' => __( 'Fast | Pages load in a blink.', 'zola' ) . "\n" . __( 'Simple | Change anything on the page itself.', 'zola' ) . "\n" . __( 'Yours | Every colour and font can be changed.', 'zola' ),
				'rows'    => 8,
			),
		) + zola_builder_loop_layout_options(),
		'preset'    => array(
			'children' => array(
				array(
					'tag'      => 'zola_card',
					'atts'     => array( 'bg' => '#ffffff', 'padding' => '24px', 'radius' => '12px', 'border_width' => '1px', 'border_color' => '#e3e6eb' ),
					'children' => array(
						$text( 'zola_heading', '{1}', array( 'level' => '3' ) ),
						$text( 'zola_paragraph', '{2}' ),
					),
				),
			),
		),
		'render'    => 'zola_builder_render_repeater',
	) );
}
add_action( 'init', 'zola_builder_register_repeater_element', 9 );

/** The lines of a Repeater, each a list of its fields. Blank lines are skipped. */
function zola_builder_repeater_rows( string $items ): array {
	$rows = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $items ) as $line ) {
		if ( '' !== trim( $line ) ) {
			$rows[] = array_map( 'trim', explode( '|', $line ) );
		}
	}
	return array_slice( $rows, 0, 100 );
}

function zola_builder_render_repeater( array $atts, string $inner, string $tag, array $node ): string {
	$rows = zola_builder_repeater_rows( $atts['items'] );
	if ( ! $rows || ! $node['children'] ) {
		return zola_builder_loop_empty( 'zola-el-repeater', $atts['empty'] );
	}
	$items = zola_builder_render_items( $node, $rows, static fn( string $html ): string => zola_builder_loop_item( $html ), zola_builder_loop_columns( $atts ) );
	return '<div class="zola-el-query zola-el-repeater">' . zola_builder_loop_list( $atts, $items, 'zola-el-repeater' ) . '</div>';
}
