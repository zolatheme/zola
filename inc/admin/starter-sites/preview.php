<?php
/**
 * Starter sites: a page of one as it would be, before anything is added:
 * ?zola_starter_preview=<site>&page=<page>, with accent, secondary and logo for the
 * colors and the logo chosen on the screen, or plain=1 with the look the site has
 * now. Its links lead to its other pages.
 *
 * It is drawn from the same designs as the import, with its look as if it were
 * set. Its posts and products are not there yet, so the lists of them are drawn
 * from what they will be.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The address of a preview. */
function zola_starter_preview_url( string $site, array $args = array() ): string {
	return add_query_arg( array_map( 'rawurlencode', array( 'zola_starter_preview' => $site ) + array_filter( $args ) ), home_url( '/' ) );
}

/** Answer a request for a preview. */
function zola_starter_preview(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- A read-only view, gated by capability.
	if ( ! isset( $_GET['zola_starter_preview'] ) ) {
		return;
	}
	$given = array_map( 'sanitize_text_field', array_filter( wp_unslash( $_GET ), 'is_string' ) );
	// phpcs:enable
	$key  = sanitize_key( $given['zola_starter_preview'] ?? '' );
	$site = current_user_can( 'edit_theme_options' ) ? zola_starter_site( $key ) : null;
	if ( ! $site ) {
		wp_die( esc_html__( 'You are not allowed to see this starter site.', 'zola' ), '', array( 'response' => 403 ) );
	}
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
	nocache_headers();
	header( 'X-Frame-Options: SAMEORIGIN' );
	show_admin_bar( false );
	$page    = isset( $site['pages'][ $given['page'] ?? '' ] ) || 'shop' === ( $given['page'] ?? '' ) ? $given['page'] : (string) array_key_first( $site['pages'] );
	$choices = array_filter( array_intersect_key( $given, array_flip( array( 'accent', 'secondary', 'logo', 'plain' ) ) ) );
	$look    = zola_starter_look( $site, array( 'look' => empty( $choices['plain'] ) ) + $choices ) + ( isset( $choices['logo'] ) ? array( 'custom_logo' => absint( $choices['logo'] ) ) : array() );
	$address = static fn( string $to ): string => isset( $site['pages'][ $to ] ) || 'shop' === $to || str_starts_with( $to, 'category:' )
		? zola_starter_preview_url( $key, array( 'page' => isset( $site['pages'][ $to ] ) ? $to : 'shop' ) + $choices )
		: zola_starter_shop_address( $to );
	zola_with_theme_mods( $look, static fn() => zola_starter_preview_page( $site, $page, $address ) );
	exit;
}
// Before WordPress makes room for the admin bar, which this page has not.
add_action( 'template_redirect', 'zola_starter_preview', -1 );

/**
 * Print a page of a starter site.
 *
 * @param array    $site    The site.
 * @param string   $page    The key of the page, or shop.
 * @param callable $address A page's key => its address in the preview.
 */
