# CLAUDE.md — Zola theme

Guidance for Claude Code (and any AI assistant) working in this repository. **Read this first.**
This file travels with the repo, so any machine that clones it shares the same goal and conventions.

## What this is
Zola is a classic PHP WordPress theme (**no build step**) aimed at matching the power and polish of the best commercial multipurpose themes.
- Parent theme: this repo (`zola`) — https://github.com/zolatheme/zola
- Child theme, active on the site: `zola-child` — https://github.com/zolatheme/zola-child
- Stack: WordPress, PHP 8.x, WooCommerce-aware. PHP, plain JS and CSS are shipped as-is (no bundler).

## 🎯 North star — the goal
The **primary goal now is to build our own page builder, "Zola Builder"**: a live, drag-and-drop, front-end editor — not just the WordPress block editor.

> Owner's words (2026-12-17): build my own page builder for the theme.

Write original code. **Do not** copy any third-party theme's or page builder's CSS/JS/images. **Do not** add Elementor back (removed on purpose).

> Naming rule (owner, 2026-12-18): **never name the commercial theme the owner uses as a reference** — not in code, comments, docs or commit messages. Describe goals by capability (e.g. "live drag-and-drop front-end editor"). Plugins the theme integrates with may be named.

## Zola Builder plan (phased — details in STATUS.md)
Content model: **nested shortcodes** in `post_content`, rendered via `do_shortcode`, so pages still display without the builder active.
1. **Element engine** — register elements (Section, Row, Column, Text, Button, Image …) each with a render callback + an options schema; render nested shortcodes to HTML. ✅ done
2. **Builder shell** — an "Edit with Zola Builder" button opens a screen with a live iframe preview + an element tree / inserter. ✅ done
3. **Options panel + drag/drop + inline editing + live re-render + save** to `post_content`. ✅ done (undo/redo included)
4. More elements, responsive controls, prebuilt templates. ✅ done (16 elements, per-device values, hide per device, 9 ready-made sections, saved items, saved Blocks/footer in the builder)
5. **Slider** ✅ done (Slider + Slide: a scroll-snap strip that swipes with no script, arrows, dots, autoplay with a pause button, slides per device)
6. **Video** ✅ done (Video: YouTube, Vimeo or a video file; nothing is fetched from YouTube or Vimeo until the visitor clicks the cover)
7. **Next — widen the engine before adding more leaf elements** (agreed 2026-12-18; order and reasoning in STATUS.md):
   1. **Reusable option bundles** ✅ done — an element names the shared sets it wants in `bundles` and gets their options, their cleaning, and the styles and markup they stand for. Five sets: colors, background, spacing, box and typography.
   2. **Richer option controls** ✅ done — a slider for a number, buttons in a row instead of a dropdown, one control for all four sides of a spacing value, a collapsible group per heading in the options panel, and a media picker for files of any kind (so a video can be chosen from the media library, not only pasted).
   3. **A posts / query element** ✅ done — **Posts**: any public post type, laid out with the theme's own post cards, with page numbers, newer/older links or a Load more button.
   4. **A Products element** ✅ done — **Products**: the shop plugin's own product cards, all products or only the featured or discounted ones, narrowed by product category or tag, with the same three ways of going on.
   5. **Per-element presets and shape dividers** ✅ done — an element names ready-made looks in `presets`; the options panel shows a tile for each, drawn from the options that look sets, and one click applies them all as a single undo step. The `shapes` bundle cuts a shape (tilt, curve, wave, triangle, notch) into the top or bottom edge, in any colour and height per screen size.
   6. **Then the leaf elements** ✅ done — **Price Table, Team Member, Countdown, Map, Hotspot Image, Contact Form** (`inc/builder/elements/`), then **form fields of the editor's choosing, messages kept in the dashboard, and Hotspot points dragged on the picture** ✅ done, **animation options** ✅ done — every element can name an animation it plays when it scrolls into view, with its own length and delay; nothing is hidden until `theme.js` marks the page, so content still shows without JavaScript and on a device asking for less motion — and **global colors** ✅ done — every color option can name one of the theme's own colors instead of a fixed value, so changing it in the Customizer moves every element that named it.
