# TENANT PLAN PER APLIKASI & PER CABANG (MySQL) — v2.35.0

Tanggal: 2026-12-18. Status: **COMPLETE host** (integrasi POS eksternal tetap BLOCKED).
Dokumen ini menjelaskan model billing `Company → Aplikasi → Cabang → Usage`, skema MySQL,
API/UI, aturan hitung, isolasi, dan hasil verifikasi MySQL.

## 1. Prinsip

- Satu Company (Tenant) = billing account.
- Satu aplikasi (Product Tenant/POS) = satu `ProductSubscription` dengan harga & kuota
  sendiri (`product_plans` per `product_slug`).
- Harga aplikasi sudah termasuk outlet pertama (`included_outlets`, default 1).
- Outlet tambahan = `ProductBranchSeat` berbayar per aplikasi (kecuali masih trial).
- 2 aplikasi di toko yang sama = 2 subscription aplikasi (masing-masing termasuk 1 toko);
  tidak ada penghitungan ganda cabang pada aplikasi yang sama.
- Pemakaian (transaksi/storage/API) dicatat di `tenant_usage_records` per company/app/
  outlet/periode (fondasi metered billing; enforcement/overage/prepaid wallet menyusul).
- Existing tenant yang belum punya `product_subscriptions` tetap memakai plan company
  legacy (`plans` + `tenant_product_entitlements`); begitu mengadopsi product plan,
  status langganan aplikasi menjadi otoritas entitlement (`EntitlementService::hasProduct`).

## 2. Skema MySQL (central, migration 2026_12_18_000012)

| Tabel | Fungsi | Kolom kunci |
|---|---|---|
| `product_plans` | Katalog plan per aplikasi | `product_slug`, `slug`, `price_monthly/quarterly/yearly`, `extra_outlet_price_*`, `included_outlets`, `max_users_per_outlet`, `max_devices_per_outlet`, `max_transactions_monthly`, `max_storage_mb`, `api_quota_monthly`, `trial_days`, `grace_days`, `features` (JSON), `active`, `sort_order`; unique `(product_slug, slug)` |
| `product_subscriptions` | Langganan per tenant × aplikasi | `tenant_id` FK tenants, `product_slug`, `product_plan_id` FK, `billing_cycle`, `status` (trial/active/past_due/expired/cancelled), `trial_ends_at`, `current_period_ends_at`, `grace_ends_at`, `auto_renew`, `scheduled_plan_id/at`; index `(tenant_id, product_slug, status)` |
| `product_branch_seats` | Branch seat per outlet aplikasi | `tenant_id`, `product_slug`, `product_subscription_id` FK, `outlet_id` (ID outlet di DB tenant), `outlet_name/code` snapshot, `status`, `is_included`, `unit_price`, `activated_at/cancelled_at`; unique `(product_subscription_id, outlet_id)` |
| `product_invoice_items` | Line item invoice company | `subscription_invoice_id` FK, `tenant_id`, `product_slug`, `item_type` (`app_base`/`branch_seat`/`proration`/`usage`/`addon`), `description`, `quantity`, `unit_price`, `amount` (signed untuk prorasi), `metadata` |
| `tenant_usage_records` | Usage counter | `tenant_id`, `product_slug`, `outlet_id` (default 0), `metric_key`, `value`, `period`; unique `(tenant_id, product_slug, outlet_id, metric_key, period)` |

Semua tabel kompatibel MySQL 8 (utf8mb4, index composite aman < 64 char, FK cascade).
Migration berhasil diterapkan pada MySQL 8.4.9 di `saas_central` (24 migration central total,
termasuk `000013` quota/overage).

## 3. Katalog default (`TenantPlanService::ensureDefaults`)

5 aplikasi × 3 paket = 15 plan: `starter`, `pro`, `business` untuk `pos-retail`,
`pos-resto`, `pos-bengkel`, `pos-laundry`, `pos-apotek`.

| Aplikasi | Starter (1 outlet) | Outlet tambahan/bln | Pro (3 outlet) | Business (10 outlet) |
|---|---:|---:|---:|---:|
| POS Retail | Rp99.000 | Rp49.000 | Rp249.000 | Rp499.000 |
| POS RestO | Rp149.000 | Rp59.000 | Rp399.000 | Rp799.000 |
| POS Bengkel | Rp129.000 | Rp55.000 | Rp339.000 | Rp679.000 |
| POS Laundry | Rp119.000 | Rp52.000 | Rp309.000 | Rp619.000 |
| POS Apotek | Rp139.000 | Rp57.000 | Rp369.000 | Rp739.000 |

Kuartalan = bulanan × 3; tahunan = bulanan × 10 (default; dapat diubah via admin
`/saas/product-plans`). Limit default: user/outlet 3/10/25, device/outlet 2/5/10,
transaksi/bulan 3.000/15.000/tanpa batas, storage 1/5/20 GB, API 10k/50k/tanpa batas.

## 4. Aturan hitung & prorasi

- `quote()`: `gross = harga plan (siklus) + max(0, jumlah outlet - included_outlets) ×
  harga outlet tambahan (siklus)`.
- Jika tenant sudah punya langganan aplikasi aktif dengan periode berjalan:
  `credit = floor(total_lama × sisa_hari / hari_periode)`; `total = gross - min(credit, gross)`;
  jika kredit > gross, selisih diterbitkan sebagai `billing_credit_notes`.
- `subscribe()`: subscribe pertama per company+aplikasi mendapat trial (`trial_days > 0`);
  selain itu status `active` + invoice (`purpose=product_subscription`) dengan line item.
  Default outlet tanpa pilihan = outlet pertama (mencegah tagihan outlet lain otomatis).
