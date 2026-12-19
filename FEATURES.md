# Zola feature map

Zola is a reusable multipurpose theme. It does not ship a fixed business homepage; pages and posts are edited in the WordPress block editor or the theme's own Zola Builder, and no page builder plugin is required.

| Feature group | Included in Zola | Optional integration |
| --- | --- | --- |
| Customizer | Separate Header, Style, Blog, Layout, Footer, Pages, Portfolio and Share sections; WordPress keeps its Menus, Widgets, Homepage Settings and Additional CSS sections | — |
| Page editing | Dashboard shortcut creates a draft Home page and opens the block editor; full-width and canvas templates; the Customizer colors as the block editor's palette. The theme adds no blocks of its own: every page part is a Zola Builder element | Block plugins can add more blocks |
| Zola Builder | Live front-end editor with 26 elements (Section, Row, Column, Spacer, Divider, Heading, Text, Button, Icon Box, Accordion, Tabs, Testimonial, Counter, Call to Action, Posts, Products, Price Table, Team Member, Countdown, Contact Form, Image, Gallery, Slider, Video, Map, Hotspot Image), contact forms with fields of your own and their messages kept in the dashboard, hotspot points placed by dragging, drag and drop, options panel, on-page text editing, layers, undo/redo, separate desktop/tablet/mobile values, hide per screen size, ready-made looks per element, shapes at a section edge, colours that follow the Customizer, scroll-in animation per element, a lightbox for galleries, images and videos (loaded only where used), a set of almost 300 icons for Icon Box, Button and Team Member links, picked from a searchable panel and drawn inside the page, nine ready-made sections, saved items, page template choice, and editing of saved Blocks and the footer | — |
| Reusable Blocks | The Blocks menu manages saved Blocks (Synced Patterns); place them with `[zola_block]` or choose one as the footer | — |
| Site Builder | Links to the Header Builder and footer settings; Header Builder opens from the Zola menu and Customizer | — |
| Header/Footer | Header Builder manages one site-wide responsive header with separate desktop and mobile layouts; the footer has a menu, copyright text and back to top link | — |
| Style and layout | Accent/surface/text colors, font family, button radius, site width and reading width; three-level menus; option to show a white logo in black on light headers | — |
| Pages | Control default page title block and eyebrow on pages that use the default template; optional breadcrumbs with structured data | Yoast SEO or Rank Math breadcrumbs are used when present |
| Blog | Grid/List/Cover cards, 2–4 columns, date/category/excerpt controls, optional widget sidebar, pagination and related posts | AJAX filtering requires a plugin |
| Portfolio | Archive display controls for plugin-registered `portfolio` and `project` post types; project data remains plugin-owned | Install a portfolio plugin that registers one of these post types |
| Share | Enable/disable post sharing and choose Facebook, X, LinkedIn and Copy Link | Social sharing plugins can provide additional networks |
| Layouts | Full Width, Canvas, standard page, blog/archive, search, single post and 404 templates | — |
| WooCommerce | Product grid styling, 2–4 columns, products per page, zoom/lightbox/slider gallery support, cart contents under the header cart, quick view, percentage sale badges | Swatches, wishlist, filters and checkout builder use WooCommerce extensions |
| Motion | Scroll reveal, subtle transitions and mobile menu; respects Reduce Motion | — |
| Speed | Small theme script, one render-blocking stylesheet (small ones are put into the page), responsive WordPress images sized to their builder column or blog card, eager loading for the lead image, builder CSS only where used, no external font/CDN dependency by default | LiteSpeed Cache handles page cache and optional CSS/JS/lazy-load optimization |
| SEO | WordPress title support, semantic landmarks, a meta description on every indexed page, canonical addresses for lists and their pages, one main heading on every page, article dates, and Open Graph / Twitter card tags, all stepping aside for SEO plugins; builder pages get excerpts, one main heading (a hidden page title on title-less templates) and canonical addresses for list pages, and the editor warns about a missing or repeated H1 | Yoast, Rank Math or AIOSEO for meta, canonical, structured data and sitemap; Rank Math is handed builder pages as visitors see them (description, share picture, image sitemap, link counts, editor analysis) |
| Translation | Translation template and a complete Thai translation, including the theme's scripts; works with Loco Translate and Polylang | — |
| Extensibility | Header/Footer hooks, child-theme support, WooCommerce and RTL stylesheet | Add-on plugins or child themes provide project-specific features |

Zola is a classic PHP theme. It does not use Full Site Editing templates or block-theme patterns.
