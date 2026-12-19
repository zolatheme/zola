# Tests

Development only. Nothing here is loaded by the theme, and the files refuse to run over HTTP or against a site that is not on this computer.

```sh
cd tests
npm install          # once; also needs Google Chrome
npm run content      # builder content: parsing, cleaning, storing, rendering
npm run e2e          # the builder in a real browser (node e2e.mjs <name> runs one file)
npm run speed        # Lighthouse, mobile and desktop; fails below 95
npm test             # content + e2e
```

## Shop

WooCommerce is tested on a throwaway store, never on the local site:

```sh
sh shop/setup.sh             # once: copies the local WordPress, adds WooCommerce, SQLite and sample products
node shop/server.mjs         # serves it on http://127.0.0.1:8899 with gzip, like a production server
node shop.mjs                # mini cart, quick view, sale badges, the builder's product page template and shop lists, then the wishlist, quantity deals in the cart, free shipping, delivery dates, filters, checkout steps and payment icons (in another terminal)
php shop/elements.php        # the shop elements' markup, deal prices in the cart and the wishlist route, in the store's memory
node speed.mjs http://127.0.0.1:8899/shop/ http://127.0.0.1:8899/product/hoodie/
```

The store lives outside the web root, in `$SHOP_DIR` (default `zola-shop` in the temporary folder). `shop.mjs` sets up a product page template, gallery pictures, quantity deals on one product, a page of lists and a page of the other shop elements with `php shop/template.php on` and takes them away with `off` when it ends. On the local site, which has no shop, `content-shop.php` checks that the shop elements are kept in content, not offered and print nothing.

## Notes

The browser tests make a temporary user, page and image, and delete them again when they finish. Screenshots of failures go to `.output/`.

