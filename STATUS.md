# Zola — สถานะและโรดแมป

> อัปเดต: 2026-12-18 · เวอร์ชันธีม 1.0.0 · ล่าสุด: เฟส 6.6 (กำลังทำ — global colors, ตัวเลือก animation), 6.5 (ชุดสไตล์สำเร็จรูป + รูปทรงที่ขอบ), 6.4 (element Products), 6.3 (element Posts), 6.2 (ตัวควบคุม option), 6.1 (ชุด option ใช้ซ้ำ), Zola Builder เฟส 5.2 (Video), 5.1 (Slider), กู้คืนชุดทดสอบ, เฟส 4, breadcrumbs, WooCommerce, แปลไทย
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
  - ⚠️ ข้อความใหม่ 16 ข้อของ **Video (เฟส 5.2)** แปลไทยใน `th.po` เรียบร้อยแล้ว แต่ **ยังไม่ได้ compile** (เครื่องที่ใช้อยู่ไม่มี WordPress/gettext) — บนไซต์ภาษาไทยจะยังเห็นเป็นอังกฤษจนกว่าจะรัน `php tests/translations.php` บนเครื่องที่มี WordPress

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
- [x] **เฟส 4.1 — element เพิ่ม:** Heading, Spacer, Divider, Icon Box, Accordion, Tabs, Testimonial, Counter, Call to Action, Gallery (รวม 16 ตัว จัดกลุ่ม Layout / Content / Media) + เลือก page template จากแถบบนของ builder
- [x] **เฟส 4.2 — ค่าแยกตามจอ:** option ที่มีไอคอนจอปรับแยก desktop/tablet (≤782px)/mobile (≤600px) ได้ (ค่าว่าง = ใช้ค่าจากจอที่ใหญ่กว่า) + ทุก element มีระยะบน/ล่าง, ซ่อนตามจอ, anchor และ CSS class
- [x] **เฟส 4.3 — เทมเพลต:** section สำเร็จรูป 9 แบบ (Hero, รูป+ข้อความ, ฟีเจอร์, ตัวเลข, รีวิว, ราคา, FAQ, CTA, ติดต่อ) + บันทึก element/section ของตัวเองไว้ใช้ซ้ำ (ปุ่มดาว)
- [x] แก้ **saved Block** (รวมบล็อกที่ใช้เป็น footer) ด้วย builder ได้ — พรีวิวแสดงในตำแหน่งจริงของหน้า + ปุ่ม "Edit with Zola Builder" ใน block editor
- [x] **เฟส 5.1 — Slider:** element **Slider** + **Slide** — แถบสไลด์แบบ scroll-snap ที่ปัด/เลื่อนได้แม้ปิด JavaScript, ลูกศร, จุดบอกตำแหน่ง, เลื่อนเองพร้อมปุ่มหยุด, จำนวนสไลด์ต่อจอแยก desktop/tablet/mobile, สไลด์ตั้งพื้นหลัง/overlay/ความสูงเองได้ (ไม่ใช้ library ภายนอก)
- [x] **เฟส 5.2 — Video:** element **Video** — YouTube, Vimeo หรือไฟล์วิดีโอของไซต์เอง · YouTube/Vimeo จะ**ยังไม่ถูกเรียกเลย**จนกว่าผู้ชมจะคลิกหน้าปก (เร็วกว่าและไม่ตามรอยผู้ชมก่อนได้รับความยินยอม) · ปิด JavaScript หน้าปกก็ยังเป็นลิงก์ไปหน้าวิดีโอต้นทาง · ไฟล์วิดีโอใช้เครื่องเล่นของเบราว์เซอร์ (ปุ่มควบคุม, เล่นซ้ำ, ปิดเสียง, เล่นเองแบบเงียบเมื่อเลื่อนมาถึง และหยุดเมื่อผู้ใช้ตั้งค่าลดการเคลื่อนไหว) · เลือกสัดส่วน, ความกว้างสูงสุดแยกจอ, การจัดแนว และมุมโค้งได้
- [ ] **เฟส 6 — ขยายตัวเอนจินก่อนเพิ่ม element ปลายทาง** (ลำดับที่ตกลงกัน 2026-12-18 — ทำ 6.1 กับ 6.2 ก่อน แล้วข้อที่เหลือถูกลงทุกข้อ)
  - [x] **6.1 ชุด option ใช้ซ้ำ** — element ประกาศชื่อชุดที่ต้องการใน `bundles` แล้วได้ทั้ง option, การตรวจค่า และ style/คลาส/markup ที่มันหมายถึง มี 5 ชุด: **colors** (พื้นหลัง+สีตัวอักษร), **background** (เพิ่มภาพพื้นหลัง+overlay), **spacing** (ระยะใน+ความสูงขั้นต่ำ แยกจอ), **box** (มุมโค้ง+เส้นขอบ) และ **typography** (การจัดแนว+ขนาดตัวอักษร+สี แยกจอ) · element ที่ย้ายมาใช้: Section, Column, Slide, Heading, Text — นิยาม element สั้นลงสุทธิ 44 บรรทัด โดยหน้าเว็บออกเหมือนเดิม · ของแถม: Column มีความสูงขั้นต่ำและเส้นขอบ, Slide มีเส้นขอบ, Heading ใช้สีแบบเดียวกับ Text · `var_prefix` กันไม่ให้ element ซ้อนอ่านค่าตัวแปร CSS ของตัวครอบ
  - [x] **6.2 ตัวควบคุม option เพิ่ม** — **แถบเลื่อน** พร้อมตัวเลขข้างๆ (`'control' => 'range'`) · **ปุ่มเรียงแถวแทน dropdown** (`'control' => 'buttons'`) — ใช้กับการจัดแนวทุกตัว · **ระยะใน 4 ด้านในตัวเดียว** (ชนิดค่าใหม่ `sides` + `zola_sanitize_css_sides()` เก็บสั้นที่สุดเสมอ เช่น 4 ช่องเท่ากัน → ค่าเดียว) · **กลุ่ม option ยุบ/กางได้ตามหัวข้อ** (`zola_builder_option_groups()`: ภาพพื้นหลัง / เส้นขอบและมุม / ระยะฯ — หัวข้อที่ไม่มี field จะไม่ถูกแสดง) · **เลือกไฟล์ชนิดใดก็ได้จากคลังสื่อ** (`'library' => 'video'`) — Video เลือกไฟล์จากคลังสื่อได้แล้ว ไม่ต้องวาง URL อย่างเดียว
  - [x] **6.3 element รายการโพสต์ (query)** — element **Posts** · เลือก post type ได้ทุกชนิดที่เปิดสาธารณะ, กรองตาม slug ของหมวดหมู่/แท็ก, กำหนดจำนวนและคอลัมน์แยกจอ, เลย์เอาต์ ตาราง/รายการ/ภาพเต็มใบ, การเรียงลำดับ 5 แบบ และข้าม N รายการแรก · ใช้ **การ์ดโพสต์ของธีมเอง** (`template-parts/content-card.php`) เลย markup กับหน้า blog ตรงกัน · ส่วนท้ายเลือกได้: เลขหน้า / ลิงก์ใหม่กว่า-เก่ากว่า / ปุ่มโหลดเพิ่ม (ปิด JavaScript ปุ่มก็ยังเป็นลิงก์ไปหน้าถัดไปตามปกติ) · **query สร้างจาก option ของ element เท่านั้น ไม่รับจาก request** — route `GET zola/v1/posts/<id>` รับแค่ลำดับที่ของ element ในหน้ากับเลขหน้า
  - [x] **6.4 element Products** — element **Products** ต่อยอดจาก 6.3 · เลือกได้ว่าจะแสดงสินค้าทั้งหมด / สินค้าแนะนำ / ที่ลดราคา, กรองตาม slug ของหมวดหมู่และแท็กสินค้า, จำนวนและคอลัมน์แยกจอ (มือถือ 2 คอลัมน์), เรียงได้ 9 แบบ รวมราคาต่ำ-สูง ขายดี และคะแนน · ใช้ **การ์ดสินค้าของปลั๊กอินร้านค้าเอง** (`content-product.php`) markup จึงตรงกับหน้าร้าน และปุ่มเพิ่มลงตะกร้า/quick view/ป้ายลดราคาของธีมทำงานตามปกติ · เคารพการตั้งค่าของร้าน: สินค้าที่ซ่อนจากแคตตาล็อกไม่ถูกแสดง และถ้าร้านตั้งให้ซ่อนของหมดสต็อกก็ซ่อนตาม · ส่วนท้ายใช้ชุดเดียวกับ Posts (เลขหน้า / ใหม่กว่า-เก่ากว่า / โหลดเพิ่ม) · route เปลี่ยนเป็น `GET zola/v1/list/<posts|products>/<id>` ใช้ร่วมกันทั้งสอง element · ถ้าไม่ได้เปิดปลั๊กอินร้านค้า element จะไม่โผล่ในแผงแทรก และในหน้าเว็บจะว่าง (เฉพาะคนที่แก้ไขหน้าได้จะเห็นคำอธิบายว่าทำไม)
  - [x] **6.5 preset ต่อ element + shape divider** — **ชุดสไตล์สำเร็จรูป**: element ประกาศ `presets` (ชื่อ → label + atts) แล้วแผง options แสดงเป็น **แผ่นตัวอย่างหนึ่งใบต่อหนึ่งสไตล์ วาดจากค่าที่สไตล์นั้นตั้งเอง** (สีพื้น สีตัวอักษร มุมโค้ง เส้นขอบ) คลิกเดียวตั้งทุก option พร้อมกันเป็น undo ก้อนเดียว และใบที่ตรงกับค่าปัจจุบันถูกทำเครื่องหมายไว้ · ตอนนี้ Section (เรียบ/สว่าง/เข้ม/สีหลัก), Column (เรียบ/การ์ด/มีเส้นขอบ/เข้ม) และ Slide (4 แบบ) · กฎที่บังคับด้วยชุดทดสอบ: ทุกสไตล์ของ element เดียวกันต้องตั้ง option ชุดเดียวกัน สลับไปมาจึงไม่มีค่าค้าง · **รูปทรงที่ขอบ (shape divider)**: ชุด option ใหม่ `shapes` — เลือกรูปทรงที่ขอบบน/ขอบล่างได้อย่างละแบบจาก 5 แบบ (เอียง โค้ง คลื่น สามเหลี่ยม บาก) พร้อมสีและความสูงแยกจอ · เป็น SVG ที่เขียนเอง ใช้ path ชุดเดียวทั้งสองขอบ (ขอบบนคือรูปเดิมพลิกกลับ) ซ่อนจาก screen reader และไม่ขวางการคลิก
  - [ ] **6.6 element ปลายทาง:** Map, Form, Pricing table แยก, Countdown, Team, Hotspot
    - [x] **global colors ใน builder** — ทุก option สีเลือกได้ว่าจะ "ใส่สีตายตัว" หรือ **ชี้ไปที่สีของธีม** (หลัก, สีรอง, ข้อความ, หัวข้อ, พื้นผิวเข้ม, พื้นหลังหน้า, เส้นคั่น, สำเร็จ, เตือน) · แผง options แสดงจุดสีของธีมใต้ทุกช่องสี คลิกแล้วเก็บเป็นชื่อ (`global:accent`) ไม่ใช่ค่าสี · หน้าเว็บได้ `var(--zola-accent,#2563eb)` ซึ่งเป็นตัวแปรที่ธีมพิมพ์อยู่แล้ว **แก้สีใน Customizer ครั้งเดียวย้ายทุก element ที่ชี้ไว้** · ค่าที่ไม่ใช่ทั้งชื่อสีของธีมและไม่ใช่ hex ถูกตัดทิ้งทั้งตอนบันทึกและตอน render
    - [x] **ตัวเลือก animation** — **ทุก element** เลือกอนิเมชันตอนเลื่อนมาเห็นได้ (ค่อยๆ ปรากฏ, ลอยขึ้น, ร่วงลง, มาจากซ้าย, มาจากขวา, ขยายเข้า) พร้อมความยาวและเวลารอของตัวเอง · ใช้ตัวเฝ้าดูเดิมของธีมที่มีอยู่แล้ว ไม่เพิ่ม JS ใหม่ · **ไม่มีอะไรถูกซ่อนจนกว่า `theme.js` จะติดเครื่องหมายให้หน้า** เนื้อหาจึงแสดงปกติเมื่อปิด JavaScript และบนเครื่องที่ขอ motion น้อย · ในตัวแก้ไขปิดอนิเมชันไว้ เพราะ element ที่เพิ่งวาดใหม่จะไม่มีใครเฝ้าดูและค้างล่องหน · element ที่ยังอยู่บนจอตอนเปิดหน้าจะแสดงทันทีไม่รอเลื่อน (กันภาพกระพริบ)

