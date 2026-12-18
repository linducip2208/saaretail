# PRODUCT INTEGRATION — SAAS CORE

## 1. Prinsip

- Semua produk (POS Retail, POS Resto, POS Laundry, POS Apotek, POS Grosir, POS Salon,
  POS Bengkel, ERP, produk baru) terdaftar di `saas_products` dengan **slug stabil**.
- Core tidak pernah hardcode nama produk dalam logika tenant/billing/identity.
- Satu tenant dapat berlangganan & mengaktifkan beberapa produk tanpa membuat tenant/company
  baru (`tenant_product_entitlements` unik per tenant+produk).
- Satu cabang (`outlets`) dipetakan eksplisit ke produk yang dipakai via `outlet_products`.

## 2. Kontrak integrasi (API Core v1)

Detail endpoint: `API_ARCHITECTURE.md` / `API_REFERENCE.md`.

### Registrasi produk (registry)
Field: `slug`, `name`, `description`, `logo`, `icon`, `category`, `version`,
`api_base_path`, `app_route`, `min_core_version`, `max_core_version`, `status`,
`release_channel`, `maintenance_status`, `subscription_eligible`, `docs_url`, `metadata`.

Status: `draft → development → published → active/maintenance/deprecated → archived`
(transisi divalidasi `ProductRegistryService::transition`).

### Konteks tenant (dari `GET /api/core/v1/context`)
`tenant_id`, `tenant_slug`, `user_id`, `branch_id`, `product`, `membership_id`,
`products[]` (produk entitled), `core_api_version`.

### Validasi wajib di sisi produk
1. Autentikasi Bearer token Sanctum (dari `POST /api/v1/login`).
2. `X-Tenant-Slug` cocok dengan membership aktif user (server core memvalidasi; produk
   tidak boleh mempercayai slug mentah tanpa memanggil core / memeriksa token).
3. `X-Product` terdaftar & entitlement aktif (`403 PRODUCT_NOT_ENTITLED`).
4. `X-Branch-Id` (opsional) ada di DB tenant & boleh diakses user (`403 BRANCH_FORBIDDEN`).
5. Langganan tenant aktif (`402 SUBSCRIPTION_INACTIVE`).
6. Kompatibilitas versi: `min_core_version`/`max_core_version` terhadap `core_api_version`.
7. License (bila produk memerlukan aktivasi perangkat) divalidasi lewat
   `POST /api/core/v1/licenses/validate`.

### Audit, notifikasi, usage, health
- Audit: core menulis `saas_audit_logs` untuk aktivasi produk/lisensi; produk dapat
  menambah event lewat mekanisme audit tenant yang ada.
- Usage: `saas:collect-usage` mencatat users/outlets/transaksi/storage; kuota ditegakkan core.
- Health: `GET /api/core/v1/health` mengembalikan status DB tenant + langganan.

## 3. POS Retail (terintegrasi)

- `/app` adalah aplikasi POS Retail; request web bertenant memakai DB tenant + sesi pusat.
- Gating baru: `EnsureTenantSession` menolak tenant tanpa entitlement `pos-retail`.
- Seluruh modul retail existing dipertahankan; test regresi existing (504) tetap hijau.
- API Flutter `/api/v1/*` tetap kompatibel; token terikat DB tenant.

## 4. POS Resto (siap integrasi, belum selesai)

- Produk `pos-resto` sudah terdaftar di registry (`api_base_path=/api/resto/v1`,
  `app_route=/resto`) dan dapat diaktifkan per tenant/cabang.
- **Belum ada kode aplikasi Resto di repo ini**; repo terpisah harus diinspeksi dan
  mengimplementasikan kontrak API Core di atas (auth, context, entitlement, license, audit,
  health) sebelum dinyatakan selesai.
- Fitur resto yang menjadi tanggung jawab repo Resto: table/floor, dine-in/takeaway/delivery,
  KDS/KOT, menu/ingredient/recipe/modifier, reservation, split/merge bill, multi-payment,
  service charge/tax, food cost/waste, purchasing bahan, shift, laporan & laba rugi.

## 5. Produk masa depan

Tidak perlu mengubah core untuk menambah produk: cukup daftarkan di `/saas/products`
atau seeder, aktifkan entitlement, dan implementasikan kontrak API Core di repo produk.
