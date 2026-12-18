# CMS PLATFORM GUIDE — SAAS CORE v2.31.0

## 1. Modul

Admin `/saas/cms` (permission `cms.manage`) mengelola:
- **Halaman** (`saas_cms_pages`): judul, slug unik, template (default/landing/faq/contact/legal),
  cover image, author, tags, meta SEO, status draft/published/scheduled, published_at,
  sort_order, show_in_menu.
- **Kategori artikel** (`saas_cms_categories`): nama, slug unik, deskripsi, urutan, aktif.
- **Artikel/blog** (`saas_cms_posts`): kategori, slug unik, judul, excerpt, konten HTML
  tersanitasi, cover, author, tags, meta SEO, status draft/published/scheduled, featured,
  counter views.
- **Banner** (`saas_cms_banners`): judul, subjudul, gambar, link, posisi, aktif.
- **FAQ** (`saas_cms_faqs`): kategori, pertanyaan, jawaban, urutan, aktif.
- **Testimonial** (`saas_cms_testimonials`): nama, role, perusahaan, kutipan, avatar, rating
  1-5, urutan, aktif.
- **Menu builder** (`saas_cms_menus`, `saas_cms_menu_items`): menu per key, item dengan
  parent (validasi parent harus satu menu), URL relatif (`/...`) atau `http(s)://` (URL
  `javascript:` ditolak), target `_self|_blank`, urutan, aktif.
- **Media library** (`saas_cms_media`): upload file aman (jpg/jpeg/png/webp/pdf, maks 5MB,
  ekstensi ditentukan dari MIME server) ke `public/cms-media` dengan nama acak, atau daftar
  URL asset; alt text; hapus ikut membersihkan file upload.
- **Pengaturan CMS** (`saas_cms_settings`): site_name, tagline, default meta, kontak,
  whatsapp, social_links, maintenance_banner (hanya key tervalidasi yang disimpan).
- **Leads** (`saas_leads`): pipeline status new/contacted/qualified/won/lost, catatan,
  assignment ke staf, contacted_at otomatis, filter/pencarian, export CSV dengan proteksi
  formula injection (`= + - @` diberi prefix `'`).

## 2. Sanitasi & keamanan

- `CmsService::sanitize()` mempertahankan tag aman (p, br, strong, em, b, i, h2-h4, ul, ol,
  li, a, blockquote, code, pre, img, table, hr) dan menghapus `<script>`, atribut `on*`,
  serta URL `javascript:`/`data:`/`vbscript:` pada href/src.
- Semua output Blade ter-escape otomatis; slug dibuat unik otomatis.
- Upload media memakai allowlist MIME → ekstensi, nama acak, bukan nama asli user.
- RBAC `cms.manage`; audit log untuk page/post/category/faq/testimonial/menu/item/media/
  banner/lead/settings.

## 3. API publik (`/api/core/v1`)

| Endpoint | Keterangan |
|---|---|
| `GET /cms/pages/{slug}` | Halaman published/scheduled yang sudah waktunya |
| `GET /cms/banners` | Banner aktif terurut posisi |
| `GET /cms/posts?category=&tag=&q=&per_page=&page=` | Artikel published, paginasi + meta |
| `GET /cms/posts/{slug}` | Detail artikel published + increment views; draft/future 404 |
| `GET /cms/categories` | Kategori aktif + jumlah artikel published |
| `GET /cms/faqs` | FAQ aktif terurut |
| `GET /cms/testimonials` | Testimonial aktif terurut |
| `GET /cms/menus/{key}` | Menu aktif dengan children 1 level |
| `GET /cms/settings` | Setting publik allowlist (tidak pernah membocorkan key internal) |
| `GET /cms/sitemap` | Daftar halaman, artikel, menu, kategori untuk sitemap |
| `POST /leads` | Lead publik (throttle 10/menit) |

## 4. Bukti test

`CmsPlatformTest` (3 test / ~150 assertion): CRUD lengkap + sanitasi + slug unik + menu
parent/URL validation + audit; visibilitas publik/filter/views/sitemap/settings allowlist;
lead pipeline + CSV formula injection + RBAC 403.
