<?php
/**
 * Zola Builder element: Page List — the site's pages, or the pages under one
 * page, as links (a sidebar for a section of the site).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Page List element. */
function zola_builder_register_page_list_element(): void {
	zola_builder_register_element( 'zola_page_list', array(
		'title'   => __( 'Page List', 'zola' ),
		'icon'    => 'sitemap',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(
			'parent' => array( 'type' => 'select', 'label' => __( 'Pages under', 'zola' ), 'default' => '', 'choices' => zola_builder_page_list_parents() ),
			'depth'  => array( 'type' => 'number', 'label' => __( 'Levels', 'zola' ), 'default' => '2', 'min' => 1, 'max' => 4 ),
			'label'  => array( 'type' => 'text', 'label' => __( 'Name, for screen readers', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_page_list',
	) );
}
add_action( 'init', 'zola_builder_register_page_list_element', 9 );

/** The pages a Page List can start from: the whole site, the page viewed, or a top page. */
function zola_builder_page_list_parents(): array {
	$choices = array( '' => __( 'The whole site', 'zola' ), 'current' => __( 'The page being viewed', 'zola' ) );
	foreach ( get_pages( array( 'parent' => 0, 'sort_column' => 'post_title', 'number' => 50 ) ) as $page ) {
		$choices[ (string) $page->ID ] = get_the_title( $page );
	}
	return $choices;
}

function zola_builder_render_page_list( array $atts ): string {
	$parent = 'current' === $atts['parent'] ? ( is_page() ? get_queried_object_id() : 0 ) : absint( $atts['parent'] );
	$list   = (string) wp_list_pages( array(
		'title_li' => '',
		'child_of' => $parent,
		'depth'    => max( 1, min( 4, (int) $atts['depth'] ) ),
		'echo'     => false,
	) );
	if ( '' === trim( $list ) ) {
		return zola_builder_dynamic_placeholder( 'zola-el-page-list', __( 'No pages to list here', 'zola' ) );
	}
	$name = '' === $atts['label'] ? '' : ' aria-label="' . esc_attr( $atts['label'] ) . '"';
	return '<nav class="zola-el-page-list"' . $name . '><ul role="list">' . $list . '</ul></nav>';
}
