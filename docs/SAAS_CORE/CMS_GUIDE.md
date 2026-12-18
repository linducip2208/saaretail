# CMS & LEADS GUIDE

## Tabel central
- `saas_cms_pages`: halaman publik (slug unik, title, content, meta_title, meta_description,
  status `draft|published`, published_at).
- `saas_cms_banners`: banner (title, subtitle, image_url, link_url, position, active).
- `saas_leads`: lead/demo request (name, email, phone, company, message, source,
  status `new|contacted|qualified|won|lost`).

## Admin (`/saas/cms`, permission `cms.manage`)
- CRUD halaman (buat/ubah/hapus, publish/draft).
- CRUD banner (urutan posisi, aktif/nonaktif).
- Daftar lead + ubah status (pipeline sales).

## API publik (`/api/core/v1`, tanpa auth)
- `GET /api/core/v1/cms/pages/{slug}` → hanya halaman `published` dengan `published_at`
  <= sekarang; draft/unknown → 404 `PAGE_NOT_FOUND`.
- `GET /api/core/v1/cms/banners` → banner aktif terurut posisi.
- `POST /api/core/v1/leads` (throttle 10/menit) → body `{name*, email*, phone?, company?,
  message?, source?}` → 201 `{data:{id,status}}`.

## Test
`AdvancedPlatformTest::test_cms_admin_and_public_endpoints_with_leads`.
