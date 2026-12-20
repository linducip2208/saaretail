# SAAS CORE WEBSITE PAGE MATRIX

| Halaman/Route | Status | Sumber data | Bukti |
|---|---|---|---|
| `/` Landing SAAS CORE | VERIFIED (runtime) | CMS settings, menu, banner, Product Registry, Product Domain Blueprint, `product_plans`, `plan_addons`, FAQ, testimonial, post | `SaasLandingPricingTest` (7 test) |
| `/` fallback landing lama | VERIFIED | `marketing.blade.php` | `LandingCmsTest`, `CmsFinalizeTest` |
| `/produk` | VERIFIED | Product Registry published/active (tenant + platform) | `SaasLandingPricingTest` |
| `/produk/{slug}` | VERIFIED | Product + Product Domain Blueprint + feature blueprint | `SaasLandingPricingTest`; invalid slug 404 |
| `/harga` & `/harga/{product}` | VERIFIED | `product_plans`, `plan_addons` per produk; toggle bulanan/tahunan via JS data attributes | `SaasLandingPricingTest`; perubahan harga DB langsung tercermin |
| `/bandingkan-paket` | VERIFIED (runtime) | Tabel perbandingan dari kartu paket DB | route -> pricing; responsive QA Playwright tablet/mobile v2.40.0 |
| Template landing (`mockup` / `minimal` / `bold`) | VERIFIED (runtime + test + browser QA) | Dipilih dari `/saas/cms/landing`; tiap template punya view sendiri dan `data-template`; konten CMS + section kustom + custom CSS/JS sama | `LandingCmsTemplateTest`, `LandingCustomSectionsTest`, `LandingAssetsGovernanceTest`; screenshot browser QA v2.38-v2.40 |
| `/fitur`, `/solusi` | VERIFIED (runtime) | Section landing dinamis (blueprint); halaman CMS published bila ada | `SaasLandingPricingTest`; browser QA v2.38-v2.40 |
| `/tentang` | VERIFIED | `saas_cms_pages` published; draft/future tidak tampil | `SaasLandingPricingTest` |
| `/kontak` | VERIFIED | CMS page opsional + form lead + info kontak setting + atribusi UTM | `SaasLandingPricingTest`, `LandingAnalyticsWhiteLabelTest`; honeypot + validasi |
| `/wawasan` & `/wawasan/{slug}` | VERIFIED | `saas_cms_posts` published + kategori + revisi/restore artikel; views bertambah; draft/future 404 | `SaasLandingPricingTest`, `CmsPostRevisionTest` |
| Pratinjau draft CMS admin | VERIFIED | `SaasCmsPage`, auth `saas`, `cms.manage` | `CmsPageRevisionTest` |
| `/daftar` dari CTA pricing | VERIFIED (preselect + cycle + provisioning) | Query product/plan/cycle; `ProductPlan` default; `TenantProvisioner` menyimpan billing cycle; produk vertikal membuat `ProductSubscription` + `ProductTenant` terisolasi | `SaasLandingPricingTest`, `VerticalProductProvisioningTest` |
| Checkout/payment live | BLOCKED | Butuh kredensial payment gateway; Tripay adapter + webhook diuji `Http::fake`, live sandbox belum | belum ada test live |
| White-label landing/domain kustom | VERIFIED (v2.41.0) | Custom domain reseller/tenant terverifikasi menimpa brand, logo, warna, favicon, theme-color, manifest PWA | `LandingAnalyticsWhiteLabelTest` |
| API operasional 4 produk vertikal | VERIFIED (v2.45.0) | `/api/v1/vertical/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}/...` di atas DB Product Tenant | `VerticalApiTest` (3 test / 134 assertion) |
| Redirect manager publik | VERIFIED (v2.45.0) | CRUD `/saas/cms` + middleware global 301/302/307/308 + hit | `CmsRedirectManagerTest` |
| UI operasional 4 produk vertikal | VERIFIED (v2.46.0) | `/app/workspace/vertical/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}` + link Buka Operasional; formulir/daftar/transisi/bayar/kitchen/work order/laundry/obat-batch-resep-FEFO; `VerticalWorkspaceUiTest` (4 test / 178 assertion) |
| Drag-drop urutan/visibilitas section bawaan | VERIFIED (v2.47.0) | `/saas/cms/landing` drag-drop + naik/turun + tampil/sembunyi 13 section, audit, reset; `LandingSectionLayoutTest` + verifikasi Playwright |
| QA aksesibilitas & CWV landing | VERIFIED (v2.46.0, proxy) | `tests/Browser/landing-qa.mjs` (`npm run qa:landing`) 7 halaman Ã— 3 viewport Ã— 3 template = 63 halaman lulus label/alt/heading/manifest/theme-color/overflow/console/LCP proxy; Lighthouse/axe penuh belum |

## Navigasi & konten
- Menu utama/footer CMS (`key=main`/`footer`) menggantikan link bawaan; item nonaktif tidak dirender.
- Banner aktif, FAQ aktif, testimonial aktif, artikel published dirender dari DB; tidak ada data pelanggan/statistik palsu.
- Landing hanya menampilkan statistik/ilustrasi berlabel "Ilustrasi Â· data contoh".


| `/docs` dokumentasi publik lengkap (8 kategori, 32 artikel, `/docs/{section}`, `/docs/{section}/{slug}`) | VERIFIED (v2.48.0) | `DocsService` + `DocsController` + Markdown `resources/docs/`, pencarian, TOC, lightbox, 47 screenshot asli di `public/docs/screenshots/`, panduan tambah user + TODO scope aplikasi & istilah slug | `DocsPortalTest` (3 test); QA Playwright 32 URL 200, gambar termuat, tanpa overflow/console error |
| Tema admin `/saas` Metronic | VERIFIED (v2.48.0) | `public/metronic/*`, `saas-bridge.css`, `saas-admin.js`, layout sidebar fixed/header sticky/dropdown/collapse/drawer mobile, login/MFA/dashboard | `AdminThemeMetronicTest` (2 test); QA Playwright 26 halaman desktop/tablet/mobile + `saas-product-qa.js` |

| Scope user tenant per cabang/outlet & aplikasi + istilah UI ramah pengguna | VERIFIED (v2.49.0) | Undangan & form user memilih outlet + aplikasi; `users.product_scopes`/`tenant_invitations.outlet_ids`/`product_scopes`; `TenantMemberScopeService`; guard UI/API vertikal & POS Retail; "slug" UI diganti ID Toko/Alamat Toko/Kode/Alamat URL | `TenantMemberScopeTest` (2 test), `SlugTerminologyTest` (3 test); screenshot docs diperbarui |
