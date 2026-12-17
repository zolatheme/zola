# Zola

ธีม WordPress สำหรับทำเว็บหลายประเภท พร้อม Header Builder สำหรับจัดการ Header หลักเพียงชุดเดียว เนื้อหาเพจและโพสต์สร้างด้วย block editor ของ WordPress ไม่ต้องใช้ปลั๊กอิน page builder และไม่มีหน้า agency ตัวอย่างที่เขียนตายตัวใน PHP

## เวอร์ชันและข้อกำหนด

- Theme version: **1.0.0** (ระหว่างพัฒนา)
- WordPress: **6.8 ขึ้นไป**
- PHP: **8.4 ขึ้นไป**; รองรับ PHP 8.5 ตามสายการทำงานปัจจุบันของ WordPress
- ไม่ต้องใช้ปลั๊กอิน page builder

โค้ดใช้ type declarations ของ PHP 8, ตรวจชนิดข้อมูลก่อนนำไปสร้าง CSS/HTML, sanitize ค่าตอนรับเข้า และ escape ตอนแสดงผล ส่วนคำสั่งบันทึกใน Dashboard ตรวจ capability และ nonce ก่อนเปลี่ยนค่า

ไฟล์ `assets/css/theme.css` เก็บเฉพาะโครงสร้างและรูปแบบพื้นฐานที่ใช้ร่วมกัน เช่น accessibility, header/footer, blog, WooCommerce, responsive และ reduced motion; เมื่อเริ่มทำ demo ให้เพิ่ม CSS แยกตาม demo โดยไม่ย้ายสไตล์เฉพาะ demo เข้ามาปนในไฟล์นี้

## เริ่มต้นใช้งาน

1. ไปที่ **Zola** ในเมนูผู้ดูแล แล้วกด **Create a homepage** ธีมจะสร้างหน้า Home แบบ draft และเปิดใน block editor
2. ใส่เนื้อหาด้วยบล็อกของ WordPress แล้วเผยแพร่หน้า
3. กำหนดเป็นหน้าแรกที่ **Settings → Reading → A static page**
4. ตั้งโลโก้และเมนูที่ **Appearance → Customize → Site Identity / Menus**

เมื่อ WordPress แสดงหน้ารวมโพสต์แทนหน้า static แถบผู้ดูแลจะแสดงลิงก์ **Set up homepage** ไปยังหน้า Zola เพื่อเริ่มตั้งค่า

## Header, Footer และ Site Builder

- สร้างและจัดวาง Header หลักชุดเดียวสำหรับ Desktop และ Mobile/Tablet ได้ที่ **Zola → Header Builder** หรือ **Appearance → Customize → Header → Presets / Header Main**
- **Zola → Site Builder** รวมทางลัดไปยัง Header Builder และการตั้งค่า Footer
- แก้โลโก้ เมนู ปุ่ม CTA แถบประกาศ และตัวเลือก sticky/transparent ของ Header Builder ได้จาก Customizer; สร้างรายการเมนูที่ **Appearance → Menus**
- **Zola Full Width** เก็บ Header/Footer ของธีมไว้; **Zola Canvas** ซ่อนทั้งคู่

## Customizer sections

ที่ **Appearance → Customize** มีหมวด Header, Style, Blog, Layout, Footer, Pages, Portfolio และ Share ส่วน Menus, Widgets, Homepage Settings และ Additional CSS ใช้แผงมาตรฐานของ WordPress:

- **Header / Footer:** Header Builder จัดการ Header หลักชุดเดียวพร้อม layout แยก Desktop/Mobile; ตั้ง copyright, footer menu กับ back-to-top ของ Footer ใน Customizer
- **Style / Layout:** สี ฟอนต์ มุมปุ่ม ความกว้างเว็บไซต์ และความกว้างบทความ
- **Blog:** Grid/List/Cover, 2–4 คอลัมน์, วัน/หมวดหมู่/excerpt, sidebar และจำนวนคำของ excerpt
- **Pages:** แสดง/ซ่อน title block และแก้ข้อความ label บนหน้าที่ใช้ template ปกติ
- **Portfolio:** รูปแบบ archive และคอลัมน์ สำหรับ post type `portfolio` หรือ `project` ที่ลงทะเบียนโดยปลั๊กอิน
- **Share:** เปิด/ปิด Facebook, X, LinkedIn และ Copy link บนบทความ
- **Widgets:** พื้นที่ Blog sidebar จะแสดงเมื่อมี widgets และเปิดตัวเลือก sidebar ในหมวด Blog

