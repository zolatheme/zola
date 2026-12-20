# Zola — สถานะและโรดแมป

> อัปเดต: 2026-12-19 · เวอร์ชันธีม 1.0.0 · ล่าสุด: ชุด element 100 ตัวครบทุกเฟส A–E (branch `builder-blocks`: เฟส E = wishlist, ส่วนลดตามจำนวน, จัดส่งฟรี, วันจัดส่ง, ไอคอนชำระเงิน, ขั้นตอนสั่งซื้อ, ตัวกรองสินค้า), เฟส A (20 element ใหม่ แบ่ง 7 กลุ่ม), ชุดไอคอน, lightbox, จัดโครงสร้างไฟล์ใหม่ตามหน้าที่ (`inc/` และ `assets/` แยกโฟลเดอร์, element ของ builder ไฟล์ละตัว), ย้ายบล็อกทั้ง 5 เข้า Zola Builder, ต่อยอดฟอร์มและ Hotspot (ช่องฟอร์มกำหนดเอง, กล่องข้อความในหลังบ้าน, ลากจุด Hotspot ในตัวแก้ไข), เฟส 6.6 เสร็จ (Price Table, Team, Countdown, Map, Hotspot, Contact Form + global colors, animation), 6.5 (ชุดสไตล์สำเร็จรูป + รูปทรงที่ขอบ), 6.4 (element Products), 6.3 (element Posts), 6.2 (ตัวควบคุม option), 6.1 (ชุด option ใช้ซ้ำ), Zola Builder เฟส 5.2 (Video), 5.1 (Slider), กู้คืนชุดทดสอบ, เฟส 4, breadcrumbs, WooCommerce, แปลไทย
>
> เอกสารนี้สรุปว่าอะไร **ทำแล้ว / กำลังทำต่อ / ยังไม่ได้ทำ** สำหรับนักพัฒนาธีม
> รายการความสามารถแบบตาราง: [FEATURES.md](FEATURES.md) · วิธีใช้: [README.md](README.md) · ทิศทางและกฎการทำงานสำหรับ AI: [CLAUDE.md](CLAUDE.md)

## ภาพรวม

Zola เป็น classic PHP theme (ไม่มี build step) ที่ใช้ **block editor** ของ WordPress เป็นหลัก
**เอา Elementor ออกแล้ว** และกำลังสร้าง **page builder ของตัวเอง (Zola Builder)** แทนการพึ่งปลั๊กอิน page builder ภายนอก
ไซต์ที่ใช้งานจริงเปิดธีมลูก `zola-child` (แม่ = `zola`)

---

## ✅ ทำแล้ว

### โครงสร้างไฟล์ (จัดใหม่ 2026-12-19, branch `theme-structure`)
- `functions.php` เหลือแค่ค่าคงที่ แล้วโหลด `inc/init.php` ซึ่งโหลดไฟล์อื่นทั้งหมดตามลำดับเดิม (hook ถูกเพิ่มในลำดับเดิมทุกตัว)
- `inc/` แยกตามหน้าที่:
  - `functions/`: `setup.php`, `fonts.php`, `custom-css.php` และ `assets.php` (เดิมอยู่ใน `functions.php`)
  - `admin/`: dashboard, Site Builder และ `customizer/`
  - `structure/`: `head.php`, `header.php`, `posts.php` และ `breadcrumbs.php` (`header.php` กับ `posts.php` แยกจาก `template-tags.php` เดิม)
  - `builder/`
  - `blocks/`
  - `extensions/cookie-consent/`
  - `integrations/`: `multi-language/` และ `seo-plugins/`
  - `woocommerce/`
- **element ของ Zola Builder ไฟล์ละตัว** ใน `inc/builder/elements/` (45 ไฟล์ แต่ละไฟล์ลงทะเบียน element ของตัวเองบน `init` ลำดับ 9 และมี renderer ของมันเอง) · `inc/builder/elements.php` เก็บ helper ที่ใช้ร่วมกันและรายชื่อไฟล์ที่ต้องโหลด **ลำดับในรายชื่อ = ลำดับในแผง element** · `inc/builder-elements-extra.php` ถูกรวมเข้ามาแล้ว
- `assets/` แยกตามหน้าที่:
  - `css/builder/`: `content.css`, `extra.css`, `editor.css`, `preview.css` และ `elements/`
  - `css/admin/`
  - `js/builder/`: `editor.js`, `launch.js` และ `extra.js`
  - `js/admin/`
  - `js/extensions/`
  - `img/` (เดิม `images/`)
- ชื่อ handle ของ CSS/JS ไม่เปลี่ยน (เช่น `zola-builder`, `zola-builder-extra`, `zola-builder-app`) ธีมลูกที่อ้าง handle จึงไม่พัง
- ตรวจแล้ว:
  - ฟังก์ชัน, hook, ทะเบียน element (รวมลำดับ) และ HTML ของ ready-made section กับ preset ทุกตัวเหมือนเดิม (ต่างแค่ค่าที่ขึ้นกับเวลา)
  - หน้าแรก, ค้นหา, หมวดหมู่, หน้า, โพสต์ ได้ HTML เหมือนเดิม (ต่างแค่ path ของไฟล์)
  - ข้อความแปลไทย 936/936 เหมือนเดิม
- **template แยกเป็นชิ้น** (2026-12-19): ไฟล์ template หลักเหลือแค่เปิด `<main>` แล้วเรียก `get_template_part()` ธีมลูกจึงแทนทีละชิ้นได้โดยก๊อปไฟล์เดียว:
  - `template-parts/pages/`: `page-title.php` (แถบหัวเรื่องของหน้าและรายการ ใช้ร่วมกัน 4 ที่), `page.php` และ `not-found.php`
  - `template-parts/posts/`: `archive.php` (รายการการ์ด ใช้ร่วมกันใน blog, archive และ search), `content-card.php`, `single.php`, `share.php` และ `related.php`
  - `template-parts/footer/footer.php`
  - `sidebar.php`
  - header ยังวาดจาก `inc/structure/header.php` เพราะ Header Builder สร้างจากค่าใน Customizer
  - ชื่อไฟล์ page template (`template-full-width.php`, `template-canvas.php`) คงเดิม เพราะหน้าเก็บชื่อไฟล์ไว้ใน `_wp_page_template`
  - ตรวจแล้ว: เรนเดอร์ 25 แบบ (blog, แบ่งหน้า, sidebar, footer block, โพสต์ที่มีแท็ก/คอมเมนต์/โพสต์ที่เกี่ยวข้อง/แบ่งหน้า/ปิดแชร์, หน้า, ซ่อนหัวเรื่อง, Full Width, Canvas, หมวดหมู่, คำอธิบาย, แท็ก, ผู้เขียน, วันที่, ค้นหาเจอ/ไม่เจอ, 404) ได้ HTML เหมือนเดิมทุกหน้า (ต่างแค่ช่องว่างระหว่างแท็ก)

### โครงสร้าง & Templates
- **Header Builder** — header เดียวทั้งไซต์ แยก desktop/mobile พร้อม sticky header, store header, search, mobile menu/overlay
- **Footer** — เมนู + copyright + back-to-top หรือเลือก saved block เป็น footer ได้
- Templates: `page`, `single`, `archive`, `search`, `404`, `index` (blog), `woocommerce` wrapper
- **Breadcrumbs** ของธีมเอง (เปิดใน Customizer › Layout, ปิดเป็นค่าเริ่มต้น) พร้อม microdata — ถ้ามี Yoast/Rank Math จะใช้ของปลั๊กอินแทน
- เมนูหลักรองรับ 3 ชั้น (ชั้นที่ 3 กางออกด้านข้าง และพลิกกลับเมื่อชนขอบจอ)
- ตัวเลือก "แสดงโลโก้เป็นสีดำบน header สีอ่อน" สำหรับโลโก้สีขาว (Site Identity)
- Page templates: **Zola Full Width**, **Zola Canvas** (ไม่มี header/footer)
- template แยกเป็นชิ้นใน `template-parts/` (ดูหัวข้อโครงสร้างไฟล์ด้านบน) · `template-parts/posts/content-card.php` (การ์ดโพสต์)

### Customizer
- หมวด: Header (+ Main / Bottom / Mobile Menu / Sticky / Store / Search / Dropdown), Style, Blog, Layout, Footer, Pages, Portfolio, Share, WooCommerce, Cookie Consent
- Custom CSS (desktop/tablet/mobile), typography, สี, button radius, site/reading width

### Block editor — ธีมไม่มีบล็อกของตัวเองแล้ว
- **บล็อกทั้ง 5 (Section, Icon Box, Testimonial, Call to Action, Counter) ย้ายเข้า Zola Builder แล้ว** (เจ้าของสั่ง 2026-12-18) — โฟลเดอร์ `blocks/` และ `assets/js/blocks-editor.js` ถูกลบ:
  - Icon Box, Testimonial, Call to Action, Counter: เดิม builder เรียก `render.php` ของบล็อกมาวาด ตอนนี้ builder วาดเอง (`inc/builder/elements/`), CSS อยู่ที่ `assets/css/builder/elements/{icon-box,testimonial,counter,cta}.css` (ตัวละไฟล์ พิมพ์ inline ใน `<head>` เฉพาะหน้าที่ใช้), ตัวนับเลขวิ่งยังอยู่ใน `theme.js` · HTML เหมือนเดิมทุกอย่าง ยกเว้นไม่มี class `wp-block-zola-*`
  - Section: builder มี element Section ของตัวเองอยู่แล้ว · รูปพื้นหลังและสีทับของ Section/Slide ใน builder เดิมใช้ฟังก์ชันและ CSS ของบล็อก ตอนนี้เป็นของ builder (`zola_builder_background()`, class `zola-el-bg` ใน `assets/css/builder/content.css`) · `zola_sanitize_css_length()` / `zola_sanitize_css_sides()` ย้ายไป `inc/builder/builder.php`
  - สีธีมที่เลือกให้วงกลมหลังไอคอนและสีทับพื้นหลัง ตอนนี้ตามสีใน Customizer (เดิมบล็อกรับได้แค่ hex)
  - ในเว็บไม่มีโพสต์ไหนใช้บล็อกเหล่านี้ ยกเว้น "Zola Footer Demo" (id 74, ไม่ได้ตั้งเป็น footer) ที่ใช้บล็อก Section: ข้อความยังแสดงครบ แต่พื้นสีเข้มและระยะห่างหาย และหน้าแก้ไขจะเตือนว่าไม่รู้จักบล็อกนี้ — ไม่ได้แก้ข้อมูลในเว็บ
- เมนู **Blocks** จัดการ saved block (synced patterns) + shortcode `[zola_block]` + เลือกเป็น footer ได้ · ชุดสีจาก Customizer เป็น palette ของ block editor (`inc/blocks/blocks.php`)

### เอา Elementor ออก
- ลบ widget, locations/conditions และ theme support ออกจากทุก template, functions, customizer และ template-tags

### ความปลอดภัย (ในโค้ดธีม)
- เติม `ABSPATH` guard ให้ 12 ไฟล์ template (เปิดตรง ๆ ไม่หลุด path)
- Custom CSS ใช้ capability `edit_css`
- ซ่อนภาพปกเมื่อโพสต์ล็อกรหัสผ่าน (single)

### i18n & รองรับ
- text domain `zola`, ไฟล์ `languages/zola.pot`, รองรับ Polylang/Loco Translate, RTL, `prefers-reduced-motion`
- **แปลไทยครบทุกข้อความ** (`languages/th.po` + `.mo` + `.l10n.php` + JSON ของสคริปต์ธีม) — ไฟล์จาก Loco/WordPress.org ใน `wp-content/languages/themes` โหลดก่อนและชนะ แต่ข้อความที่ไฟล์นั้นไม่มีจะใช้ของธีม; สร้างไฟล์ที่ compile ใหม่ด้วย `php tests/translations.php`
  - compile แล้วครบ 969 ข้อความ รวมของเฟส 5–6.6 และฟอร์ม/ข้อความในหลังบ้าน (2026-12-18) — ถ้าเครื่องไหนไม่มี WordPress ให้แก้ `th.po` ไว้ แล้วรัน `php tests/translations.php` บนเครื่องที่มี

### Blog / WooCommerce / Performance
- `comments.php` — รายการคอมเมนต์ ฟอร์มตอบกลับ และสไตล์ของธีม
- Blog: grid/list/cover cards, sidebar, pagination, related posts, share
- WooCommerce: `add_theme_support( 'woocommerce' )`, shop wrapper, สไตล์แยกไฟล์ `assets/css/woocommerce.css` (โหลดเฉพาะเมื่อมี WooCommerce)
  - **mini-cart** เมื่อชี้ที่ตะกร้าใน header (อัปเดตผ่าน cart fragments, ไม่แสดงในหน้าตะกร้า/ชำระเงิน)
  - **Quick view** — ปุ่มบนสินค้าเปิด `<dialog>` โหลดผ่าน REST `zola/v1/quick-view/<id>`
  - **ป้ายลดราคา** แบบเปอร์เซ็นต์ (-20%) หรือคำว่า "Sale!"
  - เปิด/ปิดทั้งสามอย่างได้ใน Customizer › WooCommerce
