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
| Revisi & versioning artikel | VERIFIED (v2.45.0) | `saas_cms_post_revisions`, snapshot create/update/restore + sanitasi, riwayat utuh, restore lintas artikel 404, hapus cascade; `CmsPostRevisionTest` (2 test) |
| Visual section builder | PARTIAL/VERIFIED (v2.43.0) | section kustom `landing_custom_sections`: tambah/duplikat/naik-turun/hapus, judul/HTML tersanitasi/style/align/aktif, render 3 template sebelum CTA; `LandingCustomSectionsTest`. Drag-and-drop section bawaan tetap TODO |
| Custom CSS/scripts governance | VERIFIED (v2.45.0) | permission terpisah `cms.assets` (role `webmaster`), sanitasi CSS/JS, JS hanya render jika diaktifkan, reset menghapus aset; `LandingAssetsGovernanceTest` |
| Redirect manager, newsletter, form builder | PARTIAL (v2.45.0) | Redirect manager CRUD + middleware + hit counter (`CmsRedirectManagerTest`); newsletter footer sudah ada (`SaasLandingPricingTest`); form builder belum |
| Website analytics/conversion tracking | VERIFIED (v2.41.0) | `saas_landing_events`, atribusi UTM/lead, admin `/saas/cms/landing/analytics`, export CSV; `LandingAnalyticsWhiteLabelTest` |
| Sitemap untuk route baru | VERIFIED (v2.40.0) | `/sitemap-static.xml` memuat route SaaS baru, `/sitemap-cms.xml` artikel published; `PwaAndSitemapTest` |
| Theme/branding runtime publik | VERIFIED (v2.41.0) | custom domain reseller/tenant terverifikasi menimpa brand + manifest PWA; `LandingAnalyticsWhiteLabelTest` |
| Form builder landing/kontak | VERIFIED (v2.46.0) | `landing_contact_fields`: field kustom teks/email/telp/textarea/select, key snake_case unik non-reserved, validasi + jawaban masuk lead `Data form`, render semua template, reset; `LandingFormBuilderTest` (2 test) |
| Drag-drop visual builder section bawaan | VERIFIED (v2.47.0) | Pengaturan urutan (drag/naik-turun) & tampil/sembunyi 13 section bawaan di `/saas/cms/landing` (`landing_section_layout`), diterapkan di semua template; `LandingSectionLayoutTest` + verifikasi browser |

## Permission
- Area admin CMS dilindungi `saas.can:cms.manage`; modul paket/add-on dilindungi `saas.can:plans.manage`.
- Revisi/pratinjau halaman berada di group middleware yang sama (`saas.can:cms.manage`).
