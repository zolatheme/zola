<?php
/**
 * Zola Builder element: Archive Title — the name of the list viewed (a
 * category, a tag, an author, the blog, the search) and its description, for
 * archive and search templates.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Archive Title element. */
function zola_builder_register_archive_title_element(): void {
	zola_builder_register_element( 'zola_archive_title', array(
		'title'   => __( 'Archive Title', 'zola' ),
		'icon'    => 'heading',
		'group'   => 'dynamic',
		'bundles' => array( 'typography' ),
		'styles'  => array( 'zola-builder-loop' ),
		'options' => array(
			'level'       => array( 'type' => 'select', 'label' => __( 'Level', 'zola' ), 'default' => '1', 'choices' => array( '1' => 'H1' ) + zola_builder_choices( 'level' ) ),
			'description' => array( 'type' => 'toggle', 'label' => __( 'Show its description', 'zola' ), 'default' => '1' ),
			'prefix'      => array( 'type' => 'toggle', 'label' => __( 'Say what kind of list it is (Category: …)', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_archive_title',
	) );
}
add_action( 'init', 'zola_builder_register_archive_title_element', 9 );

function zola_builder_render_archive_title( array $atts ): string {
	$title       = '';
	$description = '';
	if ( is_search() ) {
		/* translators: %s: the words searched for. */
		$title = sprintf( __( 'Results for “%s”', 'zola' ), get_search_query( false ) );
	} elseif ( is_home() ) {
		$title = get_option( 'page_for_posts' ) ? get_the_title( (int) get_option( 'page_for_posts' ) ) : __( 'Latest posts', 'zola' );
	} elseif ( is_archive() ) {
		$title       = (string) get_the_archive_title();
		$description = (string) get_the_archive_description();
		if ( '' === $atts['prefix'] && ( is_category() || is_tag() || is_tax() ) ) {
			$title = single_term_title( '', false );
		} elseif ( '' === $atts['prefix'] && is_author() ) {
			$title = get_the_author_meta( 'display_name', (int) get_queried_object_id() );
		}
	} elseif ( zola_builder_is_preview() ) {
		$title = __( 'Category: News', 'zola' );
	}
	$title = trim( wp_strip_all_tags( (string) $title ) );
	if ( '' === $title ) {
		return '';
	}
	$parts = zola_builder_bundle_parts( 'zola_archive_title', $atts );
	$level = max( 1, min( 6, (int) $atts['level'] ) );
	$html  = '<h' . $level . ' class="zola-el-heading zola-el-archive-title__name">' . esc_html( $title ) . '</h' . $level . '>';
	if ( '' !== $atts['description'] && '' !== trim( wp_strip_all_tags( $description ) ) ) {
		$html .= '<div class="zola-el-archive-title__description">' . wp_kses_post( $description ) . '</div>';
	}
	return '<div class="zola-el-dyn zola-el-archive-title' . esc_attr( $parts['class'] ) . '"' . zola_builder_style_attr( zola_builder_style( $parts['style'] ) ) . '>' . $html . '</div>';
}
