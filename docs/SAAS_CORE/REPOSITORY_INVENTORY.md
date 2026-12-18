# 03 — REPOSITORY INVENTORY

Tanggal audit: 2026-12-18 · Host: `D:\project laravel\saasreatail` (`linducip2208/saaretail`).

## Repository yang terdeteksi

| Repository | Akses | Kondisi aktual | Bukti |
|---|---|---|---|
| `linducip2208/saaretail` | clone lokal + origin | Host SAAS CORE + aplikasi POS Retail; commit `53e3c8a` v2.33.0; full suite 585 passed | `git log`, `TEST_EVIDENCE.md` |
| `linducip2208/posretail` | public (audit GitHub sempat rate limit) | Produk Retail utama di registry; 2.201 file, 72 migrasi, VERSION 2.14.0 (audit clone sebelumnya); belum diaudit ulang sesi ini | `PRODUCT_REGISTRY.md`, `docs/REPOSITORY_CORRECTION_POS_RETAIL_AUDIT.md` |
| `linducip2208/posresto` | public | Audit GitHub 66/100 WARNING commit `8d95750`; migration bundle belum di-mount | `POS_RESTO_INTEGRATION.md` |
| `linducip2208/bengkel` | public | Audit GitHub 69/100 WARNING commit `56847e2`; migration bundle belum di-mount | `POS_BENGKEL_INTEGRATION.md` |
| `linducip2208/laundrypro` | private/404 | NOT AUDITED; provisioning BLOCKED | `POS_LAUNDRY_INTEGRATION.md` |
| `linducip2208/apotik` | public | Audit GitHub 66/100 WARNING commit `d916b48`; migration bundle belum di-mount | `POS_APOTEK_INTEGRATION.md` |
| `linducip2208/ciptacms` | belum diverifikasi | Belum dicek keberadaan/akses di sesi ini | TODO blocker |
| Rencana aplikasi | belum ada repo | `goerp`, `multivendor`, `topup`, `hospital`, `message`, `jodohku` terdaftar draft/not_integrated di registry | `PRODUCT_REGISTRY.md` |

## Inventaris host (kode aktual)

- Framework: Laravel 13, PHP 8.3, Blade + Tailwind/Tillora assets lokal, SQLite test harness
  (`SaasTestCase` central `:memory:` + file sqlite per tenant).
- Central DB migrations `database/saas-migrations/*000001–000010*`: platform, commercial/billing,
  CMS, product management/audit, repository correction, Product Tenant, event/financial
  integration, blueprint/CMS/white-label, company profile.
- Tenant DB migrations `database/migrations/*`: POS Retail lengkap (products, orders, inventory,
  POS, finance, CRM, website/CMS) + `outlet_products`, `outlets` location, `warehouses`,
  `stock_movements`/transfer inventory architecture.
- Modul SaaS: `app/Services/Saas/*` (27+ service), `app/Http/Controllers/Saas/*`,
  `app/Http/Controllers/Api/Core/*`, `app/Http/Middleware/Saas/*`, views `resources/views/saas`.
- Test: `tests/Feature/Saas/*` (CorePlatform, CommercialOps, AdvancedPlatform, ProductManagementAudit,
  ProductTenant, EventReporting, ProductBlueprint, CmsPlatform, WhiteLabelPlatform,
  ProductMediaIsolation, CompanyProfileAndApi, LocationHistoryAndRbac, dll) + test retail existing.
- Assets: `public/app-assets`, `public/vendor` lokal; SW `public/sw.js` v2.33.0 tidak berubah.

## Duplikasi & relasi

`saretail` dan `posretail` berbagi 1.066 file identik dari 1.189 file bersama (audit
sebelumnya); POS Retail utama = `posretail`; `saaretail` tetap `is_related_repository=true`
sampai keputusan final. Tidak ada repository digabung/dihapus.
