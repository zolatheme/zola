=== Zola ===
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A fast multipurpose theme with its own live drag-and-drop page builder, built for WooCommerce.

== Description ==

Zola is a multipurpose WordPress theme with its own page builder, Zola Builder. You lay a page out on the page itself: drag elements in, type on the page, and see every change as visitors will. No page builder plugin is needed.

* Zola Builder: more than 125 elements (layout, content, media, interactive, header and navigation, dynamic content and shop), ready-made sections, saved items, separate desktop, tablet and phone values, display conditions, animations and undo.
* Starter sites: a business, studio, blog or shop site added in one step, and removed again just as easily.
* Header Builder in the Customizer, a header of its own for each page (solid, or over the first section), mega menus and popups.
* Site templates made in the builder: header, single posts, blog and archives, search results, the 404 page, product pages and the shop.
* WooCommerce: the product, shop, cart, checkout, thank-you and account pages laid out in the builder; swatches, a wishlist, quantity deals, a free shipping bar, filters that work without reloading, a sticky Add to cart bar, quick view and catalog mode.
* Contact forms with fields of your own; messages kept in the dashboard and downloaded as a CSV file.
* Speed and search engines: one small render-blocking stylesheet, scripts only where they are used, and 95 to 100 in every Lighthouse category on the pages tested. Works with Rank Math and Polylang.
* Translated into Thai; a zola.pot file is included for other languages.

== Installation ==

1. In the dashboard, go to Appearance > Themes > Add New Theme > Upload Theme and choose the Zola zip file.
2. Activate Zola, or a child theme of it if you plan to change its files.
3. Open Zola > Starter sites to add a ready-made site, or open any page and choose "Edit with Zola Builder".
4. For a shop, install WooCommerce. Then open its Cart, Checkout and My account pages in Zola Builder, add a layout from Sections > Cart page, Checkout page or Account page, and remove WooCommerce's own block from the page. Turn on at least one payment method in WooCommerce > Settings > Payments.

== Frequently Asked Questions ==

= Do I need a page builder plugin? =

No. Zola Builder is part of the theme. Pages it makes are stored as shortcodes, so they still display if the builder screen is never opened.

= Does Zola work without WooCommerce? =

Yes. The shop elements show greyed out in the builder until WooCommerce is turned on.

= Which PHP version does Zola need? =

PHP 8.2 or later. Zola > System Status shows the versions your site runs.

= How do I update Zola? =

Download the new zip, then go to Appearance > Themes > Add New Theme > Upload Theme, choose it and click "Replace active with uploaded". Your settings, menus and pages stay as they are, because they live in the database. Changes made to the theme's own files are replaced, so make them in a child theme instead.

= The block editor stops with "Allowed memory size exhausted" =

With WooCommerce on, the block editor needs more than 128 MB of PHP memory. Ask your host to raise memory_limit to 256M, or add define( 'WP_MAX_MEMORY_LIMIT', '256M' ); to wp-config.php if your host allows it.

= Can I translate Zola? =

Yes. Thai is included. Translate languages/zola.pot with a tool such as Poedit or Loco Translate.

= Does Zola send my visitors' data anywhere? =

Only for the features you turn on: Google Fonts when a Google font is chosen, Google Maps or YouTube and Vimeo after a visitor clicks the map or the video cover, and Instagram when its element is used (fetched by your server, not the visitor's browser). The wishlist lives in the visitor's browser, and form messages stay on your site.

== Changelog ==

= 1.0.0 - 2026-12-20 =
* First release.
* Zola Builder: live drag-and-drop editing with more than 125 elements, ready-made sections, saved items, per-device values, display conditions, animations, site styles, undo and redo.
* Site templates made in the builder, Header Builder, a header for each page, mega menus, popups and starter sites.
* WooCommerce: product, shop, cart, checkout, thank-you and account pages laid out in the builder; swatches, wishlist, quantity deals, free shipping bar, filters without reloading, sticky Add to cart bar, quick view and catalog mode.
* Contact forms with custom fields, messages in the dashboard and a CSV download.
* Live search, Load more and infinite scroll, lightbox, cookie notice, maintenance and coming-soon modes.
* Rank Math and Polylang support; complete Thai translation.

== Copyright ==

Zola WordPress Theme, Copyright 2026 Zairosoft.
Zola is distributed under the terms of the GNU General Public License, version 3 or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

== Resources ==

* Tabler Icons, Copyright 2020-2026 Paweł Kuna, MIT License, https://tabler.io/icons (inc/icons/, license in inc/icons/LICENSE.txt)
* lottie-web 5.13.0, Copyright 2015 Bodymovin, MIT License, https://github.com/airbnb/lottie-web (assets/js/vendor/lottie/, license in LICENSE.md beside it)
* Pictures in assets/img/, Copyright 2026 Zairosoft, GPLv3 or later.
