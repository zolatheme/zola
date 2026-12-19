<?php
/**
 * Loads the theme's code, grouped by job:
 *
 * - admin/         dashboard screens, the Customizer, the Site Builder and starter sites
 * - extensions/    optional front-end features (cookie notice, lightbox, live search, load more, popups)
 * - icons/         the icon set elements draw from (Tabler Icons, MIT)
 * - integrations/  support for plugins (language and SEO plugins)
 * - structure/     what templates print: head tags, header, mega menus, posts, breadcrumbs
 * - blocks/        the block editor's palette, saved Blocks and the footer block
 * - builder/       Zola Builder: the element engine, the elements and the editor
 * - woocommerce/   shop support, loaded only with WooCommerce
 * - functions/     theme setup, fonts, the Customizer's CSS, front-end assets and Advanced (code, maintenance)
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ZOLA_DIR . '/inc/admin/customizer/customizer.php';
require_once ZOLA_DIR . '/inc/extensions/cookie-consent/cookie-consent.php';
require_once ZOLA_DIR . '/inc/extensions/lightbox/lightbox.php';
require_once ZOLA_DIR . '/inc/extensions/live-search/live-search.php';
require_once ZOLA_DIR . '/inc/extensions/load-more/load-more.php';
require_once ZOLA_DIR . '/inc/extensions/popups/popups.php';
require_once ZOLA_DIR . '/inc/icons/icons.php';
require_once ZOLA_DIR . '/inc/integrations/multi-language/multi-language.php';
require_once ZOLA_DIR . '/inc/structure/header.php';
require_once ZOLA_DIR . '/inc/structure/page-header.php';
require_once ZOLA_DIR . '/inc/structure/mega-menu.php';
require_once ZOLA_DIR . '/inc/structure/posts.php';
require_once ZOLA_DIR . '/inc/structure/breadcrumbs.php';
require_once ZOLA_DIR . '/inc/admin/site-builder.php';
require_once ZOLA_DIR . '/inc/admin/starter-sites.php';
require_once ZOLA_DIR . '/inc/admin/admin.php';
require_once ZOLA_DIR . '/inc/blocks/blocks.php';
require_once ZOLA_DIR . '/inc/builder/builder.php';
require_once ZOLA_DIR . '/inc/structure/head.php';
require_once ZOLA_DIR . '/inc/integrations/seo-plugins/seo-plugins.php';
if ( class_exists( 'WooCommerce' ) ) {
	require_once ZOLA_DIR . '/inc/woocommerce/woocommerce.php';
	require_once ZOLA_DIR . '/inc/woocommerce/deals.php';
	require_once ZOLA_DIR . '/inc/woocommerce/wishlist.php';
	require_once ZOLA_DIR . '/inc/woocommerce/swatches.php';
	require_once ZOLA_DIR . '/inc/woocommerce/sticky-cart.php';
	require_once ZOLA_DIR . '/inc/woocommerce/filters.php';
	require_once ZOLA_DIR . '/inc/woocommerce/catalog.php';
}
require_once ZOLA_DIR . '/inc/functions/setup.php';
require_once ZOLA_DIR . '/inc/functions/fonts.php';
require_once ZOLA_DIR . '/inc/functions/custom-css.php';
require_once ZOLA_DIR . '/inc/functions/assets.php';
require_once ZOLA_DIR . '/inc/functions/advanced.php';