- `addBranch()`: outlet dalam jatah `included_outlets` gratis/included; di luar jatah
  berbayar (`extra_outlet_price_*`), invoice langsung dibuat kecuali status trial.
  `removeBranch()` menandai seat cancelled dan me-rebalance seat included.
- `changePlan()`: downgrade guard menolak (`422`) bila jumlah cabang aktif > included
  outlet plan tujuan **dan** plan tujuan tidak mengizinkan outlet tambahan
  (`extra_outlet_price_monthly <= 0`). Ganti plan memakai prorasi + invoice/credit note.
- `cancel()`: membatalkan subscription + semua seat aktif + menonaktifkan entitlement
  produk bersumber `product_plan`.
- `syncOutletSeats()`: sinkron dengan outlet aktif tenant (via `outlet_products` mapping,
  fallback semua outlet aktif); hanya auto-seat sampai jatah included gratis, outlet
  berlebih dilaporkan `unseated`.
- Lifecycle (`saas:billing-cycle`): trial lewat → expired; periode lewat → past_due +
  grace; grace lewat → expired; H-3 periode berakhir → invoice recurring
  (`purpose=product_renewal`, `period_key` idempoten).

## 5. Isolasi & keamanan

- Semua tabel central (`SaasModel` koneksi `central`).
- API Core `/subscription/products*` wajib token + membership aktif; mutasi hanya role
  `owner/admin/manager` (kasir 403 `FORBIDDEN`); tenant diambil dari token/konteks,
  bukan input client.
- `EnsureCoreTenant` & `EnsureProductEntitlement` memeriksa `X-Branch-Id` terhadap seat
  aktif aplikasi (`X-Product`/route product); di luar seat → 403 `BRANCH_NOT_ENTITLED`.
- Download/otorisasi lain tidak berubah; audit log mencatat `product_plan.*`,
  `product_branch.*`.
- `ensureDefaults()` idempoten; admin plan management butuh `plans.view`/`plans.manage`.

## 6. API & UI

- API Core v1: `GET /product-plans`, `GET /subscription/products`,
  `POST /subscription/products/quote`, `POST /subscription/products/subscribe`,
  `POST /subscription/products/{product}/change`,
  `POST /subscription/products/{product}/branches`,
  `DELETE /subscription/products/{product}/branches/{outlet}`,
  `POST /subscription/products/{product}/cancel`.
- Web tenant: `GET /app/workspace/plans` (katalog, simulasi/quote, form subscribe/change,
  daftar seat, tambah/lepas cabang, sinkron, cancel), link dari Tenant Dashboard.
- Admin: `GET /saas/product-plans`, `POST /saas/product-plans`,
  `PATCH /saas/product-plans/{productPlan}` di bawah permission plan.

## 7. v2.36.0 — Scheduled Change, Quota/Overage & Laporan Plan

- **Jadwal ganti plan**: `scheduledChange()` menyimpan `scheduled_plan_id`,
  `scheduled_billing_cycle`, `scheduled_at`; `cancelScheduledChange()` membersihkan;
  `processLifecycle()` menerapkan yang jatuh tempo lewat `changePlan()` (audit
  `product_plan.scheduled`/`scheduled_failed`, stat `product_scheduled_applied`).
  API `POST`/`DELETE /subscription/products/{product}/schedule`; form & batal di
  `/app/workspace/plans`.
- **Kuota & overage**: kolom `product_plans.overage_transaction_price` (default 500/700
  starter, 350/500 pro) dan `soft_limit_percent` (default 80). `quotaSummary()` mengembalikan
  metrik transaksi (orders bulan berjalan untuk POS Retail + usage record), storage, API:
  `used`, `limit`, `percent`, `status` (`ok`/`soft`/`hard`/`unlimited`), `overage_units`,
  `overage_price`, `overage_estimate`, serta `estimated_overage_total`. API
  `GET /subscription/products/{product}/usage`; ditampilkan di workspace.
- **Laporan platform plan**: `plan_adoption` (company/aplikasi/plan/status/estimasi nilai),
  `plan_quota_pressure` (transaksi/limit/persen/status/estimasi overage per tenant),
  `mrr_by_plan` (MRR normalisasi bulanan per aplikasi+plan). Masuk katalog report
  (79 definisi ter-seed).
- **Test**: `TenantPlanBillingTest` 5 test / 178 assertions; full suite
  **595 passed / 0 failed / 3770 assertions**.

## 8. Bukti test & MySQL

- `tests/Feature/Saas/TenantPlanBillingTest.php` (5 test / 178 assertions): katalog + admin,
  quote/harga beda per aplikasi, subscribe 2 aplikasi = 2 subscription + invoice line item +
  branch seat, isolasi tenant/role/branch API, alur web workspace, downgrade guard, upgrade
  prorasi, cancel, lifecycle/recurring invoice, scheduled change, quota/overage, laporan
  platform plan.
- MySQL 8.4.9: `saas:migrate-central` (13 migration baru 000001..000013) +
  `saas:tenant-migrate` untuk `toko_demo` & `asap_uji` (6 migration baru per tenant +
  pre-backup `.sql.gz.enc`) sukses; 15 `product_plans` (dengan quota/overage) + 79
  `report_definitions` ter-seed; `saas:launch-check` cek migration central + tenant DB
  (fail=0 warn=3); backup `.sql.gz.enc` baru terverifikasi decrypt+gunzip 107 tabel.
- Belum (jujur): metered billing/prepaid wallet otomatis, event alert plan, bundle/
  shared-branch discount, reseller plan hierarchy, analitik churn, queue worker/scheduler
  MySQL, test suite MySQL, hardening grant provisioner, restore import nyata/PITR.
