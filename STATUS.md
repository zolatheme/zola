# Zola — สถานะและโรดแมป

> อัปเดต: 2026-12-18 · เวอร์ชันธีม 1.0.0 · ล่าสุด: Zola Builder เฟส 4, breadcrumbs, WooCommerce, แปลไทย
>
> เอกสารนี้สรุปว่าอะไร **ทำแล้ว / กำลังทำต่อ / ยังไม่ได้ทำ** สำหรับนักพัฒนาธีม
> รายการความสามารถแบบตาราง: [FEATURES.md](FEATURES.md) · วิธีใช้: [README.md](README.md) · ทิศทางและกฎการทำงานสำหรับ AI: [CLAUDE.md](CLAUDE.md)

## ภาพรวม

Zola เป็น classic PHP theme (ไม่มี build step) ที่ใช้ **block editor** ของ WordPress เป็นหลัก
**เอา Elementor ออกแล้ว** และกำลังสร้าง **page builder ของตัวเอง (Zola Builder)** แทนการพึ่งปลั๊กอิน page builder ภายนอก
ไซต์ที่ใช้งานจริงเปิดธีมลูก `zola-child` (แม่ = `zola`)

---

## ✅ ทำแล้ว

### โครงสร้าง & Templates
- **Header Builder** — header เดียวทั้งไซต์ แยก desktop/mobile พร้อม sticky header, store header, search, mobile menu/overlay
- **Footer** — เมนู + copyright + back-to-top หรือเลือก saved block เป็น footer ได้
- Templates: `page`, `single`, `archive`, `search`, `404`, `index` (blog), `woocommerce` wrapper
- **Breadcrumbs** ของธีมเอง (เปิดใน Customizer › Layout, ปิดเป็นค่าเริ่มต้น) พร้อม microdata — ถ้ามี Yoast/Rank Math จะใช้ของปลั๊กอินแทน
- เมนูหลักรองรับ 3 ชั้น (ชั้นที่ 3 กางออกด้านข้าง และพลิกกลับเมื่อชนขอบจอ)
- ตัวเลือก "แสดงโลโก้เป็นสีดำบน header สีอ่อน" สำหรับโลโก้สีขาว (Site Identity)
- Page templates: **Zola Full Width**, **Zola Canvas** (ไม่มี header/footer)
- `template-parts/content-card.php` (การ์ดโพสต์)

### Customizer
- หมวด: Header (+ Main / Bottom / Mobile Menu / Sticky / Store / Search / Dropdown), Style, Blog, Layout, Footer, Pages, Portfolio, Share, WooCommerce, Cookie Consent
- Custom CSS (desktop/tablet/mobile), typography, สี, button radius, site/reading width

### Zola Blocks (5 ตัว) — server-rendered, หมวด **Zola**
| บล็อก | ทำอะไร |
|---|---|
| **Section** | คอนเทนเนอร์ พื้นหลัง/overlay/padding แยกจอ |
| **Icon Box** | ไอคอน/รูป + หัวข้อ + ข้อความ (ฟีเจอร์/บริการ) |
| **Testimonial** | คำรีวิว + คะแนนดาว + ชื่อ/รูปผู้พูด |
| **Call to Action** | แถบ CTA หัวข้อ + ข้อความ + ปุ่มหลัก/รอง |
| **Counter** | ตัวเลขสถิติ นับเลขวิ่งเมื่อเลื่อนถึง |

- เมนู **Blocks** จัดการ saved block (synced patterns) + shortcode `[zola_block]` + เลือกเป็น footer ได้
- โครงสร้างบล็อก: `blocks/<name>/{block.json, render.php, style.css}`, editor UI รวมใน `assets/js/blocks-editor.js`, ลงทะเบียนผ่าน array ใน `inc/blocks.php`

### เอา Elementor ออก
- ลบ widget, locations/conditions และ theme support ออกจากทุก template, functions, customizer และ template-tags

### ความปลอดภัย (ในโค้ดธีม)
- เติม `ABSPATH` guard ให้ 12 ไฟล์ template (เปิดตรง ๆ ไม่หลุด path)
- Custom CSS ใช้ capability `edit_css`
- ซ่อนภาพปกเมื่อโพสต์ล็อกรหัสผ่าน (single)

### i18n & รองรับ
- text domain `zola`, ไฟล์ `languages/zola.pot`, รองรับ Polylang/Loco Translate, RTL, `prefers-reduced-motion`
- **แปลไทยครบทุกข้อความ** (`languages/th.po` + `.mo` + `.l10n.php` + JSON ของสคริปต์ block editor) — ไฟล์จาก Loco/WordPress.org ใน `wp-content/languages/themes` โหลดก่อนและชนะ แต่ข้อความที่ไฟล์นั้นไม่มีจะใช้ของธีม; สร้างไฟล์ที่ compile ใหม่ด้วย `php tests/translations.php`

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

---

## 🚧 กำลังทำต่อ

### 🎯 เป้าหมายหลัก: Zola Builder (page builder ของเราเอง แบบลากวางแก้หน้าเว็บสด)
ลากวางแก้หน้าเว็บสด (ไม่ใช่แค่ block editor) — เก็บเนื้อหาเป็น shortcode ซ้อนกัน render ผ่าน `do_shortcode`

