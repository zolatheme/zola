<?php
/**
 * Loads the theme's code, grouped by job:
 *
 * - admin/         dashboard screens, the Customizer, the Site Builder and starter sites
 * - extensions/    optional front-end features (cookie notice, lightbox, live search, load more, popups, AI apps)
 * - icons/         the icon set elements draw from (Tabler Icons, MIT)
 * - integrations/  support for plugins (language and SEO plugins)
 * - structure/     what templates print: head tags, header, mega menus, posts, breadcrumbs
 * - blocks/        the block editor's palette, saved Blocks and the footer block
 * - builder/       Zola Builder: the element engine, the elements and the editor
 * - woocommerce/   shop support, loaded only with WooCommerce
 * - functions/     theme setup, fonts, colors and dark mode, site styles, front-end assets and Advanced (code, maintenance)
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ZOLA_DIR . '/inc/admin/customizer/customizer.php';
require_once ZOLA_DIR . '/inc/admin/customizer/live.php';
require_once ZOLA_DIR . '/inc/extensions/cookie-consent/cookie-consent.php';
require_once ZOLA_DIR . '/inc/extensions/lightbox/lightbox.php';
require_once ZOLA_DIR . '/inc/extensions/live-search/live-search.php';
require_once ZOLA_DIR . '/inc/extensions/load-more/load-more.php';
require_once ZOLA_DIR . '/inc/extensions/popups/popups.php';
require_once ZOLA_DIR . '/inc/extensions/notices/notices.php';
require_once ZOLA_DIR . '/inc/extensions/ai/ai.php';
require_once ZOLA_DIR . '/inc/extensions/ai/connections.php';
require_once ZOLA_DIR . '/inc/extensions/ai/oauth.php';
require_once ZOLA_DIR . '/inc/icons/icons.php';
require_once ZOLA_DIR . '/inc/icons/own.php';
require_once ZOLA_DIR . '/inc/integrations/multi-language/multi-language.php';
require_once ZOLA_DIR . '/inc/structure/header.php';
require_once ZOLA_DIR . '/inc/structure/page-header.php';
require_once ZOLA_DIR . '/inc/structure/menu-items.php';
require_once ZOLA_DIR . '/inc/structure/posts.php';
require_once ZOLA_DIR . '/inc/structure/breadcrumbs.php';
require_once ZOLA_DIR . '/inc/admin/site-builder.php';
require_once ZOLA_DIR . '/inc/admin/starter-sites/starter-sites.php';
require_once ZOLA_DIR . '/inc/admin/starter-sites/preview.php';
require_once ZOLA_DIR . '/inc/admin/starter-sites/screen.php';
require_once ZOLA_DIR . '/inc/admin/settings.php';
require_once ZOLA_DIR . '/inc/admin/setup.php';
require_once ZOLA_DIR . '/inc/admin/ai.php';
require_once ZOLA_DIR . '/inc/admin/admin.php';
require_once ZOLA_DIR . '/inc/blocks/blocks.php';
require_once ZOLA_DIR . '/inc/builder/builder.php';
require_once ZOLA_DIR . '/inc/structure/head.php';
require_once ZOLA_DIR . '/inc/integrations/seo-plugins/seo-plugins.php';
if ( class_exists( 'WooCommerce' ) ) {
	require_once ZOLA_DIR . '/inc/woocommerce/woocommerce.php';
	require_once ZOLA_DIR . '/inc/woocommerce/rules.php';
	require_once ZOLA_DIR . '/inc/woocommerce/deals.php';
	require_once ZOLA_DIR . '/inc/woocommerce/quantities.php';
	require_once ZOLA_DIR . '/inc/woocommerce/delivery.php';
	require_once ZOLA_DIR . '/inc/woocommerce/badges.php';
	require_once ZOLA_DIR . '/inc/woocommerce/quick-view.php';
	require_once ZOLA_DIR . '/inc/woocommerce/side-cart.php';
	require_once ZOLA_DIR . '/inc/woocommerce/wishlist.php';
	require_once ZOLA_DIR . '/inc/woocommerce/swatches.php';
	require_once ZOLA_DIR . '/inc/woocommerce/sticky-cart.php';
	require_once ZOLA_DIR . '/inc/woocommerce/filters.php';
	require_once ZOLA_DIR . '/inc/woocommerce/catalog.php';
	require_once ZOLA_DIR . '/inc/admin/shop-rules.php';
}
require_once ZOLA_DIR . '/inc/functions/setup.php';
require_once ZOLA_DIR . '/inc/functions/fonts.php';
require_once ZOLA_DIR . '/inc/functions/palette.php';
require_once ZOLA_DIR . '/inc/functions/site-styles.php';
require_once ZOLA_DIR . '/inc/functions/custom-css.php';
require_once ZOLA_DIR . '/inc/functions/assets.php';
require_once ZOLA_DIR . '/inc/functions/advanced.php';
