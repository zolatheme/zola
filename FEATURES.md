# Zola feature map

Zola is a reusable multipurpose theme. It does not ship a fixed business homepage; pages and posts are edited in the WordPress block editor, and no page builder plugin is required. The feature groups follow the general multipurpose-theme model described on [Astra's feature page](https://wpastra.com/features/).

| Feature group | Included in Zola | Optional integration |
| --- | --- | --- |
| Customizer | Separate Header, Style, Blog, Layout, Footer, Pages, Portfolio and Share sections; WordPress keeps its Menus, Widgets, Homepage Settings and Additional CSS sections | — |
| Page editing | Dashboard shortcut creates a draft Home page and opens the block editor; full-width and canvas templates | Block plugins can add more blocks |
| Zola Builder | Live front-end editor: drag-and-drop Section, Row, Column, Text, Button and Image elements, options panel, on-page text editing, layers, undo/redo and device previews | — |
| Zola Blocks | Section, Icon Box, Testimonial, Call to Action and Counter blocks for building feature, review, promo and stat sections; each is server-rendered with the Customizer colors available in the editor palette | — |
| Reusable Blocks | The Blocks menu manages saved Blocks (Synced Patterns); place them with `[zola_block]` or choose one as the footer | — |
| Site Builder | Links to the Header Builder and footer settings; Header Builder opens from the Zola menu and Customizer | — |
| Header/Footer | Header Builder manages one site-wide responsive header with separate desktop and mobile layouts; the footer has a menu, copyright text and back to top link | — |
| Style and layout | Accent/surface/text colors, font family, button radius, site width and reading width | — |
| Pages | Control default page title block and eyebrow on pages that use the default template | — |
| Blog | Grid/List/Cover cards, 2–4 columns, date/category/excerpt controls, optional widget sidebar, pagination and related posts | AJAX filtering requires a plugin |
| Portfolio | Archive display controls for plugin-registered `portfolio` and `project` post types; project data remains plugin-owned | Install a portfolio plugin that registers one of these post types |
| Share | Enable/disable post sharing and choose Facebook, X, LinkedIn and Copy Link | Social sharing plugins can provide additional networks |
| Layouts | Full Width, Canvas, standard page, blog/archive, search, single post and 404 templates | — |
| WooCommerce | Product grid styling, 2–4 columns, products per page, zoom/lightbox/slider gallery support | Quick View, swatches, wishlist, side cart, filters and checkout builder use WooCommerce extensions |
| Motion | Scroll reveal, subtle transitions and mobile menu; respects Reduce Motion | — |
| Speed | Small theme script, responsive WordPress images sized to their builder column, eager loading for the lead image, builder CSS only where used, no external font/CDN dependency by default | LiteSpeed Cache handles page cache and optional CSS/JS/lazy-load optimization |
| SEO | WordPress title support, semantic landmarks and a basic meta description that steps aside for SEO plugins | Yoast, Rank Math or AIOSEO for meta, canonical, structured data and sitemap |
| Extensibility | Header/Footer hooks, child-theme support, WooCommerce and RTL stylesheet | Add-on plugins or child themes provide project-specific features |

Zola is a classic PHP theme. It does not use Full Site Editing templates or block-theme patterns.
