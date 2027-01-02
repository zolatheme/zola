<?php
/**
 * Zola Builder element: Products.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Products element. */
function zola_builder_register_products_element(): void {
	zola_builder_register_element( 'zola_products', array(
		'title'   => __( 'Products', 'zola' ),
		'icon'    => 'shopping-bag',
		'group'   => 'shop',
		// Content keeps the element either way; the editor only offers it where there is a shop.
		'listed'  => class_exists( 'WooCommerce' ),
		'needs'   => 'shop',
		'options' => array(
			'show'       => array( 'type' => 'select', 'label' => __( 'Which products', 'zola' ), 'default' => 'all', 'choices' => array( 'all' => __( 'All', 'zola' ), 'featured' => __( 'Featured', 'zola' ), 'sale' => __( 'On sale', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'all' => 'layout-grid', 'featured' => 'star', 'sale' => 'discount' ) ),
			'terms'      => array( 'type' => 'text', 'label' => __( 'Only these product categories or tags (slugs, separated by commas)', 'zola' ) ),
			'count'      => array( 'type' => 'number', 'label' => __( 'How many at a time', 'zola' ), 'default' => '8', 'min' => 1, 'max' => 24, 'control' => 'range' ),
			'columns'    => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '4', 'min' => 1, 'max' => 6, 'responsive' => true, 'mobile' => '2' ),
			'order'      => array( 'type' => 'select', 'label' => __( 'Order', 'zola' ), 'default' => 'new', 'choices' => array( 'new' => __( 'Newest first', 'zola' ), 'old' => __( 'Oldest first', 'zola' ), 'title' => __( 'By title', 'zola' ), 'cheap' => __( 'Price, lowest first', 'zola' ), 'dear' => __( 'Price, highest first', 'zola' ), 'sales' => __( 'Best selling', 'zola' ), 'rating' => __( 'Best rated', 'zola' ), 'random' => __( 'Shuffled', 'zola' ), 'menu' => __( 'The order set in WordPress', 'zola' ) ) ),
			'skip'       => array( 'type' => 'number', 'label' => __( 'Skip the first', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 50 ),
			'pagination' => array( 'type' => 'select', 'label' => __( 'When there are more', 'zola' ), 'default' => 'none', 'choices' => array( 'none' => __( 'Show nothing more', 'zola' ), 'more' => __( 'A Load more button', 'zola' ), 'numbers' => __( 'Page numbers', 'zola' ), 'prev_next' => __( 'Newer and older links', 'zola' ) ), 'needs' => array( 'slides' => array( '' ) ) ),
		) + zola_builder_slides_options(),
		'part'    => 'type-product',
		'render'  => 'zola_builder_render_products',
	) );
}
add_action( 'init', 'zola_builder_register_products_element', 9 );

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
		'<div class="zola-el-products woocommerce"%s>%s%s</div>',
		$style,
		zola_builder_list_slider( '<ul class="products columns-' . max( 1, (int) $atts['columns'] ) . '">' . $cards . '</ul>', 'type-product', $atts, '', '2' ),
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
	$args  = zola_builder_products_query_args( $atts, $page );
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

/**
 * The query a list of products stands for, from the element's stored options
 * only: which ones (all, featured, on sale), their categories or tags, order,
 * how many and which page.
 */
function zola_builder_products_query_args( array $atts, int $page ): array {
	$count = max( 1, (int) $atts['count'] );
	$skip  = max( 0, (int) ( $atts['skip'] ?? 0 ) );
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
		$args['post__in'] = array_merge( array( 0 ), zola_deal_products_on_sale() );
	}

	return $args;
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
