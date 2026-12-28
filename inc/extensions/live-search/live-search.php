<?php
/**
 * Live search: results under a search box while the visitor types.
 *
 * Every search form the theme prints (WordPress' own, the shop's product
 * search and the builder's Search Form) is marked with
 * data-zola-live-search, and the first one on a page loads
 * assets/js/extensions/live-search.js and its small stylesheet (printed
 * inline). The form still submits to the search page without the script.
 * Results come from the public, read-only GET zola/v1/search, which only
 * lists published posts a search would show anyway.
 *
 * Turned on or off, and narrowed to products, in Zola > Settings > Modules and Customizer > Header > Search.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How many results the box shows at most. */
const ZOLA_LIVE_SEARCH_LIMIT = 6;

/** Whether search boxes show results while typing. */
function zola_live_search_enabled(): bool {
	return (bool) get_theme_mod( 'zola_live_search', true );
}

/** What the site's search boxes look through: "any" (everything a search finds) or "product". */
function zola_live_search_scope(): string {
	return 'product' === get_theme_mod( 'zola_live_search_scope', 'any' ) && post_type_exists( 'product' ) ? 'product' : 'any';
}

/** Register the script and stylesheet. */
function zola_live_search_register_assets(): void {
	$style  = '/assets/css/extensions/live-search.css';
	$script = '/assets/js/extensions/live-search.js';
	wp_register_style( 'zola-live-search', ZOLA_URI . $style, array(), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-live-search', 'path', ZOLA_DIR . $style );
	wp_register_script( 'zola-live-search', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_live_search_register_assets', 5 );

/** Load live search on this page, with its words in the site's language (once). */
function zola_live_search_use(): void {
	if ( ! wp_script_is( 'zola-live-search', 'registered' ) ) {
		zola_live_search_register_assets();
	}
	if ( wp_script_is( 'zola-live-search', 'enqueued' ) ) {
		return;
	}
	wp_enqueue_style( 'zola-live-search' );
	wp_enqueue_script( 'zola-live-search' );
	$config = array(
		'url'  => rest_url( 'zola/v1/search' ),
		'lang' => function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : '',
		'text' => array(
			'results' => __( 'Search results', 'zola' ),
			/* translators: %s: the words typed. */
			'none'    => __( 'Nothing found for “%s”.', 'zola' ),
			/* translators: %d: how many results there are. */
			'all'     => __( 'See all results (%d)', 'zola' ),
			/* translators: %d: how many results there are. */
			'found'   => __( 'Results found: %d', 'zola' ),
		),
	);
	wp_add_inline_script( 'zola-live-search', 'window.zolaLiveSearch = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}

/**
 * Mark a search form for live search, and load it on the page.
 *
 * When the site's search boxes look through products only, a form without its own choice also
 * opens the product search page on Enter.
 *
 * @param string $form  The form's markup.
 * @param string $scope "product" or "any" for a form that chose; empty for the site's choice.
 */
function zola_live_search_mark( string $form, string $scope = '' ): string {
	if ( ! zola_live_search_enabled() || is_admin() || ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() ) ) {
		return $form;
	}
	$tags = new WP_HTML_Tag_Processor( $form );
	if ( ! $tags->next_tag( 'form' ) ) {
		return $form;
	}
	$chosen = $scope;
	$scope  = '' === $scope ? zola_live_search_scope() : ( 'product' === $scope && post_type_exists( 'product' ) ? 'product' : 'any' );
	$tags->set_attribute( 'data-zola-live-search', $scope );
	while ( $tags->next_tag( 'input' ) ) {
		if ( 's' === $tags->get_attribute( 'name' ) ) {
			// The browser's own list of earlier searches would cover the results.
			$tags->set_attribute( 'autocomplete', 'off' );
			break;
		}
	}
	zola_live_search_use();
	$form = $tags->get_updated_html();
	if ( '' === $chosen && 'product' === $scope && ! str_contains( $form, 'name="post_type"' ) ) {
		$end  = strripos( $form, '</form>' );
		$form = false === $end ? $form : substr_replace( $form, '<input type="hidden" name="post_type" value="product">', $end, 0 );
	}
	return $form;
}

add_filter( 'get_search_form', static fn( $form ): string => zola_live_search_mark( (string) $form ), 20 );
add_filter( 'get_product_search_form', static fn( $form ): string => zola_live_search_mark( (string) $form, 'product' ), 20 );

/** The public, read-only route the search boxes ask. */
function zola_live_search_register_route(): void {
	register_rest_route( 'zola/v1', '/search', array(
		'methods'             => WP_REST_Server::READABLE,
		'permission_callback' => '__return_true',
		'callback'            => 'zola_live_search_respond',
		'args'                => array(
			's'    => array(
				'type'      => 'string',
				'required'  => true,
				'minLength' => 2,
				'maxLength' => 100,
			),
			'type' => array(
				'type'    => 'string',
				'enum'    => array( 'any', 'product' ),
				'default' => 'any',
			),
			'lang' => array(
				'type'    => 'string',
				'default' => '',
				'pattern' => '^[a-z_-]{0,12}$',
			),
		),
	) );
}
add_action( 'rest_api_init', 'zola_live_search_register_route' );

/**
 * The results for some words: at most ZOLA_LIVE_SEARCH_LIMIT published posts a search
 * would show, how many there are in all, and the address of the full search page.
 *
 * @param WP_REST_Request $request The request.
 */
function zola_live_search_respond( WP_REST_Request $request ): WP_REST_Response {
	$words = trim( sanitize_text_field( (string) $request['s'] ) );
	$query = zola_live_search_query( $words, (string) $request['type'], (string) $request['lang'] );
	$items = array_map( 'zola_live_search_item', $query->posts );

	$all = array( 's' => $words );
	if ( 'product' === $request['type'] && post_type_exists( 'product' ) ) {
		$all['post_type'] = 'product';
	}
	$home = function_exists( 'pll_home_url' ) && '' !== $request['lang'] ? pll_home_url( (string) $request['lang'] ) : home_url( '/' );

	return new WP_REST_Response( array(
		'items' => $items,
		'total' => (int) $query->found_posts,
		'all'   => add_query_arg( array_map( 'rawurlencode', $all ), $home ),
	) );
}

/**
 * The query behind the results.
 *
 * @param string $words What was typed.
 * @param string $type  "product" or "any".
 * @param string $lang  A language code of the translation plugin, or empty.
 */
function zola_live_search_query( string $words, string $type, string $lang ): WP_Query {
	$types = 'product' === $type && post_type_exists( 'product' )
		? array( 'product' )
		: array_values( array_diff( get_post_types( array( 'public' => true, 'exclude_from_search' => false ) ), array( 'attachment' ) ) );
	$args  = array(
		'post_type'           => $types,
		'post_status'         => 'publish',
		's'                   => $words,
		'posts_per_page'      => ZOLA_LIVE_SEARCH_LIMIT,
		'has_password'        => false,
		'ignore_sticky_posts' => true,
		'suppress_filters'    => false,
	);
	if ( in_array( 'product', $types, true ) && taxonomy_exists( 'product_visibility' ) ) {
		// Products the shop keeps out of its own search stay out of this one.
		$hidden = array( 'exclude-from-search' );
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$hidden[] = 'outofstock';
		}
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- A small, limited query.
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => $hidden,
				'operator' => 'NOT IN',
			),
		);
	}
	if ( '' !== $lang && function_exists( 'pll_languages_list' ) && in_array( $lang, (array) pll_languages_list( array( 'fields' => 'slug' ) ), true ) ) {
		$args['lang'] = $lang;
	}

	/**
	 * Filters the query behind live search results.
	 *
	 * @param array  $args  WP_Query arguments.
	 * @param string $words What was typed.
	 */
	return new WP_Query( (array) apply_filters( 'zola_live_search_query_args', $args, $words ) );
}

/**
 * One result: its title and address, what kind of page it is, a small picture and, for a product, its price.
 *
 * @param WP_Post $post A post the query found.
 */
function zola_live_search_item( WP_Post $post ): array {
	$type  = get_post_type_object( $post->post_type );
	$image = (string) get_the_post_thumbnail_url( $post, 'thumbnail' );
	$item  = array(
		'title' => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'url'   => (string) get_permalink( $post ),
		'kind'  => $type ? (string) $type->labels->singular_name : '',
		'image' => $image,
		'price' => '',
	);
	if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( $post );
		if ( $product && '' !== (string) $product->get_price() ) {
			$price = html_entity_decode( wp_strip_all_tags( wc_price( (float) wc_get_price_to_display( $product ) ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			/* translators: %s: the lowest price of a product that comes in several kinds. */
			$item['price'] = $product->is_type( 'variable' ) ? sprintf( __( 'From %s', 'zola' ), $price ) : $price;
		}
	}
	return $item;
}

/**
 * Settings in Zola > Settings > Modules and Customizer > Header > Search.
 *
 * @param WP_Customize_Manager $wp_customize The Customizer.
 */
function zola_live_search_customize( WP_Customize_Manager $wp_customize ): void {
	if ( ! $wp_customize->get_section( 'zola_header_search' ) ) {
		return;
	}
	zola_add_customizer_control( $wp_customize, 'zola_header_search', 'zola_live_search', array(
		'label'       => esc_html__( 'Show results while typing', 'zola' ),
		'description' => esc_html__( 'Every search box on the site lists the first results under it as the visitor types. The search page still opens with Enter.', 'zola' ),
		'type'        => 'checkbox',
		'default'     => true,
		'sanitize'    => 'wp_validate_boolean',
		'priority'    => 20,
	) );
	zola_add_customizer_control( $wp_customize, 'zola_header_search', 'zola_live_search_scope', array(
		'label'    => esc_html__( 'What the search boxes look through', 'zola' ),
		'type'     => 'select',
		'default'  => 'any',
		'sanitize' => static fn( $value ): string => 'product' === $value ? 'product' : 'any',
		'choices'  => array(
			'any'     => esc_html__( 'Everything a search finds', 'zola' ),
			'product' => esc_html__( 'Products only (with the shop on)', 'zola' ),
		),
		'priority' => 30,
	) );
}
add_action( 'customize_register', 'zola_live_search_customize', 25 );