- Lighthouse ในเครื่อง (2026-12-18, หน้าแรก/หน้า builder/โพสต์, มือถือ+เดสก์ท็อป): Performance 99–100, Accessibility 100, Best Practices 96 (100 เมื่อมี Site Icon), SEO 100 (หน้าแรก 91 จนกว่าจะใส่ Tagline) — ยังไม่ได้วัดบนเซิร์ฟเวอร์จริง
- ร้านทดสอบ (WooCommerce + สินค้าตัวอย่าง, gzip): หน้า shop/สินค้า 98–100 ทุกหมวด มือถือ — หน้า **ตะกร้า** (Cart block ของ WooCommerce เอง) มือถือ ~75 และ SEO 61 เพราะตั้ง noindex โดยตั้งใจ ไม่ใช่โค้ดธีม
- เป็นมิตรกับ LiteSpeed: `fetchpriority`/`loading`/`data-no-lazy` บนภาพแรก
- **ตรวจ Zola Builder ตามหลัก SEO / PageSpeed / GTmetrix** (2026-12-18) บนหน้าที่มีทุก element และทุก section สำเร็จรูป: Lighthouse 13.9 มือถือและเดสก์ท็อป Performance 100, Accessibility 100, Best Practices 96 (ติดแค่ `/favicon.ico` 404 เพราะยังไม่มี Site Icon), SEO 100 — สิ่งที่แก้:
  - โพสต์ที่สร้างด้วย builder ไม่มี excerpt (shortcode ถูกตัดทิ้งหมด) → สร้างจากข้อความใน element (`zola_builder_excerpt()`), meta description ใช้ข้อความเดียวกัน (`zola_builder_plain_text()`)
  - เทมเพลต Full Width / Canvas ไม่มีชื่อหน้า → ถ้าเนื้อหาไม่มี H1 จะใส่ชื่อหน้าเป็น H1 ที่ซ่อนไว้ให้เครื่องมือค้นหา (`zola_the_content_with_title()`) และตัวแก้ไขเตือนเมื่อหน้าไม่มี H1 หรือมีมากกว่าหนึ่ง
  - Open Graph / Twitter card (`zola_print_social_meta()`) — รูปจาก featured image หรือรูปแรกของหน้า builder; หลบให้ปลั๊กอิน SEO และ Jetpack
  - หน้าที่ 2+ ของ Posts/Products ใช้ canonical ของหน้านั้นเอง (`zola_builder_canonical_list_page()`)
  - จุดของ Slider ขยายพื้นที่กดเป็น 24×24 (Accessibility 97 → 100), วงกระเพื่อมของ Hotspot เปลี่ยนเป็น transform/opacity บน `::before` (ไม่ repaint), รูปใน Icon Box ใช้ `sizes` ตามขนาดไอคอน, ปุ่ม "Read more" ใน section สำเร็จรูปเปลี่ยนเป็น "Read our story" (ข้อความลิงก์ที่บอกความหมาย)
  - **ตรวจทั้งธีม** (2026-12-18) หน้าแรกแบบรายการโพสต์, หน้า 2, โพสต์ (มีรูป คอมเมนต์ และโพสต์ที่เกี่ยวข้อง), หน้า, หมวดหมู่ (มี/ไม่มีคำอธิบาย), แท็ก, ผู้เขียน, เดือน, ค้นหา, 404 + ร้านทดสอบ (shop, สินค้า, หมวดสินค้า): ทุกหน้า Performance 100, Accessibility 100, SEO 100 (เดิม 91 ใน 6 แบบ), Best Practices 96 (favicon) — ร้านทดสอบ 98–100 ทุกหมวด Best Practices 100. สิ่งที่แก้:
    - meta description ทุกหน้าที่ถูก index: รายการที่ไม่มีคำอธิบายใช้ชื่อ + ชื่อเรื่องที่แสดง (`zola_listing_summary()`), ผู้เขียนใช้ bio, post type ใช้คำอธิบายของมัน
    - canonical + og:url ของรายการทั้งหมดพร้อมเลขหน้า (`zola_listing_url()`) — WordPress ใส่ให้แค่โพสต์/หน้า
    - `page.php` ที่ซ่อนชื่อหน้า และหน้าแรกแบบ static ได้ H1 ซ่อน (หน้าแรกใช้ชื่อเว็บ)
    - รูปในการ์ดโพสต์ใช้ `sizes` ตามคอลัมน์/เลย์เอาต์/sidebar (`zola_post_card_sizes()`) และของ element Posts ตามคอลัมน์ของมัน — เดิมบอกเบราว์เซอร์ว่ากว้าง 1024px
    - การ์ดในโพสต์ที่เกี่ยวข้องเป็น h3 (`'heading'` ของ `content-card`), วันที่โพสต์เป็น `<time datetime>`, `article:published_time` / `modified_time`
    - `blocks.css` และ style.css ของ child ถูกใส่ในหน้าเลย (WordPress inline ให้) เหลือ CSS ที่บล็อกการแสดงผลไฟล์เดียวคือ `theme.css`
    - หน้าค้นหา SEO 54 เพราะ WordPress ตั้ง noindex ไว้ ซึ่งถูกต้องแล้ว (ไม่ควรให้ index ผลค้นหา)
  - **รองรับ Rank Math SEO** (2026-12-18, Rank Math 1.0.285) — `inc/integrations/seo-plugins/seo-plugins.php`:
    - เดิมธีมหลบทันทีที่มี Rank Math แต่ Rank Math ไม่พิมพ์อะไรจนกว่าจะผ่าน setup wizard (เชื่อมบัญชีหรือกด skip) → หน้าเว็บไม่มี description/OG เลย ตอนนี้ธีมหลบเมื่อ Rank Math ทำงานจริง (`rank_math()->frontend`) และมี filter `zola_has_seo_plugin`
    - ส่งให้ Rank Math: `%excerpt%` จากข้อความใน builder (Rank Math ตัด shortcode ทิ้งก่อนส่งให้ filter จึงอ่านเนื้อหาจริงเอง), รูปแรกของ builder เป็น og:image, รูปทั้งหมดใน image sitemap, HTML จริงให้ link counter, HTML จริงให้ content analysis ในหน้าแก้ไขโพสต์ (`rank_math_content`, `assets/js/admin/seo-plugins.js`), เลขหน้าของ Posts/Products ใน canonical, description ของรายการที่ Rank Math ปล่อยว่าง
    - breadcrumbs ไม่ว่างเปล่าเมื่อปิดใน Rank Math (เดิมพิมพ์ `<nav>` เปล่า) และไม่ซ้อน `<nav>` สองชั้น; การ์ดโพสต์แสดง primary category ของ Rank Math/Yoast
    - ทดสอบแบบ Rank Math ทำงานจริงใน process แยก (`tests/seo-plugin-head.php`) โดยไม่แก้ค่าในเว็บ: tag ทุกตัวมีครั้งเดียว ไม่ซ้ำกับธีม
    - ฝั่งเว็บ: ต้องทำ setup wizard ของ Rank Math ให้เสร็จ (เชื่อมบัญชีฟรีหรือ skip) Rank Math จึงจะเริ่มทำงาน
  - ที่เหลือเป็นฝั่งไซต์/เซิร์ฟเวอร์: Site Icon, Tagline (หน้าแรกแบบรายการโพสต์ SEO 91 เพราะไม่มีคำอธิบาย), cache header ของไฟล์ static, แปลงรูปเป็น WebP (LiteSpeed Cache ทำได้) — PageSpeed Insights / GTmetrix เข้าเว็บในเครื่องไม่ได้ จึงวัดด้วย Lighthouse ในเครื่อง (GTmetrix ใช้ Lighthouse เป็นฐาน)

---

## 🚧 กำลังทำต่อ

### 🎯 เป้าหมายหลัก: Zola Builder (page builder ของเราเอง แบบลากวางแก้หน้าเว็บสด)
ลากวางแก้หน้าเว็บสด (ไม่ใช่แค่ block editor) — เก็บเนื้อหาเป็น shortcode ซ้อนกัน render ผ่าน `do_shortcode`

