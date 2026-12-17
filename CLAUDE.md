# CLAUDE.md — Zola theme

Guidance for Claude Code (and any AI assistant) working in this repository. **Read this first.**
This file travels with the repo, so any machine that clones it shares the same goal and conventions.

## What this is
Zola is a classic PHP WordPress theme (**no build step**) built to rival **Flatsome**.
- Parent theme: this repo (`zola`) — https://github.com/zolatheme/zola
- Child theme, active on the site: `zola-child` — https://github.com/zolatheme/zola-child
- Stack: WordPress, PHP 8.x, WooCommerce-aware. PHP, plain JS and CSS are shipped as-is (no bundler).

## 🎯 North star — the goal
Flatsome is the feature/UX benchmark. The **primary goal now is to build our own page builder, "Zola Builder"**, modeled on **Flatsome's UX Builder**: a live, drag-and-drop, front-end editor — not just the WordPress block editor.

> Owner's words (2026-12-17): *"ผมจะสร้าง page builder ขึ้นมาเอง เหมือน flatsome"* — build my own page builder, like Flatsome.

Write original code. **Do not** copy Flatsome's CSS/JS/images. **Do not** add Elementor back (removed on purpose).

## Zola Builder plan (phased — details in STATUS.md)
Content model: **nested shortcodes** in `post_content` (like Flatsome), rendered via `do_shortcode`, so pages still display without the builder active.
1. **Element engine** — register elements (Section, Row, Column, Text, Button, Image …) each with a render callback + an options schema; render nested shortcodes to HTML.
2. **Builder shell** — an "Edit with Zola Builder" button opens a screen with a live iframe preview + an element tree / inserter.
3. **Options panel + drag/drop + inline editing + live re-render + save** to `post_content`.
4. More elements, responsive controls, undo/redo, prebuilt templates.

**Builder code map** (Phase 1 done): engine in `inc/builder.php` (registry, shortcode binding on `init`, render pipeline, style helpers); core elements in `inc/builder-elements.php`. Add an element with `zola_builder_register_element( $tag, array( 'title','icon','container','options','render' ) )`; its `render` callback receives `( array $atts, string $inner )` and must escape its own output. Element tags are prefixed `zola_` (e.g. `zola_section`).

## Current state (full inventory in STATUS.md)
- Elementor fully removed.
- Five Gutenberg blocks exist as a **separate track**: Section, Icon Box, Testimonial, Call to Action, Counter (`blocks/*`). Keep them; confirm with the owner before changing how they relate to the builder.
- Security hardening done (ABSPATH guards, `edit_css` capability, password-protected featured image).
- See **STATUS.md** (status + roadmap), **README.md** (usage, Thai), **FEATURES.md** (feature table).

## Conventions — follow these
- **No build step.** Block-editor scripts are plain JS in `assets/js/blocks-editor.js` (no JSX, no bundler).
- **Every PHP file** starts with a direct-access guard:
  ```php
  if ( ! defined( 'ABSPATH' ) ) { exit; }
  ```
- **Escape all output**: `esc_html` / `esc_attr` / `esc_url`; sanitize rich text with `wp_kses_post`; validate colors with `sanitize_hex_color`; CSS lengths via `zola_sanitize_css_length()`.
- **Gutenberg blocks (current track)**: one folder per block `blocks/<name>/{block.json (apiVersion 3, category "zola"), render.php, style.css}`; the editor component goes in `assets/js/blocks-editor.js`; register through the array in `inc/blocks.php`. Dynamic blocks: `save()` returns `null`; markup comes from `render.php`.
- **i18n**: text domain `zola`. After adding translatable strings, regenerate `languages/zola.pot`:
  ```sh
  K=(--foreign-user --from-code=UTF-8 --package-name=Zola --package-version=1.0.0 --msgid-bugs-address=https://zairosoft.com -k__ -k_e -kesc_html__ -kesc_html_e -kesc_attr__ -kesc_attr_e -k_x:1,2c -kesc_html_x:1,2c -k_n:1,2)
  find . -name '*.php' -not -path './.git/*' | sed 's|^\./||' | LC_ALL=C sort | xgettext --files-from=- --language=PHP "${K[@]}" -o languages/zola.pot
  xgettext --language=JavaScript "${K[@]}" -j -o languages/zola.pot assets/js/blocks-editor.js
  ```

## Verify before committing
- PHP lint: `find . -name '*.php' -not -path './.git/*' -exec php -l {} \;`
- JS syntax: `node --check assets/js/<file>.js`
- If a local WordPress is running, confirm the site returns HTTP 200, and render-test dynamic output through a `wp-load.php` bootstrap (register check + `do_blocks` / `do_shortcode`, including XSS/edge inputs).

## Git workflow
- `main` is the default branch and has a GitHub remote. **Do not commit directly to `main`.** Branch off `main`, commit there, and let the owner review/merge.
- Keep changes focused. Tick the checkboxes in STATUS.md as items land.

## Local setup on a new machine
1. A local WordPress stack (ServBay / Local / Docker), PHP 8.x.
2. In `wp-content/themes/`, `git clone` both `zola` and `zola-child`.
3. Activate **Zola Child**. No build needed.
4. Note: Customizer settings and content live in the **database**, and media in `wp-content/uploads` — neither is in this repo. Cloning gives you the code, not the site content; migrate the DB + uploads if you need the exact site.