function zola_starter_preview_page( array $site, string $page, callable $address ): void {
	$about  = $site['pages'][ $page ] ?? array( 'title' => __( 'Shop', 'zola' ) );
	$over   = ! empty( $about['front'] ) && 'solid' !== ( $about['header'] ?? '' );
	$header = $footer = $main = $text = '';
	$draw   = static fn( array $uses ): string => implode( '', array_map( 'zola_builder_render_node', zola_builder_sanitize_tree( zola_starter_nodes( $uses, $address ) ) ) );
	$menu   = zola_starter_preview_menu( $site['menu'], $site, $page, $address, $draw );
	add_filter( 'zola_builder_menu_tree', static fn( $tree, string $chosen ) => '' === $chosen ? $menu : $tree, 10, 2 );

	// Drawn when the page's styles are asked for, so what the elements need is in the head.
	add_action( 'wp_enqueue_scripts', static function () use ( $site, $about, $page, $draw, &$header, &$footer, &$main, &$text ): void {
		zola_builder_in_language( zola_builder_site_locale(), static function () use ( $site, $about, $page, $draw, &$header, &$footer, &$main, &$text ): void {
			zola_starter_preview_lists( $site );
			if ( ! empty( $about['sections'] ) ) {
				$main = '<main id="main-content" class="site-main site-main--full-width"><div class="entry-content entry-content--builder">' . $draw( $about['sections'] ) . '</div></main>';
				$text = zola_page_header_auto_text( new WP_Post( (object) array( 'post_content' => zola_builder_serialize_tree( zola_builder_sanitize_tree( zola_starter_nodes( array_slice( $about['sections'], 0, 1 ), '__return_empty_string' ) ) ) ) ) );
			} else {
				ob_start();
				get_template_part( 'template-parts/pages/page-title', null, array( 'title' => $about['title'] ) );
				$list = zola_builder_part( 'shop' === $page ? 'products' : 'posts', array( 'count' => '12', 'columns' => 'shop' === $page ? '4' : '3' ) );
				$main = '<main id="main-content" class="site-main page-main">' . ob_get_clean() . '<div class="wrap archive-layout"><div class="archive-layout__main">' . zola_builder_render_node( zola_builder_sanitize_tree( array( $list ) )[0] ) . '</div></div></main>';
			}
			$header = isset( $site['parts']['header'] ) ? $draw( array( $site['parts']['header'] ) ) : '';
			$footer = isset( $site['parts']['footer'] ) ? $draw( array( $site['parts']['footer'] ) ) : '';
		} );
	}, 20 );
	add_filter( 'zola_page_header', static fn(): array => array( 'overlay' => $over, 'text' => '' ) );
	add_filter( 'pre_get_document_title', static fn(): string => $about['title'] );

	// Around it the page is as empty as the editor's own preview: no popups, notices or code of the site's.
	$editing = &zola_builder_rendering_for_editor();
	$quiet   = static function ( callable $print ) use ( &$editing ): string {
		$editing = true;
		ob_start();
		$print();
		$editing = false;
		return (string) ob_get_clean();
	};
	add_action( 'wp_enqueue_scripts', static function () use ( &$editing ): void {
		$editing = false;
	}, 19 );
	add_action( 'wp_enqueue_scripts', static function () use ( &$editing ): void {
		$editing = true;
	}, 21 );
	$head = $quiet( 'wp_head' );
	$foot = $quiet( 'wp_footer' );

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Printed by WordPress, and by elements that escape their own output.
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php echo $head; ?>
</head>
<body <?php body_class( $over ? '' : 'zola-header-template' ); ?>>
	<header class="zola-site-header<?php echo $over ? ' zola-site-header--overlay zola-site-header--over-' . esc_attr( '' === $text ? 'dark' : $text ) : ''; ?>"><?php echo $header; ?></header>
	<?php echo $main; ?>
	<footer class="site-footer site-footer--block"><?php echo $footer; ?></footer>
	<?php echo $foot; ?>
</body>
</html>
	<?php
	// phpcs:enable
}

/**
 * The menu of a starter site as the elements read one. A mega menu has no Block
 * yet, so it gets a number below zero and is drawn when WordPress asks for that Block.
 */
function zola_starter_preview_menu( array $items, array $site, string $page, callable $address, callable $draw ): array {
	static $megas = 0;
	$tree = array();
	foreach ( $items as $item ) {
		$url = $address( $item[0] );
		if ( '' === $url && '' !== $item[0] ) {
			continue;
		}
		$mega = isset( $item['mega'] ) ? --$megas : 0;
		if ( $mega ) {
			add_filter( 'pre_render_block', static fn( $html, array $block ) => 'core/block' === $block['blockName'] && $mega === ( $block['attrs']['ref'] ?? 0 ) ? $draw( array( $item['mega'] ) ) : $html, 5, 2 );
		}
		$children = zola_starter_preview_menu( $item['children'] ?? array(), $site, $page, $address, $draw );
		$tree[]   = array(
			'title'    => $item['title'] ?? $site['pages'][ $item[0] ]['title'] ?? '',
			'url'      => '' === $url ? '#' : $url,
			'current'  => $page === $item[0],
			'ancestor' => in_array( true, array_column( $children, 'current' ), true ),
			'target'   => '',
			'extras'   => array( 'mega' => $mega, 'tag' => $item['tag'] ?? '' ) + zola_menu_item_extras( 0 ),
			'children' => $children,
		);
	}
	return $tree;
}

