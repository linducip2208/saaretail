# CMS White Label — Repository Audit Report

> **DOKUMEN HISTORIS** — audit pra-implementasi (menyebut panel/resources Filament).
> CMS kini berjalan di Tillora; panel Filament dihapus penuh (v2.13.0).

**Project:** POS Retail (`https://github.com/linducip2208/posretail.git`)
**Date:** 2026-12-04
**Scope:** Full repository audit before CMS White Label implementation.
**Business rule:** 1 LICENSE = 1 DOMAIN = 1 INSTALLATION = 1 BRAND = MULTIPLE OUTLETS. No SaaS, no multi-tenant, no multi-brand per installation.

Classification legend: IMPLEMENTED / PARTIALLY IMPLEMENTED / MISSING / BROKEN / DUPLICATED / NEEDS VERIFICATION.

---

## 1. Stack & versions

| Item | Version / finding | Status |
|---|---|---|
| PHP | ^8.3 | IMPLEMENTED |
| Laravel Framework | ^13.8 | IMPLEMENTED |
| Filament | ^5.8 (default theme + custom `resources/css/filament/admin/theme.css`, Tabler icons via `<x-ti>`) | IMPLEMENTED |
| Sanctum | ^4.0 (API auth, `auth:api` guard used on `/api/v1/*`) | IMPLEMENTED |
| MySQL | 8.0 / MariaDB 10.6+ (per DEPLOYMENT.md); migrations idempotent (`hasTable` guards) | IMPLEMENTED |
| Tailwind | v4 (Vite; `portal.css` for public site, `app.css` + `public/app-assets/css/app.css` for retail/admin shell) | IMPLEMENTED |
| Admin UI system | Filament default panel + custom retail shell under `resources/views/app/*` (Tabler-style classes, local assets, no CDN) | IMPLEMENTED |
| PWA | `manifest.json` + `sw.js`, `Cache-Control: no-cache` documented | IMPLEMENTED |

UI finding: admin = Filament default theme (NOT Tabler/Metronic replacement). Retail POS/dashboard shell = custom Blade + local CSS. Public marketing/blog/docs = Tailwind via Vite. No conflicting UI systems. Decision: extend Filament theme, do not replace.

## 2. Filament panel

- `AdminPanelProvider`: `brandName(fn () => SystemSetting::getAppName())`, `brandLogo` from `SystemSetting::getLogoUrl()` with static fallback, favicon static `/assets/posretail/02-icon-android.png`, fixed color palette (primary `#4F46E5` hardcoded), dark mode off. **Colors/logo partially dynamic → PARTIALLY IMPLEMENTED white label.**
- Resources: ~45 resources (POS, Sales, Catalog, Purchasing, People, Reports, Marketing, Admin groups), incl. `BlogPosts`, `BlogCategories`, `Outlets`, `Users`, `Roles`, `Permissions`. Pages: Dashboard + 13 report pages + `PengaturanSistem` + `NotificationsPage` + `StockTakeMobile`.
- `PengaturanSistem` page edits: `app_name`, `whatsapp_number`, `store_address`, `store_phone`, `hero_*`, `pos_price`, `pos_features`, logo upload (validates image/mimes/max 2MB), receipt flags. **No legal name, no favicon, no primary/secondary/accent colors, no social links, no secondary logo → PARTIALLY IMPLEMENTED vs. spec §3A.**
- Login page: custom `App\Filament\Auth\Login` memakai brand panel otomatis (nama + logo via `BrandService`) → VERIFIED (diwarisi panel).

## 3. Outlet architecture

- `outlets` table + `Outlet` model: `name, code, address, phone, active` (+ SoftDeletes). No `logo`, no `brand_*` columns → **good: outlets cannot hold brand identity (matches rule).**
- `SystemSetting.outlet_id` nullable exists (per-outlet overrides, e.g. receipt/tax). **Risk: per-outlet overrides could be abused for brand switching.** Rule: brand keys MUST be global-only (`outlet_id IS NULL`); outlet overrides allowed only for operational keys. → NEEDS VERIFICATION + enforcement.
- `OutletResource` Filament form: confirm no logo/brand fields → VERIFIED (tidak ada; lihat di atas).

## 4. Settings / branding storage

- `system_settings` table: `key, value, outlet_id`. `SystemSetting::getValue/setValue/getBool/getLogoUrl/getAppName`. Used in: Filament brand, login, receipts, marketing hero, PSEO WA number.
- Contact email/telephone/legal name/socials/colors/favicon: **MISSING as settings.**
- Duplicate identity sources: `config/app.php` (`name`, `developer`, `support_email`, `android_package`, `play_url`, `privacy_effective_date`) vs `SystemSetting` (`app_name`, `whatsapp_number`, ...). **DUPLICATED: two sources of truth for app name/contact.** Plan: centralize in `BrandService` (SystemSetting primary, config as install default).

## 5. License system (v3)

