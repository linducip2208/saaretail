# SAAS CORE WEBSITE PAGE MATRIX

| Halaman/Route | Status | Sumber data | Bukti |
|---|---|---|---|
| `/` Landing SAAS CORE | VERIFIED (runtime) | CMS settings, menu, banner, Product Registry, Product Domain Blueprint, `product_plans`, `plan_addons`, FAQ, testimonial, post | `SaasLandingPricingTest` (7 test) |
| `/` fallback landing lama | VERIFIED | `marketing.blade.php` | `LandingCmsTest`, `CmsFinalizeTest` |
| `/produk` | VERIFIED | Product Registry published/active (tenant + platform) | `SaasLandingPricingTest` |
| `/produk/{slug}` | VERIFIED | Product + Product Domain Blueprint + feature blueprint | `SaasLandingPricingTest`; invalid slug 404 |
| `/harga` & `/harga/{product}` | VERIFIED | `product_plans`, `plan_addons` per produk; toggle bulanan/tahunan via JS data attributes | `SaasLandingPricingTest`; perubahan harga DB langsung tercermin |
| `/bandingkan-paket` | VERIFIED (runtime) | Tabel perbandingan dari kartu paket DB | route -> pricing; belum browser QA visual |
| Template landing (`mockup` / `minimal` / `bold`) | VERIFIED (runtime + test) | Dipilih dari `/saas/cms/landing`; tiap template punya view sendiri dan `data-template`; konten CMS sama | `LandingCmsTemplateTest`; screenshot browser QA belum untuk tiap template |
| `/fitur`, `/solusi` | PARTIAL | Section landing dinamis (blueprint); halaman CMS published bila ada | `SaasLandingPricingTest` |
| `/tentang` | VERIFIED | `saas_cms_pages` published; draft/future tidak tampil | `SaasLandingPricingTest` |
| `/kontak` | VERIFIED | CMS page opsional + form lead + info kontak setting | `SaasLandingPricingTest`; honeypot + validasi |
| `/wawasan` & `/wawasan/{slug}` | VERIFIED | `saas_cms_posts` published + kategori; views bertambah; draft/future 404 | `SaasLandingPricingTest` |
| Pratinjau draft CMS admin | VERIFIED | `SaasCmsPage`, auth `saas`, `cms.manage` | `CmsPageRevisionTest` |
| `/daftar` dari CTA pricing | VERIFIED (preselect + cycle) | Query product/plan/cycle; `ProductPlan` default; `TenantProvisioner` menyimpan billing cycle | `SaasLandingPricingTest` |
| Checkout/payment live | BLOCKED | Butuh kredensial payment gateway; alur aktivasi belum end-to-end dari web publik | belum ada test live |
| White-label landing/domain kustom | MISSING/BLOCKED | Existing white-label reseller/tenant belum diintegrasikan ke landing publik | belum ada test |

## Navigasi & konten
- Menu utama/footer CMS (`key=main`/`footer`) menggantikan link bawaan; item nonaktif tidak dirender.
- Banner aktif, FAQ aktif, testimonial aktif, artikel published dirender dari DB; tidak ada data pelanggan/statistik palsu.
- Landing hanya menampilkan statistik/ilustrasi berlabel "Ilustrasi · data contoh".
