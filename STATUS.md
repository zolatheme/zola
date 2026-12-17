# Zola — สถานะและโรดแมป

> อัปเดต: 2026-12-18 · เวอร์ชันธีม 1.0.0 · ล่าสุด: ปรับคะแนน PageSpeed/Lighthouse
>
> เอกสารนี้สรุปว่าอะไร **ทำแล้ว / กำลังทำต่อ / ยังไม่ได้ทำ** สำหรับนักพัฒนาธีม
> รายการความสามารถแบบตาราง: [FEATURES.md](FEATURES.md) · วิธีใช้: [README.md](README.md) · ทิศทางและกฎการทำงานสำหรับ AI: [CLAUDE.md](CLAUDE.md)

## ภาพรวม

Zola เป็น classic PHP theme (ไม่มี build step) ที่ใช้ **block editor** ของ WordPress เป็นหลัก
**เอา Elementor ออกแล้ว** และกำลังสร้าง **page builder ของตัวเอง (Zola Builder)** แทนการพึ่งปลั๊กอิน page builder ภายนอก
ไซต์ที่ใช้งานจริงเปิดธีมลูก `zola-child` (แม่ = `zola`)

---

## ✅ ทำแล้ว (อยู่บน `main` / live)

### โครงสร้าง & Templates
- **Header Builder** — header เดียวทั้งไซต์ แยก desktop/mobile พร้อม sticky header, store header, search, mobile menu/overlay
- **Footer** — เมนู + copyright + back-to-top หรือเลือก saved block เป็น footer ได้
- Templates: `page`, `single`, `archive`, `search`, `404`, `index` (blog), `woocommerce` wrapper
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

### Blog / WooCommerce / Performance
- `comments.php` — รายการคอมเมนต์ ฟอร์มตอบกลับ และสไตล์ของธีม
- Blog: grid/list/cover cards, sidebar, pagination, related posts, share
- WooCommerce: `add_theme_support( 'woocommerce' )`, shop wrapper
- Lighthouse ในเครื่อง (2026-12-18, หน้าแรก/หน้า builder/โพสต์, มือถือ+เดสก์ท็อป): Performance 99–100, Accessibility 100, Best Practices 96 (100 เมื่อมี Site Icon), SEO 100 (หน้าแรก 91 จนกว่าจะใส่ Tagline) — ยังไม่ได้วัดบนเซิร์ฟเวอร์จริง
- เป็นมิตรกับ LiteSpeed: `fetchpriority`/`loading`/`data-no-lazy` บนภาพแรก

---

## 🚧 กำลังทำต่อ

### 🎯 เป้าหมายหลัก: Zola Builder (page builder ของเราเอง แบบลากวางแก้หน้าเว็บสด)
ลากวางแก้หน้าเว็บสด (ไม่ใช่แค่ block editor) — เก็บเนื้อหาเป็น shortcode ซ้อนกัน render ผ่าน `do_shortcode`

- [x] **เฟส 1 — Element Engine:** ลงทะเบียน element + render shortcode ซ้อน + element หลัก (Section, Row, Column, Text, Button, Image) — เสร็จ: `inc/builder.php`, `inc/builder-elements.php`
- [x] **เฟส 2 — Builder Shell:** ปุ่ม "Edit with Zola Builder" (admin bar + รายการ Pages/Posts) เปิดหน้าจอเต็มที่ `?zola_builder=ID` พร้อมพรีวิวสด, Elements, Layers และสลับ desktop/tablet/mobile
- [x] **เฟส 3 — แก้ไขและบันทึก:** แผง options, ลากวาง (จาก Elements, บนหน้า และใน Layers), ดับเบิลคลิกแก้ข้อความบนหน้า, เลือกรูปจากคลังสื่อ, undo/redo, บันทึกลง `post_content` พร้อมเตือนเมื่อหน้าถูกแก้จากที่อื่น — Row ซ้อน Row ได้ และเนื้อหาเดิมที่ไม่ได้ทำด้วย builder ถูกเก็บไว้ตามเดิม
- [ ] **เฟส 4 —** element เพิ่ม (Heading, Spacer, Icon Box, Accordion ฯลฯ), ค่าแยกตามขนาดจอ, เทมเพลตสำเร็จรูป
- ข้อจำกัดตอนนี้: ใช้กับหน้า/โพสต์เท่านั้น (ยังไม่รองรับ saved Block/footer), ยังเปลี่ยน page template จากใน builder ไม่ได้ (แนะนำ **Zola Full Width**)

### ชุด Block Gutenberg (แทร็กแยก ยังทำต่อได้)
- [ ] Accordion / FAQ, Tabs, Pricing table, Team member, Gallery / Logo grid

---

## ❌ ยังไม่ได้ทำ / ช่องว่างที่รู้

### ในโค้ดธีม
- [ ] **Breadcrumbs** — มีแค่ hook สำหรับ style ปลั๊กอิน ยังไม่มีตัวสร้างเอง
- [ ] ทดสอบบล็อกทั้ง 5 ใน **wp-admin จริง** (ตอนนี้ทดสอบผ่าน render + harness เท่านั้น)
- [ ] จิปาถะ: โลโก้ขาวมองไม่เห็นบน header ขาว, ปุ่ม Create homepage อาจสร้างร่างซ้ำ, primary menu รองรับแค่ depth 2, `screenshot.png`/`logo.png` ไฟล์ใหญ่

### ระดับเซิร์ฟเวอร์ (ไม่ใช่โค้ดธีม — ต้องตัดสินใจ/ลงมือฝั่ง server)
- [ ] `.git` เปิดให้โหลดผ่าน HTTP ได้ (ทั้ง `zola` และ `zola-child`) → บล็อกที่ web server
- [ ] สิทธิ์ `wp-config.php` = `666` → ควรเป็น `640`/`440`

### ฟีเจอร์ขั้นสูงที่ยังขาด
- [ ] WooCommerce ลึก (quick view, badges ลดราคา, mini-cart) — ยังพึ่ง extension
- [ ] Theme Options เชิงลึก — มีพื้นฐานแต่ยังไม่ครบ

---

## หมายเหตุ git
- `main` (= `origin/main`) รวม: เอา Elementor ออก, security hardening, บล็อก Gutenberg 5 ตัว และเอกสาร STATUS.md/CLAUDE.md — merge + push แล้ว
- **Zola Builder เฟส 3** อยู่บน branch `builder-phase-3-editing` และ **งานคะแนนความเร็ว** อยู่บน `performance-scores` ซึ่งต่อจาก branch นั้น (รอ merge เข้า `main`)
- งานใหม่แต่ละก้อนทำบน branch แยกแล้วค่อย merge เข้า `main`