- [x] **เฟส 1 — Element Engine:** ลงทะเบียน element + render shortcode ซ้อน + element หลัก (Section, Row, Column, Text, Button, Image) — เสร็จ: `inc/builder/builder.php`, `inc/builder/elements/`
- [x] **เฟส 2 — Builder Shell:** ปุ่ม "Edit with Zola Builder" (admin bar + รายการ Pages/Posts) เปิดหน้าจอเต็มที่ `?zola_builder=ID` พร้อมพรีวิวสด, Elements, Layers และสลับ desktop/tablet/mobile
- [x] **เฟส 3 — แก้ไขและบันทึก:** แผง options, ลากวาง (จาก Elements, บนหน้า และใน Layers), ดับเบิลคลิกแก้ข้อความบนหน้า, เลือกรูปจากคลังสื่อ, undo/redo, บันทึกลง `post_content` พร้อมเตือนเมื่อหน้าถูกแก้จากที่อื่น — Row ซ้อน Row ได้ และเนื้อหาเดิมที่ไม่ได้ทำด้วย builder ถูกเก็บไว้ตามเดิม
- [x] **เฟส 4.1 — element เพิ่ม:** Heading, Spacer, Divider, Icon Box, Accordion, Tabs, Testimonial, Counter, Call to Action, Gallery (รวม 16 ตัว จัดกลุ่ม Layout / Content / Media) + เลือก page template จากแถบบนของ builder
- [x] **เฟส 4.2 — ค่าแยกตามจอ:** option ที่มีไอคอนจอปรับแยก desktop/tablet (≤782px)/mobile (≤600px) ได้ (ค่าว่าง = ใช้ค่าจากจอที่ใหญ่กว่า) + ทุก element มีระยะบน/ล่าง, ซ่อนตามจอ, anchor และ CSS class
- [x] **เฟส 4.3 — เทมเพลต:** section สำเร็จรูป 9 แบบ (Hero, รูป+ข้อความ, ฟีเจอร์, ตัวเลข, รีวิว, ราคา, FAQ, CTA, ติดต่อ) + บันทึก element/section ของตัวเองไว้ใช้ซ้ำ (ปุ่มดาว)
- [x] แก้ **saved Block** (รวมบล็อกที่ใช้เป็น footer) ด้วย builder ได้ — พรีวิวแสดงในตำแหน่งจริงของหน้า + ปุ่ม "Edit with Zola Builder" ใน block editor
- [x] **เฟส 5.1 — Slider:** element **Slider** + **Slide** — แถบสไลด์แบบ scroll-snap ที่ปัด/เลื่อนได้แม้ปิด JavaScript, ลูกศร, จุดบอกตำแหน่ง, เลื่อนเองพร้อมปุ่มหยุด, จำนวนสไลด์ต่อจอแยก desktop/tablet/mobile, สไลด์ตั้งพื้นหลัง/overlay/ความสูงเองได้ (ไม่ใช้ library ภายนอก)
- [x] **เฟส 5.2 — Video:** element **Video** — YouTube, Vimeo หรือไฟล์วิดีโอของไซต์เอง · YouTube/Vimeo จะ**ยังไม่ถูกเรียกเลย**จนกว่าผู้ชมจะคลิกหน้าปก (เร็วกว่าและไม่ตามรอยผู้ชมก่อนได้รับความยินยอม) · ปิด JavaScript หน้าปกก็ยังเป็นลิงก์ไปหน้าวิดีโอต้นทาง · ไฟล์วิดีโอใช้เครื่องเล่นของเบราว์เซอร์ (ปุ่มควบคุม, เล่นซ้ำ, ปิดเสียง, เล่นเองแบบเงียบเมื่อเลื่อนมาถึง และหยุดเมื่อผู้ใช้ตั้งค่าลดการเคลื่อนไหว) · เลือกสัดส่วน, ความกว้างสูงสุดแยกจอ, การจัดแนว และมุมโค้งได้
- [x] **เฟส 6 — ขยายตัวเอนจินก่อนเพิ่ม element ปลายทาง** (ลำดับที่ตกลงกัน 2026-12-18 — ทำ 6.1 กับ 6.2 ก่อน แล้วข้อที่เหลือถูกลงทุกข้อ)
  - [x] **6.1 ชุด option ใช้ซ้ำ** — element ประกาศชื่อชุดที่ต้องการใน `bundles` แล้วได้ทั้ง option, การตรวจค่า และ style/คลาส/markup ที่มันหมายถึง มี 5 ชุด: **colors** (พื้นหลัง+สีตัวอักษร), **background** (เพิ่มภาพพื้นหลัง+overlay), **spacing** (ระยะใน+ความสูงขั้นต่ำ แยกจอ), **box** (มุมโค้ง+เส้นขอบ) และ **typography** (การจัดแนว+ขนาดตัวอักษร+สี แยกจอ) · element ที่ย้ายมาใช้: Section, Column, Slide, Heading, Text — นิยาม element สั้นลงสุทธิ 44 บรรทัด โดยหน้าเว็บออกเหมือนเดิม · ของแถม: Column มีความสูงขั้นต่ำและเส้นขอบ, Slide มีเส้นขอบ, Heading ใช้สีแบบเดียวกับ Text · `var_prefix` กันไม่ให้ element ซ้อนอ่านค่าตัวแปร CSS ของตัวครอบ
  - [x] **6.2 ตัวควบคุม option เพิ่ม** — **แถบเลื่อน** พร้อมตัวเลขข้างๆ (`'control' => 'range'`) · **ปุ่มเรียงแถวแทน dropdown** (`'control' => 'buttons'`) — ใช้กับการจัดแนวทุกตัว · **ระยะใน 4 ด้านในตัวเดียว** (ชนิดค่าใหม่ `sides` + `zola_sanitize_css_sides()` เก็บสั้นที่สุดเสมอ เช่น 4 ช่องเท่ากัน → ค่าเดียว) · **กลุ่ม option ยุบ/กางได้ตามหัวข้อ** (`zola_builder_option_groups()`: ภาพพื้นหลัง / เส้นขอบและมุม / ระยะฯ — หัวข้อที่ไม่มี field จะไม่ถูกแสดง) · **เลือกไฟล์ชนิดใดก็ได้จากคลังสื่อ** (`'library' => 'video'`) — Video เลือกไฟล์จากคลังสื่อได้แล้ว ไม่ต้องวาง URL อย่างเดียว
  - [x] **6.3 element รายการโพสต์ (query)** — element **Posts** · เลือก post type ได้ทุกชนิดที่เปิดสาธารณะ, กรองตาม slug ของหมวดหมู่/แท็ก, กำหนดจำนวนและคอลัมน์แยกจอ, เลย์เอาต์ ตาราง/รายการ/ภาพเต็มใบ, การเรียงลำดับ 5 แบบ และข้าม N รายการแรก · ใช้ **การ์ดโพสต์ของธีมเอง** (`template-parts/posts/content-card.php`) เลย markup กับหน้า blog ตรงกัน · ส่วนท้ายเลือกได้: เลขหน้า / ลิงก์ใหม่กว่า-เก่ากว่า / ปุ่มโหลดเพิ่ม (ปิด JavaScript ปุ่มก็ยังเป็นลิงก์ไปหน้าถัดไปตามปกติ) · **query สร้างจาก option ของ element เท่านั้น ไม่รับจาก request** — route `GET zola/v1/posts/<id>` รับแค่ลำดับที่ของ element ในหน้ากับเลขหน้า
  - [x] **6.4 element Products** — element **Products** ต่อยอดจาก 6.3 · เลือกได้ว่าจะแสดงสินค้าทั้งหมด / สินค้าแนะนำ / ที่ลดราคา, กรองตาม slug ของหมวดหมู่และแท็กสินค้า, จำนวนและคอลัมน์แยกจอ (มือถือ 2 คอลัมน์), เรียงได้ 9 แบบ รวมราคาต่ำ-สูง ขายดี และคะแนน · ใช้ **การ์ดสินค้าของปลั๊กอินร้านค้าเอง** (`content-product.php`) markup จึงตรงกับหน้าร้าน และปุ่มเพิ่มลงตะกร้า/quick view/ป้ายลดราคาของธีมทำงานตามปกติ · เคารพการตั้งค่าของร้าน: สินค้าที่ซ่อนจากแคตตาล็อกไม่ถูกแสดง และถ้าร้านตั้งให้ซ่อนของหมดสต็อกก็ซ่อนตาม · ส่วนท้ายใช้ชุดเดียวกับ Posts (เลขหน้า / ใหม่กว่า-เก่ากว่า / โหลดเพิ่ม) · route เปลี่ยนเป็น `GET zola/v1/list/<posts|products>/<id>` ใช้ร่วมกันทั้งสอง element · ถ้าไม่ได้เปิดปลั๊กอินร้านค้า element จะไม่โผล่ในแผงแทรก และในหน้าเว็บจะว่าง (เฉพาะคนที่แก้ไขหน้าได้จะเห็นคำอธิบายว่าทำไม)
  - [x] **6.5 preset ต่อ element + shape divider** — **ชุดสไตล์สำเร็จรูป**: element ประกาศ `presets` (ชื่อ → label + atts) แล้วแผง options แสดงเป็น **แผ่นตัวอย่างหนึ่งใบต่อหนึ่งสไตล์ วาดจากค่าที่สไตล์นั้นตั้งเอง** (สีพื้น สีตัวอักษร มุมโค้ง เส้นขอบ) คลิกเดียวตั้งทุก option พร้อมกันเป็น undo ก้อนเดียว และใบที่ตรงกับค่าปัจจุบันถูกทำเครื่องหมายไว้ · ตอนนี้ Section (เรียบ/สว่าง/เข้ม/สีหลัก), Column (เรียบ/การ์ด/มีเส้นขอบ/เข้ม) และ Slide (4 แบบ) · กฎที่บังคับด้วยชุดทดสอบ: ทุกสไตล์ของ element เดียวกันต้องตั้ง option ชุดเดียวกัน สลับไปมาจึงไม่มีค่าค้าง · **รูปทรงที่ขอบ (shape divider)**: ชุด option ใหม่ `shapes` — เลือกรูปทรงที่ขอบบน/ขอบล่างได้อย่างละแบบจาก 5 แบบ (เอียง โค้ง คลื่น สามเหลี่ยม บาก) พร้อมสีและความสูงแยกจอ · เป็น SVG ที่เขียนเอง ใช้ path ชุดเดียวทั้งสองขอบ (ขอบบนคือรูปเดิมพลิกกลับ) ซ่อนจาก screen reader และไม่ขวางการคลิก
  - [x] **6.6 element ปลายทาง** — ไฟล์ใน `inc/builder/elements/` (`price-table.php`, `team-member.php`, `countdown.php`, `map.php`, `hotspot-image.php`, `form.php`) · CSS/JS แยก (`assets/css/builder/extra.css`, `assets/js/builder/extra.js`) **โหลดเฉพาะหน้าที่ใช้** ผ่าน argument ใหม่ `scripts` ของ element · Lighthouse หน้าที่มีครบทั้ง 6 ตัว: มือถือและเดสก์ท็อป Performance 100, Accessibility 100, Best Practices 96 (ขาด Site Icon), SEO 100
    - [x] **Price Table** — ชื่อแพ็กเกจ ราคา (สกุลเงิน/หลังราคา/ข้อความเล็ก) รายการสิ่งที่รวม ป้าย และปุ่ม · "เน้นแพ็กเกจนี้" ทำกรอบสีหลัก + ปุ่มหลัก · ใช้ชุด option colors + box · section สำเร็จรูป "ราคา" เปลี่ยนมาใช้ element นี้
    - [x] **Team Member** — รูป (วงกลม/มุมมน/สี่เหลี่ยม) ชื่อ ตำแหน่ง ข้อความแนะนำ และลิงก์ (อีเมล, เว็บไซต์, LinkedIn, Facebook, Instagram, X, YouTube, LINE) ในกลุ่ม "ลิงก์" · อีเมลถูกเข้ารหัสด้วย `antispambot()` ไม่โผล่เป็นข้อความตรง ๆ
    - [x] **Countdown** — ชนิด option ใหม่ `datetime` (ตัวเลือกวันเวลาในแผง, ใช้เขตเวลาของเว็บ, ตัดวันที่ไม่มีจริงทิ้ง) · server พิมพ์เวลาที่เหลือไว้ จึงเห็นแม้ปิด JS · JS นับต่อจากนาฬิกาผู้ชม เลยถูกต้องแม้หน้าเว็บมาจาก cache · หมดเวลาแล้วแสดงข้อความที่ตั้งไว้ · `role="timer"`
    - [x] **Map** — เหมือน Video: **ไม่เรียก Google Maps จนกว่าผู้ชมจะกด** (เลือกให้โหลดเมื่อเลื่อนมาถึงได้) · ปิด JS หน้าปกเป็นลิงก์เปิดแผนที่ · ความสูงแยกจอ · ไม่ต้องใช้ API key
    - [x] **Hotspot Image** — รูป + จุด (element ลูก Point: ตำแหน่ง x/y %, หัวข้อ, ข้อความ) · แต่ละจุดเป็น `<details>` เปิดปิดได้โดยไม่ต้องใช้ JS · การ์ดเปิดเข้าหากลางรูปเมื่อจุดอยู่ใกล้ขอบ · JS แค่ปิดจุดอื่น/ปิดด้วย Escape/คลิกที่อื่น · **ในตัวแก้ไข: ลากจุดบนรูปเพื่อย้าย, ดับเบิลคลิกที่รูปเพื่อเพิ่มจุดตรงนั้น, ปุ่มลูกศรเลื่อนจุดที่เลือก (Shift = ทีละ 5%)** · การกดลูกศรต่อเนื่อง undo รวมเป็นครั้งเดียว · ระหว่างแก้ไขการ์ดแสดงเฉพาะจุดที่เลือก จึงไม่บังรูป
    - [x] **Contact Form** — ชื่อ อีเมล ข้อความ (+ เบอร์โทร, หัวเรื่อง, ยอมรับนโยบายความเป็นส่วนตัว เลือกได้) ส่งด้วย `wp_mail` พร้อม Reply-To · **อีเมลผู้รับไม่เคยรับจาก request**: ค่าตั้งของฟอร์มถูกปิดผนึก (sodium secretbox, กุญแจจาก salt ของเว็บ) ไว้ในหน้า อ่านหรือแก้ไม่ได้ · กันสแปม: ช่องดักบอท, เวลาที่ลงนามไว้ (ส่งเร็วกว่า 3 วินาทีถูกปฏิเสธ), จำกัด 5 ข้อความ/10 นาที/ผู้ชม (filter `zola_form_limit`) · ปิด JS ก็ส่งได้ (POST แล้ว redirect กลับเฉพาะในเว็บตัวเอง) · มี JS ส่งในที่และแสดงผลใน `aria-live` · ตอบกลับเป็นภาษาของหน้าที่ฟอร์มอยู่ · hook: `zola_form_send_email` (เก็บที่อื่นแทนอีเมล), `zola_form_sent` · section สำเร็จรูป "ติดต่อ" ใช้ฟอร์มนี้แทนข้อความให้วาง shortcode
    - [x] **ช่องฟอร์มกำหนดเอง** — element ลูก **Form Field** (ปุ่ม "เพิ่ม: ช่องในฟอร์ม" ในแผงตั้งค่าของฟอร์ม) · 11 ชนิด: ข้อความสั้น/ยาว, อีเมล, โทรศัพท์, ที่อยู่เว็บ, ตัวเลข, วันที่, รายการเลื่อนลง, เลือกข้อเดียว, เลือกหลายข้อ, ช่องติ๊กช่องเดียว · ตั้งได้ว่าต้องกรอกไหม, คำแนะนำในช่อง, กว้างเต็มหรือครึ่ง (ครึ่งสองช่องอยู่แถวเดียวกัน บนมือถือเรียงลงมา) · ช่องที่ซ่อนบางจอจะไม่บังคับกรอก · **สิ่งที่ช่องถามถูกปิดผนึกไปกับฟอร์ม** เซิร์ฟเวอร์จึงตรวจคำตอบกับฟอร์มตามที่แสดงจริง: ตัวเลือกที่ไม่ได้เสนอ, อีเมล/URL/ตัวเลข/วันที่ผิดรูป, ยาวเกิน ถูกปฏิเสธพร้อมบอกชื่อช่อง · ช่องข้อความหลักตั้งได้ว่า ต้องกรอก/ไม่บังคับ/ไม่ถาม · ฟอร์มเดิมที่ไม่มีช่องเพิ่มทำงานเหมือนเดิม
    - [x] **ข้อความในหลังบ้าน** (`inc/builder/messages.php`) — ฟอร์มเลือกได้ว่าส่งไป **อีเมลและหลังบ้าน (ค่าเริ่มต้น) / อีเมลเท่านั้น / หลังบ้านเท่านั้น** · เมนู "ข้อความติดต่อ" พร้อมตัวเลขข้อความใหม่ · รายการ: หัวเรื่อง, ผู้ส่ง, หน้าที่ส่งมา, วันที่ · เปิดอ่านแล้วหายจากข้อความใหม่ · หน้าข้อความแสดงทุกคำตอบ, ปุ่มตอบกลับทางอีเมล, บอกว่าส่งอีเมลสำเร็จไหม · **เก็บก่อนส่งอีเมล** ถ้าเว็บส่งอีเมลไม่ได้ ข้อความก็ไม่หาย · post type ส่วนตัว ไม่มีหน้าบนเว็บ ไม่อยู่ใน REST อ่านได้เฉพาะ Editor/Admin เขียนเองไม่ได้ · ต่อกับเครื่องมือ **Export/Erase Personal Data** ของ WordPress ตามอีเมล และเพิ่มข้อความแนะนำในหน้านโยบายความเป็นส่วนตัว
    - [x] แก้บั๊กที่เจอระหว่างทาง: element ที่ตัวแก้ไขสั่ง render ผ่าน REST ไม่ถูกนับเป็น preview (Hotspot ที่ยังไม่มีรูปไม่แสดงจุด, Map แบบโหลดเมื่อเห็นจะโหลด Google ในตัวแก้ไข) · ที่อยู่หน้าของฟอร์มซ้อน `/wordpress/wordpress/` บนเว็บที่ติดตั้งในโฟลเดอร์ย่อย (ส่งแบบไม่มี JS แล้วกลับไปหน้า 404) · การ์ด Hotspot ที่เปิดขึ้นด้านบนบังจุดของตัวเอง
    - [x] **ส่งออกข้อความเป็น CSV** — ปุ่ม "ดาวน์โหลด CSV" เหนือรายการข้อความ (เฉพาะผู้ที่อ่านข้อความของทุกคนได้) · คอลัมน์: วันที่ได้รับ, ชื่อ, อีเมล, โทรศัพท์, หัวเรื่อง, ช่องที่เพิ่มเองตามชื่อช่อง, ข้อความ, หน้าที่ส่งมา · มี BOM ให้ Excel อ่านภาษาไทยถูก · ค่าที่ขึ้นต้นด้วย `= + - @` ถูกเติม `'` ไม่ให้ถูกตีความเป็นสูตร · ทดสอบ: `tests/content-form.php`, `tests/e2e/06-form-hotspot.mjs`
    - ไม่ทำ: ช่องแนบไฟล์ในฟอร์ม — เจ้าของตัดสินใจไม่ให้มี (2026-12-20) ฟอร์มจึงไม่รับไฟล์จากผู้เยี่ยมชม
    - [x] **global colors ใน builder** — ทุก option สีเลือกได้ว่าจะ "ใส่สีตายตัว" หรือ **ชี้ไปที่สีของธีม** (หลัก, สีรอง, ข้อความ, หัวข้อ, พื้นผิวเข้ม, พื้นหลังหน้า, เส้นคั่น, สำเร็จ, เตือน) · แผง options แสดงจุดสีของธีมใต้ทุกช่องสี คลิกแล้วเก็บเป็นชื่อ (`global:accent`) ไม่ใช่ค่าสี · หน้าเว็บได้ `var(--zola-accent,#2563eb)` ซึ่งเป็นตัวแปรที่ธีมพิมพ์อยู่แล้ว **แก้สีใน Customizer ครั้งเดียวย้ายทุก element ที่ชี้ไว้** · ค่าที่ไม่ใช่ทั้งชื่อสีของธีมและไม่ใช่ hex ถูกตัดทิ้งทั้งตอนบันทึกและตอน render
    - [x] **ตัวเลือก animation** — **ทุก element** เลือกอนิเมชันตอนเลื่อนมาเห็นได้ (ค่อยๆ ปรากฏ, ลอยขึ้น, ร่วงลง, มาจากซ้าย, มาจากขวา, ขยายเข้า) พร้อมความยาวและเวลารอของตัวเอง · ใช้ตัวเฝ้าดูเดิมของธีมที่มีอยู่แล้ว ไม่เพิ่ม JS ใหม่ · **ไม่มีอะไรถูกซ่อนจนกว่า `theme.js` จะติดเครื่องหมายให้หน้า** เนื้อหาจึงแสดงปกติเมื่อปิด JavaScript และบนเครื่องที่ขอ motion น้อย · ในตัวแก้ไขปิดอนิเมชันไว้ เพราะ element ที่เพิ่งวาดใหม่จะไม่มีใครเฝ้าดูและค้างล่องหน · element ที่ยังอยู่บนจอตอนเปิดหน้าจะแสดงทันทีไม่รอเลื่อน (กันภาพกระพริบ)
  - [x] **Lightbox** (2026-12-19, `inc/extensions/lightbox/`):
    - Gallery เปิดรูปขนาดใหญ่ทีละรูปในหน้าต่างซ้อน: ลูกศร, ปุ่มซ้าย-ขวาบนคีย์บอร์ด, ปัดบนมือถือ, ตัวนับ "2 จาก 5" และคำบรรยายรูปจากคลังสื่อ
    - Image เปิดได้เมื่อไม่ได้ใส่ลิงก์
    - Video จาก YouTube/Vimeo เล่นในหน้าต่างแทนในที่ ปิดหน้าต่างแล้ววิดีโอหยุด
    - ใช้ `<dialog>` ของเบราว์เซอร์: focus อยู่ในหน้าต่าง, Esc ปิด และ focus กลับไปที่ลิงก์เดิม ไม่มีไลบรารีภายนอก
    - JS 5.8 KB (บีบอัดแล้ว ~2 KB) โหลดแบบ defer และ CSS พิมพ์ inline **เฉพาะหน้าที่เปิดใช้**
    - ปิด JS ลิงก์ยังเปิดไฟล์รูป/หน้าวิดีโอตามปกติ
    - เบราว์เซอร์เลือกขนาดรูปที่พอดีจอจาก srcset
    - ทดสอบ: `tests/content-lightbox.php`, `tests/e2e/08-lightbox.mjs`
  - [x] **ชุดไอคอน** (2026-12-19, `inc/icons/`):
    - 295 ไอคอนจาก Tabler Icons 3.60.0 (MIT) แบ่ง 11 กลุ่ม: ทั่วไป, ลูกศร, ติดต่อ, ช้อปปิ้ง, ธุรกิจ, ผู้คน, เทคโนโลยี, สถานที่และการเดินทาง, สื่อและการออกแบบ, ธรรมชาติ สุขภาพ และอาหาร, แบรนด์ (LINE, Facebook, Instagram, TikTok, YouTube, X, Shopee, Visa, Mastercard, PayPal ฯลฯ)
    - เป็น SVG inline เฉพาะไอคอนที่หน้าใช้ ไม่มี icon font หรือไฟล์เพิ่ม · ใส่ `LICENSE.txt` ของชุดไว้ในธีม
    - ชนิด option ใหม่ `icon`: แผงเลือกไอคอนในตัวแก้ไข แบ่งกลุ่ม ค้นหาตามชื่อ ไอคอนที่ใช้อยู่ถูกทำเครื่องหมาย มีปุ่ม "ไม่มีไอคอน" · เลือกแต่ละครั้งเป็น undo หนึ่งขั้น · ค่าที่ไม่อยู่ในชุดถูกตัดทิ้งทั้งตอนบันทึกและตอน render
    - Icon Box: เลือกไอคอนและสีไอคอนได้ (ค่าเริ่มต้นสีหลักของธีม) ยังใช้รูปของตัวเองแทนได้ · Icon Box ใหม่และ section สำเร็จรูป "ความสามารถ" มีไอคอนมาให้
    - Button: ไอคอนหน้าหรือหลังข้อความ วาดด้วย CSS mask ลิงก์จึงมีแค่ข้อความ ยังแก้ข้อความบนหน้าได้
    - Team Member: แสดงลิงก์เป็นไอคอนแทนชื่อได้ ปุ่มกลม 40px และมีชื่อให้ screen reader
    - `zola_icon( $name, $args )` ให้ child theme/ปลั๊กอินใช้ได้ · สร้าง `set.php` ใหม่ด้วย `tests/icons.py` (ตรวจทุก shape กับรายการที่อนุญาต)
    - ทดสอบ: `tests/content-icons.php`, `tests/e2e/09-icons.mjs`