/** Have the lists of posts and products draw what the starter site brings, which is not there yet. */
function zola_starter_preview_lists( array $site ): void {
	$elements = &zola_builder_elements_store();
	$image    = static fn( string $name ): string => zola_builder_picture( 'art:' . $name, 'large', array() );
	$list     = static function ( array $atts, array $all, callable $card, string $wrap, string $part ): string {
		$cards = implode( '', array_map( $card, array_slice( $all, (int) ( $atts['skip'] ?? 0 ), max( 1, (int) $atts['count'] ) ) ) );
		$style = zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'cols', $atts, 'columns' ) ) );
		return '<div class="' . ( 'post-card' === $part ? 'zola-el-posts' : 'zola-el-products woocommerce' ) . '"' . $style . '>' . zola_builder_list_slider( sprintf( $wrap, $cards ), $part, $atts, '', '2' ) . '</div>';
	};

	$elements['zola_posts']['render'] = static fn( array $atts ): string => $list( $atts, $site['posts'], static fn( array $post ): string => sprintf(
		'<article class="post post-card"><a class="post-card__link" href="#"><div class="post-card__media">%s</div><div class="post-card__meta"><time>%s</time><span>%s</span></div><h2 class="post-card__title">%s</h2><p>%s</p></a></article>',
		$image( $post['picture'] ),
		esc_html( wp_date( (string) get_option( 'date_format' ) ) ),
		esc_html( $post['category'] ),
		esc_html( $post['title'] ),
		esc_html( wp_trim_words( implode( ' ', $post['text'] ), 22 ) )
	), '<div class="post-grid post-grid--' . $atts['layout'] . '">%s</div>', 'post-card' );
	if ( ! zola_builder_has_shop() ) {
		return;
	}
	$product = static fn( array $one ): string => sprintf(
		'<li class="product type-product"><a class="woocommerce-LoopProduct-link woocommerce-loop-product__link" href="#">%s%s<h2 class="woocommerce-loop-product__title">%s</h2><span class="price">%s</span></a></li>',
		isset( $one['sale'] ) ? '<span class="onsale">-' . (int) round( 100 - $one['sale'] / $one['price'] * 100 ) . '%</span>' : '',
		$image( $one['picture'] ),
		esc_html( $one['title'] ),
		isset( $one['sale'] ) ? wc_format_sale_price( $one['price'], $one['sale'] ) : wc_price( $one['price'] )
	);
	$elements['zola_products']['render']           = static fn( array $atts ): string => $list( $atts, 'sale' === $atts['show'] ? array_values( array_filter( $site['products'], static fn( array $one ): bool => isset( $one['sale'] ) ) ) : $site['products'], $product, '<ul class="products columns-' . (int) $atts['columns'] . '">%s</ul>', 'type-product' );
	$elements['zola_product_categories']['render'] = static function ( array $atts ) use ( $site, $image ): string {
		$cards = '';
		foreach ( array_column( $site['products'], 'picture', 'category' ) as $name => $picture ) {
			$cards .= zola_builder_loop_item( '<a href="#">' . $image( $picture ) . '</a><h3><a href="#">' . esc_html( $name ) . '</a></h3>' );
		}
		return '<div class="zola-el-query">' . zola_builder_loop_list( $atts, $cards, 'zola-el-product-categories' ) . '</div>';
	};
}
