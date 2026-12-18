<?php
/**
 * Zola Builder element: Map.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Map element. */
function zola_builder_register_map_element(): void {
	$assets = zola_builder_extra_assets();

	zola_builder_register_element( 'zola_map', array(
		'title'   => __( 'Map', 'zola' ),
		'icon'    => 'location-alt',
		'group'   => 'media',
		'options' => array(
			'address' => array( 'type' => 'text', 'label' => __( 'Address or place', 'zola' ) ),
			'zoom'    => array( 'type' => 'number', 'label' => __( 'Zoom', 'zola' ), 'default' => '15', 'min' => 3, 'max' => 20, 'control' => 'range' ),
			'height'  => array( 'type' => 'length', 'label' => __( 'Height', 'zola' ), 'default' => '400px', 'responsive' => true ),
			'radius'  => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
			'load'    => array( 'type' => 'select', 'label' => __( 'Load the map', 'zola' ), 'default' => 'click', 'choices' => array( 'click' => __( 'When the visitor asks for it', 'zola' ), 'visible' => __( 'When it scrolls into view', 'zola' ) ) ),
		),
		'preset'  => array( 'atts' => array( 'address' => __( 'Bangkok, Thailand', 'zola' ) ) ),
		'render'  => 'zola_builder_render_map',
	) + $assets );
}
add_action( 'init', 'zola_builder_register_map_element', 9 );

/**
 * Nothing is fetched from the map service until the visitor asks for the
 * map, unless the editor chose to load it as it scrolls into view. With no
 * script the cover is a link that opens the place on the map service.
 */
function zola_builder_render_map( array $atts ): string {
	$place = trim( $atts['address'] );
	if ( '' === $place ) {
		return '';
	}
	$embed = add_query_arg( array( 'q' => rawurlencode( $place ), 'z' => (int) $atts['zoom'], 'output' => 'embed' ), 'https://maps.google.com/maps' );
	$open  = add_query_arg( array( 'api' => '1', 'query' => rawurlencode( $place ) ), 'https://www.google.com/maps/search/' );
	/* translators: %s: address shown on the map. */
	$title = sprintf( __( 'Map: %s', 'zola' ), $place );
	$style = zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'map-h', $atts, 'height' ) + array( '--zb-radius' => $atts['radius'] ) ) );

	if ( 'visible' === $atts['load'] && ! zola_builder_is_preview() ) {
		$inner = sprintf( '<iframe class="zola-el-map__frame" src="%s" title="%s" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>', esc_url( $embed ), esc_attr( $title ) );
	} else {
		$inner = sprintf(
			'<a class="zola-el-map__start" href="%s" target="_blank" rel="noopener" data-embed="%s" data-title="%s"><span class="zola-el-map__pin" aria-hidden="true"></span><span class="zola-el-map__place">%s</span><span class="zola-el-map__action">%s</span></a>',
			esc_url( $open ),
			esc_url( $embed ),
			esc_attr( $title ),
			esc_html( $place ),
			esc_html__( 'Show the map', 'zola' )
		);
	}
	return '<div class="zola-el-map"' . $style . '>' . $inner . '</div>';
}