### ชุด Block Gutenberg
- ปิดแทร็กนี้แล้ว: ธีมไม่มีบล็อกของตัวเอง ทุกส่วนของหน้าเป็น element ของ Zola Builder (Accordion, Tabs, Price Table, Team Member, Gallery มีเป็น element แล้ว)

---

  - [x] **ชุด element 100 ตัว** ✅ ครบ 100 (เจ้าของสั่ง 2026-12-19: อยากได้ 100 block ตามรายการ 7 กลุ่ม) — "block" ในที่นี้คือ **element ของ Zola Builder** ไม่ใช่บล็อก Gutenberg · แผง element แบ่งเป็น 7 กลุ่ม: Layout, Content, Media, Interactive, Header and navigation, Dynamic content, Shop (กลุ่มที่ยังไม่มี element จะไม่แสดง) · ทุก element มีไอคอนจากชุดของธีม (กลุ่มใหม่ "เลย์เอาต์และส่วนติดต่อ" 48 ไอคอน)
    - [x] **เฟส A** (branch `builder-blocks`) — 20 element ใหม่ + เปลี่ยนชื่อ Spacer → Gap, Text → Rich Text, Contact Form → Form และย้ายกลุ่มให้ตรง:
      - **Flex** (เรียงแถว/คอลัมน์ จัดแนว ระยะห่าง ขึ้นบรรทัดใหม่ แยกจอ) · **Grid** (คอลัมน์เท่ากัน 1–12 แยกจอ มือถือ 1 คอลัมน์) · **Card** (กล่องมีพื้น ระยะใน มุมโค้ง เงา ยกขึ้นเมื่อชี้ ลิงก์ทั้งใบโดยตั้งชื่อลิงก์จากหัวข้อในการ์ด) · **Widget Area** (พื้นที่วิดเจ็ต "วิดเจ็ตในหน้า 1/2")
      - **Paragraph** · **List** + List Item (ไอคอนหน้ารายการ ไอคอนและลิงก์แยกรายการ) · **Icon** (บนวงกลม/สี่เหลี่ยมได้ มีชื่อให้ screen reader เมื่อเป็นลิงก์) · **Section Title** (เส้นข้าง/สองข้าง/ใต้ ลิงก์ท้ายหัวข้อ) · **Message Box** (ข้อมูล/สำเร็จ/เตือน/ปัญหา) · **Rating** (ดาวครึ่งดวงได้ อ่านเป็นรูปเดียว) · **Progress Bar** (เติมเมื่อเลื่อนมาเห็น เป็น progressbar ของ ARIA) · **HTML** (กล่องโค้ด เก็บตามที่พิมพ์สำหรับคนที่มีสิทธิ์ `unfiltered_html` คนอื่นถูกทำความสะอาดแบบโพสต์ของ WordPress)
      - **Video Button** (ปุ่มเล่นกลม เปิดวิดีโอ YouTube/Vimeo ใน lightbox ไม่เรียกทั้งสองเว็บจนกว่าจะกด) · **Image Comparer** (ก่อน/หลัง แถบเลื่อนจริง ใช้คีย์บอร์ดได้) · **Marquee** (ข้อความ/รูป/โลโก้วิ่ง ใช้แค่ transform หยุดเมื่อชี้และมีปุ่มหยุด หยุดนิ่งเมื่อขอลดการเคลื่อนไหว สำเนาที่วนซ่อนจาก screen reader และคีย์บอร์ด · รับเฉพาะ paragraph/heading/text/image/icon/button/rating)
      - **Popover** (popover ของเบราว์เซอร์ ไม่ใช้ JS ปิดด้วย Esc/คลิกข้างนอก/ปุ่มปิด) · **State Switcher** + State (เช่น รายเดือน/รายปี สลับด้วย radio + CSS ไม่ใช้ JS สูงสุด 6 แบบ) · **Share Icons** (Facebook, X, LINE, LinkedIn, WhatsApp, Telegram, Pinterest, อีเมล, คัดลอกลิงก์) · **Follow Icons** (17 เครือข่าย อีเมลซ่อนจากบอตเก็บอีเมล) · **Age Gate** (หน้าต่างยืนยันอายุ จำคำตอบในเบราว์เซอร์ตามจำนวนวัน ไม่ใช้คุกกี้ Esc ปิดไม่ได้ ปุ่ม "ไม่" ไปที่อยู่ที่ตั้งหรือแสดงข้อความ)
      - ในตัวแก้ไข: Marquee หยุดนิ่ง, Popover แสดงแผงใต้ปุ่ม, State Switcher แสดงทุกแบบพร้อมชื่อ, Age Gate เป็นกล่องบนหน้า เพื่อให้แก้ไขได้
      - JS: `interactive.js` (Image Comparer + Age Gate) และ `social.js` (ปุ่มคัดลอกลิงก์) โหลดเฉพาะหน้าที่ใช้ · CSS ของแต่ละตัวพิมพ์ inline เฉพาะหน้าที่ใช้
      - แก้บั๊กที่เจอระหว่างทาง: **builder เขียนบล็อกอื่นใหม่ตอนบันทึก** — เดิมเก็บบล็อกที่ไม่ใช่ของ builder ด้วย `serialize_block()` ทำให้ค่า `{}` กลายเป็น `[]` (เจอในหน้า Cart ของ WooCommerce) ตอนนี้ตัดข้อความเดิมของบล็อกออกมาตรงตัว (`zola_builder_top_level_blocks()`) · ปุ่มของ Age Gate ไม่หายเมื่อกด "ไม่" (CSS `display:flex` ชนะ `hidden`)
      - ทดสอบ: `tests/content-blocks.php`, `tests/e2e/10-blocks.mjs`
    - สถานะเทียบรายการ 100 ตัว (✅ มีแล้ว · 🟡 มีในธีมแต่ยังไม่เป็น element หรือยังไม่ครบตามแบบ · ⏳ ยังไม่ทำ พร้อมเฟสที่วางไว้):

      | กลุ่ม | ✅ | รายการ |
      | --- | --- | --- |
      | Layout (9) | 9 | ✅ Section, Row, Flex, Grid, Card, Gap, Divider, Widget Area, Repeater |
      | Content (14) | 14 | ✅ Heading, Paragraph, Rich Text, List, Button, Icon, Icon Box, Section Title, Message Box, Testimonial, Rating, Progress Bar, Form, HTML |
      | Media (12) | 12 | ✅ Image, Banner, Banner Grid, Gallery, Slider, Video, Video Button, Image Comparer, Marquee, Lottie, Instagram, Map |
      | Interactive (9) | 9 | ✅ Tabs, Accordion, Popover, State Switcher, Countdown, Share Icons, Follow Icons, Age Gate, Cookie Notice |
      | Header and navigation (17) | 17 | ✅ Header, Site Logo, Logo, Navigation, Menu, Off-Canvas Menu, Accordion Navigation, Navigation Card, Page List, Breadcrumbs, Search, Search Form, Language Switcher, Account Menu, Account Nav Item, Mini-Cart, Wishlist Nav Item |
      | Dynamic content (9) | 9 | ✅ Posts Query, Terms Query, Post Title, Post Excerpt, Post Date, Post Date Badge, Post Author, Post Terms, Post Read More (+ Post Content และ Archive Title นอกรายการ) |
      | WooCommerce (46) | 46 | ✅ Cart, Cart Items, Cart Totals, Cross-sells, Checkout, Billing Details, Shipping and Notes, Order Summary, Payment, Thank-you Page, Order Message, Order Overview, Order Details, Account, Account Menu Links, Account Content, Products Query, Product Categories Query, Product Template (เทมเพลตหน้าสินค้าใน ปรับแต่ง > Site templates), Product Title, Product Price, Product Gallery, Product Image, Product Rating, Product Review Count, Product Short Description, Product Meta, Product Quantity (element Add to Cart), Product Tabs, Product Accordion, Product Hook, Product Next/Prev, Product Related, Product Up-sells, Buy Now, View Product, Product Filters Toggle, Add to Wishlist, Free Shipping, Estimated Delivery, Payment Icons, Checkout Breadcrumbs, Product Deal Price, Product Deal Tiers, Product Deals, Cart Deals |
      | **รวม** | **116** | นอกจากนี้ยังมี element ที่ไม่อยู่ในรายการ: Column, Counter, Call to Action, Price Table, Team Member, Hotspot Image |
    - [x] **เฟส B** ✅ — ออกแบบรายการเดียวแล้วทำซ้ำ (`inc/builder/dynamic.php`, element ลงทะเบียนด้วย `'loop' => true`)
      - **Repeater** (พิมพ์รายการทีละบรรทัด คั่นช่องด้วย `|` แล้วใส่ `{1}` `{2}` ในข้อความของแบบ) · **Posts Query** (เรื่องตามประเภท/หมวด/ลำดับ/ข้าม หรือ "เรื่องที่หน้านั้นกำลังแสดง" สำหรับแม่แบบหน้ารวม, ไม่รวมเรื่องที่กำลังดู, เลขหน้าหรือลิงก์ใหม่กว่า/เก่ากว่าด้วยพารามิเตอร์ของตัวเอง `zb-query-N` ซึ่ง canonical เก็บไว้) · **Terms Query** (หมวด/แท็ก/taxonomy สาธารณะใดก็ได้ ซ่อนที่ว่าง เฉพาะระดับบนสุด)
      - element ข้อมูล: **Post Title**, **Post Excerpt**, **Post Date** (`<time>`), **Post Date Badge** (วาง/ทับมุมรูป), **Post Author** (รูป+ลิงก์), **Post Terms** (ป้ายหรือข้อความ), **Post Read More** (ข้อความที่เห็น + ชื่อเรื่องสำหรับ screen reader จึงผ่าน Lighthouse), **Post Content** (ไม่พิมพ์ตัวเองซ้อน) และ **Image** เลือก "รูปเด่นของเรื่องที่แสดง" + สัดส่วนรูป + ลิงก์ไปยังเรื่อง
      - ใน loop element พวกนี้แสดงเรื่อง/หมวดของรายการนั้น นอก loop แสดงหน้าที่กำลังดู (ใช้ทำแม่แบบหน้าเรื่องในเฟส C) · ใน Terms Query ชื่อเรื่อง = ชื่อหมวด, สรุป = คำอธิบาย, รูปเด่น = รูปของหมวด (เช่นหมวดสินค้า)
      - ในตัวแก้ไข: แก้ได้เฉพาะรายการแรก ที่เหลือเป็นสำเนา; Repeater แสดง `{1}` ในรายการแรกเพื่อให้แก้บนหน้าแล้วไม่หาย · ช่องตัวเลือกแบบหลายบรรทัด (`textarea`) · ขึ้นบรรทัดใหม่ใน attribute เก็บเป็น `&#10;`
      - ทดสอบ: `tests/content-dynamic.php` (สร้างเรื่อง/หมวด/ผู้เขียนของตัวเองแล้วลบ), `tests/e2e/11-dynamic.mjs` · แก้เทสต์ Rank Math หมวดหลักให้ไม่พึ่งหมวด id 1
    - [x] **สื่อและโต้ตอบ** ✅ (เจ้าของสั่ง "ทำให้เสร็จทำหมด" 2026-12-19 จึงทำ Banner ด้วย)
      - **Banner** (รูป + สีทับ + ข้อความ 9 ตำแหน่งแยกจอ ความสูงแยกจอ ซูม/มืดลงเมื่อชี้ ลิงก์ทั้งแบนเนอร์ที่ปุ่มข้างในยังกดได้) · **Banner Grid** (ใหญ่หนึ่ง+เล็กสอง ซ้าย/ขวา, กว้างหนึ่ง+สาม, 3 หรือ 4 เท่ากัน; มือถือเรียงลง; รับเฉพาะ Banner; รูปขนาดตามช่องด้วยค่าใหม่ `'share'` ของ element)
      - **Lottie** (lottie-web 5.13.0 light build, MIT, ใน `assets/js/vendor/lottie/` พร้อม LICENSE; โหลดเฉพาะเมื่อเลื่อนมาใกล้ เล่นเมื่อเห็นหรือเมื่อชี้ มีปุ่มหยุดเมื่อวน ยืนนิ่งเมื่อขอลดการเคลื่อนไหว; ผู้ดูแลระบบอัปโหลด .json ที่เป็น Lottie จริงเข้าคลังสื่อได้)
      - **Instagram** (token อยู่ใน ปรับแต่ง > Instagram ไม่อยู่ในเนื้อหา; ดึงฝั่งเซิร์ฟเวอร์ เก็บ 1 ชั่วโมง ต่ออายุ token สัปดาห์ละครั้ง; รูปเฉพาะจากโฮสต์ของ Instagram ลิงก์เฉพาะ instagram.com; ไม่มีบัญชีใช้รูปที่เลือกไว้)
      - **Cookie Notice** (แถบ/กล่องมุมจอ/แผงในหน้า เก็บคำตอบที่เดียวกับแจ้งเตือนคุกกี้ของธีม และแจ้งเตือนของธีมหลบเมื่อหน้ามี element นี้; แผงในหน้าแสดงตัวเลือกที่เลือกแล้วและเปลี่ยนได้ — `theme.js` รองรับหลายกล่อง)
      - ทดสอบ: `tests/content-media.php` (Instagram ใช้คำตอบปลอม ไม่เรียกจริง), `tests/e2e/12-media.mjs`
    - [x] **เฟส C** ✅ — site template สร้างใน builder + element ส่วนหัวและการนำทาง
      - **Site templates** (`inc/builder/site-templates.php`): ออกแบบส่วนหนึ่งของเว็บเป็น Block (หน้าตา > Blocks แล้ว Edit with Zola Builder) แล้วเลือกที่ **ปรับแต่ง > Site templates**: ส่วนหัว, โพสต์เดี่ยว, บล็อกและหน้ารวม (หมวด แท็ก ผู้เขียน วันที่), ผลการค้นหา, หน้า 404 · ส่วนท้ายเลือกที่ Footer เหมือนเดิม · ไม่ได้เลือก = ใช้ของธีม (Header Builder และเทมเพลตเดิม) · ใช้ Block ของภาษาที่ผู้ชมเปิด (Polylang) · ถ้าเทมเพลตไม่มี H1 ธีมใส่ชื่อหน้าเป็น H1 ซ่อนให้ · ส่วนหัวแก้ในตำแหน่งจริงของหน้า เทมเพลตโพสต์เดี่ยวแสดงโพสต์ล่าสุดขณะแก้ · ร้านค้าเพิ่มช่องของตัวเองได้ผ่าน filter `zola_site_template_slots` / `_for_request` / `_sample_types` (ใช้ในเฟส D) · ไฟล์ CSS/JS ของ element ในเทมเพลตโหลดใน `<head>`
      - **element การนำทาง** (`inc/builder/navigation.php` เก็บของที่ใช้ร่วมกัน, CSS `assets/css/builder/elements/navigation.css` พิมพ์ inline): **Header** (container แถวเดียว ติดด้านบนขณะเลื่อน กว้างเท่าเว็บหรือเต็มจอ การกระจาย/ระยะห่าง/padding แยกจอ เส้นใต้) · **Site Logo** (โลโก้ของ Customizer หรือชื่อเว็บ + คำโปรย) · **Logo** (โลโก้พาร์ตเนอร์ เทาจนกว่าจะชี้) · **Navigation** (แถบเมนู dropdown หลายชั้น เปิดเมื่อชี้และเมื่อกด Tab เข้า; บนแท็บเล็ต/มือถือกลายเป็นปุ่มเมนู + แผงด้านข้างที่เมนูเป็น accordion; หน้าตา ธรรมดา/ขีดเส้นใต้/pill) · **Menu** (รายการลิงก์ แนวตั้ง/แนวนอนแยกจอ) · **Off-Canvas Menu** (ปุ่ม + แผงซ้าย/ขวา ใส่ element อื่นในแผงได้) · **Accordion Navigation** (`<details>`) · **Navigation Card** · **Page List** · **Breadcrumbs** (ของธีมหรือของปลั๊กอิน SEO — `zola_breadcrumbs_html()` แยกออกมาให้คืนค่าเป็นข้อความ) · **Search** (ปุ่ม + ช่องค้นหาที่เลื่อนลงจากด้านบน) · **Search Form** (เฉพาะสินค้าได้) · **Language Switcher** (Polylang, รายการหรือ dropdown, ธง) · **Account Menu** / **Account Nav Item** (หน้า My Account ของร้านค้าถ้ามี) · **Mini-Cart** (WooCommerce, แผงตะกร้าด้านขวา อัปเดตด้วย cart fragments) · และ **Archive Title** ในกลุ่ม Dynamic
      - แผงทั้งหมดใช้ `popover` ของเบราว์เซอร์: เปิดปิดได้โดยไม่ใช้ JS ปิดด้วย Escape หรือคลิกข้างนอก · ในตัวแก้ไขแผงแสดงเปิดอยู่ในหน้าเพื่อแก้ของข้างในได้ และ Navigation แสดงเป็นแถบอย่างเดียว · ทุกอย่างที่กดได้สูงอย่างน้อย 24px
      - ทดสอบ: `tests/content-navigation.php` (สร้างเมนู หน้า โพสต์ และ Block ของตัวเองแล้วลบ; เลือกเทมเพลตผ่าน filter ไม่แตะค่าของเว็บ), `tests/e2e/13-navigation.mjs` (dropdown ด้วยเมาส์และคีย์บอร์ด, ค้นหา, แผงด้านข้าง, ปุ่มเมนูและ accordion บนมือถือ, Header ใหม่ในตัวแก้ไข) · `fixture.php menu` สร้างเมนูทดสอบ (ลบพร้อม `delete`)
    - [x] **เฟส D** ✅ — เทมเพลตหน้าสินค้า/ร้านค้า + element ของสินค้า (`inc/builder/shop.php` เก็บของที่ใช้ร่วมกัน, CSS `assets/css/builder/elements/shop.css` พิมพ์ inline, JS `assets/js/builder/shop.js` โหลดเฉพาะหน้าที่มี Gallery/Buy Now)
      - **เทมเพลต**: ช่อง "หน้าสินค้า" และ "ร้านค้าและหมวดหมู่สินค้า" ใน ปรับแต่ง > Site templates (เพิ่มผ่าน filter ของเฟส C เฉพาะเมื่อเปิด WooCommerce) · `woocommerce.php` ใช้เทมเพลตเมื่อเลือกไว้ ไม่งั้นใช้ของร้าน · เทมเพลตหน้าสินค้าห่อด้วย `div#product-N` + class ของสินค้าจาก WooCommerce (script ตัวเลือกสินค้าทำงาน) พิมพ์ข้อความแจ้งของร้าน (เช่น "เพิ่มลงตะกร้าแล้ว") และสร้าง structured data ของสินค้าให้ search engine เหมือนหน้าเดิม · ขณะแก้เทมเพลตหน้าสินค้า builder แสดงสินค้าล่าสุด
      - **สินค้าที่ element แสดง** (`zola_builder_product()`): สินค้าของรายการใน loop → สินค้าของหน้าที่ดู → ในตัวแก้ไขใช้สินค้าล่าสุด · นอกบริบทสินค้าไม่พิมพ์อะไร · `zola_builder_product_html()` ตั้ง global `$post`/`$product` ให้ template ของ WooCommerce แล้วคืนค่าเดิม
      - **element**: **Products Query** (ออกแบบรายการเดียว ทั้งหมด/แนะนำ/ลดราคา หมวด/แท็ก เรียง 9 แบบ เลขหน้า `zb-products_query-N` ที่ canonical เก็บไว้ หรือ "สินค้าที่หน้านั้นแสดง" ในเทมเพลตร้านค้า) · **Product Categories Query** (ตามลำดับที่ลากไว้ในร้าน ไม่รวม Uncategorized) · **Product Title** (H1 ในหน้าสินค้า ลิงก์ในรายการ) · **Product Price** (+ บอก % ที่ประหยัด) · **Product Image** (ป้ายลดราคา รูปที่สองเมื่อชี้ ลิงก์ในรายการแบบไม่ขวางคีย์บอร์ด) · **Product Gallery** (แถบรูปเลื่อนด้วย scroll-snap ไม่ใช้ JS, รูปย่อด้านล่าง/ซ้าย/จุด, lightbox ของธีม, สินค้ามีตัวเลือกเปลี่ยนรูปตามตัวเลือก) · **Product Rating** / **Product Review Count** (ลิงก์ไปแท็บรีวิว — `theme.js` เปิดแท็บเมื่อลิงก์ชี้ไปยังสิ่งที่อยู่ในแท็บ) · **Product Short Description** · **Product Meta** (SKU หมวด แท็ก สต็อก) · **Add to Cart** (= Product Quantity: ฟอร์มของร้านพร้อมจำนวนและตัวเลือกในหน้าสินค้า ปุ่ม AJAX ในรายการ) · **Buy Now** (ฟอร์ม POST ไปหน้าชำระเงิน ใช้จำนวนจากฟอร์มข้าง ๆ; สินค้ามีตัวเลือกลิงก์ไปหน้าสินค้า) · **View Product** · **Product Tabs** (markup ของ Tabs ของธีม) · **Product Accordion** (`<details>` เปิดได้ทีละอัน) · **Product Hook** (hook ของหน้าสินค้า 10 จุด ให้ปลั๊กอินแสดงผล) · **Product Next/Prev** · **Product Related** / **Product Up-sells** (ออกแบบรายการเหมือน Products Query)
      - ไม่มีร้านค้า: element ยังอยู่ในเนื้อหาแต่ไม่โผล่ในแผง หน้าเว็บไม่พิมพ์อะไร ตัวแก้ไขบอกว่าต้องใช้ WooCommerce
      - ทดสอบ: `tests/content-shop.php` (เว็บที่ไม่มีร้าน), `tests/shop/elements.php` (ในร้านทดสอบ), `tests/shop.mjs` ต่อด้วยเทมเพลตหน้าสินค้า แกลเลอรี lightbox แท็บรีวิว เพิ่มลงตะกร้า Buy Now รูปตามตัวเลือก และหน้ารายการ (`tests/shop/template.php on|off` ตั้งเทมเพลตในร้านทดสอบ) · Lighthouse ในร้านทดสอบ: หน้าสินค้าจากเทมเพลตและหน้ารายการ 97–100 ทุกหมวด มือถือ/เดสก์ท็อป
    - [x] **เฟส E** ✅ — ส่วนเสริมของร้านค้า (CSS ต่อท้าย `shop.css`, JS ต่อท้าย `shop.js`)
      - **Wishlist** (`inc/woocommerce/wishlist.php`, `assets/js/extensions/wishlist.js`): **Add to Wishlist** (ปุ่มหัวใจ มี/ไม่มีข้อความ วางทับมุมรูปในรายการได้ ข้อความปุ่มเปลี่ยนตามสถานะ) · **Wishlist Nav Item** (ปุ่ม + ตัวเลข + แผง popover ที่โหลดรายการเมื่อเปิด) · เก็บใน `localStorage` ของผู้ชม (ไม่ต้องล็อกอิน ไม่มีคุกกี้ ซิงก์ข้ามแท็บ) · รายการในแผงมาจาก `GET zola/v1/wishlist?ids=` สาธารณะ อ่านอย่างเดียว สูงสุด 50 ชิ้น เฉพาะสินค้าที่เผยแพร่และมองเห็นได้ · แจ้ง screen reader เมื่อเพิ่ม/นำออก
      - **ส่วนลดตามจำนวน** (`inc/woocommerce/deals.php`): ตั้งในสินค้า ข้อมูลสินค้า > ทั่วไป > ส่วนลดตามจำนวน บรรทัดละ "จำนวน = % ส่วนลด" (meta `_zola_deal_tiers`) · ตะกร้าคิดราคาใหม่ทุกครั้งจากราคาของสินค้า (ไม่ลดซ้ำ) รวมจำนวนทุกตัวเลือกของสินค้าเดียวกัน แสดงราคาเดิมขีดฆ่า · element **Product Deal Price** ("ต่ำสุดชิ้นละ …") · **Product Deal Tiers** (ตารางจำนวน/ราคาต่อชิ้น/ส่วนลด ไฮไลต์ขั้นที่ตะกร้าถึงแล้ว) · **Product Deals** (รายการสินค้าที่มีส่วนลดตามจำนวน ออกแบบรายการเหมือน Products Query) · **Cart Deals** ("เพิ่มอีก 1 ชิ้นเพื่อลด 10%" อัปเดตด้วย cart fragments)
      - **Free Shipping** (แถบความคืบหน้า ยอดขั้นต่ำอ่านจากวิธีจัดส่งฟรีของร้านตามพื้นที่จัดส่ง หรือพิมพ์เอง อัปเดตเมื่อตะกร้าเปลี่ยนโดยไม่โหลดหน้า) · **Estimated Delivery** (ช่วงวันที่คำนวณในเบราว์เซอร์ตามเวลาของเว็บ เวลาตัดรอบ นับเฉพาะวันทำการได้ นับถอยหลัง "สั่งภายใน …"; ไม่ต้องมีร้านก็ใช้ได้) · **Payment Icons** (12 แบบ: Visa, Mastercard, PayPal, Apple Pay, Google Pay, Alipay, WeChat Pay, Stripe, บัตร, QR, โอนเงิน, เก็บเงินปลายทาง — ไอคอนจาก Tabler; ไม่ต้องมีร้านก็ใช้ได้) · **Checkout Breadcrumbs** (ตะกร้า › ชำระเงิน › สั่งซื้อเรียบร้อย ไฮไลต์ขั้นของหน้าที่ดู `aria-current="step"`) · **Product Filters Toggle** (ปุ่ม + แผงตัวกรอง ค่าเริ่มต้นคือพื้นที่วิดเจ็ตใหม่ "Shop filters" แสดงในหน้าแทนปุ่มบนจอกว้างได้)
      - ไอคอนเพิ่ม: `building-bank`, `adjustments-horizontal`, `brand-alipay` (ใน `tests/icons.py` แล้วสร้าง `inc/icons/set.php` ใหม่ — 347 ไอคอน)
      - ทดสอบ: `tests/shop/elements.php` (ราคาตามจำนวน ตะกร้า wishlist route ทุก element), `tests/shop.mjs` (หัวใจ + แผง wishlist, แถบจัดส่งฟรี, ตะกร้าผ่าน Store API ได้ราคาส่วนลด, ตาราง/Cart Deals, วันจัดส่ง, แผงตัวกรอง, ขั้นตอน, ไอคอน, ขนาดปุ่ม 24px และจอมือถือ), `tests/content-shop.php` (เว็บที่ไม่มีร้าน) · Lighthouse ในร้านทดสอบ: หน้า element เฟส E และหน้าสินค้าที่มีตารางส่วนลด 96–100 ทุกหมวด มือถือ/เดสก์ท็อป

  - [x] **หน้าตา editor ใหม่** ✅ (เจ้าของส่งรูปตัวอย่าง site builder สมัยใหม่ 2026-12-19) — เขียนใหม่เองทั้งหมด ไม่ได้คัดลอกโค้ดหรือรูปของใคร
    - **แถบบน** สีอ่อน: โลโก้ Zola (กลับ WordPress) · ปุ่มชื่อเอกสาร เปิดเมนู หน้า / โพสต์ / Blocks / Site templates (ส่วนหัว ส่วนท้าย โพสต์เดี่ยว ฯลฯ ที่เลือกไว้ เปิดใน builder ได้เลย หรือไปตั้งใน Customizer ถ้ายังไม่ได้เลือก) · ปุ่มตั้งค่าหน้า (แม่แบบหน้า, โหลดตัวอย่างใหม่, ดูหน้า, ออกไป WordPress) · ปุ่มซ่อนแผงด้านข้าง · ปุ่ม **เพิ่ม** · ขนาดจอ มือถือ/แท็บเล็ต/เดสก์ท็อป ตรงกลาง ขีดเส้นใต้อันที่ดูอยู่ และมีจุดเขียวเมื่อ element ที่เลือกมีค่าของจอนั้นเอง · เลิกทำ/ทำซ้ำ · ปุ่ม Save (หน้าที่เผยแพร่แล้วเป็น Update) · ปุ่มดูตัวอย่างในแท็บใหม่
    - **แผงด้านข้าง**: รายการเลเยอร์เป็นการ์ด มีลูกศรเปิด/ปิด (เปิดเองรอบ element ที่เลือก) · "+ เพิ่มใน …" ท้าย container ที่เปิด · "+ เพิ่มบล็อก" ท้ายรายการ · ไอคอนตาปิดเมื่อ element ซ่อนบนจอที่ดูอยู่ · เลือก element แล้วแผงเปลี่ยนเป็น options พร้อมปุ่ม "← Layers" กลับ · เทมเพลตโพสต์เดี่ยว/สินค้ามีช่อง **"Preview: …"** เลือกโพสต์/สินค้าที่ใช้แสดงตัวอย่าง
    - **แผงเพิ่ม** แยกข้างแผงด้านข้าง (ดันหน้าเว็บ ไม่บัง): ช่องค้นหา element · แท็บ Elements / Sections · บอก "กำลังเพิ่มใน: …" เมื่อเปิดจาก "เพิ่มบล็อก" หรือ "เพิ่มใน …"
    - **ชื่อเลเยอร์**: option ร่วม `layer` (อยู่ในกลุ่มขั้นสูง) ตั้งชื่อ element ในรายการและป้ายบนหน้า เช่น "Hero" — ส่วนสำเร็จรูปและของที่บันทึกไว้ได้ชื่อของมันเอง · เปลี่ยนชื่อด้วยปุ่มดินสอในแถบเครื่องมือหรือ F2 · ไม่ถูกพิมพ์บนหน้าจริง
    - **ป้ายชื่อบนหน้า**: ชี้ที่ element เห็นชื่อเล็ก ๆ ที่มุมบน · element ที่เลือกมีป้ายสีพร้อมไอคอน
    - **แป้นลัด**: Ctrl/⌘+C / V คัดลอกและวาง element (วางข้ามหน้าได้) · Ctrl/⌘+D ทำซ้ำ · Escape ยกเลิกการเลือก แล้วปิดแผงเพิ่ม
    - ไอคอนส่วนติดต่อใช้ชุดของธีม (เพิ่ม 12 ไอคอน รวม 359)
    - ทดสอบ: `tests/e2e/14-editor-ui.mjs` (เพิ่มบล็อก, เพิ่มใน …, ค้นหา, ป้ายชื่อ, เปลี่ยนชื่อและบันทึก, คัดลอก/วาง, จุดขนาดจอ, เมนูเอกสาร, ซ่อนแผง), `tests/content-navigation.php` (เลือกโพสต์ที่แสดงในเทมเพลต, รายการในเมนูเอกสาร)
  - [x] **เงื่อนไขการแสดงผลของแต่ละ element** ✅ — กลุ่ม "Display conditions" ใน options ของทุก element: แสดงให้ทุกคน / เฉพาะผู้ที่เข้าสู่ระบบ / เฉพาะผู้ที่ยังไม่เข้าสู่ระบบ, เฉพาะบทบาท, ตั้งแต่วันเวลา, จนถึงวันเวลา, เฉพาะภาษา (เมื่อมี Polylang)
    - element ที่ไม่ตรงเงื่อนไขถูกตัดออกจากหน้าทั้งก้อน (รวมสิ่งที่อยู่ข้างใน) ไม่ได้ซ่อนด้วย CSS จึงไม่กระทบความเร็ว · editor แสดงเสมอ และมีไอคอนกรองในรายการเลเยอร์
    - เพิ่มเงื่อนไขเองได้ด้วย filter `zola_builder_conditions_met`
    - ทดสอบ: `tests/content-conditions.php`, `tests/e2e/14-editor-ui.mjs`
  - [x] **element ร้านค้าแสดงเป็นสีจางเมื่อยังไม่เปิด WooCommerce** ✅ — แผงเพิ่มแสดงครบทั้ง 45 ตัวในกลุ่มเดิม (Wishlist Nav Item อยู่ใน Header and navigation) พร้อมข้อความ "เปิดใช้ WooCommerce ในหน้าปลั๊กอินก่อน" กดหรือลากใส่หน้าไม่ได้ · element บอกสิ่งที่ต้องมีด้วย `'needs' => 'shop'` · ทดสอบ: `tests/content-shop.php`, `tests/e2e/14-editor-ui.mjs`

