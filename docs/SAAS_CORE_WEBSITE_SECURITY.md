# SAAS CORE WEBSITE SECURITY

| Kontrol | Status | Bukti / catatan |
|---|---|---|
| Admin CMS auth + RBAC | VERIFIED | route `/saas/cms*` middleware `auth:saas` + `saas.can:cms.manage`; test viewer 403 (existing) |
| Pricing admin terpisah | VERIFIED | add-on/plan hanya route `saas.can:plans.manage`; CMS settings tidak mengubah harga |
| Sanitasi HTML CMS | VERIFIED | `CmsService::sanitize` strip script/event handler/javascript URL; `CmsPlatformTest`, `CmsPageRevisionTest` (revisi juga tersanitasi) |
| Pratinjau draft | VERIFIED | hanya admin login; `X-Robots-Tag: noindex, nofollow`; guest redirect `/saas/masuk` |
| Publikasi draft/scheduled | VERIFIED | halaman/artikel publik memfilter status published + `published_at <= now`; draft/future 404 |
| Form kontak | VERIFIED | validasi server, `throttle:10,1`, honeypot `website` (tidak menyimpan lead), escape output, CSRF web |
| XSS pada view | VERIFIED | output dinamis memakai `{{ }}`; konten CMS tersanitasi; JSON-LD di-encode HEX flags |
| CSRF | VERIFIED | form POST memakai `@csrf`; middleware web |
| Mass assignment | VERIFIED | field diisi eksplisit/`$fillable` terbatas; add-on product_slug divalidasi exists |
| IDOR revisi halaman | VERIFIED | restore memeriksa `revision.page_id === page.id` → 404 (`CmsPageRevisionTest`) |
| Tenant isolation | PARTIAL | landing publik hanya akses DB central; isolasi tenant MySQL nyata belum diuji ulang di sesi ini (unit/feature existing lulus) |
| Rate limit | PARTIAL | throttle `/daftar` 10/menit (existing), `/kontak` 10/menit; belum load test |
| Custom script/CSS | VERIFIED (v2.45.0) | permission terpisah `cms.assets`; sanitasi CSS (`@import`, `expression`, behavior, URL skema bahaya, tag style/script); JS tag script dinetralkan + harus diaktifkan eksplisit; `LandingAssetsGovernanceTest` |
| Scope user per tenant/cabang/aplikasi | VERIFIED (v2.49.0) | `TenantMemberScopeTest`: undangan & form user menyimpan `outlet_ids`/`product_scopes`; user dibatasi aplikasi ditolak 403 di POS Retail &/atau UI/API vertikal; owner akses penuh; isolasi membership antar tenant tetap |
| CSP/header keamanan | PARTIAL/VERIFIED (v2.45.0) | header global `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`; CSP strict nonce belum; `LandingAssetsGovernanceTest::test_security_headers...` |
| Redirect manager | VERIFIED (v2.45.0) | path sistem dilarang, target relatif/http(s) tervalidasi, query dipertahankan, hit counter; `CmsRedirectManagerTest` |
| QA aksesibilitas/Core Web Vitals | PARTIAL/VERIFIED (v2.46.0) | Playwright `landing-qa.mjs`: 63 halaman (7 path × 3 viewport × 3 template) status 200, label kontrol, alt gambar, nama button/link, hierarki heading, lang/viewport/manifest/theme-color, tanpa overflow/console error; LCP/CLS proxy; Lighthouse/axe penuh belum |
| Dependency/pentest | NOT VERIFIED | belum dijalankan pada sesi ini |
| Payment webhook live | BLOCKED | engine HMAC/idempotency existing teruji; kredensial provider belum ada |

## Catatan
- `SaasLandingController::landingEnabled()` menangani tabel SaaS yang belum dimigrasi dengan fallback landing lama tanpa membocorkan error detail.
- Form kontak tidak pernah menerima/menyimpan field internal seperti `status`, `notes`, `assigned_to_saas_user_id`; nilai ditetapkan server (`source=website-kontak`, `status=new`).
