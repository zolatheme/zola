<?php
/**
 * Zola Builder element: Price Table.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Price Table element. */
function zola_builder_register_price_table_element(): void {
	$align  = array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => array( 'left' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ) ), 'control' => 'buttons' );
	$level  = array( 'type' => 'select', 'label' => __( 'Title level', 'zola' ), 'default' => '3', 'choices' => zola_builder_choices( 'level' ) );
	$assets = zola_builder_extra_assets();

	zola_builder_register_element( 'zola_price_table', array(
		'title'      => __( 'Price Table', 'zola' ),
		'icon'       => 'money-alt',
		'bundles'    => array( 'colors', 'box' ),
		'var_prefix' => 'price',
		'options'    => array(
			'title'    => array( 'type' => 'text', 'label' => __( 'Plan name', 'zola' ) ),
			'level'    => $level,
			'prefix'   => array( 'type' => 'text', 'label' => __( 'Before the price (currency)', 'zola' ), 'default' => '฿' ),
			'price'    => array( 'type' => 'text', 'label' => __( 'Price', 'zola' ) ),
			'period'   => array( 'type' => 'text', 'label' => __( 'After the price', 'zola' ) ),
			'note'     => array( 'type' => 'text', 'label' => __( 'Small print under the price', 'zola' ) ),
			'featured' => array( 'type' => 'toggle', 'label' => __( 'Make this plan stand out', 'zola' ) ),
			'badge'    => array( 'type' => 'text', 'label' => __( 'Badge', 'zola' ) ),
			'button'   => array( 'type' => 'text', 'label' => __( 'Button label', 'zola' ) ),
			'link'     => array( 'type' => 'url', 'label' => __( 'Button link', 'zola' ) ),
			'new_tab'  => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ) ),
			'align'    => $align,
		),
		'content'    => array( 'type' => 'rich', 'label' => __( 'What is included', 'zola' ), 'target' => 'zola-el-price__features' ),
		'preset'     => array(
			'atts'    => array(
				'title'  => __( 'Business', 'zola' ),
				'price'  => '990',
				'period' => __( '/ month', 'zola' ),
				'button' => __( 'Choose this plan', 'zola' ),
				'link'   => '#',
			),
			'content' => '<ul><li>' . esc_html__( 'First thing included', 'zola' ) . '</li><li>' . esc_html__( 'Second thing included', 'zola' ) . '</li><li>' . esc_html__( 'Third thing included', 'zola' ) . '</li></ul>',
		),
		'render'     => 'zola_builder_render_price_table',
	) + $assets );
}
add_action( 'init', 'zola_builder_register_price_table_element', 9 );

function zola_builder_render_price_table( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_price_table', $atts );
	$html  = '';
	if ( '' !== $atts['badge'] ) {
		$html .= '<p class="zola-el-price__badge">' . esc_html( $atts['badge'] ) . '</p>';
	}
	if ( '' !== $atts['title'] ) {
		$html .= sprintf( '<h%1$d class="zola-el-price__title">%2$s</h%1$d>', (int) $atts['level'], esc_html( $atts['title'] ) );
	}
	if ( '' !== $atts['price'] ) {
		$html .= sprintf(
			'<p class="zola-el-price__amount"><span class="zola-el-price__value">%s%s</span>%s</p>',
			'' === $atts['prefix'] ? '' : '<span class="zola-el-price__prefix">' . esc_html( $atts['prefix'] ) . '</span>',
			esc_html( $atts['price'] ),
			'' === $atts['period'] ? '' : ' <span class="zola-el-price__period">' . esc_html( $atts['period'] ) . '</span>'
		);
	}
	if ( '' !== $atts['note'] ) {
		$html .= '<p class="zola-el-price__note">' . esc_html( $atts['note'] ) . '</p>';
	}
	$html .= '<div class="zola-el-price__features">' . zola_builder_rich( $inner ) . '</div>';
	$url   = esc_url( $atts['link'] );
	if ( '' !== $atts['button'] && '' !== $url ) {
		$html .= sprintf(
			'<a class="zola-el-price__button zola-el-button zola-el-button--%s" href="%s"%s>%s</a>',
			'' === $atts['featured'] ? 'secondary' : 'primary',
			$url,
			'' === $atts['new_tab'] ? '' : ' target="_blank" rel="noopener noreferrer"',
			esc_html( $atts['button'] )
		);
	}
	return sprintf(
		'<div class="zola-el-price zola-el-price--%s%s%s"%s>%s</div>',
		esc_attr( $atts['align'] ),
		'' === $atts['featured'] ? '' : ' is-featured',
		$parts['class'],
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		$html
	);
}