## ❌ ยังไม่ได้ทำ / ช่องว่างที่รู้

### พร้อมขาย (2026-12-20)
- [x] **PHP 8.2 ขึ้นไป** — ไม่มีโค้ดที่ต้องใช้ PHP 8.3/8.4 · ทุกไฟล์ผ่าน `php -l` บน 8.2 · `content.php`, `shop/elements.php` และ `shop.mjs` ผ่านบน 8.2 ไม่มี warning จากธีม · `style.css`, หน้า System Status และ README เปลี่ยนเป็น 8.2 · ร้านทดสอบส่งที่อยู่ที่ไม่ใช่ไฟล์ให้ WordPress ผ่าน `tests/shop/router.php`
- [x] **Theme Check** (`tests/theme-check.php`, รันในร้านทดสอบกับไฟล์ตาม zip) — แก้แล้ว: License/License URI/Tested up to, `readme.txt`, text domain เดียว, ไม่ใช้ `base64_encode/decode` (ใช้ sodium), Customizer ทุกตัวมี sanitize callback ในที่เรียก, CSS ของ `.alignleft/.alignright/.aligncenter/.wp-caption/.gallery-caption/.sticky/.bypostauthor`, CSV ไม่ใช้ `fopen` · zip ไม่รวม `CLAUDE.md`, `STATUS.md`
- [x] **Theme Check ที่เหลือ: plugin territory** — **เจ้าของตัดสินใจขายเองให้ลูกค้า (2026-12-20)** ไม่ผ่าน WordPress.org หรือ marketplace จึงไม่ต้องแยกเป็นปลั๊กอิน: shortcode ของ Zola Builder และ `[zola_block]`, post type `zola_message` / `zola_template` / `zola_popup`, `upload_mimes` ของ Lottie และการปิด oEmbed อยู่ในธีมต่อ (`tests/theme-check.php` ยอมรับเฉพาะรายการนี้)
- [x] **ระบบ license และอัปเดต** — **เจ้าของตัดสินใจ (2026-12-20): เวอร์ชันนี้ไม่มี** ขายเองแบบส่งไฟล์ zip ให้ลูกค้า ลูกค้าอัปเดตด้วยการอัปโหลด zip ใหม่ (readme.txt > FAQ) · ขั้นตอนออกเวอร์ชันใหม่อยู่ใน README > Releasing a version
- [x] `screenshot.jpg` ทำใหม่ (2026-12-20) ด้วยโลโก้ใหม่และรูปถ่ายจริง 4 รูปจาก Unsplash (Unsplash License: ใช้เชิงพาณิชย์ได้ ไม่ต้องให้เครดิต) — แบนเนอร์: Alejandro Escamilla https://unsplash.com/photos/yC-Yzbqy7PY · แก้ว: Shyamanta Baruah https://unsplash.com/photos/aeVA-j1y2BY · รองเท้า: Alejandro Escamilla https://unsplash.com/photos/jVb0mSn0LbE · แผ่นเสียง: Luke Chesser https://unsplash.com/photos/pFqrYbhIAXs · ชื่อช่างภาพและลิงก์มาจากดัชนีของ picsum.photos ยังไม่ได้เปิดหน้า Unsplash ตรวจซ้ำ — **ต้องใส่เครดิตนี้ใน `readme.txt` > Resources** (ตอนนี้ไฟล์ `readme.txt` หายจากโฟลเดอร์ธีม ยังรอเจ้าของ)

