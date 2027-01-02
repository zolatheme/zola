<?php
/**
 * Zola Builder element: Products Query — a list of products whose one item is
 * designed in the builder with the product elements (Product Image, Product
 * Title, Product Price, Add to Cart …), unlike Products, which uses the
 * shop's own card. Related and Up-sells use the same list.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Products Query element. */
function zola_builder_register_products_query_element(): void {
	zola_builder_register_element( 'zola_products_query', array(
		'title'     => __( 'Products Query', 'zola' ),
		'icon'      => 'building-store',
		'group'     => 'shop',
		'listed'    => zola_builder_has_shop(),
		'needs'     => 'shop',
		'container' => true,
		'loop'      => true,
		'part'      => 'zola-el-query__item',
		'styles'    => array( 'zola-builder-loop', 'zola-builder-shop' ),
		'help'      => __( 'Design the first item with Product Image, Product Title, Product Price, Add to Cart …; every product in the list gets the same design.', 'zola' ),
		'options'   => array(
			'source'     => array( 'type' => 'select', 'label' => __( 'Which products', 'zola' ), 'default' => 'custom', 'choices' => array( 'custom' => __( 'The ones chosen below', 'zola' ), 'main' => __( 'The ones the page is listing (shop template)', 'zola' ) ) ),
			'show'       => array( 'type' => 'select', 'label' => __( 'Show', 'zola' ), 'default' => 'all', 'choices' => array( 'all' => __( 'All', 'zola' ), 'featured' => __( 'Featured', 'zola' ), 'sale' => __( 'On sale', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'all' => 'layout-grid', 'featured' => 'star', 'sale' => 'discount' ) ),
			'terms'      => array( 'type' => 'text', 'label' => __( 'Only these product categories or tags (slugs, separated by commas)', 'zola' ) ),
			'count'      => array( 'type' => 'number', 'label' => __( 'How many at a time', 'zola' ), 'default' => '8', 'min' => 1, 'max' => 24, 'control' => 'range' ),
			'order'      => zola_builder_products_order_option(),
			'skip'       => array( 'type' => 'number', 'label' => __( 'Skip the first', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 50 ),
			'pagination' => array( 'type' => 'select', 'label' => __( 'When there are more', 'zola' ), 'default' => 'none', 'choices' => array( 'none' => __( 'Show nothing more', 'zola' ), 'numbers' => __( 'Page numbers', 'zola' ), 'prev_next' => __( 'Newer and older links', 'zola' ) ), 'needs' => array( 'slides' => array( '' ) ) ),
		) + zola_builder_products_layout_options(),
		'preset'    => array( 'children' => array( zola_builder_product_card() ) ),
		'render'    => 'zola_builder_render_products_query',
	) );
}
add_action( 'init', 'zola_builder_register_products_query_element', 9 );

/** The order choices of a list of products. */
function zola_builder_products_order_option(): array {
	return array( 'type' => 'select', 'label' => __( 'Order', 'zola' ), 'default' => 'new', 'choices' => array( 'new' => __( 'Newest first', 'zola' ), 'old' => __( 'Oldest first', 'zola' ), 'title' => __( 'By title', 'zola' ), 'cheap' => __( 'Price, lowest first', 'zola' ), 'dear' => __( 'Price, highest first', 'zola' ), 'sales' => __( 'Best selling', 'zola' ), 'rating' => __( 'Best rated', 'zola' ), 'random' => __( 'Shuffled', 'zola' ), 'menu' => __( 'The order set in WordPress', 'zola' ) ) );
}

/** Columns, space and the empty text of a list of products: four in a row, two on a phone. */
function zola_builder_products_layout_options(): array {
	$options                       = zola_builder_loop_layout_options();
	$options['columns']['default'] = '4';
	$options['columns']['mobile']  = '2';
	$options['empty']['default']   = __( 'No products to show here yet.', 'zola' );
	return $options;
}

/** The item a new list of products starts with: picture, title, rating, price and a button. */
function zola_builder_product_card(): array {
	return array(
		'tag'      => 'zola_flex',
		'atts'     => array( 'direction' => 'column', 'align' => 'stretch', 'gap' => '8px' ),
		'children' => array(
			array( 'tag' => 'zola_product_image', 'atts' => array( 'badge' => '1' ) ),
			array( 'tag' => 'zola_product_title', 'atts' => array( 'level' => '3', 'size' => '1rem' ) ),
			array( 'tag' => 'zola_product_rating' ),
			array( 'tag' => 'zola_product_price' ),
			array( 'tag' => 'zola_product_add_to_cart' ),
		),
	);
}

/**
 * The products a list shows: the ones of its query, the product's related or
 * up-sell products, or the ones the page lists.
 *
 * @param array  $atts  The element's clean options.
 * @param string $kind  query, related, upsells or deals.
 * @param int    $page  Which page, from 1.
 * @param int    $pages Set to the number of pages.
 * @return WP_Post[]
 */
function zola_builder_products_query_items( array $atts, string $kind, int $page, int &$pages ): array {
	$pages = 1;
	$count = max( 1, (int) $atts['count'] );
	if ( 'deals' === $kind ) {
		$args                  = zola_builder_products_query_args( array( 'count' => $count, 'show' => 'all', 'terms' => '', 'order' => $atts['order'] ?? 'new' ), 1 );
		$args['post__in']      = zola_deal_products() ?: array( 0 );
		$args['no_found_rows'] = true;
		return ( new WP_Query( $args ) )->posts;
	}
	if ( 'query' !== $kind ) {
		$product = zola_builder_product();
		if ( ! $product ) {
			return array();
		}
		$ids = 'related' === $kind ? wc_get_related_products( $product->get_id(), $count ) : array_slice( $product->get_upsell_ids(), 0, $count );
		$ids = array_values( array_filter( array_map( 'absint', $ids ) ) );
		if ( ! $ids ) {
			return array();
		}
		$args = zola_builder_products_query_args( array( 'count' => $count, 'show' => 'all', 'terms' => '', 'order' => $atts['order'] ?? 'menu' ), 1 );
		if ( 'upsells' === $kind && 'menu' === ( $atts['order'] ?? 'menu' ) ) {
			$args['orderby'] = 'post__in'; // In the order the product names them.
		}
		$args['post__in']      = $ids;
		$args['no_found_rows'] = true;
		return ( new WP_Query( $args ) )->posts;
	}
	$args                  = zola_builder_products_query_args( $atts, $page );
	$args['no_found_rows'] = 'none' === $atts['pagination'];
	$query                 = new WP_Query( $args );
	$skip                  = max( 0, (int) $atts['skip'] );
	$pages                 = 'none' === $atts['pagination'] ? 1 : (int) ceil( max( 0, (int) $query->found_posts - $skip ) / $count );
	return $query->posts;
}

function zola_builder_render_products_query( array $atts, string $inner, string $tag, array $node ): string {
	return zola_builder_render_product_list( $atts, $node, 'query' );
}

/**
 * A list of products with its item designed in the builder.
 *
 * @param string $kind query, related, upsells or deals.
 */
function zola_builder_render_product_list( array $atts, array $node, string $kind ): string {
	static $seen = 0;
	$class = 'zola-el-products-' . ( 'query' === $kind ? 'query' : $kind );
	if ( ! zola_builder_has_shop() ) {
		return zola_builder_no_product( $class );
	}
	$main = 'query' === $kind && 'main' === $atts['source'] && ! zola_builder_is_preview() && ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) );
	$nav  = '';
	if ( $main ) {
		global $wp_query;
		$products = $wp_query->posts;
	} else {
		$index    = 'query' === $kind ? ++$seen : 0;
		$var      = 'zb-products_query-' . $index;
		$page     = 'query' === $kind ? zola_builder_loop_page( $var ) : 1;
		$pages    = 1;
		$products = zola_builder_products_query_items( $atts, $kind, $page, $pages );
		if ( 'query' === $kind ) {
			$nav = zola_builder_loop_nav( zola_builder_slides( $atts ) ? 'none' : $atts['pagination'], $var, $page, $pages );
		}
	}
	if ( ! $products || ! $node['children'] ) {
		// Related, up-sells and deals say nothing when there are none.
		return 'query' === $kind ? zola_builder_loop_empty( $class, $atts['empty'] ) : zola_builder_dynamic_placeholder( $class, $atts['empty'] );
	}
	$items = zola_builder_render_items( $node, $products, static fn( string $html ): string => zola_builder_loop_item( $html ), zola_builder_loop_columns( $atts ) );
	if ( $main ) {
		ob_start();
		woocommerce_pagination();
		$nav = (string) ob_get_clean();
	}
	$heading = '' !== ( $atts['heading'] ?? '' ) ? '<h2 class="zola-el-products-list__heading">' . esc_html( $atts['heading'] ) . '</h2>' : '';
	return '<div class="zola-el-query zola-el-products-list ' . esc_attr( $class ) . '">' . $heading . zola_builder_loop_list( $atts, $items, $class, '2' ) . $nav . '</div>';
}