## หลายภาษาและการแปลธีม

- ธีมใช้ text domain `zola` และมีไฟล์แม่แบบคำแปล `languages/zola.pot`; ใช้ **Loco Translate → Themes → Zola** เพื่อสร้าง/แก้คำแปลของข้อความที่เขียนไว้ในไฟล์ธีม แล้วบันทึกไฟล์ภาษาในตำแหน่ง Custom ของ Loco เพื่อไม่ให้ถูกเขียนทับเมื่ออัปเดตธีม
- เมื่อติดตั้ง Polylang ให้เพิ่มภาษาที่ **Languages** และสร้าง/เชื่อมคำแปลของหน้า โพสต์ และเมนู ตามภาษาที่ต้องการ; เมนูภาษาบนมือถือจะแสดงเมื่อเพิ่มโมดูล Languages ใน Header Builder
- ข้อความที่กรอกใน Customizer เช่น CTA, copyright, HTML ใน Header, ข้อความ Cookie Consent และ label ต่าง ๆ จะถูกลงทะเบียนใน **Languages → Translations** กลุ่ม **Zola Theme** เมื่อ Polylang ทำงาน
- เมื่อเปิด Zola Child คำแปลข้อความของธีมแม่ยังใช้ text domain `zola` และไฟล์ภาษาเดิมของ Zola; ใน Loco Translate รายการ Zola กับ Zola Child จะแสดงแยกกันตาม text domain หากเพิ่มข้อความใหม่ใน Child ให้แปลใน Zola Child ด้วย domain `zola-child`
- Loco Translate แปลข้อความของธีมที่อยู่ในโค้ด ส่วน Polylang จัดการเนื้อหาแต่ละภาษาและข้อความที่ตั้งค่าผ่าน Customizer; คำแปลใน Polylang สำหรับข้อความ Customizer จะไม่ถูกแทนที่ด้วยข้อความที่ Loco แปล

## Zola Blocks

บล็อกของธีมอยู่ในหมวด **Zola** ของ block editor และใช้ได้ทั้งในหน้าและโพสต์ ค่าที่ตั้งแยก Desktop/Tablet/Mobile จะใช้ค่าของจอที่ใหญ่กว่าเมื่อเว้นว่าง (Tablet ไม่เกิน 782px, Mobile ไม่เกิน 480px ตรงกับปุ่มพรีวิวของ WordPress)

- **Section:** ส่วนของหน้าที่ใส่บล็อกใดก็ได้ ตั้งสี ภาพพื้นหลัง overlay ความกว้างเนื้อหา และ padding แยกตามจอ
- **Icon Box:** ไอคอนหรือรูปภาพ พร้อมหัวข้อและข้อความ สำหรับส่วนฟีเจอร์/บริการ ตั้งตำแหน่งไอคอน (บน/ซ้าย/ขวา) จัดแนวข้อความ และพื้นหลังทรงกลมได้
- **Testimonial:** คำรีวิวลูกค้า พร้อมคะแนนดาว (0–5) ชื่อ ตำแหน่ง และรูปผู้พูด เลือกจัดแนวและแสดงเป็นการ์ดได้
- **Call to Action:** แถบ CTA หัวข้อ + ข้อความ + ปุ่มหลัก/ปุ่มรอง วางแบบแนวนอนหรือจัดกึ่งกลาง เปิดลิงก์แท็บใหม่ได้
- **Counter:** ตัวเลขสถิติขนาดใหญ่ (ใส่ prefix/suffix ได้) พร้อมป้ายกำกับ นับเลขวิ่งเมื่อเลื่อนถึง และเคารพ prefers-reduced-motion

