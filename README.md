# Zola

A multipurpose WordPress theme with a Header Builder for managing a single main header. Page and post content is built with the WordPress block editor — no external page builder plugin is required, and no sample "agency" pages are hard-coded into PHP. Pages can also be built visually with **Zola Builder**, the theme's own live drag-and-drop front-end editor (progress: [STATUS.md](STATUS.md)).

## Version and requirements

- Theme version: **1.0.0** (in development)
- WordPress: **6.8 or later**
- PHP: **8.4 or later**; compatible with PHP 8.5 along the current WordPress line
- No page builder plugin required

The code uses PHP 8 type declarations, validates data types before building CSS/HTML, sanitizes values on input, and escapes on output. Dashboard save actions check capability and nonce before changing any value.

`assets/css/theme.css` holds only the shared structure and base styles used across the theme — accessibility, header/footer, blog, WooCommerce, responsive, and reduced motion. When you start building a demo, add demo-specific CSS in a separate file; do not mix demo-only styles into this shared file.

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
- **Zola Full Width** keeps the theme's Header/Footer; **Zola Canvas** hides both.

## Customizer sections

At **Appearance → Customize** you'll find Header, Style, Blog, Layout, Footer, Pages, Portfolio and Share sections. Menus, Widgets, Homepage Settings and Additional CSS use the standard WordPress panels:

- **Header / Footer:** The Header Builder manages a single main header with separate Desktop/Mobile layouts; set the copyright, footer menu, and back-to-top for the Footer in the Customizer.
- **Style / Layout:** Colors, fonts, button corners, site width, and article width.
- **Blog:** Grid/List/Cover, 2–4 columns, date/category/excerpt, sidebar, and excerpt word count.
- **Pages:** Show/hide the title block and edit label text on pages that use the standard template.
- **Portfolio:** Archive layout and columns for a `portfolio` or `project` post type registered by a plugin.
- **Share:** Enable/disable Facebook, X, LinkedIn, and Copy link on articles.
- **Widgets:** The Blog sidebar area appears when it has widgets and the sidebar option is enabled in the Blog section.

## Multilingual and theme translation

- The theme uses the text domain `zola` and ships a translation template, `languages/zola.pot`. Use **Loco Translate → Themes → Zola** to create/edit translations of the strings written in the theme files, and save the language files in Loco's Custom location so they are not overwritten when the theme updates.
- When Polylang is installed, add languages at **Languages** and create/link translations of pages, posts, and menus as needed; the mobile language menu appears when you add the Languages module in the Header Builder.
- Text entered in the Customizer — CTA, copyright, header HTML, Cookie Consent text, and various labels — is registered under **Languages → Translations** in the **Zola Theme** group when Polylang is active.
- When Zola Child is active, parent-theme string translations still use the text domain `zola` and Zola's existing language files; in Loco Translate, Zola and Zola Child appear separately by text domain. If you add new strings in the child, translate them in Zola Child under the `zola-child` domain.
- Loco Translate handles the theme's in-code strings, while Polylang handles per-language content and the strings set through the Customizer; Polylang translations for Customizer strings are not replaced by what Loco translates.

## Zola Builder

Build pages by dragging elements onto a live preview. Open it with **Edit with Zola Builder** in the admin bar, or **Zola Builder** under a page or post in its list. Use the **Zola Full Width** template so sections can span the whole screen.

- **Add:** click an element in the **Elements** tab, or drag it onto the page. Section, Row, Column, Text, Button and Image are available; rows can be nested inside columns.
- **Edit:** select an element to change its options on the right. Double-click text or a button to type on the page itself.
- **Arrange:** drag elements on the page or in the **Layers** tab, or use the move, duplicate and delete buttons.
- **Keyboard:** Ctrl/Cmd+S saves, Ctrl/Cmd+Z undoes, Ctrl/Cmd+Shift+Z redoes, Delete removes the selected element.

Content made in the WordPress editor stays as it is and appears as **Existing content**; it can be moved or deleted in the builder and edited in the WordPress editor. Each save creates a WordPress revision. Builder elements are stored as shortcodes, so a theme without the Zola Builder shows them as plain shortcode text.

## Zola Blocks