### ในโค้ดธีม
- [x] Breadcrumbs, โลโก้ขาวบน header ขาว, เมนู 3 ชั้น, ย่อ `screenshot`/`logo.png`, ปุ่ม Create homepage ไม่สร้างร่างซ้ำแล้ว
- [ ] ทดสอบ builder บน **Firefox** — ยังไม่ได้ (Firefox ของ Playwright เปิดในเครื่องนี้ไม่ได้); Chrome และ WebKit (Safari) ผ่านทั้งหมด
- [x] หน้าแรกได้ SEO/Best Practices 100 แม้ยังไม่ใส่ Tagline และ Site Icon — ธีมใช้ชื่อเว็บเป็นคำอธิบายของหน้าแรกที่ไม่มีคำอธิบาย และวาดไอคอนสำรองเมื่อยังไม่มี Site Icon (ยังแนะนำให้ใส่ของจริงใน Settings > General)

### การทดสอบ (`tests/`, ไม่ถูกรวมใน zip ของธีม)
- `php tests/content.php` — parse/sanitize/render ของทุก element (รวม preset ของแต่ละตัว), breadcrumbs (`content-breadcrumbs.php`) และ slider, video, posts, products, สีของธีม, animation, รูปทรงขอบ, preset (`content-features.php`), element ของ 6.6 และสิ่งที่ route ฟอร์มยอม/ไม่ยอมรับ (`content-extra.php`), ช่องฟอร์มกำหนดเอง, ที่เก็บข้อความ, สิทธิ์ และเครื่องมือความเป็นส่วนตัว (`content-form.php`), excerpt/H1/canonical/OG/ขนาดรูป/ข้อความลิงก์ (`content-seo.php`), element ของเฟส A และไอคอนของทุก element ในแผง (`content-blocks.php`) — จับอีเมลไว้ ไม่ส่งจริง และลบข้อความที่เก็บระหว่างทดสอบทิ้ง
- `node tests/e2e.mjs` — builder ใน browser จริง (Chrome; `BROWSER=webkit` สำหรับ Safari) + ปุ่มเปิด builder ใน block editor + element ของ 6.6 บนหน้าเว็บจริง (`05-extra.mjs`: นับถอยหลังเดิน, แผนที่รอคลิก, hotspot, ฟอร์มตอบในที่) + ฟอร์มที่มีช่องกำหนดเองส่งจริงเข้าหลังบ้านแล้วเปิดอ่านในหน้า Messages, ลาก/เพิ่ม/เลื่อนจุด Hotspot ในตัวแก้ไข (`06-form-hotspot.mjs`) + สิ่งที่เครื่องมือค้นหาและ Lighthouse ดู (`07-seo.mjs`: คำเตือน H1 ในตัวแก้ไข, ขนาดจุด slider, OG tag, H1 ซ่อนในเทมเพลตไม่มีชื่อ) + lightbox (`08`), ไอคอน (`09`), element ของเฟส A บนหน้าเว็บจริงและ Age Gate ในเบราว์เซอร์ที่ยังไม่ตอบ (`10-blocks.mjs`) — ไม่มีการส่งอีเมล
- `npm run speed` — Lighthouse มือถือ+เดสก์ท็อป ต่ำกว่า 95 = fail
- `tests/shop/setup.sh` + `node tests/shop.mjs` — ร้าน WooCommerce ชั่วคราว (นอก web root) สำหรับทดสอบ mini-cart/quick view/ป้ายลดราคา และ element Products ของ builder

