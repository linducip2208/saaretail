# MASTER ARCHITECTURE — SAAS CORE v1.0

## 1. Gaya arsitektur

**Modular Monolith** di atas Laravel 13 (satu codebase, satu deployment, satu domain tetap).
Tidak ada microservice; batas domain dijaga lewat modul/service terpisah:

| Domain | Service / Model utama |
|---|---|
| Identity | `GlobalUser`, `TenantMembership`, `CentralAuthService`, `Central*Controller` |
| Tenant Registry & Lifecycle | `Tenant`, `TenantStatus`, `TenantLifecycleService`, `TenantProvisioner` |
| Database Isolation | `TenantDatabaseManager`, `TenantDatabaseServer`, `TenantDatabaseConnection` |
| Product Registry | `Product` (`saas_products`), `ProductVersion`, `ProductRegistryService` |
| Subscription & Billing | `Plan`, `Subscription`, `SubscriptionInvoice`, `SubscriptionPayment`, `EntitlementService`, `BillingController` |
| Entitlement | `TenantProductEntitlement`, `FeatureEntitlement`, `EntitlementService` |
| License | `ProductLicense`, `LicenseDevice`, `ProductLicenseService` |
| Audit | `SaasAuditLog`, `CentralAuthService::audit` |
| Notification | Laravel mail + notifikasi retail yang ada (adapter WA/push belum) |
| Admin Platform | `/saas` (alias `/platform`, `/admin/platform`) |
| Tenant Dashboard | `/app/workspace` + aplikasi retail `/app` |
| Core API | `/api/core/v1/*` |
| Legacy single-DB | License v3 `RequirePair`/`RequirePairApi` (dipertahankan) |

## 2. Prinsip non-negotiable

1. **Satu perusahaan = satu tenant = satu database** (`tenants.id` UUID stabil, `database_name` unik).
2. **Satu domain tetap** (`saas.central_domain`); tidak ada DNS/subdomain/deploy per tenant.
   Subdomain/domain kustom tetap didukung sebagai routing opsional, bukan syarat.
3. **Central DB hanya metadata**; transaksi operasional di DB tenant.
4. **Tidak ada pengecekan langganan/entitlement hanya di frontend** — semua ditegakkan di
   middleware/service backend (402/403/404).
5. **Identitas tenant tidak pernah dipercaya dari input client**; sumber kebenaran:
   sesi + cookie httpOnly (web), token Sanctum di DB tenant + membership pusat (API).
6. **Tidak menghapus data tenant** karena non-payment; status `suspended/archived/deletion_pending`
   bersifat metadata + gating.

## 3. Alur request (web satu domain)

```
Request /app/* (cookie sesi + tenant_slug)
  → ResolveTenant (global, sebelum RequirePair): domain/header API/cookie → kandidat tenant
  → RequirePair (skip jika konteks tenant; pakai langganan)
  → StartSession
  → EnsureTenantSession: session.tenant_id → tenant ACTIVE + membership aktif
        + langganan aktif + entitlement pos-retail → switch DB tenant
  → Controller (DB tenant) → finally restoreCentral()
```

Path central (`/saas`, `/daftar`, `/login`, `/api/core/v1/*` khusus API) tidak pernah
di-switch ke DB tenant kecuali API Core yang memang butuh konteks tenant.

## 4. Alur request API

```
POST /api/v1/login (email+password identitas pusat)
  → 1 membership: token Sanctum DB tenant
  → >1 membership: 409 MULTIPLE_TENANTS; ulang dengan X-Tenant-Slug (divalidasi membership)
GET /api/core/v1/* (Bearer token + X-Tenant-Slug)
  → ResolveTenant switch DB tenant (hanya path api/*)
  → auth:api (Sanctum DB tenant)
  → EnsureCoreTenant: tenant ACTIVE + GlobalUser + membership aktif + validasi X-Branch-Id
  → EnsureProductEntitlement (bila endpoint produk): entitlement produk aktif
  → Controller
```

## 5. Provisioning

`TenantProvisioner::createTenant()` (transaksi central) → buat tenant `pending`, domain,
connection, status, trial subscription, job `queued` → dispatch `ProvisionTenantJob`.
`provision()` mengunci cache, lalu langkah: `create_database` → `migrate` → `seed`
(role/permission, outlet PUSAT, owner tenant, mapping `outlet_products` pos-retail) →
`entitlements` (grant `pos-retail`) → `health_check` → status `active` + audit.
Gagal di langkah mana pun → job `failed`, cleanup DB/file parsial, tenant tetap `pending`.

## 6. Product Registry & Entitlement

- `saas_products`: katalog stabil (slug, versi, api_base_path, app_route, status, channel).
- Status lifecycle produk: `draft → development/published → active/maintenance/deprecated → archived`
  dengan validasi transisi.
- `tenant_product_entitlements`: akses produk per tenant (`enabled/disabled`, source, expires_at).
- `plans.max_products`: batas jumlah produk aktif per tenant (null = tanpa batas).
- `outlet_products` (DB tenant): mapping eksplisit cabang → produk yang dipakai.

## 7. License Engine

- Terpisah dari subscription: `product_licenses` + `license_devices`.
- `issue` mensyaratkan entitlement produk aktif; `device_limit` ditegakkan (402 DEVICE_LIMIT_REACHED);
  `renew/suspend/revoke`; validasi menghasilkan token HMAC-SHA256 berumur 300 detik
  (payload lid/tid/pid/exp) yang otomatis tidak valid setelah lisensi dicabut/kedaluwarsa.

## 8. Admin Platform & Tenant Dashboard

- **Admin Platform `/saas`**: dashboard metrik, tenant (detail, suspend, reactivate, archive,
  request deletion, ganti plan, aktivasi produk), produk (`/saas/products`), lisensi
  (`/saas/licenses`), server DB, plan, billing, audit. Alias `/admin/platform/*` → `/saas/*`.
  Catatan: `/admin` legacy tetap diarahkan ke `/app` (kompatibilitas test & UI Tillora).
- **Tenant Dashboard `/app/workspace`**: ringkasan perusahaan, pemakaian vs batas plan,
  daftar & aktivasi produk, cabang (tambah, mapping produk), langganan & invoice.
  Aksi mutasi hanya owner/admin/manager (membership role atau role user tenant).

## 9. Batasan yang diakui

- Produk selain POS Retail belum memiliki aplikasi di repo ini; integrasi nyata POS Resto
  menunggu inspeksi repo terpisah.
- Marketplace/reseller, support ticket, notifikasi WA/push, dan billing otomatis (dunning)
  belum diimplementasikan (lihat `ROADMAP.md` & `FEATURE_COMPLETION_MATRIX.md`).
