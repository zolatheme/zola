# Zola

A multipurpose WordPress theme with a Header Builder for managing a single main header. Page and post content is built with the WordPress block editor — no external page builder plugin is required, and no sample "agency" pages are hard-coded into PHP. Pages can also be built visually with **Zola Builder**, the theme's own live drag-and-drop front-end editor (progress: [STATUS.md](STATUS.md)).

## Version and requirements

- Theme version: **1.0.0** (in development)
- WordPress: **6.8 or later**
- PHP: **8.4 or later**; compatible with PHP 8.5 along the current WordPress line
- No page builder plugin required

The code uses PHP 8 type declarations, validates data types before building CSS/HTML, sanitizes values on input, and escapes on output. Dashboard save actions check capability and nonce before changing any value.

`assets/css/theme.css` holds only the shared structure and base styles used across the theme — accessibility, header/footer, blog, responsive, and reduced motion. Shop styles are in `assets/css/woocommerce.css`, loaded only when WooCommerce is active. When you start building a demo, add demo-specific CSS in a separate file; do not mix demo-only styles into this shared file.

## Getting started

1. Open **Zola** in the admin menu and click **Create a homepage**. The theme creates a draft Home page and opens it in the block editor.
2. Add your content with WordPress blocks, then publish the page.
3. Set it as the front page at **Settings → Reading → A static page**.
4. Set your logo and menus at **Appearance → Customize → Site Identity / Menus**.

When WordPress shows the posts index instead of a static page, the admin bar shows a **Set up homepage** link that takes you to the Zola page to begin setup.

## Header, Footer and Site Builder

- Build and arrange a single main header for Desktop and Mobile/Tablet at **Zola → Header Builder**, or at **Appearance → Customize → Header → Presets / Header Main**.
- **Zola → Site Builder** collects shortcuts to the Header Builder and the Footer settings.
- Edit the logo, menu, CTA button, announcement bar, and the sticky/transparent options of the Header Builder from the Customizer; create menu items at **Appearance → Menus**.
- Or design the header — and single posts, the blog and archives, search results or the page-not-found page — as a saved Block in **Zola Builder** (Appearance → Blocks → Edit with Zola Builder) with the Header and navigation elements (Header, Site Logo, Navigation, Off-Canvas Menu, Search, Language Switcher, Account, Mini-Cart …), then choose it at **Appearance → Customize → Site templates**. Nothing chosen keeps the theme's own. With WooCommerce active, the product page and the shop's lists can be designed the same way, with the shop elements (Products Query, Product Gallery, Product Price, Add to Cart, Buy Now, Product Tabs …).
- **Zola Full Width** keeps the theme's Header/Footer; **Zola Canvas** hides both.

## Customizer sections

At **Appearance → Customize** you'll find Header, Style, Blog, Layout, Footer, Pages, Portfolio and Share sections. Menus, Widgets, Homepage Settings and Additional CSS use the standard WordPress panels:

- **Header / Footer:** The Header Builder manages a single main header with separate Desktop/Mobile layouts; set the copyright, footer menu, and back-to-top for the Footer in the Customizer.
- **Style / Layout:** Colors, fonts, button corners, site width, article width, and breadcrumbs (off by default; when Yoast SEO or Rank Math makes breadcrumbs, theirs are used).
- **Site Identity:** besides the logo, **Show the logo in black on light headers** keeps a white logo visible on a white header.
- **WooCommerce:** Product columns and products per page, the cart contents shown when pointing at the header cart, the quick view button, and the sale badge (a discount such as -20%, or the word “Sale!”).
- **Blog:** Grid/List/Cover, 2–4 columns, date/category/excerpt, sidebar, and excerpt word count.
- **Pages:** Show/hide the title block and edit label text on pages that use the standard template.
- **Portfolio:** Archive layout and columns for a `portfolio` or `project` post type registered by a plugin.
- **Share:** Enable/disable Facebook, X, LinkedIn, and Copy link on articles.
- **Widgets:** The Blog sidebar area appears when it has widgets and the sidebar option is enabled in the Blog section.

## Multilingual and theme translation