The theme's blocks live in the **Zola** category of the block editor and work in both pages and posts. Per-screen Desktop/Tablet/Mobile values fall back to the next larger screen's value when left empty (Tablet up to 782px, Mobile up to 480px, matching WordPress's preview buttons).

- **Section:** A page section that can hold any block. Set color, background image, overlay, content width, and per-screen padding.
- **Icon Box:** An icon or image with a heading and text, for feature/service sections. Choose the icon position (top/left/right), text alignment, and an optional circular background.
- **Testimonial:** A customer review with a star rating (0–5), name, role, and speaker photo. Choose alignment and an optional card style.
- **Call to Action:** A CTA strip with a heading + text + primary/secondary buttons, laid out inline or centered, with optional open-in-new-tab links.
- **Counter:** A large statistic (with optional prefix/suffix) and a label. The number counts up when scrolled into view and respects `prefers-reduced-motion`.

Customizer colors appear as a palette in the block editor and update when you change them in the Customizer. Use the **Zola Full Width** template when you want a Section to sit flush against the Header.

**Reusable blocks:** The **Blocks** menu (a separate top-level menu) manages saved blocks (WordPress Synced Patterns) — create, edit, and categorize them. Place one with the shortcode `[zola_block id="slug-or-id"]` (`[block id="..."]` also works when no other plugin claims that name), or select one as a Footer at **Appearance → Customize → Footer → Footer block**; Polylang translates each language separately.

If you switch to another theme, the text and blocks inside remain, but a Section's background and layout will not render.

## Developer hooks

Actions around the Header/Footer are available: `zola_before_header`, `zola_after_header`, `zola_before_footer`, and `zola_after_footer`.

## Blog, WooCommerce, SEO and speed

- Blog: Grid, List, or Cover cards, adjustable column count, excerpt, metadata, sidebar, pagination, article sharing, and related posts.
- Portfolio: Supports the archive settings of portfolio plugins that use the `portfolio` or `project` post type; the theme itself does not register the CPT, so project data survives a theme change.
- WooCommerce: Supports the shop and product gallery with adjustable columns/products per page; Quick View, swatches, side cart, and product filters rely on additional extensions.
- SEO: Uses the WordPress document title and semantic landmarks, and prints a basic meta description from the excerpt, page text or tagline (change it with the `zola_meta_description` filter). It stops when a known SEO plugin is active; let Yoast SEO, Rank Math, or AIOSEO handle meta, canonical, and schema so markup is not duplicated.
- PageSpeed and GTmetrix: To score well on a live site, also set a **Site Icon** and a **Tagline** (Settings → General), turn on page caching and browser caching, and upload WebP or AVIF images. Plugins, ads, trackers and slow hosting lower the score whatever the theme does.
- LiteSpeed Cache: The theme does not force page cache or lazy-load; the article cover image and the first image of the posts index are set to `fetchpriority="high"`, `loading="eager"`, and `data-no-lazy="1"`. Configure lazy-load so only one system manages it.
- Supports RTL and `prefers-reduced-motion`; no JavaScript framework or external web fonts.

See the capability table in [FEATURES.md](FEATURES.md).

## Key structure

- `inc/admin.php` — the Zola dashboard page and homepage creation
- `inc/customizer.php` — Customizer sections for Header, Style, Blog, Layout, Footer, Pages, Portfolio, Share, and WooCommerce
- `functions.php` — theme supports, CSS/JS loading, and the Blog sidebar for Widgets
- `inc/blocks.php` — registers blocks, the color palette, and the CSS shared with the block editor
- `blocks/` — each block's `block.json`, `render.php`, and `style.css`
- `assets/js/blocks-editor.js` — block settings panels (no build step)
- `inc/builder.php` — Zola Builder element registry
- `inc/builder-content.php` — parses, cleans, stores and renders builder content
- `inc/builder-rest.php` / `inc/builder-admin.php` — preview and save routes; the editor screen
- `assets/js/builder-app.js` — the Zola Builder editor (no build step)
- `inc/builder-elements.php` — the core Zola Builder elements (Section, Row, Column, Text, Button, Image)
- `inc/site-builder.php` — the page collecting Header and Footer shortcuts
- `inc/head.php` — meta description and font connection hints
- `inc/template-tags.php` — Header Builder rendering, logo, and helpers
- `assets/css/theme.css` — shared theme styles, responsive layouts, animation, and WooCommerce
- `assets/js/theme.js` — mobile menu, scroll reveal, and theme interactions