### ชุด Block Gutenberg (แทร็กแยก ยังทำต่อได้)
- [ ] Accordion / FAQ, Tabs, Pricing table, Team member, Gallery / Logo grid

---

## ❌ ยังไม่ได้ทำ / ช่องว่างที่รู้

### ในโค้ดธีม
- [x] Breadcrumbs, บล็อกทั้ง 5 ทดสอบใน block editor จริงแล้ว (`tests/e2e/04-block-editor.mjs`), โลโก้ขาวบน header ขาว, เมนู 3 ชั้น, ย่อ `screenshot`/`logo.png`, ปุ่ม Create homepage ไม่สร้างร่างซ้ำแล้ว
- [ ] ทดสอบ builder บน **Firefox** — ยังไม่ได้ (Firefox ของ Playwright เปิดในเครื่องนี้ไม่ได้); Chrome และ WebKit (Safari) ผ่านทั้งหมด
- [ ] ตั้งค่าฝั่งไซต์ (ไม่ใช่โค้ด): ใส่ Tagline และ Site Icon เพื่อให้ SEO/Best Practices หน้าแรกได้ 100

### การทดสอบ (`tests/`, ไม่ถูกรวมใน zip ของธีม)
- `php tests/content.php` — parse/sanitize/render ของ builder, breadcrumbs, ชุด option ใช้ซ้ำ, posts, slider และ video (`content-bundles.php`, `content-posts.php`, `content-presets.php`, `content-products.php`, `content-slider.php`, `content-video.php`)
- `node tests/e2e.mjs` — builder ใน browser จริง (Chrome; `BROWSER=webkit` สำหรับ Safari) + block editor
- `npm run speed` — Lighthouse มือถือ+เดสก์ท็อป ต่ำกว่า 95 = fail
- `tests/shop/setup.sh` + `node tests/shop.mjs` — ร้าน WooCommerce ชั่วคราว (นอก web root) สำหรับทดสอบ mini-cart/quick view/ป้ายลดราคา และ element Products ของ builder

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
- **เฟส 4, breadcrumbs, WooCommerce, งานจิปาถะ, ชุดทดสอบ และแปลไทย** merge เข้า `main` แล้ว (`e005dec`) และ **เฟส 5.1 Slider** อยู่บน `main` แล้วเช่นกัน (`ae046e3`)
- **เฟส 5.2 Video, โรดแมปเฟส 6 และ 6.1** merge เข้า `main` แล้ว (`3078bf0`)
- **เฟส 6.2 และ 6.3** merge เข้า `main` แล้ว (`4582aba`)
- **เฟส 6.4** merge เข้า `main` แล้ว (`0017037`)
- **เฟส 6.5** merge เข้า `main` แล้ว (`fb68d93`)
- **เฟส 6.6** กำลังทำบน branch `builder-globals` — รอเจ้าของรีวิวและ merge
- งานใหม่แต่ละก้อนทำบน branch แยกแล้วค่อย merge เข้า `main`
- **เจ้าของรีโปเป็นคน push เอง** — AI คอมมิตไว้บน branch ในเครื่องเท่านั้น ไม่ต้อง push
