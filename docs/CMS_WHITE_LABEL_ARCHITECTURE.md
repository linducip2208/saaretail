# CMS White Label — Architecture

> **DOKUMEN HISTORIS** — rencana pra-implementasi (masih menyebut grup Filament).
> Implementasi berjalan memakai UI tunggal Tillora (`/app/website/*`); panel
> Filament dihapus penuh (v2.13.0).

**Date:** 2026-12-04. Business rule: 1 LICENSE = 1 DOMAIN = 1 INSTALLATION = 1 BRAND = MULTIPLE OUTLETS. No SaaS, no multi-tenant, no per-outlet brands.

## 1. Design decisions

1. **Single source of truth = `BrandService` over `SystemSetting`.** Brand keys live in `system_settings` with `outlet_id = NULL` (global). `config/app.php` values (`name`, `developer`, `support_email`, …) are install-time defaults only. `SystemSetting::getValue($key, $outletId)` outlet overrides are IGNORED for brand keys (enforced in `BrandService`), allowed for operational keys (tax, receipt flags, `outlet_id`).
2. **CMS is additive.** New tables `cms_*`; blog stays untouched as reference pattern. CMS public routes under `/halaman/{slug}` and `/artikel/{slug}` — no collision with PSEO prefixes (all PSEO routes use fixed prefixes like `/beli-`, `/aplikasi-pos-`, never bare `/halaman` or `/artikel`). CMS kill-switch `cms_enabled` (default ON); when OFF, public CMS routes 404 and admin menu stays but shows notice; POS/API/marketing unaffected.
3. **Media library backed by `public` disk** (`storage/app/public/cms/`), tracked in `cms_media` table. Safe-delete = refuse when referenced by published page/article/banner or brand logo/favicon. Downscale images >1920px via GD when available (graceful skip otherwise).
4. **Filament group "Website & Brand"**: resources `CmsPage`, `CmsCategory`, `CmsArticle`, `CmsBanner`, `CmsMenu` (+`CmsMenuItem` relation manager), `CmsMedia`; pages `BrandIdentity` (brand keys), `WebsiteSettings` (`cms_enabled`, contact defaults, SEO defaults), `LicenseStatus` (payload, heartbeat, deactivate).
5. **Authorization**: new policies per CMS model using existing `hasPermission('*')` owner-superadmin pattern; new permission slugs seeded via migration-safe seeder run (`cms-view`, `cms-manage`, `brand-manage`, `license-manage` under group `Website`). Outlet users (kasir) get none of these by default.
6. **Flutter branding**: new public (license-gated, no auth) `GET /api/v1/brand` returning only public branding (name, logo URL, colors, contact, play URL). Never secrets. Documented in `docs/FLUTTER_BRANDING.md` incl. build-time icon/package steps + offline-cache guidance. No changes to existing endpoints.
7. **License**: no change to crypto/grace semantics (heartbeat 24h, grace 7d, local lock file = offline POS keeps working). Additions: activation audit log, admin status page, explicit deactivate/reactivate, domain-change = re-pair procedure doc. Tests use `Http::fake()` for marketplace.
8. **No page builder.** Rich text via Filament `RichEditor` (already used for blog presumably) + banner/menu/theme settings. Matches "no complicated drag-and-drop" constraint.

## 2. Data model (new tables, one migration, `hasTable` guards)

- `cms_categories`: id, name, slug unique, description, sort_order, timestamps.
- `cms_pages`: id, title, slug unique, excerpt, content (longtext), status enum(draft,published) default draft, published_at nullable, seo_title, seo_description, og_image nullable, sort_order default 0, timestamps, soft deletes.
- `cms_articles`: id, category_id nullable FK null-set, title, slug unique, excerpt, content, cover nullable, status, published_at, seo_title, seo_description, og_image, sort_order, timestamps, soft deletes.
- `cms_banners`: id, title, subtitle nullable, image, link_url nullable, position enum(hero,sidebar,promo,popup) default hero, sort_order, is_active bool default true, starts_at/ends_at nullable, timestamps.
- `cms_menus`: id, name, location enum(header,footer,sidebar) + unique(location), timestamps.
- `cms_menu_items`: id, menu_id FK cascade, parent_id self nullable cascade, label, url, target enum(_self,_blank), sort_order, is_active, timestamps.
- `cms_media`: id, filename, path unique, disk default public, mime, size, width/height nullable, folder default general, alt nullable, uploaded_by nullable FK users null-set, timestamps.

