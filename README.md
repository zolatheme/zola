# Zola theme for wordpress

A fast multipurpose WordPress theme with its own live drag-and-drop page builder, built for WooCommerce.

![Zola: the Zola Builder panel beside a shop page, with Lighthouse scores of 100](screenshot.jpg "Zola")

## What It Includes

**Zola Builder**: a page builder inside the theme. Lay a page out on the page itself: drag elements in, type on the page, and see every change as visitors will. No page builder plugin needed.

- more than 125 elements in seven groups: layout, content, media, interactive, header and navigation, dynamic content and shop
- ready-made sections, saved items and saved Blocks
- separate desktop, tablet and phone values, and hiding per device
- display conditions: signed in or not, a role, start and end dates, a language
- animations on scroll, global colors and site styles
- undo and redo, keyboard shortcuts, copy and paste between pages
- pages stored as readable block markup with real HTML inside, so their words stay on the page even without the theme

**Site building**

- Header Builder in the Customizer, and a header for each page (solid, or over the first section)
- site templates made in the builder: header, single posts, blog and archives, search results, the 404 page, product pages and the shop
- mega menus, popups and starter sites (a business, studio, blog or shop site in one step)
- live search, Load more and infinite scroll, lightbox, cookie notice, maintenance and coming-soon modes
- contact forms with fields of your own; messages kept in the dashboard and downloaded as CSV

**WooCommerce**

- product, shop, cart, checkout, thank-you and account pages laid out in the builder, with ready-made layouts
- swatches, wishlist, quantity deals, free shipping bar and estimated delivery
- filters that work without reloading, sticky Add to cart bar, quick view and catalog mode

**Speed and search engines**

- one small render-blocking stylesheet, and scripts only on the pages that use them
- 95 to 100 in every Lighthouse category on the pages tested, phone and desktop
- works with Rank Math and Polylang
- translated into Thai; `languages/zola.pot` for other languages

The full list is in [FEATURES.md](FEATURES.md), and what changed in each version in [changes.txt](changes.txt).

## Technology

- WordPress classic PHP theme, no build step
- PHP 8.2+ with type declarations
- plain JavaScript and CSS, shipped as they are
- Tabler Icons (MIT) and lottie-web (MIT)

## Requirements

- WordPress 6.8 or later
- PHP 8.2 or later (tested on 8.2 and 8.4)
- 256 MB PHP memory when WooCommerce is on
- WooCommerce optional: the shop elements stay greyed out until it is turned on

## Installation

From a zip:

1. In the dashboard, go to **Appearance > Themes > Add New Theme > Upload Theme** and choose the Zola zip file.
2. Activate Zola, or a child theme of it if you plan to change its files.
3. Open **Zola > Starter sites** to add a ready-made site, or open any page and choose **Edit with Zola Builder**.
4. For a shop, install WooCommerce, open its Cart, Checkout and My account pages in Zola Builder, add a layout from **Sections**, and turn on at least one payment method.

From the repository:

    cd wp-content/themes
    git clone https://github.com/zolatheme/zola.git
    git clone https://github.com/zolatheme/zola-child.git

Then activate **Zola Child**. Settings and content live in the database and media in `wp-content/uploads`, so a clone gives the code, not a site's content.

## Updating

Download the new zip, go to **Appearance > Themes > Add New Theme > Upload Theme** and click **Replace active with uploaded**. Settings, menus and pages stay as they are. Changes to the theme's own files are replaced, so make them in a child theme.

## Development Commands

Check every PHP file for syntax errors:

    find . -name '*.php' -not -path './.git/*' -exec php -l {} \;

Code conventions, file layout and the builder's code map are in [CLAUDE.md](CLAUDE.md); progress and the roadmap in [STATUS.md](STATUS.md).

## Releasing a Version

Zola is sold directly as a zip, with no license key or automatic update system in this version.

1. Raise the version in `style.css` (`Version:`) and `functions.php` (`ZOLA_VERSION`).
2. Add the changes to [changes.txt](changes.txt), newest first.
3. Commit and merge into `main`.
4. Build the zip from `main`:

       git archive main --prefix=zola/ -o zola-1.0.1.zip

   The folder inside must be `zola`, so customers' settings carry over. `.gitattributes` keeps the developer notes out.

## Credits

- [Tabler Icons](https://tabler.io/icons), MIT License (`inc/icons/`)
- [lottie-web](https://github.com/airbnb/lottie-web) 5.13.0, MIT License (`assets/js/vendor/lottie/`)
- Photos in `screenshot.jpg` from [Unsplash](https://unsplash.com) (Unsplash License): Alejandro Escamilla, Shyamanta Baruah and Luke Chesser
- Logo and pictures in `assets/img/`, Copyright 2026 Zairosoft

## Get in Touch

- 📧 Email: [zairosoft@outlook.com](mailto:zairosoft@outlook.com)
- 💼 LinkedIn: [linkedin.com/in/zairosoft](https://www.linkedin.com/in/zairosoft)
- 🌐 Website: [zairosoft.com](https://www.zairosoft.com)

## License

GNU General Public License v3 or later. See [LICENSE](LICENSE).
