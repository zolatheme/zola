<?php
/**
 * Zola Builder element: Search — a search button that drops a search box
 * over the top of the page.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Search element. */
function zola_builder_register_search_element(): void {
	zola_builder_register_element( 'zola_search', array(
		'title'   => __( 'Search', 'zola' ),
		'icon'    => 'search',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(
			'products'    => array( 'type' => 'toggle', 'label' => __( 'Search only products', 'zola' ) ),
			'placeholder' => array( 'type' => 'text', 'label' => __( 'What the box says while empty', 'zola' ) ),
			'show_text'   => array( 'type' => 'toggle', 'label' => __( 'Show the word Search beside the icon', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_search',
	) );
}
add_action( 'init', 'zola_builder_register_search_element', 9 );

function zola_builder_render_search( array $atts ): string {
	$id   = wp_unique_id( 'zola-search-panel-' );
	$open = zola_builder_panel_button( $id, 'search', __( 'Search', 'zola' ), '' !== $atts['show_text'], 'zola-el-search__open' );
	if ( zola_builder_is_preview() ) {
		return '<div class="zola-el-search">' . $open . '</div>';
	}
	$form = '<div class="zola-el-search-form">' . zola_builder_search_form( $atts['placeholder'], '' !== $atts['products'] ) . '</div>';
	return '<div class="zola-el-search">' . $open . zola_builder_panel( $id, $form, __( 'Search', 'zola' ), 'top' ) . '</div>';
}