### ระดับเซิร์ฟเวอร์ (ไม่ใช่โค้ดธีม — ต้องตัดสินใจ/ลงมือฝั่ง server)
- [ ] `.git` เปิดให้โหลดผ่าน HTTP ได้ (ทั้ง `zola` และ `zola-child`) → บล็อกที่ web server
- [ ] สิทธิ์ `wp-config.php` = `666` → ควรเป็น `640`/`440`

### ฟีเจอร์ขั้นสูงที่ยังขาด
- [x] **Live search** ✅ — ช่องค้นหาทุกช่อง (ส่วนหัว, element Search/Search Form, ค้นหาสินค้า) แสดงผลลัพธ์ 6 รายการแรกขณะพิมพ์ มีรูป ชนิดหน้า/ราคา ไฮไลต์คำที่พิมพ์ ลิงก์ "ดูทั้งหมด" ใช้คีย์บอร์ดได้ (ลูกศร, Enter, Escape) · route สาธารณะ `GET zola/v1/search` (เฉพาะที่เผยแพร่และไม่มีรหัสผ่าน) · เปิด/ปิดและเลือก "เฉพาะสินค้า" ใน Customizer > Header > Search · สคริปต์โหลดเฉพาะหน้าที่มีช่องค้นหา · ทดสอบ: `tests/content-live-search.php`, `tests/e2e/15-live-search.mjs`
- [x] **Load more และ infinite scroll** ✅ — Customizer > Blog และ > WooCommerce เลือกได้ เลขหน้า / ปุ่ม Load more / โหลดเพิ่มเมื่อเลื่อนลง · เลขหน้ายังอยู่ในหน้า (ซ่อน) ให้เครื่องมือค้นหาและผู้ไม่มี JavaScript · ปุ่มย้ายโฟกัสไปการ์ดแรกที่เพิ่ม และบอกจำนวนให้ screen reader · สคริปต์โหลดเฉพาะรายการที่มีหน้าถัดไป · ทดสอบ: `tests/content-load-more.php`, `tests/shop.mjs` (ร้านทดลอง)
- [x] ต่อจากชุดไอคอน: swatches ✅ (ดูด้านล่าง) · ไอคอนช่องทางชำระเงินทำแล้ว (element Payment Icons; PromptPay ฯลฯ ยังต้องใช้ไฟล์ทางการ)
- [x] **ชุดไอคอน (สำรวจแล้ว 2026-12-19, ทำแล้ว — ดูหัวข้อ "ชุดไอคอน" ด้านบน)**
  - ใช้ได้กับธีม GPL:
    - Tabler Icons (MIT): outline 5,701 + filled 1,376 มีโลโก้ LINE/Facebook/Instagram/TikTok/YouTube/X/Visa/Mastercard/PayPal/Shopee
    - Lucide (ISC)
    - Phosphor, Heroicons, Iconoir และ Bootstrap Icons (MIT)
  - โลโก้แบรนด์: Simple Icons (CC0 แต่โลโก้ยังเป็นเครื่องหมายการค้าของเจ้าของ)
  - **ห้ามใช้ Remix Icon**: license ใหม่ (ม.ค. 2026) มีข้อห้ามการใช้งาน เข้ากับ GPL ไม่ได้
  - ไม่มีชุดฟรีไหนมี PromptPay, TrueMoney, Lazada หรือโลโก้ธนาคารไทย ต้องใช้ไฟล์ทางการตามแนวทางของแบรนด์
  - แนวทาง:
    - เลือกชุดย่อยเป็น SVG inline เฉพาะไอคอนที่ใช้ ไม่ใช้ icon font (ไม่มีไฟล์เพิ่ม ไม่กระทบ PageSpeed)
    - ใส่ไฟล์ LICENSE ของชุดไว้ในธีม