สีจาก Customizer แสดงเป็นชุดสีใน block editor และเปลี่ยนตามเมื่อแก้ใน Customizer ใช้ template **Zola Full Width** เมื่อต้องการให้ Section ชิด Header

**Blocks ที่ใช้ซ้ำได้:** เมนู **Blocks** (เมนูบนสุดแยกต่างหาก) จัดการ saved Block (Synced Patterns ของ WordPress) สร้าง แก้ และจัดหมวดได้ นำไปวางด้วย shortcode `[zola_block id="slug-หรือ-id"]` (ใช้ `[block id="..."]` ได้เช่นกันเมื่อไม่มีปลั๊กอินอื่นใช้ชื่อนี้) หรือเลือกเป็น Footer ที่ **Appearance → Customize → Footer → Footer block**; Polylang แปลแต่ละภาษาแยกกัน

หากเปลี่ยนไปใช้ธีมอื่น ข้อความและบล็อกที่อยู่ภายในยังอยู่ แต่พื้นหลังและ layout ของ Section จะไม่แสดง

## จุดเชื่อมต่อสำหรับนักพัฒนา

มี action รอบส่วน Header/Footer: `zola_before_header`, `zola_after_header`, `zola_before_footer` และ `zola_after_footer`

## Blog, WooCommerce, SEO และความเร็ว

- Blog: Grid, List หรือ Cover cards, ปรับจำนวนคอลัมน์, excerpt, metadata, sidebar, pagination, แชร์บทความ และ related posts
- Portfolio: รองรับ archive settings ของ portfolio plugins ที่ใช้ post type `portfolio` หรือ `project`; ตัว theme ไม่ลงทะเบียน CPT เพื่อให้ข้อมูลโครงการยังอยู่เมื่อเปลี่ยน theme
- WooCommerce: รองรับหน้าร้านและแกลเลอรีสินค้า พร้อมปรับคอลัมน์/จำนวนสินค้าต่อหน้า; Quick View, swatches, side cart และ product filters ใช้ extensions เพิ่มเติม
- SEO: ใช้ WordPress document title และ semantic landmarks; ให้ Yoast SEO, Rank Math หรือ AIOSEO จัดการ meta, canonical และ schema เพื่อไม่ให้ markup ซ้ำ
- LiteSpeed Cache: ธีมไม่เปิด page cache หรือ lazy-load ทับ ภาพปกบทความและภาพแรกของหน้ารวมโพสต์ตั้ง `fetchpriority="high"`, `loading="eager"` และ `data-no-lazy="1"`; ตั้งค่า lazy-load ให้มีผู้จัดการเพียงระบบเดียว
- รองรับ RTL และ `prefers-reduced-motion`; ไม่มี JavaScript framework หรือเว็บฟอนต์ภายนอก

อ่านตารางความสามารถได้ที่ [FEATURES.md](FEATURES.md)

## โครงสร้างสำคัญ

- `inc/admin.php` — หน้า Zola dashboard และสร้างหน้า Home
- `inc/customizer.php` — Customizer sections สำหรับ Header, Style, Blog, Layout, Footer, Pages, Portfolio, Share และ WooCommerce
- `functions.php` — theme supports, โหลด CSS/JS และ Blog sidebar สำหรับ Widgets
- `inc/blocks.php` — ลงทะเบียนบล็อก ชุดสี และ CSS ที่ใช้ร่วมกับ block editor
- `blocks/` — `block.json`, `render.php` และ `style.css` ของแต่ละบล็อก
- `assets/js/blocks-editor.js` — แผงตั้งค่าของบล็อก (ไม่ต้อง build)
- `inc/site-builder.php` — หน้ารวมทางลัดของ Header และ Footer
- `inc/template-tags.php` — การแสดง Header Builder, โลโก้ และ helpers
- `assets/css/theme.css` — shared theme styles, responsive layouts, animation และ WooCommerce
- `assets/js/theme.js` — เมนูมือถือ, scroll reveal และ interaction ของธีม
