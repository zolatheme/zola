<?php
/**
 * Checks for the shop elements on a site without the shop plugin: content
 * keeps them, the panel does not offer them, the page shows nothing and the
 * editor says why. With the shop on, `shop/elements.php` checks them in the
 * throwaway store. Included by content.php.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

// Every shop element says it needs the shop, so the Add panel can show it greyed out on a site without one.
$shop_needs = array_filter( zola_builder_registry_for_ui(), static fn( array $item ): bool => 'shop' === $item['needs'] );
zola_check( 'shop elements: each says it needs the shop', 47 === count( $shop_needs ) && ! array_filter( $shop_needs, static fn( array $item ): bool => 'shop' !== $item['group'] && 'zola_wishlist_nav' !== $item['tag'] ) && ! array_filter( $shop_needs, static fn( array $item ): bool => $item['listed'] !== zola_builder_has_shop() ), count( $shop_needs ) );

if ( class_exists( 'WooCommerce' ) ) {
	zola_check( 'shop elements: the shop is on here, so they are checked by shop/elements.php', true );
	return;
}
$shop_tags = array( 'zola_products_query', 'zola_product_categories', 'zola_product_title', 'zola_product_image', 'zola_product_gallery', 'zola_product_price', 'zola_product_rating', 'zola_product_review_count', 'zola_product_short_description', 'zola_product_add_to_cart', 'zola_product_buy_now', 'zola_product_view', 'zola_product_meta', 'zola_product_tabs', 'zola_product_accordion', 'zola_product_hook', 'zola_product_nav', 'zola_product_related', 'zola_product_upsells', 'zola_product_wishlist', 'zola_wishlist_nav', 'zola_product_offers', 'zola_product_quick_view', 'zola_product_deal_price', 'zola_product_deal_tiers', 'zola_product_deals', 'zola_cart_deals', 'zola_free_shipping', 'zola_checkout_breadcrumbs', 'zola_product_filters' );
$unknown   = array_filter( $shop_tags, static fn( string $tag ): bool => ! zola_builder_get_element( $tag ) );
zola_check( 'shop elements: registered, so content keeps them', ! $unknown, implode( ', ', $unknown ) );
zola_check( 'shop elements: not offered in the panel without the shop', ! array_filter( $shop_tags, static fn( string $tag ): bool => ! empty( zola_builder_get_element( $tag )['listed'] ) ) );
$all = implode( '', array_map( static fn( string $tag ): string => '[' . $tag . ']' . ( ! empty( zola_builder_get_element( $tag )['container'] ) ? '[/' . $tag . ']' : '' ), $shop_tags ) );
zola_check( 'shop elements: nothing on the page without the shop', '' === trim( wp_strip_all_tags( $html( $all ) ) ), $html( $all ) );
$stored = $store( $all );
zola_check( 'shop elements: kept as they are when the page is saved', ! array_filter( $shop_tags, static fn( string $tag ): bool => ! str_contains( $stored, '[' . $tag . ']' ) ), $stored );
$out = zola_builder_render_preview( $tree( '[zola_product_title][zola_product_price]' ) );
zola_check( 'editor: the shop elements say they need the shop', 2 === substr_count( $out, 'Needs WooCommerce.' ), $out );
zola_check( 'estimated delivery and payment icons: offered without the shop too', ! empty( zola_builder_get_element( 'zola_estimated_delivery' )['listed'] ) && ! empty( zola_builder_get_element( 'zola_payment_icons' )['listed'] ) && str_contains( $html( '[zola_estimated_delivery][zola_payment_icons]' ), 'zola-el-payment-icons' ) );
zola_check( 'templates: no product or shop template without the shop', ! isset( zola_site_template_slots()['product'] ) && ! isset( zola_site_template_slots()['shop'] ) );
