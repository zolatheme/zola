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
4. More elements, responsive controls, prebuilt templates. ✅ done (17 elements, per-device values, hide per device, 9 ready-made sections, saved items, saved Blocks/footer in the builder)
5. Next ideas (not started): Slider, Video, Map, Form elements, animations, global colors in the builder.

**Builder code map**:
- `inc/builder.php` — element registry. Add an element with `zola_builder_register_element( $tag, $args )`; every argument is documented above that function. Fields with `'responsive' => true` also get `<key>_t` / `<key>_m` (tablet ≤782px, mobile ≤600px; empty = inherit); output them as CSS variables with `zola_builder_device_vars()`. Every element automatically gets the common options (spacing, hide per device, anchor, class), applied by `zola_builder_apply_common()`. `render` receives `( array $atts, string $inner, string $tag, array $node )`, must return **one root tag** (the preview puts the node id on it) and must escape its own output. Tags are prefixed `zola_`.
- `inc/builder-elements.php` — the core elements and their renderers.
- `inc/builder-templates.php` — ready-made sections and the private `zola_template` post type for saved items (`zola/v1/builder-templates`).
- `inc/builder-content.php` — the content layer: parse ↔ sanitize ↔ serialize ↔ render the node tree. It has its own parser because WordPress' shortcode regex cannot nest a tag inside itself (row in column in row). `the_content` is handled at priority 1 (elements swapped for placeholders) and 11 (put back), so `wpautop` never touches builder markup.
- `inc/builder-rest.php` — the preview page (`?zola_builder_preview=1`) and `POST zola/v1/builder/<id>/preview|save`, both gated by `edit_post`.
- `inc/builder-admin.php` — launchers, the shell route `?zola_builder=<id>`, interface strings.
- `assets/js/builder-app.js` — the editor. It works on the same-origin preview document directly. `assets/css/builder-app.css` styles the interface, `builder-preview.css` the outlines in the frame, `builder.css` the live site.

**Content rules — do not break these:**
- Content made outside the builder is kept verbatim (a node with an empty `tag`). Saving must never rewrite or drop it.
- Elements are stored in Shortcode blocks; posts with classic, block-free content keep plain shortcodes.
- Every option goes through `zola_builder_sanitize_value()`, on save and on render. Only non-default values are stored.
- Saving sends the content hash from when the editor opened; a mismatch returns 409 and the editor asks before overwriting.

## Current state (full inventory in STATUS.md)
- Elementor fully removed.
- Zola Builder Phases 1–4 landed (phase 4 on branch `builder-phase-4` until the owner merges it).
- Breadcrumbs, WooCommerce mini cart / quick view / sale badges (`inc/woocommerce.php`, `assets/css/woocommerce.css`), complete Thai translation.
- Five Gutenberg blocks exist as a **separate track**: Section, Icon Box, Testimonial, Call to Action, Counter (`blocks/*`). Keep them; confirm with the owner before changing how they relate to the builder.
- Security hardening done (ABSPATH guards, `edit_css` capability, password-protected featured image).
- See **STATUS.md** (status + roadmap), **README.md** (usage), **FEATURES.md** (feature table).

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
  find . -name '*.php' -not -path './.git/*' -not -path './tests/*' | sed 's|^\./||' | LC_ALL=C sort | xgettext --files-from=- --language=PHP "${K[@]}" -o languages/zola.pot
  xgettext --language=JavaScript "${K[@]}" -j -o languages/zola.pot assets/js/blocks-editor.js assets/js/builder-launch.js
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