8. **A full element library, by capability** (owner, 2026-12-19: "100 blocks"): the element panel is grouped **Layout, Content, Media, Interactive, Header and navigation, Dynamic content, Shop** (`zola_builder_groups_for_ui()`; an empty group is not shown). The target list of 100 and what is done is in STATUS.md.
   - **Phase A** ✅ done — Flex, Grid, Card, Widget Area, Paragraph, List, Icon, Section Title, Message Box, Rating, Progress Bar, HTML, Video Button, Image Comparer, Marquee, Popover, State Switcher, Share Icons, Follow Icons, Age Gate (45 elements in the panel).
   - **Phase B** ✅ done — Repeater, Posts Query, Terms Query and the dynamic elements Post Title, Post Excerpt, Post Date, Post Date Badge, Post Author, Post Terms, Post Read More, Post Content, plus the Image's "featured image of the post shown".
   - **Phase C** ✅ done — site templates built in the builder (a saved Block chosen in Customizer > Site templates for the header, single posts, the blog and archives, search results and the 404 page; the footer stays under Footer) and 16 header/navigation elements (Header, Site Logo, Logo, Navigation, Menu, Off-Canvas Menu, Accordion Navigation, Navigation Card, Page List, Breadcrumbs, Search, Search Form, Language Switcher, Account Menu, Account Nav Item, Mini-Cart), plus Archive Title.
   - **Phase D** — product-template elements for the shop (title, price, gallery, image, rating, short description, meta, quantity, tabs, add to cart, related, up-sells …).
   - **Media and interactive** ✅ done (the owner asked for everything on 2026-12-19, Banner included) — Banner, Banner Grid, Lottie (lottie-web light build, MIT, `assets/js/vendor/lottie/`, fetched only near the screen), Instagram (the token is a Customizer setting, never content; fetched on the server and cached), Cookie Notice (shares the stored choice with the theme's notice, which steps aside on a page that has one).
   - **Phase E** — wishlist, deals and dynamic prices, free shipping progress, estimated delivery, payment icons, checkout breadcrumbs, product filters toggle.

**Builder code map**:
- `inc/builder/builder.php` — element registry. `'help'` puts a line at the top of an element's options; `'drop_hint' => false` stops the editor framing an empty container as a drop area (a form shows enough on its own). Inside a render callback, `zola_builder_is_preview()` is true both on the preview page and while the editor has the server render elements for it. Add an element with `zola_builder_register_element( $tag, $args )`; every argument is documented above that function. Fields with `'responsive' => true` also get `<key>_t` / `<key>_m` (tablet ≤782px, mobile ≤600px; empty = inherit); output them as CSS variables with `zola_builder_device_vars()`. Every element automatically gets the common options (spacing, an animation it plays when it scrolls into view, hide per device, anchor, class), applied by `zola_builder_apply_common()`. The picture and overlay of the `background` bundle come from `zola_builder_background()` (class `zola-el-bg`, styled in `assets/css/builder/content.css`). **Options several elements share live in one place**: name them in `'bundles'` (colors, background, spacing, box, typography — see `zola_builder_option_bundles()`) and the renderer turns them into one root tag with `zola_builder_bundle_parts( $tag, $atts )`, which gives back the style pairs, the classes and the background markup. Listing an option of the same key next to the bundle changes only the parts named, such as a default. Set `'var_prefix'` when the element nests inside another that uses the same bundle, so it reads its own CSS variables and not its parent's. **Ready-made looks** go in `'presets'` (name => label + atts); the panel draws a tile for each with `zola_builder_preset_style()`, and every look of one element should name the same keys so switching between them leaves nothing behind. **A color option may hold a theme color by name** (`global:accent`, from `zola_builder_global_colors()`) instead of a hex; emit one with `zola_builder_color()`, which gives back the theme's CSS variable, or `zola_builder_color_hex()` where a variable cannot go. Both validate a plain color, so a color option goes into a style attribute through one of them and never straight. `render` receives `( array $atts, string $inner, string $tag, array $node )`, must return **one root tag** (the preview puts the node id on it) and must escape its own output. Tags are prefixed `zola_`.
- `inc/builder/elements/<name>.php` — **one file per element** (child elements such as Slide or Form Field live with their parent). Each registers its element in its own function, `zola_builder_register_<name>_element()` on `init` priority 9, and holds its renderer and helpers. `inc/builder/elements.php` has the helpers elements share (`zola_builder_choices()`, `zola_builder_text_wrap()`, `zola_builder_attachment_image()`, `zola_builder_rich()`) and the list of files to load: **the order of that list is the order of the editor's element panel**, so add a new element's file there. An element with a small stylesheet of its own (Icon Box, List, Rating, Marquee, Popover …) keeps it in `assets/css/builder/elements/<name>.css`, registered by `zola_builder_register_element_styles()` with `'path'` so WordPress prints it inline, and named in the element's `'styles'`. Every listed element names an icon from the theme's set in `'icon'` (the panel draws it; a name outside the set falls back to a Dashicon). A container may name the only elements it accepts in `'children'`: the editor enforces it when adding and dropping (a click adds inside the selected element when it accepts the new one), and the options panel shows an "Add: …" button when there is exactly one. Content type `'html'` (the HTML element) is a code box in the editor, never edited on the page, kept as typed for users with `unfiltered_html` and run through `wp_kses_post()` for others.
- Price Table, Team Member, Countdown, Map, Hotspot Image and the Contact Form need a script: an element names its handle in `'scripts'` (like `'styles'`) — these add `zola_builder_extra_assets()` — so `assets/js/builder/extra.js` and `assets/css/builder/extra.css` load only on pages that use them. Option types `email` and `datetime` (YYYY-MM-DDTHH:MM, site time zone) exist for these. The Image Comparer and the Age Gate share the few lines of `assets/js/builder/interactive.js` (handle `zola-builder-interactive`); Share Icons enqueues `assets/js/builder/social.js` only when its copy button is shown. Popover (the browser's `popover`), State Switcher (radio buttons and `:has()`) and Marquee (a CSS transform, paused by a checkbox) need no script. An element that moves (Marquee) or covers the page (Age Gate) stands still or shows as a box in the editor — check `zola_builder_is_preview()`.
- **Loops and dynamic elements** (`inc/builder/dynamic.php`): a container registered with `'loop' => true` (Repeater, Posts Query, Terms Query) gets no rendered `$inner`; its renderer calls `zola_builder_render_items( $node, $items, $wrap, $columns )` once per item (WP_Post, WP_Term or a row of fields), which puts the item on a stack, sets the global post for posts, divides the width share by the columns so pictures get the right `sizes`, and in the editor marks only the first item (the copies lose `data-zb-id`). Dynamic elements read `zola_builder_dynamic_item()` / `zola_builder_dynamic_post()` / `zola_builder_dynamic_term()` and the helpers `zola_builder_item_title()`, `_link()`, `_excerpt()`, `_image()`: inside a loop the item, outside it the page viewed. When the item has nothing for them they print nothing, or `zola_builder_dynamic_placeholder()` in the editor. Lists are `<ul role="list">` from `zola_builder_loop_list()`; their own page parameter is `zb-query-N`, kept in the canonical address. Option type `textarea` keeps line breaks (stored as `&#10;` inside the attribute). Shared CSS: `assets/css/builder/elements/loop.css` (handle `zola-builder-loop`).
- **Site templates** (`inc/builder/site-templates.php`): a saved Block stands in for a part of the site, chosen in Customizer > Site templates (theme mods `zola_template_<slot>`). `zola_render_site_header()` runs in `header.php` before the Header Builder; the root templates (`single.php`, `archive.php`, `index.php`, `search.php`, `404.php`) print `zola_render_site_main()` and fall back to their own markup when it returns false. A template without an H1 gets the page's name as a hidden one. The shop adds slots through `zola_site_template_slots`, `zola_site_template_for_request` and `zola_site_template_sample_types` (what the builder shows while the template is edited). The header class is `zola-site-header`, never `site-header`, which the Header Builder's CSS and JS own.
- **Navigation helpers** (`inc/builder/navigation.php`): `zola_builder_menu_tree()` (a menu, the Primary location, or the top pages), `zola_builder_menu_list()` / `zola_builder_menu_accordion()`, `zola_builder_panel()` + `zola_builder_panel_button()` (the browser's `popover`: no script; static and open in the editor) and `zola_builder_search_form()`. Every navigation element uses the style handle `zola-builder-nav`. Menu and page choices are read when elements register, on `init`.
- A container that lays its children side by side can say so with `'share'` (a callable returning how many share a row per screen), so pictures inside get the right `sizes` — Banner Grid uses it.
- **Lightbox** (`inc/extensions/lightbox/lightbox.php`, `assets/js/extensions/lightbox.js`, `assets/css/extensions/lightbox.css`):
  - An element offers it with a `lightbox` toggle. It adds `zola_lightbox_image_attrs( $id, $alt, $caption )` or `zola_lightbox_video_attrs( $ratio )` to a real link (the file or the video's page), so the link still works with no script.
  - Those calls load the script and the inline style, and print the `<dialog>` once in `wp_footer`. Pages without a lightbox load nothing.
  - Links inside one `data-zola-lightbox-group` are shown one after another.
  - A lightbox link needs a name (`aria-label`) when its picture has no alt text.
- **Icons** (`inc/icons/`): almost 350 icons chosen from Tabler Icons (MIT; its `LICENSE.txt` stays beside them), including a group for layout and interface that the element panel uses.
  - `zola_icon( $name, $args )` prints one as inline SVG, 1em in the text colour, hidden from screen readers unless `'label'` names it. `zola_icon_css_url()` gives it as a CSS `url()` for a mask, which the Button uses so its `<a>` keeps only the label and stays editable on the page.
  - An option of type `icon` offers the set in the editor (a searchable panel, grouped as in `zola_icon_groups()`); the value is the icon's name, and anything not in the set is dropped.
  - `inc/icons/set.php` is generated: change `GROUPS` in `tests/icons.py` and run it on the unpacked `@tabler/icons` package (its header says how). It checks every shape against a short list of SVG elements and plain values. Never edit `set.php` by hand, and add only icons from a set whose license allows it in a GPL theme.
- `inc/builder/elements/form.php` — the Contact Form, its child **Form Field** and `POST zola/v1/form`. **Never take the recipient or any setting from the request**: settings travel sealed (`zola_form_seal()` / `zola_form_open()`, sodium with a key from the site's salts), and so does what each field asks (`zola_form_field_spec()`), so answers are checked against the form as shown (`zola_form_field_value()`). Fields render with a stand-in name that the form numbers in order (`field_1` …). Spam guards: hidden `website` field, signed time stamp (3 s minimum), 5 sends per 10 minutes per visitor. Tests must never send mail: catch it with `pre_wp_mail`, or in the browser only send what the server refuses before mailing or a form set to keep messages in the dashboard only — and delete every message a test keeps.
- `inc/builder/messages.php` — the private `zola_message` post type behind **Messages** in the dashboard: editors and administrators only, never written by hand, stored before the email is sent, wired to WordPress' personal data export and erase tools by email address.
- `inc/builder/templates.php` — ready-made sections and the private `zola_template` post type for saved items (`zola/v1/builder-templates`).
- `inc/builder/content.php` — the content layer: parse ↔ sanitize ↔ serialize ↔ render the node tree. It has its own parser because WordPress' shortcode regex cannot nest a tag inside itself (row in column in row). `the_content` is handled at priority 1 (elements swapped for placeholders) and 11 (put back), so `wpautop` never touches builder markup.
- `inc/builder/rest.php` — the preview page (`?zola_builder_preview=1`) and `POST zola/v1/builder/<id>/preview|save`, both gated by `edit_post`. Also `GET zola/v1/list/<posts|products>/<id>`, which the Load more button of a Posts or Products element asks for the next page of cards: it is public and read-only, and the query comes from the element's own stored options, found by its position in that page's content, so no query can be sent in from outside.
- `inc/builder/admin.php` — launchers, the shell route `?zola_builder=<id>`, interface strings.
- `assets/js/builder/editor.js` — the editor. It works on the same-origin preview document directly. `assets/js/builder/launch.js` is the button in the post editor. In `assets/css/builder/`, `editor.css` styles the interface, `preview.css` the outlines in the frame, `content.css` the live site.

**Content rules — do not break these:**
- Content made outside the builder is kept verbatim (a node with an empty `tag`). Saving must never rewrite or drop it.
- Elements are stored in Shortcode blocks; posts with classic, block-free content keep plain shortcodes.
- Other blocks are kept as the exact text they were stored as (`zola_builder_top_level_blocks()` cuts them out with WordPress' block parser tokens). Never rebuild them with `serialize_block()`: it writes their settings out again (`{}` comes back as `[]`), which changed a shop page's blocks.
- Every option goes through `zola_builder_sanitize_value()`, on save and on render. Only non-default values are stored.
- Saving sends the content hash from when the editor opened; a mismatch returns 409 and the editor asks before overwriting.

**Search engines and speed — keep these when adding elements or templates** (checked by `tests/content-seo.php` and `tests/e2e/07-seo.mjs`):
- A template that does not print the page title prints the content with `zola_the_content_with_title()`, which adds the title as a hidden H1 when the content has none.
- Text read from builder content (meta description, excerpts) goes through `zola_builder_plain_text()`, never `strip_shortcodes()`, which would drop every element's words.
- Link and button text in ready-made sections and presets says where it leads: never "Read more", "Learn more", "Click here" or "Start" alone (Lighthouse fails them).
- Anything tapped is at least 24×24px; a looping animation moves only `transform` and `opacity`, and stops under `prefers-reduced-motion`.
- An `<img>` gets `sizes` for the width it really shows at, so the browser does not fetch a bigger file. Post cards take `'sizes'` and `'heading'` (h2/h3/h4) through `get_template_part( 'template-parts/posts/content', 'card', $args )`; lists default to `zola_post_card_sizes()`.
- Every page a search engine indexes has a meta description and one main heading: a template that hides the title (or a page set to) prints the content with `zola_the_content_with_title()`; lists are described and given a canonical address in `inc/structure/head.php` (`zola_listing_summary()`, `zola_listing_url()`), which step aside for SEO plugins.
- A small stylesheet gets `wp_style_add_data( $handle, 'path', $file )` so WordPress inlines it; keep `theme.css` the only render-blocking file.
- SEO plugins: the theme's description, canonical and share tags print only while `zola_has_seo_plugin()` is false (Rank Math counts once its front end runs, i.e. after its setup wizard). SEO plugins read stored content, where builder elements are shortcodes, so `inc/integrations/seo-plugins/seo-plugins.php` hands Rank Math the rendered page through its hooks (`rank_math/replacements` — its post arrives as a copy with shortcodes stripped, so read the post again —, `opengraph/*/add_additional_images`, `sitemap/urlimages`, `links/content`, `frontend/canonical`, `frontend/description`, and the `rank_math_content` JS filter in the editor). A new element with a picture or link option needs nothing more: `zola_builder_image_ids()` and `zola_builder_render_html()` find them.

## Current state (full inventory in STATUS.md)
- Elementor fully removed.
- Zola Builder phases 1–6.6 are on `main`, with the six leaf elements, form fields, the Messages screen, Hotspot dragging and the restored tests. So are the SEO and speed fixes for the builder and the whole theme, the Rank Math support (see STATUS.md), and the move of the theme's five blocks (Section, Icon Box, Testimonial, Counter, Call to Action) into the builder. The new file layout (below) is on branch `theme-structure`.
- **Commit `tests/` with the code** (but never `tests/node_modules` or `tests/.output`, which `.gitignore` excludes). The folder was once lost from `main` because only the code was committed.
- The owner pushes to GitHub himself: commit to a branch locally and stop there — do not run `git push`.
- Breadcrumbs, WooCommerce mini cart / quick view / sale badges (`inc/woocommerce/woocommerce.php`, `assets/css/woocommerce.css`), complete Thai translation.
- **The theme has no Gutenberg blocks.** Section, Icon Box, Testimonial, Call to Action and Counter were blocks until the owner moved them into the builder (2026-12-18), and `blocks/` and `assets/js/blocks-editor.js` are gone. **Do not add theme blocks back**, or make an element render through a block: every page part is a Zola Builder element. `inc/blocks/blocks.php` keeps only the block editor's palette and shared CSS, the Blocks menu, `[zola_block]` and the footer block.
- Security hardening done (ABSPATH guards, `edit_css` capability, password-protected featured image).
- See **STATUS.md** (status + roadmap), **README.md** (usage), **FEATURES.md** (feature table).

## File layout — put new code where its job is
`functions.php` only defines `ZOLA_VERSION`, `ZOLA_DIR`, `ZOLA_URI` and loads `inc/init.php`, which requires everything else **in a fixed order** (hooks on the same tag and priority run in the order they were added, so keep new files in the right place in that list).
- `inc/functions/` — theme-wide setup: `setup.php` (supports, menus, sidebars, body classes), `fonts.php`, `custom-css.php` (Customizer CSS variables), `assets.php` (front-end CSS/JS).
- `inc/admin/` — dashboard screens; `inc/admin/customizer/` — the Customizer.
- `inc/structure/` — what templates print: `head.php`, `header.php`, `posts.php`, `breadcrumbs.php`. Add `footer.php`, `pages.php` … here as those helpers grow.
- `inc/builder/` — Zola Builder (engine, `elements/` one file each, editor, routes).
- `inc/blocks/` — the block editor's palette, saved Blocks and the footer block (no theme blocks).
- `inc/extensions/<name>/<name>.php` — an optional front-end feature (cookie notice, lightbox; a future live search, etc.). Its files go in `assets/{css,js}/extensions/` and load only on pages that use it.
- `inc/icons/` — the icon set and `zola_icon()`, loaded before the builder so elements can use it.
- `inc/integrations/<name>/` — support for another plugin (multi-language, SEO plugins).
- `inc/woocommerce/` — shop support, loaded only when WooCommerce is active.
- **Templates are thin**: a root template (`index.php`, `archive.php`, `search.php`, `single.php`, `page.php`, `404.php`, `footer.php`) only opens `<main>` and calls `get_template_part()`; the markup lives in `template-parts/`, so a child theme can replace one piece by copying one file:
  - `template-parts/pages/` — `page-title.php` (the title band of pages and lists: `tag`, `class`, `eyebrow`, `title`, `description` in `$args`), `page.php`, `not-found.php`.
  - `template-parts/posts/` — `archive.php` (the card list of the blog, archives and search: `grid_class`, `pagination`, `empty`, `search_form`), `content-card.php`, `single.php`, `share.php`, `related.php`.
  - `template-parts/footer/footer.php` — the theme's own footer (a saved Block can replace it).
  - `sidebar.php` — the blog sidebar, loaded by `zola_render_blog_sidebar()`.
  - The header stays in `inc/structure/header.php`: the Header Builder draws it from Customizer settings.
  - Keep the page template file names `template-full-width.php` and `template-canvas.php`: pages store them in `_wp_page_template`, so renaming one drops every page that uses it back to the default template.
  - Variables in a template part start with `zola_` (WordPress puts query variables such as `$title` and `$page` in the same scope).
- `assets/{css,js}/` keep the always-loaded files at the top (`theme.css`, `theme.js`, `woocommerce.css`, `blocks.css`, `editor.css`, `rtl.css`) and group the rest in `builder/`, `admin/`, `extensions/`; pictures in `assets/img/`. Keep asset **handles** unchanged when moving files: child themes and tests refer to them.

## Conventions — follow these
- **No build step.** Scripts are plain JS (no JSX, no bundler).
- **Every PHP file** starts with a direct-access guard:
  ```php
  if ( ! defined( 'ABSPATH' ) ) { exit; }
  ```
- **Escape all output**: `esc_html` / `esc_attr` / `esc_url`; sanitize rich text with `wp_kses_post`; validate colors with `sanitize_hex_color`; CSS lengths via `zola_sanitize_css_length()`.
- **i18n**: text domain `zola`. After adding translatable strings, regenerate `languages/zola.pot`:
  ```sh
  K=(--foreign-user --from-code=UTF-8 --package-name=Zola --package-version=1.0.0 --msgid-bugs-address=https://zairosoft.com -k__ -k_e -kesc_html__ -kesc_html_e -kesc_attr__ -kesc_attr_e -k_x:1,2c -kesc_html_x:1,2c -k_n:1,2)
  find . -name '*.php' -not -path './.git/*' -not -path './tests/*' | sed 's|^\./||' | LC_ALL=C sort | xgettext --files-from=- --language=PHP "${K[@]}" -o languages/zola.pot
  xgettext --language=JavaScript "${K[@]}" -j -o languages/zola.pot assets/js/builder/launch.js
  ```
  Then update the Thai translation: `msgmerge --no-fuzzy-matching --no-wrap -U languages/th.po languages/zola.pot`, translate the new empty entries in `languages/th.po`, and run `php tests/translations.php` (builds `th.mo`, `th.l10n.php` and the script JSON files). Commit all of them. Browser tests look up interface text with `t()` from `tests/lib.mjs`, so they pass on a translated site.

## Verify before committing
- PHP lint: `find . -name '*.php' -not -path './.git/*' -exec php -l {} \;`
- **Tests** (`tests/README.md`): `cd tests && npm install`, then `npm test` (builder content + the builder in a real browser). Add checks there with every new element or editor feature.
- JS syntax: `node --check assets/js/<file>.js`
- Speed target (owner): **95–100 in every Lighthouse category, mobile and desktop.** After touching templates, CSS or front-end JS, run `npm run speed` in `tests/` (add page addresses after `--`).
- If a local WordPress is running, confirm the site returns HTTP 200, and render-test dynamic output through a `wp-load.php` bootstrap (register check + `do_blocks` / `do_shortcode`, including XSS/edge inputs).

## Git workflow
- `main` is the default branch and has a GitHub remote. **Do not commit directly to `main`.** Branch off `main`, commit there, and let the owner review/merge.
- Keep changes focused. Tick the checkboxes in STATUS.md as items land.

## Local setup on a new machine
1. A local WordPress stack (ServBay / Local / Docker), PHP 8.x.
2. In `wp-content/themes/`, `git clone` both `zola` and `zola-child`.
3. Activate **Zola Child**. No build needed.
4. Note: Customizer settings and content live in the **database**, and media in `wp-content/uploads` — neither is in this repo. Cloning gives you the code, not the site content; migrate the DB + uploads if you need the exact site.
