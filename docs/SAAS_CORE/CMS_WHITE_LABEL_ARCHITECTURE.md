# 24 — CMS & WHITE-LABEL ARCHITECTURE

## CMS (`/saas/cms`, permission `cms.manage`)

Modul & tabel:
- halaman (`saas_cms_pages`: slug unik, template, cover, author, tags, meta SEO, status
  draft/published/scheduled, published_at, sort_order, show_in_menu);
- kategori artikel (`saas_cms_categories`), artikel/blog (`saas_cms_posts`: kategori, slug,
  excerpt, konten tersanitasi, tags, SEO, featured, views, status/scheduled);
- banner (`saas_cms_banners`), FAQ (`saas_cms_faqs`), testimonial (`saas_cms_testimonials`);
- menu builder (`saas_cms_menus`, `saas_cms_menu_items` dengan validasi parent satu menu +
  URL `/...` atau `http(s)://`; `javascript:` ditolak);
- media library (`saas_cms_media`: upload allowlist MIME jpg/jpeg/png/webp/pdf maks 5MB,
  ekstensi dari MIME server, nama acak, atau URL asset);
- pengaturan (`saas_cms_settings`: allowlist key publik);
- lead pipeline (`saas_leads`: status new/contacted/qualified/won/lost, notes, assigned,
  contacted_at, filter, export CSV anti formula injection).

Sanitasi HTML `CmsService::sanitize`: buang `<script>`, atribut `on*`, URL
`javascript:`/`data:`/`vbscript:`. Public API `/api/core/v1/cms/*` (pages, banners, posts
filter/pagination, detail+views, categories, FAQs, testimonials, menu, settings allowlist,
sitemap). Bukti: `CmsPlatformTest`.

## White-label

- Resolusi: tenant branding profile (jika bermakna) → reseller branding aktif → default
  SAAS CORE. Field: brand_name, tagline, description, logo/favicon/login background, primary/
  secondary/accent color, theme JSON, email from/footer, invoice prefix, support/website,
  custom_domain, hide_platform_branding.
- Runtime: `BrandService` override login page, chrome UI, API brand (`toApiArray`);
  `ResolveTenant` me-resolve host custom domain tenant terverifikasi ke tenant + DB;
  PDF invoice/report & email notifikasi memakai brand.
- Custom domain: token `saas-verify-<random>`, verifikasi DNS TXT via
  `DomainVerificationResolver` (injectable; default `dns_get_record`), endpoint
  `/.well-known/saas-domain-verification/{token}`, reset verifikasi saat domain berubah;
  domain belum verified tidak di-resolve.
- Public API `/api/core/v1/branding/{code|domain|resolve}`.
- Bukti: `WhiteLabelPlatformTest` (CRUD, verify, runtime login, PDF, cross-company).
- Gap: template email HTML kaya, routing custom domain untuk aplikasi produk eksternal.
