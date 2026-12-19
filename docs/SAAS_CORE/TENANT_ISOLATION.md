# TENANT ISOLATION — SAAS CORE

## 1. Lapisan isolasi

| Lapisan | Mekanisme | Bukti |
|---|---|---|
| Database | 1 tenant = 1 database + 1 user MySQL spesifik DB; kredensial terenkripsi | `TenantDatabaseManager`, `TenantProvisioner`, `ProvisioningTest` |
| Resolusi web | sesi `tenant_id` + cookie `tenant_slug` (httpOnly); header `X-Tenant-Slug` **diabaikan** di web | `ResolveTenant`, `EnsureTenantSession`, `TenantWebLoginTest`, `CorePlatformTest` |
| Resolusi API | `X-Tenant-Slug` hanya path `api/*` → switch DB → token Sanctum DB tenant → membership pusat wajib aktif | `EnsureCoreTenant`, `CentralApiAuthTest`, `CorePlatformTest` |
| Otorisasi tenant | `EnsureTenantActive` (404 generik), `CheckSubscription` (402), gating entitlement produk (403) | `TenantIsolationTest`, `CorePlatformTest` |
| API Core | `EnsureCoreTenant`: membership aktif + validasi `X-Branch-Id` terhadap outlet & `user_outlet` | `CorePlatformTest` |
| Produk | `tenant_product_entitlements` + `outlet_products` per cabang; hanya produk entitled bisa diaktifkan/dipakai | `CorePlatformTest` |
| Queue/scheduler | `ProvisionTenantJob` & `saas:for-each-tenant` restore central per iterasi | `ProvisioningTest::test_queue_job_restores_central_context`, `TenantLifecycleTest` |
| File/storage | prefix per slug: `storage/app/public/t/{slug}`, `storage/app/backups/{slug}`, `database/tenants/{db}.sqlite` | `TenantFileIsolationTest`, `TenantLifecycleTest::test_media_storage_prefixed_per_tenant` |
| Audit | `saas_audit_logs` per `tenant_id`; aksi admin & auth tercatat | `CentralSecurityTest` |

## 2. Aturan anti-bocor

1. Setiap `useTenant()` wajib diikuti `restoreCentral()` di blok `finally`.
2. `TenantContext` di-clear saat restore; tidak ada state statis antar request.
3. Model central (`SaasModel`) selalu koneksi `central`, tidak ikut ter-switch.
4. Tidak ada parameter `tenant_id` dari client yang dipercaya; tenant ditentukan dari
   sesi/membership + token tervalidasi.
5. Path central (`/saas`, `/daftar`, `/login`, `/api/v1/webhooks/saas`, `/__pair`, `/up`)
   tidak pernah di-switch ke DB tenant.

## 3. Uji negatif wajib (semua ada & hijau)

- Tenant A tidak bisa membaca data Tenant B (DB terpisah) — `TenantIsolationTest`.
- Tenant A tidak bisa mengubah/menghapus data B — tidak ada akses lintas koneksi; API Core
  menolak token non-member 403 `TENANT_FORBIDDEN` — `CorePlatformTest`.
- File/upload tenant terpisah prefix — `TenantFileIsolationTest`.
- Cabang asing ditolak 403 `BRANCH_FORBIDDEN` — `CorePlatformTest`.
- Produk tanpa entitlement ditolak 403 `PRODUCT_NOT_ENTITLED` — `CorePlatformTest`.
- Tenant tanpa entitlement `pos-retail` ditolak 403 di web `/app/workspace` — `CorePlatformTest`.
- Langganan nonaktif → 402 — `SubscriptionBillingTest`.
- Token dicabut → 401 — test token API existing.
- Kredensial tenant tidak tampil di panel/log — `ProvisioningTest`.

## 4. Batasan

- Isolasi tingkat file untuk upload web lama mengandalkan `TenantFiles` prefix; akses langsung
  URL `/storage/...` diatur web server (dokumentasi deploy Nginx).
- Uji beban konkuren multi-tenant (connection leak under load) belum dijalankan (butuh harness).

## 5. Two-Level Isolation Requirement (2026-12-19)

- LEVEL 1 (aplikasi): identitas/modul/skema/namespace API/storage/cache/queue/backup terpisah per produk.
- LEVEL 2 (tenant): 1 database per company x product, kredensial & file/backup sendiri; 1 tenant 2 produk = 2 DB (`retail_tenant_A` + `resto_tenant_A`).
- Host unit/feature evidence: `TwoLevelIsolationTest` (namespace DB/cache/storage per company+product, branch guard, signed scoped claims), `TenantIsolationTest`, `ProductTenantTest` (DB company vs DB product tenant terpisah), `ProductMediaIsolationTest`, `CentralApiAuthTest`, `TenantFileIsolationTest`.
- BELUM / tidak boleh 100/100: pengujian 10 skenario wajib terhadap **database MySQL terpisah nyata** (provisioning 2 produk untuk 1 tenant + cross-tenant/cross-product/cache/queue/export/backup restore) belum dijalankan; baru diverifikasi di SQLite test harness + MySQL migration/backup check. Butuh worker/provisioning MySQL & restore drill root.