- The theme uses the text domain `zola` and ships a translation template, `languages/zola.pot`, and a complete **Thai** translation (`languages/th.po`). A translation saved by Loco Translate or downloaded from WordPress.org is loaded first and wins; any string it leaves out still comes from the theme's file. After editing a `.po` in the theme, rebuild the files WordPress loads with `php tests/translations.php`. Use **Loco Translate → Themes → Zola** to create/edit translations of the strings written in the theme files, and save the language files in Loco's Custom location so they are not overwritten when the theme updates.
- When Polylang is installed, add languages at **Languages** and create/link translations of pages, posts, and menus as needed; the mobile language menu appears when you add the Languages module in the Header Builder.
- Text entered in the Customizer — CTA, copyright, header HTML, Cookie Consent text, and various labels — is registered under **Languages → Translations** in the **Zola Theme** group when Polylang is active.
- When Zola Child is active, parent-theme string translations still use the text domain `zola` and Zola's existing language files; in Loco Translate, Zola and Zola Child appear separately by text domain. If you add new strings in the child, translate them in Zola Child under the `zola-child` domain.
- Loco Translate handles the theme's in-code strings, while Polylang handles per-language content and the strings set through the Customizer; Polylang translations for Customizer strings are not replaced by what Loco translates.

## Zola Builder

Build pages by dragging elements onto a live preview. Open it with **Edit with Zola Builder** in the admin bar, or **Zola Builder** under a page or post in its list. Use the **Zola Full Width** template so sections can span the whole screen.

