<?php
/**
 * Shop filters on the shop's own list pages (the shop, its categories and
 * tags): the "Shop filters" widget area as a sidebar beside the products or
 * in a panel behind a Filter button, and, when the area is empty, the shop's
 * own filter widgets (active filters, categories, price, every attribute,
 * rating). With "without reloading" on, a filter, the sort order or a page
 * number changes the list in place (assets/js/extensions/shop-filters.js); the
 * address follows, so Back, a new tab and a shared link still work, and every
 * filter is a plain link or form without the script.
 *
 * Customizer > WooCommerce: zola_shop_filters (off, sidebar, panel) and
 * zola_shop_ajax_filters.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Where the filters go on the shop's lists: off, sidebar or panel. */
function zola_shop_filters_mode(): string {
	$mode = (string) get_theme_mod( 'zola_shop_filters', 'off' );
	return in_array( $mode, array( 'sidebar', 'panel' ), true ) ? $mode : 'off';
}

/** Whether this page is one of the shop's own lists that shows the filters. */
function zola_shop_filters_here(): bool {
	return 'off' !== zola_shop_filters_mode() && ( is_shop() || is_product_taxonomy() ) && ! ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() );
}

/** The filters: the widget area, or the shop's own filter widgets while it is empty. */
function zola_shop_filters_html(): string {
	ob_start();
	if ( is_active_sidebar( 'zola-shop-filters' ) ) {
		dynamic_sidebar( 'zola-shop-filters' );
	} else {
		$args = array(
			'before_widget' => '<section class="widget %s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		);
		$widgets = array(
			'WC_Widget_Layered_Nav_Filters' => array( 'title' => __( 'Active filters', 'zola' ) ),
			'WC_Widget_Product_Categories'  => array( 'title' => __( 'Categories', 'zola' ), 'count' => 1, 'hierarchical' => 1 ),
			'WC_Widget_Price_Filter'        => array( 'title' => __( 'Price', 'zola' ) ),
		);
		foreach ( $widgets as $class => $instance ) {
			if ( class_exists( $class ) ) {
				the_widget( $class, $instance, $args );
			}
		}
		if ( class_exists( 'WC_Widget_Layered_Nav' ) ) {
			foreach ( wc_get_attribute_taxonomies() as $attribute ) {
				the_widget( 'WC_Widget_Layered_Nav', array( 'title' => $attribute->attribute_label, 'attribute' => $attribute->attribute_name, 'query_type' => 'and', 'display_type' => 'list' ), $args );
			}
		}
		if ( class_exists( 'WC_Widget_Rating_Filter' ) && wc_review_ratings_enabled() ) {
			the_widget( 'WC_Widget_Rating_Filter', array( 'title' => __( 'Rating', 'zola' ) ), $args );
		}
	}
	$html = trim( (string) ob_get_clean() );
	return '' === $html ? '' : '<div class="zola-shop-filters" data-zola-shop-region="filters">' . $html . '</div>';
}

/**
 * Open the list's layout, printed by woocommerce.php around the shop's content:
 * the sidebar beside the products, or the Filter button and its panel above
 * them. The filters stay outside the part the script replaces, so an open
 * panel stays open while the list changes.
 */
function zola_shop_filters_open(): void {
	if ( ! zola_shop_filters_here() ) {
		echo '<div data-zola-shop-region="results">';
		return;
	}
	zola_shop_filters_use();
	$filters = zola_shop_filters_html();
	if ( 'sidebar' === zola_shop_filters_mode() ) {
		echo '<div class="zola-shop-layout' . ( '' === $filters ? '' : ' zola-shop-layout--sidebar' ) . '">';
		if ( '' !== $filters ) {
			echo '<aside class="zola-shop-sidebar" aria-label="' . esc_attr__( 'Filter products', 'zola' ) . '">' . $filters . '</aside>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget output.
		}
		echo '<div class="zola-shop-main" data-zola-shop-region="results">';
		return;
	}
	echo '<div class="zola-shop-layout">';
	if ( '' !== $filters ) {
		printf(
			'<div class="zola-shop-panel" id="zola-shop-panel" popover role="dialog" aria-label="%1$s"><button class="zola-shop-panel__close" type="button" popovertarget="zola-shop-panel" popovertargetaction="hide">%2$s<span class="screen-reader-text">%3$s</span></button>%4$s</div>',
			esc_attr__( 'Filter products', 'zola' ),
			zola_icon( 'x' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inline SVG from the theme's set.
			esc_html__( 'Close', 'zola' ),
			$filters // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget output.
		);
	}
	echo '<div class="zola-shop-main" data-zola-shop-region="results">';
}

/**
 * The Filter button that opens the panel, beside the sort order (and where
 * no product was found). It sits in the part the script replaces; the
 * panel it opens does not.
 */
function zola_shop_filters_button(): void {
	static $done = false;
	if ( $done || ! zola_shop_filters_here() || 'panel' !== zola_shop_filters_mode() ) {
		return;
	}
	$done = true;
	printf(
		'<button class="zola-shop-filter-button button" type="button" popovertarget="zola-shop-panel">%1$s<span>%2$s</span></button>',
		zola_icon( 'adjustments-horizontal' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inline SVG from the theme's set.
		esc_html__( 'Filter', 'zola' )
	);
}
add_action( 'woocommerce_before_shop_loop', 'zola_shop_filters_button', 31 );
add_action( 'woocommerce_no_products_found', 'zola_shop_filters_button', 5 );

/** Close what zola_shop_filters_open() opened. */
function zola_shop_filters_close(): void {
	echo zola_shop_filters_here() ? '</div></div>' : '</div>';
}

/** The script that changes the list in place, when asked for. */
function zola_shop_filters_use(): void {
	if ( ! get_theme_mod( 'zola_shop_ajax_filters', true ) || wp_script_is( 'zola-shop-filters' ) ) {
		return;
	}
	$file = '/assets/js/extensions/shop-filters.js';
	wp_enqueue_script( 'zola-shop-filters', ZOLA_URI . $file, array(), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'zola-shop-filters', 'window.zolaShopFilters = ' . wp_json_encode( array(
		/* translators: %d: how many products the list shows now. */
		'found'  => __( '%d products found', 'zola' ),
		'one'    => __( '1 product found', 'zola' ),
		'none'   => __( 'No products found', 'zola' ),
		'failed' => __( 'The products could not be loaded.', 'zola' ),
	) ) . ';', 'before' );
	// A filtered list may have a next page where this one had none: have Load more ready for it.
	if ( function_exists( 'zola_load_more_use' ) && 'numbers' !== zola_load_more_mode( 'shop' ) ) {
		zola_load_more_use();
	}
}

/**
 * Customizer > WooCommerce.
 *
 * @param WP_Customize_Manager $wp_customize The Customizer.
 */
function zola_shop_filters_customize( WP_Customize_Manager $wp_customize ): void {
	zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_shop_filters', array(
		'label'       => esc_html__( 'Filters on the shop’s lists', 'zola' ),
		'description' => esc_html__( 'Shows the Shop filters widget area (Appearance > Widgets), or the shop’s own filters while it is empty.', 'zola' ),
		'type'        => 'select',
		'default'     => 'off',
		'sanitize'    => static fn( $value ): string => in_array( $value, array( 'sidebar', 'panel' ), true ) ? $value : 'off',
		'choices'     => array(
			'off'     => esc_html__( 'None', 'zola' ),
			'sidebar' => esc_html__( 'A sidebar beside the products', 'zola' ),
			'panel'   => esc_html__( 'A Filter button that opens a panel', 'zola' ),
		),
	) );
	zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_shop_ajax_filters', array(
		'label'       => esc_html__( 'Change the list without reloading the page', 'zola' ),
		'description' => esc_html__( 'Filters, the sort order and page numbers update the products in place.', 'zola' ),
		'type'        => 'checkbox',
		'default'     => true,
		'sanitize'    => 'wp_validate_boolean',
	) );
}
add_action( 'customize_register', 'zola_shop_filters_customize', 25 );