- Another browser: `npx playwright-core install webkit`, then `BROWSER=webkit npm run e2e` (or `firefox`).
- Watch it work: `HEADED=1 npm run e2e`.
- PHP and WordPress come from the local site this theme is installed in. Set `PHP=/path/to/php` to use another PHP.
- `fixture.php page <title> <content>` makes an extra published page for one check, and `fixture.php template <page> <file>` switches a test page to another template; both are deleted with the rest.
- `content-elements.php` checks the parts the builder draws itself that were once blocks: that the theme registers no blocks, the background picture and overlay, and the Icon Box, Testimonial, Counter and Call to Action — their markup and escaping, and that each one's stylesheet is queued where it is used and set to print inline. `e2e/02-elements.mjs` checks on the live page that those stylesheets are inline in the head and apply.
- Site styles have `content-styles.php` (who may see and save them, what is offered, cleaning and limits, keys outside the panel never written — the write to the theme mods is caught, so nothing is stored) and `e2e/16-site-styles.mjs` (the panel from the document menu, a color and a width shown on the page at once, a bad color refused, the changes kept while away, only what changed sent; the test user gets the administrator's panel from `fixture.php styles` and the save is answered by the test, never by the site).
- The product page layouts: `shop/elements.php` checks the four ready-made product pages (stored whole, the product shown, the details sticky); `shop.mjs` checks the Customizer layout on the shop's own product page (gallery on the right, the details sticky, one column on a phone — set by `shop/more.php`); `e2e/14-editor-ui.mjs` that the Product page group is offered only with the shop.
- Load more and infinite scroll have `content-load-more.php` (the setting, a list of one page, the last page, the script) and the end of `shop.mjs`: `shop/more.php on` gives the throwaway store two posts a page in a category of its own and eight more products, and `off` takes them away. The blog list loads with the button (focus, the count read out, pictures fetched late, the end), the shop as it is scrolled, to the last product.
- Live search has `content-live-search.php` (forms marked, the Search Form's own choice, never in the editor, off and products only through theme mod filters, and the route: only published posts without a password, plain titles, short, long and unknown values refused) and `e2e/15-live-search.mjs` (seven pages of its own: six results and a link to all, the words marked, the count read out, arrows, Escape, Enter on a result and on the box, nothing found, a click outside).
- The lightbox has `content-lightbox.php` (the links Image, Gallery and Video make for it, escaping, its files loaded only where used, the window and its labels) and `e2e/08-lightbox.mjs` (a gallery shown one picture after another with the arrows and the keyboard, Escape and the focus going back, a single picture, a video played in the window and stopped on close, a Ctrl/Cmd click left to the browser, the window on a phone, and no lightbox files on other pages). YouTube is never contacted: the test blocks it. `fixture.php images <count>` makes test pictures with alt text and captions for it; they are deleted with the rest.
- The icon set has `content-icons.php` (every icon is plain shapes, the license travels with them, the markup and escaping of `zola_icon()`, the `icon` option type, and the icons in Icon Box, Button, Team Member and the ready-made features section) and `e2e/09-icons.mjs` (the picker: built on first opening, search, choosing, Escape, **No icon** and undo, then the icons on the live page). `icons.py` rebuilds `inc/icons/set.php` from the `@tabler/icons` package; see its header.
- The second set of elements has `content-blocks.php` (every element sits in a group the panel shows and has an icon from the set; Flex, Grid, Card, Widget Area, Paragraph, List, Icon, Section Title, Message Box, Rating, Progress Bar, HTML, Video Button, Image Comparer, Marquee, Popover, State Switcher, Share Icons, Follow Icons and Age Gate: their markup, escaping, unsafe links dropped, what the HTML element keeps for whom, and how each shows in the editor) and `e2e/10-blocks.mjs` (on a live page: the popover opened and closed with its button and Escape, the switcher with a click and the arrow keys, the comparer with the keyboard and a click, the marquee's hidden copy and pause button, the copy-link button; the Age Gate in a browser that has not answered: Escape, no, yes and the answer remembered; and the HTML element's code box in the editor). The shared test browser answers the Age Gate before every page, because `e2e/02-elements.mjs` puts every element, the gate included, on one page.
- Banner, Banner Grid, Lottie, Instagram and Cookie Notice have `content-media.php` (markup, escaping, unsafe links and lengths dropped, picture sizes in a grid, the Lottie upload check, Instagram with made-up answers — nothing is asked of Instagram — and the Cookie Notice stepping in for the theme's) and `e2e/12-media.mjs` (on a live page: the banner's link and the button above it, the grid on a desktop and a phone, the Lottie player fetched only near the screen and its pause button, the cookie box and panel sharing one remembered choice; the test animation is `tests/assets/lottie-test.json`).
- The editor's own screen has `e2e/14-editor-ui.mjs`: Add block and Add to … (and the panel saying where things go), the element search, ready-made sections named in the layers, the options and the way back, the name tag on the page, renaming a layer (stored, never printed), copy and paste with the keyboard, the dot on a screen size, the document menu, hiding the side panel and the mark of an element with display conditions (stored, and left out of the page for a signed-in visitor when it is for visitors only). `content-conditions.php` checks the conditions themselves: signed in or not, a role, dates, a container taking its children with it, the editor showing everything and the filter. `content-navigation.php` also checks the post a template is shown with and the document menu's lists.
- The header and navigation elements have `content-navigation.php` (it makes a menu, pages, a post and a Block of its own and deletes them: the menu as a tree, dropdowns, panels and their buttons, escaping, how each shows in the editor, the breadcrumbs as a string, and the site templates — chosen through filters, never stored — with the hidden H1 and the post the builder shows while a single template is edited) and `e2e/13-navigation.mjs` (a menu from `fixture.php menu`: dropdowns with the mouse and the keyboard, the search and side panels opened and closed with Escape and their buttons, the menu button and accordion on a phone, tap targets, and a new Header in the editor).
- The loops have `content-dynamic.php` (it makes three posts, a category and an author of its own and deletes them: the Repeater's lines, fields as text and lines kept through saving; the Posts Query's order, skip, page numbers, canonical address and fallbacks; every dynamic element's markup inside a loop and outside it, the Post Content element never printing itself; the Terms Query; only the first item marked in the editor) and `e2e/11-dynamic.mjs` (two test posts from `fixture.php post`: the lists on a live page, columns on a desktop and a phone, the read-more link's name; in the editor a new Repeater and Posts Query, the list's box of lines and what is saved).
- `content.php` also checks that a block made elsewhere keeps its settings exactly as written when the builder saves the page around it.
- What search engines and speed tests look at has its own checks: `content-seo.php` (plain text, excerpts, the hidden main heading, canonical list pages, share tags, picture sizes, link text of ready-made sections, and for the whole theme: list descriptions and canonical addresses, post card sizes and heading levels, page titles turned off and the front page) and `e2e/07-seo.mjs` (the editor's heading note, tap-sized slider dots, the hotspot pulse, share tags and main headings on live pages).
- With Rank Math installed, `content-seo.php` also renders a page's head with Rank Math working through `seo-plugin-head.php`, in a process of its own (it defines `RANK_MATH_REGISTRATION_SKIP` there only), so the checks hold whether or not its setup wizard was finished on the site, and change no setting.
- Browser checks find interface text with `t( 'English text' )` from `lib.mjs`, which returns it in the site's language, so they pass on a Thai site.

## Translations

`php translations.php` builds `languages/<locale>.mo`, `<locale>.l10n.php` and the JSON files for the theme's scripts from each `languages/<locale>.po` (add a locale, such as `th`, to build one). See CLAUDE.md for refreshing the `.po` from the template.

- Nothing here sends email: content checks catch it with `pre_wp_mail`, and the browser checks of the Contact Form send only what the server refuses before mailing, or a form that keeps its messages in the dashboard only. Every message kept that way is deleted afterwards (`content-form.php` itself; `fixture.php delete` for the browser's, sent from `zola-test@example.invalid`), and `fixture.php forget-sends` lifts the limit of five messages per visitor so runs can follow each other.