- **The screen:** the menu at the top left (the page's name) opens any page, post, saved Block or part of the site (header, footer, single post …) in the builder; the gear beside it holds the page template, reloading the preview, viewing the page and the way back to WordPress. The side panel lists the page's elements as layers; select one (there or on the page) to see its options, and **← Layers** to go back. Name an element in the list (the pencil, or F2) so a long page is easy to find your way in; ready-made sections come named. The screen sizes sit in the middle of the top bar, with a dot on a size where the selected element has values of its own. A single post or product template is shown with a post or product you pick under **Preview:**. Copy an element with Ctrl+C (⌘C) and paste it with Ctrl+V, here or on another page.
- **Add:** press **Add** in the top bar, or **Add block** under the layers or **Add to …** inside a container, then click an element or a section, or drag it onto the page. A click puts it inside the selected element when that can hold it, otherwise after it; from **Add block** or **Add to …** it goes at the end of that place. Elements are grouped as Layout (Section, Row, Column, Flex, Grid, Card, Gap, Divider, Widget Area, Repeater), Content (Heading, Paragraph, Rich Text, List, Button, Icon, Icon Box, Section Title, Message Box, Testimonial, Rating, Progress Bar, Counter, Call to Action, HTML, Price Table, Team Member, Form), Media (Image, Banner, Banner Grid, Gallery, Slider, Video, Video Button, Image Comparer, Marquee, Lottie, Instagram, Map, Hotspot Image), Interactive (Accordion, Tabs, Countdown, Popover, State Switcher, Share Icons, Follow Icons, Age Gate, Cookie Notice), Dynamic content (Posts, Posts Query, Terms Query, Post Title, Post Excerpt, Post Date, Post Date Badge, Post Author, Post Terms, Post Read More, Post Content) and Shop (Products). Rows can be nested inside columns.
- **Flex, Grid and Card:** Flex lines up what it holds in a row or a column, spread or centred, with a gap, wrapping when there is no room; each of these can differ per screen size. Grid puts what it holds in equal columns (one on a phone unless you say otherwise). Card is a box with a background, padding, rounded corners and a shadow, and can link as a whole; the link is named after the card's heading for screen readers.
- **Widget Area:** shows one of two **Page widgets** areas, filled under **Appearance → Widgets**.
- **List, Icon, Section Title, Message Box, Rating, Progress Bar:** a list with an icon of your choice before each line (each line can have its own icon and link); one icon on its own, on a circle or square if you like; a heading with a line beside or under it and a link that says where it leads; a box for information, success, a warning or a problem; stars filled to a score (halves too); and a bar that fills to a percentage as it scrolls into view.
- **HTML:** code of your own, kept as typed for people allowed to post any HTML (administrators and editors on a single site), and cleaned the way WordPress cleans posts for anyone else. Scripts run on the page, not in the editor.
- **Video Button:** a round play button (with a gentle ring around it) that plays a YouTube or Vimeo video in the lightbox. Nothing is asked of either site until it is pressed.
- **Image Comparer:** two pictures of the same thing, before and after, with a slider between them that also works with the arrow keys.
- **Marquee:** a line of words, pictures, logos, icons, buttons or ratings that scrolls by on its own. It pauses under the mouse and with its own pause button, stands still for visitors who ask for less motion, and stands still in the editor so you can pick what is in it.
- **Popover:** a button that opens a small panel over the page, such as a size guide. It closes with Escape, a click outside or its close button. In the editor the panel shows under its button.
- **State Switcher:** a row of choices such as Monthly / Yearly that swaps what shows below it, with no script. Add up to six states; the editor shows them all.
- **Share Icons and Follow Icons:** buttons that share the page on Facebook, X, LINE, LinkedIn, WhatsApp, Telegram, Pinterest or by email, or copy its link; and links to your pages on 17 networks, an email address (hidden from address harvesters) and a website. Round, square or plain, in one colour or each brand's own, with or without names.
- **Age Gate:** asks visitors to confirm their age in a window over the page and remembers a yes for the days you set (in the visitor's own browser, no cookie). No can lead to an address you choose or show a short message. Search engines and visitors without JavaScript see the page.
- **Contact Form:** name and email are always asked; the message box can be required, optional or left out. Add more questions with **Add: Form Field** in the form's options: short or long text, email, phone, web address, number, date, a drop-down list, one or several of a set of choices, or a single tick box, each full or half width and required or not. Messages go by email to the address set on the element (or the site's admin email), to **Messages** in the dashboard, or both, which is the default. The address never appears in the page. A hidden field, a short wait and a limit of five messages per visitor in ten minutes keep most robots out, and the form also works with JavaScript turned off. Check that your site can send email (an SMTP plugin is a good idea); a message kept in the dashboard is not lost when it cannot. Developers can keep messages elsewhere with the `zola_form_send_email` filter and the `zola_form_sent` action.
- **Messages:** editors and administrators read what the forms received under **Messages** in the dashboard, where new ones are counted until they are opened. Each shows every answer, the page it came from, a **Reply by email** button and whether the email copy went out. WordPress' **Export Personal Data** and **Erase Personal Data** tools include them, found by the sender's email address.
- **Icon Box, Testimonial, Counter and Call to Action:** an icon or picture with a heading and text, with the icon on top, left or right and an optional circle behind it; a customer review with 0–5 stars, a name, a role and a photo, optionally as a card; a large number with text before and after it and a label, which counts up as it scrolls into view (and simply shows on a device set to reduce motion); and a strip with a heading, text and up to two buttons, beside the text or below it. Each brings a small stylesheet of its own, printed inside the page only where it is used.
- **Hotspot Image:** drag a point on the picture to move it, double-click the picture to add a point there, or move the chosen point with the arrow keys (Shift for bigger steps). While editing, only the chosen point shows its card.
- **Map and Video:** nothing is loaded from Google, YouTube or Vimeo until the visitor clicks, which keeps pages fast and avoids tracking before consent.
- **Product page layouts:** in **Customizer > WooCommerce**, choose how the shop's own product page is laid out — the gallery on the left, on the right, larger, or above the details — and whether the details stay in view beside a long gallery. Phones always get one column. For a page built in Zola Builder, the **Sections** tab has four ready-made product pages under **Product page** (gallery beside the details, details beside the gallery, a large gallery with questions below, and a centered single column): add one to the Block chosen as the product page template in Customizer > Site templates. A Column can also **stay in view while the row scrolls** on wide screens.
- **Load more and infinite scroll:** in **Customizer > Blog** (the blog, archives and search results) and **Customizer > WooCommerce** (the shop and its categories and tags), choose how visitors reach the next page: page numbers, a **Load more** button, or loading as they scroll. The next page's cards join the list without leaving the page; the button moves the keyboard focus to the first new card, and a screen reader hears how many were added. The page numbers stay in the page, hidden, so search engines and visitors without JavaScript still reach every page. The small script loads only on a list with a next page.
- **Single posts:** in **Customizer > Single posts**, show or hide the featured image and the date and author line, and add an author box (the picture, name and biography from the user's profile, with a link to their posts) and links to the previous and next post.
- **Layout and footer:** **Customizer > Layout** can put the whole site in a box of the site width on a background colour of your choice (**Boxed**). **Customizer > Footer** can add a round **back-to-top button** in the corner that appears once the visitor scrolls down; it is a plain link to the top, so it works without JavaScript.
- **Advanced:** **Customizer > Advanced** holds code printed at the top or end of every page (an analytics tag, a chat widget; only people who may post any HTML can change it, and it is never printed in the builder's preview), a **coming soon** or **under maintenance** page for visitors — people who can edit posts still see the site, with a reminder in the toolbar; under maintenance search engines get 503 and a time to come back, and a saved Block can be the page — and switches that leave out WordPress' emoji script and the links that let other sites embed your posts, for a faster page.
- **Live search:** every search box — the header's, the Search Form and Search elements', the shop's product search — lists the first six results under it while the visitor types, with a small picture, the kind of page or a product's price, the words typed marked, and a link to all results. Arrows move through them, Enter opens the one chosen (or, as before, the search page), Escape closes the list. Switch it off, or make it look through products only, in **Customizer > Header > Search**. Results come from `GET /wp-json/zola/v1/search?s=`, which lists only published pages a search would show anyway; filter its query with `zola_live_search_query_args`. The script and its few styles load only on pages with a search box, and the box still opens the search page without them.
- **Lightbox:** a Gallery can show its pictures larger, one after another, in a window over the page (switch on **Show the images larger, one after another, on click**); an Image can do the same on its own when it has no link; a YouTube or Vimeo Video can play in that window instead of in place. Visitors move with the arrows, the arrow keys or a swipe, and close it with the button, Escape or a click beside the picture. The browser picks the picture size that fits the screen. The lightbox's small script and styles load only on pages that use it; without a script the links still open the picture or the video's page.
- **Icons:** an Icon Box, a Button and a Team Member's links can use icons from the theme's own set of almost 300, drawn from Tabler Icons: general, arrows, contact, shopping, business, people, technology, places and travel, media and design, nature, health and food, and brand marks such as LINE, Facebook, Instagram, TikTok, YouTube and X. Click the icon in the options to open the set, grouped and searchable by name, then click the one you want; **No icon** takes it away. An Icon Box can still show a picture of your own instead, and its icon takes the colour you choose (the primary colour unless set). A Button puts its icon before or after the label. A Team Member can show its links as icons instead of names, each still named for screen readers. Icons are drawn inside the page as SVG in the colour of the text around them, so they add no file to load.
- **Edit:** select an element to change its options on the right. Double-click text or a button to type on the page itself. Options that belong together — a background image, a border, spacing and visibility — sit in groups you can open and close. Alignment is a row of buttons, an amount such as overlay strength is a slider, padding has a box for each side (fill one box to pad one side, or all four with the same value for every side), and an address field that takes a file has a button for picking one from the media library.
- **Looks:** a Section, Column or Slide starts with a row of ready-made looks at the top of the options panel — plain, light, dark and accent for a section, and plain, card, outlined and dark for a column. Each tile is drawn in the colours it sets, and one click applies the whole look; the tile you are on is marked, and you can change any option afterwards.
- **Theme colors:** under every colour box is a row of dots, one for each colour set in **Customizer → Colors** (primary, secondary, text, headline, dark surface, page background, divider, success, alert). Click one and the element follows that setting instead of holding a fixed colour, so changing the colour later moves every element that points at it. The box then shows the colour's name; click the same dot again, or **Clear**, to go back to no colour.
- **Shape at the edges:** a section can have a shape cut into its top or bottom edge — tilt, curve, wave, triangle or notch — in any colour, with its own height per screen size. It is drawn behind the content, so raise the section's padding if a tall shape crowds it.
- **Shop elements without the shop:** on a site where WooCommerce is off, the Add panel still lists the shop elements, greyed out under a note saying to turn it on, so you know they are there. They cannot be added until it is.
- **Site styles:** the document menu's **Site styles** opens the theme's nine colors, the text and heading fonts, the text size, the button corners and the site and reading widths in the side panel. The page shows a change at once (a font once saved); **Save site styles** keeps them for the whole site, as the Customizer would, and **More in the Customizer** opens the rest. Only people who may change the Customizer see it.
- **Display conditions:** every element has a **Display conditions** group: show it to everyone, only to signed-in visitors or only to visitors who are not signed in, only to one role, from a date and time, until one, and with Polylang only in one language. An element whose conditions are not met is left out of the page, with everything inside it, so nothing of it reaches the visitor. The editor always shows it and marks it in the layers list. A page kept by a cache plugin changes only once its cache is cleared, so clear it on a schedule when you use dates.
- **Animation:** every element has an **Animation** group where it can fade in, rise, drop, come in from the left or right, or zoom in as it scrolls into view, with its own length and delay. Content is never hidden waiting for it: with JavaScript off, or on a device set to reduce motion, the element simply shows. An element already on screen when the page opens also shows straight away, so nothing flashes — the motion is for what you scroll down to. The editor shows elements in their final place, not mid-animation.
- **Screen sizes:** options with a screen icon can be set separately for desktop, tablet (up to 782px) and mobile (up to 600px); switch the preview size at the top and set the value there. An empty value uses the next larger screen's. Every element can also hide on any screen size and has top/bottom spacing, an anchor name and CSS classes under **Spacing, visibility and more**.
- **Templates:** the **Templates** tab adds ready-made sections (hero, image and text, features, numbers, testimonials, pricing, FAQ, call to action, contact) with a click or by dragging. The star button saves the selected element for reuse; saved items are listed in the same tab.
- **Posts:** the Posts element lists any public post type with the same cards the blog uses. Choose the post type, category or tag slugs, how many at a time, the columns per screen size, the layout and the order. When there are more than fit, it can show page numbers, newer and older links, or a Load more button that adds the next posts without reloading the page — and with JavaScript off that button is a plain link to the next page.
- **Products:** with a shop plugin active, the Products element lists products using the shop's own product cards, so the add-to-cart button, quick view and sale badges all work as they do in the shop. Show everything, only the featured products or only what is on sale, narrow it to product categories or tags, and set how many, the columns per screen size and the order — including price, best selling and best rated. Products the shop hides from its catalogue are left out, and so are products that are out of stock when the shop is set to hide those. It goes on in the same three ways as Posts.
- **Page template:** choose the page template at the top of the editor; the preview reloads with it.
- **Arrange:** drag elements on the page or in the **Layers** tab, or use the move, duplicate and delete buttons.
- **Keyboard:** Ctrl/Cmd+S saves, Ctrl/Cmd+Z undoes, Ctrl/Cmd+Shift+Z redoes, Delete removes the selected element.
- **Video:** paste a YouTube or Vimeo address, or a link to a video file. For YouTube and Vimeo the page shows your cover image with a play button, and the player loads only when a visitor clicks it, so those sites are not contacted before that. With JavaScript switched off the cover is a plain link to the video.

Content made in the WordPress editor stays as it is and appears as **Existing content**; it can be moved or deleted in the builder and edited in the WordPress editor. Each save creates a WordPress revision. Saved Blocks, including the one used as the footer, open in the builder too, from the **Blocks** list or the **Edit with Zola Builder** button in the block editor; they are previewed where they appear on the site. Builder elements are stored as shortcodes, so a theme without the Zola Builder shows them as plain shortcode text.

## The block editor

The theme adds no blocks of its own: sections, icon boxes, testimonials, counters, calls to action and every other page part are Zola Builder elements. Posts and pages written in the block editor use WordPress' own blocks (a Group or Cover block does what a section does there), with the Customizer colors as the editor's palette, updated when you change them in the Customizer.

**Reusable blocks:** The **Blocks** menu (a separate top-level menu) manages saved blocks (WordPress Synced Patterns) — create, edit, and categorize them. Place one with the shortcode `[zola_block id="slug-or-id"]` (`[block id="..."]` also works when no other plugin claims that name), or select one as a Footer at **Appearance → Customize → Footer → Footer block**; Polylang translates each language separately.

If you switch to another theme, the text and blocks inside remain, but a Section's background and layout will not render.

## Developer hooks

Actions around the Header/Footer are available: `zola_before_header`, `zola_after_header`, `zola_before_footer`, and `zola_after_footer`.

Print an icon from the theme's set with `zola_icon( 'phone' )`. It is hidden from screen readers as a decoration; pass `array( 'label' => __( 'Call us', 'your-text-domain' ) )` when nothing next to it says what it means, and `'class'` for classes of your own. The names are listed in `inc/icons/set.php`. A Zola Builder element offers the set with an option of type `icon`.

## Blog, WooCommerce, SEO and speed

- Blog: Grid, List, or Cover cards, adjustable column count, excerpt, metadata, sidebar, pagination, article sharing, and related posts.
- Portfolio: Supports the archive settings of portfolio plugins that use the `portfolio` or `project` post type; the theme itself does not register the CPT, so project data survives a theme change.
- WooCommerce: Shop and product gallery with adjustable columns/products per page, the cart contents in a panel under the header cart, a quick view of products in a dialog, and percentage sale badges. With Zola Builder: a wishlist (kept in the visitor's browser, no account needed), quantity deals set on each product under Product data > General > Quantity deals (the cart takes the discount off), a free shipping progress bar that reads the shop's Free shipping method, estimated delivery dates, payment icons, checkout steps and a product filters panel fed by the "Shop filters" widget area. Swatches rely on additional extensions.
- SEO: Uses the WordPress document title and semantic landmarks, and prints a basic meta description from the excerpt, page text, the description of a category, tag, author or post type, or the tagline; a list with none of those is described by its name and the titles it shows (change it with the `zola_meta_description` filter). Lists (the blog, categories, tags, authors, dates, the shop) get the canonical address WordPress leaves out, with their page number. Every page has one main heading: a page whose title is hidden, or a front page without one, gets a hidden one. Open Graph and Twitter card tags so a shared link shows a title, summary and picture (the featured image, else the first picture on a builder page, else the Site Icon; turn them off with the `zola_social_meta` filter). All of these stop when an SEO plugin is printing them (Yoast SEO, Rank Math, AIOSEO, SEOPress, The SEO Framework, Slim SEO; the share tags also for Jetpack), so nothing is printed twice. Rank Math counts only once its setup wizard is finished: until then it prints nothing, and the theme keeps its own tags. Use the `zola_has_seo_plugin` filter for another plugin.
- Rank Math: Zola Builder pages are stored as shortcodes, so the theme hands Rank Math the page as visitors see it — the builder's words for its `%excerpt%` (the default description), the first builder picture for sharing when there is no featured image, every builder picture in the image sitemap, the rendered links for its link counter, the builder's HTML to its content analysis in the post editor, and a page number in the canonical address of a later page of a Posts or Products element. Lists Rank Math gives no description (a category with none written, the home page without a tagline) get the theme's. Post cards show the primary category chosen in Rank Math or Yoast SEO, and the theme's breadcrumbs become Rank Math's when those are switched on (Rank Math → General Settings → Breadcrumbs).
- Zola Builder pages read well to search engines: posts made with the builder get an automatic excerpt from their text, the Full Width and Canvas templates (which show no title) give search engines the page title as a hidden main heading when the content has none, a later page of a Posts or Products list keeps its page number in the canonical address, and the editor points out a page with no main heading (H1) or more than one.
- PageSpeed and GTmetrix: To score well on a live site, also set a **Site Icon** and a **Tagline** (Settings → General), turn on page caching and browser caching, and upload WebP or AVIF images. Plugins, ads, trackers and slow hosting lower the score whatever the theme does.
- LiteSpeed Cache: The theme does not force page cache or lazy-load; the article cover image and the first image of the posts index are set to `fetchpriority="high"`, `loading="eager"`, and `data-no-lazy="1"`. Configure lazy-load so only one system manages it.
- Supports RTL and `prefers-reduced-motion`; no JavaScript framework or external web fonts.

See the capability table in [FEATURES.md](FEATURES.md).

## Key structure

Code is grouped by job. `functions.php` defines the theme constants and loads `inc/init.php`, which loads everything else.

**`inc/`**
- `functions/` — `setup.php` (translations, theme supports, menus, page templates, the Blog sidebar, shop loop settings, body classes), `fonts.php` (typography settings and the optional Google Fonts), `custom-css.php` (the CSS variables the Customizer prints), `assets.php` (front-end CSS and JS)
- `admin/` — `admin.php` (the Zola dashboard page and homepage creation), `site-builder.php` (the page collecting Header and Footer shortcuts), `customizer/customizer.php` (Customizer sections for Header, Style, Blog, Layout, Footer, Pages, Portfolio, Share and WooCommerce)
- `structure/` — what templates print: `head.php` (meta description, canonical addresses of lists, Open Graph / Twitter card tags, font connection hints), `header.php` (the Header Builder, mobile menu and logo), `posts.php` (archive layouts, post card sizes, the blog sidebar, share links, the hidden page title), `breadcrumbs.php`
- `builder/` — Zola Builder:
  - `builder.php` — the element registry, shared options and backgrounds
  - `content.php` — parses, cleans, stores and renders builder content
  - `elements.php` — helpers the elements share, and the list of elements to load
  - `elements/` — one file per element (`section.php`, `row.php`, `heading.php`, `icon-box.php`, `slider.php`, `posts.php`, `form.php` …), each registering its element and holding its renderer; a child element (Slide, List Item, State, Form Field …) lives with its parent
  - `messages.php` — the Messages screen and its privacy tools
  - `templates.php` — ready-made sections and saved builder items
  - `rest.php` / `admin.php` — preview, save and Load more routes; the editor screen and its launchers
- `blocks/blocks.php` — the block editor's color palette and the CSS it shares with the site, the **Blocks** menu, `[zola_block]` and the footer block
- `extensions/` — `cookie-consent/` (the cookie notice), `lightbox/` (the window that shows pictures larger and plays videos)
- `icons/` — `icons.php` (`zola_icon()` and the icon picker's data), `set.php` (the icons, generated by `tests/icons.py`), `LICENSE.txt` (Tabler Icons' MIT license)
- `integrations/` — `multi-language/` (Polylang: Customizer text per language, translated page links), `seo-plugins/` (what SEO plugins such as Rank Math are told about Zola Builder pages)
- `woocommerce/` — mini cart, quick view and sale badges (loaded only with WooCommerce)

**`assets/`**
- `css/theme.css` — shared theme styles, responsive layouts and animation; `css/woocommerce.css` — shop styles; `css/blocks.css`, `css/editor.css` — saved blocks and the block editor; `css/rtl.css`
- `css/builder/` — `content.css` (builder elements on the live site), `extra.css` (the elements that load their own files), `editor.css` and `preview.css` (the editor screen and its frame), `elements/` (the stylesheets of elements that have their own, such as Icon Box, List, Rating, Marquee or Popover, printed inline only on pages that use them)
- `css/admin/` — the dashboard page and Customizer controls
- `js/theme.js` — mobile menu, scroll reveal, and theme interactions
- `js/builder/` — `editor.js` (the Zola Builder editor, no build step), `launch.js` (the button in the post editor), `extra.js` (countdown, map, hotspots and the contact form), `interactive.js` (the Image Comparer and the Age Gate), `social.js` (the copy-link button of Share Icons)
- `js/admin/` — the Customizer Header Builder and the Rank Math content analysis; `js/extensions/` — `quick-view.js` (the product quick view) and `lightbox.js`, whose styles are in `css/extensions/`
- `img/` — pictures used by Customizer controls

**Templates**
- The root templates (`index.php`, `archive.php`, `search.php`, `single.php`, `page.php`, `404.php`, `header.php`, `footer.php`, `sidebar.php`, `comments.php`, `woocommerce.php`) stay short; the markup lives in `template-parts/`, so a child theme can change one piece by copying one file:
  - `template-parts/pages/` — `page-title.php` (the title band of pages and lists), `page.php`, `not-found.php`
  - `template-parts/posts/` — `archive.php` (the card list of the blog, archives and search), `content-card.php`, `single.php`, `share.php`, `related.php`
  - `template-parts/footer/footer.php` — the theme's footer when no saved Block is chosen
- Page templates: `template-full-width.php` (Zola Full Width) and `template-canvas.php` (Zola Canvas, no header or footer)

**Elsewhere**
- `languages/` — translation template and the Thai translation
- `tests/` — content, browser and speed tests (see `tests/README.md`; not part of the theme zip)

## Credits

- Icons: [Tabler Icons](https://tabler.io/icons) by Paweł Kuna, MIT License (`inc/icons/LICENSE.txt`). Brand marks belong to their owners; use them only to link to those services.