Statuses: `draft|published` (+ `published_at <= now()` required for public visibility, same as blog).

## 3. Backend services

- `App\Services\BrandService`: `get($key)`, `all()`, `set($key,$value)` (outlet_id forced NULL for brand keys), `logoUrl()`, `faviconUrl()`, `colors()` (validated hex with safe fallbacks), `toApiArray()` (public-safe subset), `BRAND_KEYS` + `WHATSAPP/contact` centralization. Caches per-request (static) — no stale-cache risk, survives `config:cache`.
- `App\Services\MediaService`: store (validate mime/size, downscale, record row in transaction), deleteGuarded (reference check across pages/articles/banners/brand), url().
- Sanitization: reuse `BlogPost::saving` pattern (strip script/handlers/javascript:) for page/article content.

## 4. Public rendering

- `CmsController`: `page($slug)`, `article($slug)` — 404 when `cms_enabled` off, draft, or future `published_at`. Views `pages/cms-page.blade.php`, `pages/cms-article.blade.php` reusing marketing header/footer + SEO/OG meta from row with site fallbacks. Throttle not needed (static-ish); wrapped by existing `RequirePair` allowlist additions (`/halaman`, `/artikel`).
- Menus/banners exposed to views via view composer (`CmsServiceProvider` or AppServiceProvider booted callback with try/catch like timezone pattern) — only when tables exist + enabled.

## 5. Admin UI

- Extend `AdminPanelProvider`: `brandName`/`brandLogo` via `BrandService`, dynamic `favicon`, dynamic primary color via `Color::hex(BrandService color)` with try/catch fallback (provider boots before DB in some contexts — wrap defensively).
- Login page branding: custom `Filament/Auth/Login` already exists — verify logo source, switch to BrandService.
- Sidebar/Header/Footer branding: Filament renders brand automatically; dashboard header widget `DashboardHeaderWidget` shows logo — switch to BrandService.
- Setup wizard for buyers: extend pair-success? No — separate first-run checklist inside `BrandIdentity` page (shows missing items: logo, colors, contact, favicon). No separate wizard route (keeps scope tight, no placeholders).

## 6. Security

- CMS admin routes inherit Filament `auth` + new policies. Public routes read-only, slug-bound, sanitized output (`{!! !!}` only after save-time sanitization, same as blog show view — verify blog show uses raw echo; mirror it).
- Uploads: `image|mimes|max`, MIME check via `getimagesize`/ finfo, path traversal impossible (generated filenames, no user path), private files never under `public/cms` except media itself (public by design).
- License admin page requires `license-manage` permission; deactivate = `clearLock()` + audit log + redirect to pair wizard.

## 7. Testing

New: `BrandServiceTest` (defaults, set/get, outlet override ignored, invalid color fallback), `CmsTest` (CRUD, validation, slug unique, draft hidden, disabled CMS 404s, unauthorized 403), `BrandApiTest` (shape, no secrets, license gate 403 unpaired / 200 paired-or-bypass), `LicenseWhiteLabelTest` (one-domain binding, multi-outlet same brand OK, Http::fake heartbeat offline within grace stays valid, revocation clears, activation audit logged). Existing suite must stay green (191 tests baseline per CHANGELOG; rerun to confirm current count).

## 8. Docs & release

- New: this file, `CMS_WHITE_LABEL_USER_GUIDE.md`, `LICENSE_BUSINESS_RULES.md`, `FLUTTER_BRANDING.md`; update `DEPLOYMENT.md` (§13 note + §14 CMS/brand ops), `docs/API.md` (brand endpoint).
- Release: `VERSION` 1.0.0 → 1.1.0, CHANGELOG entry.
