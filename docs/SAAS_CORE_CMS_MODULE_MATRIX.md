# SAAS CORE CMS MODULE MATRIX

| Modul CMS | Status | Bukti / catatan |
|---|---|---|
| Landing Page Builder CMS (`/saas/cms/landing`) | VERIFIED | Edit seluruh teks landing + pilih template `mockup`/`minimal`/`bold`, validasi URL, reset default, audit; `LandingCmsTemplateTest` |
| Halaman (`saas_cms_pages`) CRUD | VERIFIED | `CmsPlatformTest`; sanitasi HTML; publish/scheduled/draft |
| Revisi halaman + restore | VERIFIED | `saas_cms_page_revisions`, `CmsPageRevisionTest`: snapshot create/update/restore, restore tidak menghapus riwayat, restore lintas halaman 404, hapus halaman membersihkan revisi |
| Pratinjau draft halaman admin | VERIFIED | `GET /saas/cms/pages/{page}/preview`, auth `saas` + `cms.manage`, `X-Robots-Tag: noindex, nofollow`; guest diarahkan ke `/saas/masuk` |
| Kategori artikel | VERIFIED | existing `CmsPlatformTest` |
| Artikel/blog (`saas_cms_posts`) | VERIFIED (admin + API + halaman publik `/wawasan`) | `CmsPlatformTest`, `SaasLandingPricingTest` |
| FAQ | VERIFIED | admin CRUD + tampil dinamis di landing |
| Testimonial | VERIFIED | admin CRUD + tampil hanya bila aktif |
| Banner | VERIFIED | admin CRUD + promo cards landing |
| Menu builder | VERIFIED (flat parent-child admin; publik render top-level aktif) | `CmsPlatformTest`, `SaasLandingPricingTest` |
| Media library | VERIFIED (existing; upload jpg/png/webp/pdf, URL, hapus file `/cms-media/`) | `CmsPlatformTest`; belum uji upload file nyata di test baru |
| Settings CMS | VERIFIED | landing copy, meta SEO, pricing copy, enterprise copy, kontak; admin form diperluas |
| Leads pipeline + export CSV | VERIFIED | existing `CmsPlatformTest`; form `/kontak` + honeypot + rate limit; API Core leads |
| API Core CMS publik | VERIFIED (existing) | `/api/core/v1/cms/*` di `CmsPlatformTest` |
| Revisi & versioning artikel | MISSING | artikel belum punya tabel revisi (hanya halaman) |
| Visual section builder | MISSING | belum ada tabel section/blok, reorder, duplicate, enable/disable |
| Custom CSS/scripts governance | MISSING | belum ada permission khusus/validasi script |
| Redirect manager, newsletter, form builder | MISSING | belum diimplementasikan |
| Website analytics/conversion tracking | MISSING | belum ada pelacakan UTM/CTA/event publik |
| Sitemap untuk route baru | PARTIAL | route sitemap existing belum diverifikasi mencakup `/produk`, `/harga`, `/wawasan` |
| Theme/branding runtime publik | PARTIAL | white-label reseller/tenant existing di API/panel; landing publik belum membaca brand reseller/domain kustom |

## Permission
- Area admin CMS dilindungi `saas.can:cms.manage`; modul paket/add-on dilindungi `saas.can:plans.manage`.
- Revisi/pratinjau halaman berada di group middleware yang sama (`saas.can:cms.manage`).
