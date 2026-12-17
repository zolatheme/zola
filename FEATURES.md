# Zola feature map

Zola is a reusable multipurpose theme. It does not ship a fixed business homepage; pages and posts are edited in the WordPress block editor, and no page builder plugin is required. The feature groups follow the general multipurpose-theme model described on [Astra's feature page](https://wpastra.com/features/).

| Feature group | Included in Zola | Optional integration |
| --- | --- | --- |
| Customizer | Separate Header, Style, Blog, Layout, Footer, Pages, Portfolio and Share sections; WordPress keeps its Menus, Widgets, Homepage Settings and Additional CSS sections | — |
| Page editing | Dashboard shortcut creates a draft Home page and opens the block editor; full-width and canvas templates | Block plugins can add more blocks |
| Zola Blocks | Section, Icon Box and Testimonial blocks; Section has a background image, overlay and per-device spacing, Icon Box pairs an icon or image with a heading and text, Testimonial shows a quote with star rating, author and photo; Customizer colors appear in the editor palette | — |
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
| Speed | Small theme script, responsive WordPress images, eager loading for the lead image, no external font/CDN dependency | LiteSpeed Cache handles page cache and optional CSS/JS/lazy-load optimization |
| SEO | WordPress title support and semantic landmarks; avoids adding duplicate SEO meta/schema | Yoast, Rank Math or AIOSEO for meta, canonical, structured data and sitemap |
| Extensibility | Header/Footer hooks, child-theme support, WooCommerce and RTL stylesheet | Add-on plugins or child themes provide project-specific features |

Zola is a classic PHP theme. It does not use Full Site Editing templates or block-theme patterns.
