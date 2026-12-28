<?php
/**
 * Zola Builder element: Posts Query — a list of posts whose one item is
 * designed in the builder with dynamic elements (Post Title, Post Date, a
 * featured Image …), unlike Posts, which uses the theme's own card.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Posts Query element. */
function zola_builder_register_query_element(): void {
	zola_builder_register_element( 'zola_query', array(
		'title'     => __( 'Posts Query', 'zola' ),
		'icon'      => 'layout-grid',
		'group'     => 'dynamic',
		'container' => true,
		'loop'      => true,
		'part'      => 'zola-el-query__item',
		'styles'    => array( 'zola-builder-loop' ),
		'help'      => __( 'Design the first item with Post Title, Post Date, Image (set to the featured image) …; every post in the list gets the same design.', 'zola' ),
		'options'   => array(
			'source'     => array( 'type' => 'select', 'label' => __( 'Which posts', 'zola' ), 'default' => 'custom', 'choices' => array( 'custom' => __( 'The ones chosen below', 'zola' ), 'main' => __( 'The ones the page is listing (archive and search templates)', 'zola' ) ) ),
			'type'       => array( 'type' => 'select', 'label' => __( 'What to show', 'zola' ), 'default' => 'post', 'choices' => zola_builder_post_type_choices() ),
			'terms'      => array( 'type' => 'text', 'label' => __( 'Only these categories or tags (slugs, separated by commas)', 'zola' ) ),
			'count'      => array( 'type' => 'number', 'label' => __( 'How many at a time', 'zola' ), 'default' => '6', 'min' => 1, 'max' => 24, 'control' => 'range' ),
			'order'      => array( 'type' => 'select', 'label' => __( 'Order', 'zola' ), 'default' => 'new', 'choices' => array( 'new' => __( 'Newest first', 'zola' ), 'old' => __( 'Oldest first', 'zola' ), 'title' => __( 'By title', 'zola' ), 'random' => __( 'Shuffled', 'zola' ), 'menu' => __( 'The order set in WordPress', 'zola' ), 'comments' => __( 'Most comments first', 'zola' ) ) ),
			'skip'       => array( 'type' => 'number', 'label' => __( 'Skip the first', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 50 ),
			'exclude'    => array( 'type' => 'toggle', 'label' => __( 'Leave out the post being viewed', 'zola' ), 'default' => '1' ),
			'pagination' => array( 'type' => 'select', 'label' => __( 'When there are more', 'zola' ), 'default' => 'none', 'choices' => array( 'none' => __( 'Show nothing more', 'zola' ), 'numbers' => __( 'Page numbers', 'zola' ), 'prev_next' => __( 'Newer and older links', 'zola' ) ), 'needs' => array( 'slides' => array( '' ) ) ),
		) + zola_builder_loop_layout_options(),
		'preset'    => array( 'children' => array( zola_builder_query_card() ) ),
		'render'    => 'zola_builder_render_query',
	) );
}
add_action( 'init', 'zola_builder_register_query_element', 9 );

/** The item a new Posts Query starts with: picture, date, title, excerpt and a link, in a card. */
function zola_builder_query_card(): array {
	return array(
		'tag'      => 'zola_card',
		'atts'     => array( 'bg' => '#ffffff', 'padding' => '0px', 'radius' => '12px', 'border_width' => '1px', 'border_color' => '#e3e6eb' ),
		'children' => array(
			array( 'tag' => 'zola_image', 'atts' => array( 'source' => 'featured', 'link_item' => '1', 'ratio' => '16/9' ) ),
			array(
				'tag'      => 'zola_flex',
				'atts'     => array( 'direction' => 'column', 'align' => 'flex-start', 'gap' => '8px', 'padding' => '20px' ),
				'children' => array(
					array( 'tag' => 'zola_post_date' ),
					array( 'tag' => 'zola_post_title', 'atts' => array( 'level' => '3' ) ),
					array( 'tag' => 'zola_post_excerpt' ),
					array( 'tag' => 'zola_post_read_more' ),
				),
			),
		),
	);
}

/**
 * The query a Posts Query stands for. Built from the element's stored options
 * only; the address can change nothing but the page number.
 */
function zola_builder_query_args( array $atts, int $page ): array {
	$count = max( 1, (int) $atts['count'] );
	$skip  = max( 0, (int) $atts['skip'] );
	$type  = post_type_exists( $atts['type'] ) ? $atts['type'] : 'post';
	$order = array(
		'new'      => array( 'orderby' => 'date', 'order' => 'DESC' ),
		'old'      => array( 'orderby' => 'date', 'order' => 'ASC' ),
		'title'    => array( 'orderby' => 'title', 'order' => 'ASC' ),
		'random'   => array( 'orderby' => 'rand', 'order' => 'ASC' ),
		'menu'     => array( 'orderby' => 'menu_order title', 'order' => 'ASC' ),
		'comments' => array( 'orderby' => 'comment_count', 'order' => 'DESC' ),
	);
	$args  = array(
		'post_type'           => $type,
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'offset'              => $skip + ( $page - 1 ) * $count,
		'ignore_sticky_posts' => true,
		'has_password'        => false,
		'no_found_rows'       => 'none' === $atts['pagination'],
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
	$viewed = get_queried_object_id();
	if ( '' !== $atts['exclude'] && $viewed && is_singular() ) {
		$args['post__not_in'] = array( $viewed ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- One post.
	}
	return $args;
}

function zola_builder_render_query( array $atts, string $inner, string $tag, array $node ): string {
	static $seen = 0;
	$index = ++$seen;
	$main  = 'main' === $atts['source'] && ! zola_builder_is_preview() && ( is_home() || is_archive() || is_search() );

	if ( $main ) {
		global $wp_query;
		$posts = $wp_query->posts;
		$page  = max( 1, (int) get_query_var( 'paged' ) );
		$pages = (int) $wp_query->max_num_pages;
	} else {
		$var   = 'zb-query-' . $index;
		$page  = zola_builder_loop_page( $var );
		$query = new WP_Query( zola_builder_query_args( $atts, $page ) );
		$posts = $query->posts;
		$skip  = max( 0, (int) $atts['skip'] );
		$pages = 'none' === $atts['pagination'] ? 1 : (int) ceil( max( 0, (int) $query->found_posts - $skip ) / max( 1, (int) $atts['count'] ) );
	}

	if ( ! $posts || ! $node['children'] ) {
		return zola_builder_loop_empty( 'zola-el-posts-query', $atts['empty'] );
	}
	$items = zola_builder_render_items( $node, $posts, static fn( string $html ): string => zola_builder_loop_item( $html ), zola_builder_loop_columns( $atts ) );
	if ( $main ) {
		$nav = (string) get_the_posts_pagination( array(
			'mid_size'           => 1,
			'prev_text'          => __( 'Newer', 'zola' ),
			'next_text'          => __( 'Older', 'zola' ),
			'screen_reader_text' => __( 'Posts navigation', 'zola' ),
		) );
	} else {
		$nav = zola_builder_loop_nav( zola_builder_slides( $atts ) ? 'none' : $atts['pagination'], $var, $page, $pages );
	}
	return '<div class="zola-el-query zola-el-posts-query">' . zola_builder_loop_list( $atts, $items, 'zola-el-posts-query' ) . $nav . '</div>';
}