- [x] **หน้าสินค้าหลายเลย์เอาต์สำเร็จรูป** ✅ — Customizer > WooCommerce: เลย์เอาต์หน้าสินค้าของร้าน (แกลเลอรีซ้าย / ขวา / ใหญ่ / อยู่บน) และให้รายละเอียดค้างบนจอ · builder: แท็บ Sections มีหัวข้อ "Product page" 4 แบบ (แกลเลอรีข้างรายละเอียด, รายละเอียดข้างแกลเลอรี, แกลเลอรีใหญ่ + คำถาม, จัดกลางคอลัมน์เดียว) เมื่อเปิดร้านค้า · Column มี option "ค้างอยู่บนจอขณะเลื่อน" · ทดสอบ: `tests/shop/elements.php`, `tests/shop.mjs`, `tests/e2e/14-editor-ui.mjs`
- [x] **Global Styles ใน editor ("Site styles")** ✅ — เมนูเอกสารมี "Site styles" เปิดในแผงด้านข้าง: สีของธีม 9 สี, ฟอนต์ข้อความและหัวข้อ, ขนาดข้อความ, มุมปุ่ม, ความกว้างเว็บและความกว้างอ่าน · หน้าเว็บแสดงผลทันที (ฟอนต์แสดงหลังบันทึก) · บันทึกเป็น theme mod เดียวกับ Customizer · เฉพาะผู้ที่แก้ Customizer ได้ · ทดสอบ: `tests/content-styles.php`, `tests/e2e/16-site-styles.mjs` (ไม่บันทึกค่าลงเว็บจริง)
- [x] **Theme Options เชิงลึก** ✅ — Customizer > Single posts (รูปเด่น, บรรทัดวันที่/ผู้เขียน, กล่องผู้เขียน, ลิงก์โพสต์ก่อนหน้า/ถัดไป) · Layout: เว็บแบบกล่อง (Boxed) พร้อมสีพื้นหลังรอบกล่อง · Footer: ปุ่มลอยกลับขึ้นด้านบน (แสดงเมื่อเลื่อนลง) · Customizer > Advanced (`inc/functions/advanced.php`): โค้ดส่วนบน/ท้ายทุกหน้า (เฉพาะผู้มีสิทธิ์ `unfiltered_html`, ไม่พิมพ์ในหน้าตัวอย่าง builder), โหมดเร็ว ๆ นี้ / ปิดปรับปรุง (503 + Retry-After, noindex, ผู้แก้โพสต์ได้ยังเห็นเว็บปกติ, เลือก Block ที่บันทึกไว้เป็นหน้าได้, แถบเครื่องมือเตือน), ปิดสคริปต์อีโมจิและลิงก์ embed ของ WordPress (ความเร็ว) · ทดสอบ: `tests/content-options.php`, `tests/shop.mjs` (`shop/options.php`)
- [x] **Swatches** ✅ (`inc/woocommerce/swatches.php`) — ตัวเลือกสินค้าแบบปุ่มสี/รูป/ข้อความแทน dropdown · กำหนดสีหรือรูปให้ค่าของคุณสมบัติที่ สินค้า > คุณสมบัติ · Customizer > WooCommerce: สีและรูปเป็นปุ่ม ที่เหลือเป็นรายการ (ค่าเริ่มต้น) / ทุกตัวเลือกเป็นปุ่ม / dropdown เท่านั้น และแสดงสีใต้สินค้าในรายการ (ชี้แล้วเปลี่ยนรูปการ์ด) · ใช้ select เดิมของ WooCommerce อยู่เบื้องหลัง ตัวเลือกที่ซื้อไม่ได้ถูกขีดไว้ ลูกศรบนคีย์บอร์ดเลือกได้ · ทดสอบ: `tests/shop/swatches.php`, `tests/shop.mjs`, `tests/shop/elements.php`
- [x] **แถบ Add to cart ติดจอ** ✅ (`inc/woocommerce/sticky-cart.php`) — หน้าสินค้าแสดงแถบล่างจอพร้อมรูป ชื่อ ราคา และปุ่ม เมื่อเลื่อนผ่านปุ่มของสินค้าไปแล้ว · สินค้าธรรมดาหยิบใส่ตะกร้าได้จากแถบ สินค้ามีตัวเลือกพากลับไปที่ตัวเลือก · เปิดใน Customizer > WooCommerce (ปิดเป็นค่าเริ่มต้น)
- [x] **ตัวกรองร้านค้าแบบไม่โหลดหน้าใหม่** ✅ (`inc/woocommerce/filters.php`) — Customizer > WooCommerce: ตัวกรองเป็นแถบข้างสินค้า หรือปุ่ม Filter ที่เปิดแผง · ใช้พื้นที่วิดเจ็ต "Shop filters" หรือตัวกรองของ WooCommerce เองเมื่อพื้นที่ว่าง · ตัวกรอง การเรียง และเลขหน้าเปลี่ยนรายการในที่ (ปุ่มย้อนกลับของเบราว์เซอร์ใช้ได้ บอกจำนวนผลให้ screen reader) ปิด JavaScript ก็ยังกรองได้ตามปกติ · แก้บั๊กเดิมระหว่างทาง: หน้าร้านค้าถูก header แบบติดจอทับส่วนบน
- [x] **Catalog mode** ✅ (`inc/woocommerce/catalog.php`) — แสดงสินค้าโดยไม่รับคำสั่งซื้อ: แสดงราคาแต่ซื้อไม่ได้ หรือซ่อนราคาด้วย · เลือกให้มีผลเฉพาะผู้ที่ไม่ได้เข้าสู่ระบบได้ · ปุ่ม "สอบถามเกี่ยวกับสินค้านี้" ไปยังที่อยู่ที่กำหนด (`{product}` = ชื่อสินค้า) · ตะกร้าใน header และ element Mini-Cart หายไป หน้าตะกร้า/ชำระเงินพากลับไปร้านค้า
- [x] **Popup builder** ✅ (`inc/extensions/popups/popups.php`) — เมนู Zola > Popups ออกแบบป๊อปอัปด้วย Zola Builder · เปิดหลังกี่วินาที / เมื่อเลื่อนถึง % ของหน้า / เมื่อกำลังจะออก / จากลิงก์ `#zola-popup-ID` เท่านั้น · แสดงทุกหน้า หน้าแรก โพสต์ หน้าที่เลือก หรือร้านค้า ยกเว้นบางหน้าได้ · สำหรับทุกคน ผู้เยี่ยมชม หรือผู้ที่เข้าสู่ระบบ · ความถี่ (ทุกกี่วัน ต่อการเข้าชม ทุกครั้ง) · ขนาดและตำแหน่ง (กลางจอ มุมล่าง แถบล่าง) · ใช้ `<dialog>` ของเบราว์เซอร์ โหลดสคริปต์เฉพาะหน้าที่มีป๊อปอัป · ทดสอบ: `tests/content-popups.php`, `tests/shop/popups.php`, `tests/shop.mjs`
- [x] **Mega menu** ✅ (`inc/structure/mega-menu.php`) — รายการเมนูระดับบนสุดเลือก Block ที่บันทึกไว้ (สร้างด้วย Zola Builder) ใน รูปแบบ > เมนู เพื่อเปิดเป็นแผงกว้างเต็มส่วนหัว · เปิดด้วยการชี้ คีย์บอร์ด และบนมือถือพับอยู่ในเมนูเหมือนเมนูย่อย · สไตล์ของ element ใน Block โหลดใน head · ทดสอบ: `tests/shop/mega.php`, `tests/shop.mjs`, `tests/shop/elements.php`
- [x] **ส่วนหัวแยกรายหน้า** ✅ (`inc/structure/page-header.php`) — แต่ละหน้า/โพสต์เลือกได้ใน กล่อง "ส่วนหัวของหน้านี้" ของหน้าแก้ไข หรือในเมนูตั้งค่าหน้าของ Zola Builder: ตามที่ตั้งค่าไว้ทั้งเว็บ / ทึบ อยู่เหนือเนื้อหา / โปร่งใส วางทับเนื้อหา · ตัวอักษรขณะโปร่งใส: อัตโนมัติ (อ่านสีพื้นหลัง รูป หรือ overlay ของ section แรก) / สว่าง / เข้ม · ตัวอย่างใน builder เปลี่ยนตามทันที · layout ของ Header Builder ยังเหมือนเดิม · ทดสอบ: `tests/content-page-header.php`, `tests/e2e/17-page-header.mjs`
- [x] **หน้าชำระเงินด้วย Zola Builder** ✅ (`inc/builder/elements/checkout.php`) — element **Checkout** (ฟอร์มของร้านเอง) + **Billing Details**, **Shipping and Notes**, **Order Summary**, **Payment** วางในแถว/คอลัมน์ใดก็ได้ · Sections > Checkout page มี 3 แบบ (ข้อมูลอยู่ข้างคำสั่งซื้อ, แบบเดียวกันพร้อมไอคอนการชำระเงินและจัดส่งฟรี, คอลัมน์เดียว) · ระหว่างจ่ายคำสั่งซื้อ/ตะกร้าว่าง ใช้หน้าของร้านเอง · หลังสั่งซื้อแสดง **หน้าขอบคุณที่ออกแบบเอง** (ด้านล่าง) · ใน editor ตะกร้าว่างก็ไม่ถูกส่งกลับไปตะกร้า และแสดงวิธีชำระเงินที่เปิดไว้ · ทดสอบ: `tests/shop/checkout.php`, `tests/shop.mjs` (สั่งซื้อจริงในร้านทดสอบจนถึงหน้าขอบคุณ), `tests/shop/elements.php`
- [x] **หน้าขอบคุณด้วย Zola Builder** ✅ (`inc/builder/elements/checkout.php`) — element **Thank-you Page** ใส่ไว้ใน Checkout: หลังสั่งซื้อหน้าแสดงสิ่งที่อยู่ข้างในแทนฟอร์ม · **Order Message** (ข้อความของร้านหรือข้อความเอง), **Order Overview** (เลขที่ วันที่ อีเมล ยอดรวม วิธีชำระเงิน เรียงแถวหรือเป็นรายการ), **Order Details** (ข้อความของวิธีชำระเงิน เช่น เลขบัญชีโอน + สินค้า ยอดรวม ที่อยู่) และ element อื่นใดก็ได้ · ใช้แทนเทมเพลตของร้านเฉพาะคำสั่งซื้อที่ถูกต้องและไม่ล้มเหลว hook ของร้านและปลั๊กอินชำระเงินยังทำงาน · ใน editor แสดงด้วยคำสั่งซื้อล่าสุด · section ของ Checkout page ทั้ง 3 แบบมีหน้าขอบคุณมาด้วย · ทดสอบ: `tests/shop.mjs`, `tests/shop/elements.php`
- [x] **หน้าตะกร้าด้วย Zola Builder** ✅ (`inc/builder/elements/cart.php`) — element **Cart** + **Cart Items** (สินค้า จำนวน คูปอง ปุ่มอัปเดต), **Cart Totals** (ยอดรวม ค่าจัดส่งพร้อมตัวคำนวณ ปุ่มไปชำระเงิน), **Cross-sells** (จำนวนและคอลัมน์) วางในแถว/คอลัมน์ใดก็ได้ · Sections > Cart page มี 3 แบบ (สินค้าข้างยอดรวม, ยอดรวมพร้อมจัดส่งฟรี ส่วนลด และไอคอนการชำระเงิน, คอลัมน์เดียว) · ตะกร้าว่างใช้หน้าของร้านเอง · แก้บั๊กเดิม: ตัวเลขตะกร้าที่ส่วนหัวไม่เปลี่ยนเมื่อเอาสินค้าออกจนหมดในหน้าตะกร้า · ทดสอบ: `tests/shop/cart.php`, `tests/shop.mjs`, `tests/shop/elements.php`
- [x] **หน้าบัญชีผู้ใช้ด้วย Zola Builder** ✅ (`inc/builder/elements/account.php`) — element **Account** + **Account Menu Links** (รายการหรือแท็บ) + **Account Content** วางในแถว/คอลัมน์ใดก็ได้ · Sections > Account page มี 2 แบบ (เมนูข้างเนื้อหา, เมนูเป็นแท็บด้านบน) · ผู้ที่ยังไม่เข้าสู่ระบบเห็นฟอร์มเข้าสู่ระบบของร้าน (จัดกลางหน้า) · ทุกหน้าย่อย (คำสั่งซื้อ ที่อยู่ รายละเอียดบัญชี) ใช้ของร้านเอง · ทดสอบ: `tests/shop/account.php`, `tests/shop.mjs`, `tests/shop/elements.php`
- [x] **Starter sites** ✅ (`inc/admin/starter-sites.php`) — Zola > Starter sites เพิ่มเว็บไซต์ขนาดเล็กทั้งเว็บในขั้นตอนเดียว 4 แบบ: ธุรกิจ, สตูดิโอ/ผลงาน, บล็อก, ร้านค้า (ต้องมี WooCommerce) · สร้างหน้าที่ทำด้วย Zola Builder จาก section สำเร็จรูป เมนูของหน้าเหล่านั้น และ (เลือกได้) ตั้งหน้าแรกและวางเมนูที่ส่วนหัว · มีขั้นยืนยันบอกสิ่งที่จะเพิ่ม · ไม่แทนที่สิ่งที่มีอยู่ นำออกได้: ย้ายเฉพาะหน้าที่เพิ่มไปถังขยะและคืนค่าการตั้งค่า · ทดสอบ: `tests/content-starter.php` (ไม่เขียนลงเว็บจริง), `tests/shop/starter.php`, `tests/shop.mjs`, `tests/shop/elements.php`

---

## หมายเหตุ git
- `main` (= `origin/main`, `5540062`) รวมทุกอย่างถึงเฟส 6.6 (global colors + animation) แล้ว — เฟส 5–6.6 เข้ามาใน commit `[ADD]` ก้อนเดียวจากอีกเครื่อง
- ⚠️ commit `aa52861` เผลอเพิ่ม `tests/node_modules` และภาพหน้าจอเข้า repo จากนั้น `c1aad59` ลบทั้งโฟลเดอร์ `tests/` ทิ้ง (รวมไฟล์ทดสอบด้วย) — **ชุดทดสอบกู้คืนแล้วบน branch `builder-leaf-elements`** และเพิ่ม `.gitignore` ที่ root กันไม่ให้ `node_modules`/`.output` ถูก commit อีก · ไฟล์ใหญ่ยังค้างอยู่ในประวัติ git (ลบออกได้ด้วยการเขียนประวัติใหม่ ซึ่งเป็นการตัดสินใจของเจ้าของ)
- ไฟล์ทดสอบของเฟส 5–6 ที่เคยเขียนบนเครื่องอื่น (`content-bundles.php` ฯลฯ) ไม่เคยถูก commit — เขียนใหม่รวมเป็น `tests/content-features.php`
- **กู้ชุดทดสอบ + element ปลายทางของ 6.6 + ช่องฟอร์มกำหนดเอง, ข้อความในหลังบ้าน, ลากจุด Hotspot** merge เข้า `main` แล้ว
- **ย้ายบล็อกทั้ง 5 เข้า Zola Builder** อยู่บน `main` แล้ว (`af966bc`, `f1427f5`, `29cf661`)
- **จัดโครงสร้างไฟล์ใหม่** อยู่บน branch `theme-structure` (รอเจ้าของรีวิวและ merge)
- งานใหม่แต่ละก้อนทำบน branch แยกแล้วค่อย merge เข้า `main`
- **เจ้าของรีโปเป็นคน push เอง** — AI คอมมิตไว้บน branch ในเครื่องเท่านั้น ไม่ต้อง push
