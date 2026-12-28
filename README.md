# Zola theme for wordpress

A fast multipurpose WordPress theme with its own live drag-and-drop page builder, built for WooCommerce.

![Zola: the Zola Builder panel beside a shop page, with Lighthouse scores of 100](screenshot.jpg "Zola")

## What It Includes

**Zola Builder**: a page builder inside the theme. Lay a page out on the page itself: drag elements in, type on the page, and see every change as visitors will. No page builder plugin needed.

- more than 130 elements in seven groups: layout, content, media, interactive, header and navigation, dynamic content and shop
- a library of 110 designs in your colors and fonts: sections, headers, footers, mega menus, popups, cookie notices and shop pages
- more than 3,400 icons, and SVG files or pictures of your own beside them
- separate desktop, tablet and phone values, and hiding per device
- display conditions joined with and/or: signed in or not, a role, start and end dates, a language, and the product shown (stock, price, discount, category)
- Synced Blocks: change a part once and it changes on every page that shows it
- sliders that slide or fade, sideways or up, from any list of posts, products or pictures
- animations on scroll, one after another or tied to the scrolling, parallax, and elements laid over others
- hover looks, gradients, background videos and patterns
- site styles: colors, fonts, buttons, form fields, layout and CSS for the whole site, shown on the page as they change, and the values each element starts from
- dark mode, with a dark value for each color
- undo and redo, keyboard shortcuts, copy and paste between pages
- pages stored as readable block markup with real HTML inside, so their words stay on the page even without the theme

**Site building**

- Header Builder in the Customizer, and a header for each page (solid, or over the first section)
- site templates made in the builder: header, footer, single posts, blog and archives, search results, the 404 page, product pages and the shop, for everything or for one category or item
- new pages created, published and set as the homepage without leaving the builder
- a setup in four steps for a new site: name, logo and colors, the features it uses, the first pages, and a list of what is left to do
- one Settings screen that turns features on and off
- headers and footers made in the builder, menus with tags, icons and mega menus, and popups
- starter sites (business, studio, shop, café, app or blog): seen with your logo and colors first, added in one step, and removed again if you change your mind
- saved items and saved Blocks to use again
- live search, Load more and infinite scroll, lightbox, a cookie notice and an age gate for the whole site, maintenance and coming-soon modes (with a secret link for clients)
- forms with fields of your own, for contact, bookings, price requests or a newsletter: fields that wait for an answer, a page or an email of thanks after sending; messages kept in the dashboard for as long as you say and downloaded as CSV
- AI apps such as Claude or ChatGPT can build and change the site when you ask them to, over the Model Context Protocol: off until you turn it on, only looking until you allow more

**WooCommerce**

- product, shop, cart, checkout, thank-you and account pages laid out in the builder, with ready-made layouts
- discounts without a coupon, in **Zola > Shop rules**: sales by date or weekday, prices by quantity, buy some and get some free or for less, and free gifts, with examples in your own prices before you save
- how many of a product can be ordered, delivery dates from your working days and holidays, and badges with your own words
- a cart that opens at the side, and a quick view you can design in the builder
- swatches, wishlist, free shipping bar, filters that work without reloading, sticky Add to cart bar and catalog mode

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
3. Go through **Zola > Setup** (it opens by itself on a new site), add a whole site in **Zola > Starter sites**, or open any page and choose **Edit with Zola Builder**.
4. For a shop, install WooCommerce, open its Cart, Checkout and My account pages in Zola Builder, add a layout from **Sections**, and turn on at least one payment method.

From the repository:

    cd wp-content/themes
    git clone https://github.com/zolatheme/zola.git
    git clone https://github.com/zolatheme/zola-child.git

Then activate **Zola Child**. Settings and content live in the database and media in `wp-content/uploads`, so a clone gives the code, not a site's content.

## Connecting an AI App

1. Turn it on in **Zola > AI** and copy the address shown there.
2. In the app, add a connector (MCP server) with that address. For Claude Code: `claude mcp add --transport http zola <address>`.
3. The app opens your site: sign in, choose whether it may only look or also make changes, and let it in.

The site has to be on HTTPS and reachable from the internet; an app on the same computer can also use a local site. The app works as you and never gets your password, code or tokens. What each app may do, what it did last and a button to disconnect it are in **Zola > AI**.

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
