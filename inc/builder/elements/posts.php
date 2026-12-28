<?php
/**
 * Zola Builder element: Posts.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Posts element. */
function zola_builder_register_posts_element(): void {
	zola_builder_register_element( 'zola_posts', array(
		'title'   => __( 'Posts', 'zola' ),
		'icon'    => 'news',
		'group'   => 'dynamic',
		'options' => array(
			'type'       => array( 'type' => 'select', 'label' => __( 'What to show', 'zola' ), 'default' => 'post', 'choices' => zola_builder_post_type_choices() ),
			'terms'      => array( 'type' => 'text', 'label' => __( 'Only these categories or tags (slugs, separated by commas)', 'zola' ) ),
			'count'      => array( 'type' => 'number', 'label' => __( 'How many at a time', 'zola' ), 'default' => '6', 'min' => 1, 'max' => 24, 'control' => 'range' ),
			'columns'    => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '3', 'min' => 1, 'max' => 6, 'responsive' => true, 'mobile' => '1' ),
			'layout'     => array( 'type' => 'select', 'label' => __( 'Layout', 'zola' ), 'default' => 'grid', 'choices' => array( 'grid' => __( 'Grid', 'zola' ), 'list' => __( 'List', 'zola' ), 'cover' => __( 'Cover', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'grid' => 'layout-grid', 'list' => 'layout-list', 'cover' => 'photo' ) ),
			'order'      => array( 'type' => 'select', 'label' => __( 'Order', 'zola' ), 'default' => 'new', 'choices' => array( 'new' => __( 'Newest first', 'zola' ), 'old' => __( 'Oldest first', 'zola' ), 'title' => __( 'By title', 'zola' ), 'random' => __( 'Shuffled', 'zola' ), 'menu' => __( 'The order set in WordPress', 'zola' ) ) ),
			'skip'       => array( 'type' => 'number', 'label' => __( 'Skip the first', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 50 ),
			'pagination' => array( 'type' => 'select', 'label' => __( 'When there are more', 'zola' ), 'default' => 'none', 'choices' => array( 'none' => __( 'Show nothing more', 'zola' ), 'more' => __( 'A Load more button', 'zola' ), 'numbers' => __( 'Page numbers', 'zola' ), 'prev_next' => __( 'Newer and older links', 'zola' ) ), 'needs' => array( 'slides' => array( '' ) ) ),
		) + zola_builder_slides_options(),
		'part'    => 'post-card',
		'render'  => 'zola_builder_render_posts',
	) );
}
add_action( 'init', 'zola_builder_register_posts_element', 9 );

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
		'<div class="zola-el-posts"%s>%s%s</div>',
		$style,
		zola_builder_list_slider( '<div class="post-grid post-grid--' . esc_attr( $atts['layout'] ) . '">' . $cards . '</div>', 'post-card', $atts ),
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
		get_template_part( 'template-parts/posts/content', 'card', array(
			'prioritize_image' => 1 === $page && '' === $html,
			'sizes'            => zola_builder_image_sizes( $columns ),
		) );
		$html .= (string) ob_get_clean();
	}
	wp_reset_postdata();
	return $html;
}

/**
 * To search engines, each page of a Posts, Products or Posts Query list is a page of its
 * own: its canonical address keeps the list's page number, so the cards on
 * later pages are not taken for copies of the first. Only lists the post
 * really has count, so a made-up address cannot invent pages.
 */
function zola_builder_canonical_list_page( $url, $post ) {
	if ( ! is_string( $url ) || ! $post instanceof WP_Post ) {
		return $url;
	}
	$lists = array_count_values( zola_builder_used_elements( $post->post_content ) );
	$keep  = array();
	foreach ( array( 'posts', 'products', 'query', 'products_query' ) as $kind ) {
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
	if ( $pages < 2 || 'none' === $atts['pagination'] || zola_builder_slides( $atts ) ) {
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