- `LicenseClient`: typed-key activation, signed payload (RSA `marketplace.public.pem`), AES-256-GCM lock file `storage/app/.license.lock` keyed `HKDF(APP_KEY + domain)`, verify checks domain + expiry + signature, heartbeat 24h / grace 7d offline, explicit `delete_license_file` revocation, dev bypass only for local/testing + localhost/*.test. → IMPLEMENTED, well designed.
- `RequirePair` (web) + `RequirePairApi` (api, JSON 403 `LICENSE_REQUIRED`, webhooks exempt). Pair wizard `/__pair`, `license:status` command. Tests: `ApiLicenseGateTest`, `LicenseStatusCommandTest`. → IMPLEMENTED.
- Webhook exemption list also covers `/api/v1/webhooks/*` only (payment + marketplace). OK.
- License §5, dulunya gap: status di admin UI (IMPLEMENTED — halaman Status Lisensi), deactivation/reactivation (IMPLEMENTED — tombol + audit log; reaktivasi = pairing ulang), audit logging aktivasi (IMPLEMENTED — `license.activate`/`license.deactivate`), installation ID (IMPLEMENTED — halaman status + CLI).
- Important verified behavior: POS offline transactions never depend on license server at runtime (gates run at request time against local lock file; heartbeat failure only marks offline, grace 7d). ✓ compatible with "never stop local transactions".

## 6. Public website / CMS

- Blog: `blog_posts` + `blog_categories` tables, Filament resources, public controllers/views, `BlogTest`. → IMPLEMENTED (reference pattern for CMS).
- Marketing landing: single `marketing.blade.php` (hardcoded content + some `SystemSetting` hero fields). Privacy/terms/contact/faq static pages. PSEO engine (`PseoService`, `ProgrammaticSeoController`) generates hundreds of SEO pages. Docs (`DocsController`), sitemap, portal.
- **CMS pages/articles/banners/menus/media library: MISSING.** No `pages`, `articles` (separate from blog), `banners`, `menus`, `media` tables, no Filament resources, no public rendering, no SEO/OG per-page management.
- Public CMS must be optional behind a setting (e.g. `cms_enabled`) with POS unaffected. → design point.

## 7. Media handling

- Logo upload: validates image/mimes/max, deletes old file, stores `settings/` on `public` disk. → good pattern.
- Product images: `SyncProductImages` command + `ProductImageApiTest` + Filament repro test → IMPLEMENTED for products.
- Generic media library with folders/search/safe-delete/reference-guard: MISSING.

## 8. API v1 (Flutter contract)

- ~25 controllers under `Api/V1`, Sanctum token auth, throttle, idempotency tests (`OrderIdempotencyTest`, `PosDuplicateProtectionTest`, `MobileParityApiTest`, `API_CONTRACT_MOBILE_PARITY.md`, `docs/API.md`). Webhooks exempt from license. → IMPLEMENTED, must not break.
- **Brand/branding endpoint for Flutter: MISSING** (`GET /api/v1/brand` to add — public or authed? Decision: public, license-gated like other API, no secrets).
- Flutter repo is separate (`posretailflutter`); only API contract + `DEPLOYMENT.md` base URL live here. Splash/icon/package-name are build-time (documented in `FLUTTER_BRANDING.md` to write).

## 9. Security & policies

- Policies: only `OrderPolicy`, `UserPolicy`. CMS resources will need policies + permission gating. `AuthorizesByNavigation` concern exists in Filament resources.
- Blog content sanitized on save (script/event-handler filter). Reuse pattern for CMS content.
- License secrets: lock file outside web root, 0600 — OK. No secrets in public API responses (verify when adding brand endpoint — expose only public branding).
- Rate limiting on API + webhooks. CSRF via Filament middleware. Upload validation pattern exists.
- Audit logs: `AuditLog` model + resource exist; CMS/license events should write to it (MISSING wiring).

## 10. Tests

- 36 Feature + 3 Unit test files covering POS, API security, license gates, idempotency, blog, portal, web routes. Baseline suite currently running; results to record in final report.
- Missing coverage (to add): CMS CRUD/auth, branding API, license outage grace, outlet-cannot-override-brand.

## 11. Docs

- Exist: `DEPLOYMENT.md` (13 sections incl. license + update flow), `docs/API.md`, `API_CONTRACT_MOBILE_PARITY.md`, `ARCHITECTURE.md`, `ERD.md`, `PRD.md`, CHANGELOG, VERSION.
- Missing (mission §11): `CMS_WHITE_LABEL_AUDIT.md` (this file), `CMS_WHITE_LABEL_ARCHITECTURE.md`, `CMS_WHITE_LABEL_USER_GUIDE.md`, `LICENSE_BUSINESS_RULES.md`, `FLUTTER_BRANDING.md`.

## 12. Placeholders / hygiene (from prior turns)

- `wa.me/6281234567890` hardcoded in blog/contact views vs `6281296052010` default in settings/PSEO → DUPLICATED contact sources (fix: single source).
- `*@pos-retail.test` demo credentials visible in login view/marketing demo table (gated by DemoMode for marketing; login view NEEDS VERIFICATION).
- `APP_URL=https://posretail.test` placeholders in examples — expected for self-hosted kit.

---

## Audit verdict

Foundation is strong: license v3, Filament admin, blog pattern, API contracts, tests. CMS White Label = additive work: new tables/resources for pages-articles-banners-menus-media + brand centralization + brand API + setup wizard + policies + tests + docs. No rewrite, no multi-tenant, no POS logic changes.