- [x] **เฟส 1 — Element Engine:** ลงทะเบียน element + render shortcode ซ้อน + element หลัก (Section, Row, Column, Text, Button, Image) — เสร็จ: `inc/builder.php`, `inc/builder-elements.php`
- [x] **เฟส 2 — Builder Shell:** ปุ่ม "Edit with Zola Builder" (admin bar + รายการ Pages/Posts) เปิดหน้าจอเต็มที่ `?zola_builder=ID` พร้อมพรีวิวสด, Elements, Layers และสลับ desktop/tablet/mobile
- [x] **เฟส 3 — แก้ไขและบันทึก:** แผง options, ลากวาง (จาก Elements, บนหน้า และใน Layers), ดับเบิลคลิกแก้ข้อความบนหน้า, เลือกรูปจากคลังสื่อ, undo/redo, บันทึกลง `post_content` พร้อมเตือนเมื่อหน้าถูกแก้จากที่อื่น — Row ซ้อน Row ได้ และเนื้อหาเดิมที่ไม่ได้ทำด้วย builder ถูกเก็บไว้ตามเดิม
- [x] **เฟส 4.1 — element เพิ่ม:** Heading, Spacer, Divider, Icon Box, Accordion, Tabs, Testimonial, Counter, Call to Action, Gallery (รวม 17 ตัว จัดกลุ่ม Layout / Content / Media) + เลือก page template จากแถบบนของ builder
- [x] **เฟส 4.2 — ค่าแยกตามจอ:** option ที่มีไอคอนจอปรับแยก desktop/tablet (≤782px)/mobile (≤600px) ได้ (ค่าว่าง = ใช้ค่าจากจอที่ใหญ่กว่า) + ทุก element มีระยะบน/ล่าง, ซ่อนตามจอ, anchor และ CSS class
- [x] **เฟส 4.3 — เทมเพลต:** section สำเร็จรูป 9 แบบ (Hero, รูป+ข้อความ, ฟีเจอร์, ตัวเลข, รีวิว, ราคา, FAQ, CTA, ติดต่อ) + บันทึก element/section ของตัวเองไว้ใช้ซ้ำ (ปุ่มดาว)
- [x] แก้ **saved Block** (รวมบล็อกที่ใช้เป็น footer) ด้วย builder ได้ — พรีวิวแสดงในตำแหน่งจริงของหน้า + ปุ่ม "Edit with Zola Builder" ใน block editor
- [ ] ถัดไป (ยังไม่ได้เริ่ม): element Slider/Carousel, Video, Map, Form, Pricing table แยก, ตัวเลือก animation, global colors ใน builder

### ชุด Block Gutenberg (แทร็กแยก ยังทำต่อได้)
- [ ] Accordion / FAQ, Tabs, Pricing table, Team member, Gallery / Logo grid

---

## ❌ ยังไม่ได้ทำ / ช่องว่างที่รู้

### ในโค้ดธีม
- [x] Breadcrumbs, บล็อกทั้ง 5 ทดสอบใน block editor จริงแล้ว (`tests/e2e/04-block-editor.mjs`), โลโก้ขาวบน header ขาว, เมนู 3 ชั้น, ย่อ `screenshot`/`logo.png`, ปุ่ม Create homepage ไม่สร้างร่างซ้ำแล้ว
- [ ] ทดสอบ builder บน **Firefox** — ยังไม่ได้ (Firefox ของ Playwright เปิดในเครื่องนี้ไม่ได้); Chrome และ WebKit (Safari) ผ่านทั้งหมด
- [ ] ตั้งค่าฝั่งไซต์ (ไม่ใช่โค้ด): ใส่ Tagline และ Site Icon เพื่อให้ SEO/Best Practices หน้าแรกได้ 100

### การทดสอบ (`tests/`, ไม่ถูกรวมใน zip ของธีม)
- `php tests/content.php` — parse/sanitize/render ของ builder, breadcrumbs
- `node tests/e2e.mjs` — builder ใน browser จริง (Chrome; `BROWSER=webkit` สำหรับ Safari) + block editor
- `npm run speed` — Lighthouse มือถือ+เดสก์ท็อป ต่ำกว่า 95 = fail
- `tests/shop/setup.sh` + `node tests/shop.mjs` — ร้าน WooCommerce ชั่วคราว (นอก web root) สำหรับทดสอบ mini-cart/quick view/ป้ายลดราคา

### ระดับเซิร์ฟเวอร์ (ไม่ใช่โค้ดธีม — ต้องตัดสินใจ/ลงมือฝั่ง server)
- [ ] `.git` เปิดให้โหลดผ่าน HTTP ได้ (ทั้ง `zola` และ `zola-child`) → บล็อกที่ web server
- [ ] สิทธิ์ `wp-config.php` = `666` → ควรเป็น `640`/`440`

### ฟีเจอร์ขั้นสูงที่ยังขาด
- [ ] WooCommerce เพิ่มเติม: wishlist, ตัวกรองสินค้าแบบ off-canvas, หน้าสินค้าหลายเลย์เอาต์
- [ ] Theme Options เชิงลึก — มีพื้นฐานแต่ยังไม่ครบ

---

## หมายเหตุ git
- `main` (= `origin/main`) รวม: เอา Elementor ออก, security hardening, บล็อก Gutenberg 5 ตัว และเอกสาร STATUS.md/CLAUDE.md — merge + push แล้ว
- Zola Builder เฟส 3 และงานคะแนนความเร็ว merge เข้า `main` แล้ว
- **เฟส 4, breadcrumbs, WooCommerce, งานจิปาถะ, ชุดทดสอบ และแปลไทย** อยู่บน branch `builder-phase-4` (รอ merge เข้า `main`)
- งานใหม่แต่ละก้อนทำบน branch แยกแล้วค่อย merge เข้า `main`
