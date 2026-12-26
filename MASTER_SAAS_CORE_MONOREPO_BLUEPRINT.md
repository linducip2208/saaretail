# MASTER SAAS CORE MONOREPO BLUEPRINT

> **Catatan status v2.59.0 (2026-12-26):** checklist di bagian akhir adalah target blueprint awal.
> Sebagian besar fitur host sudah diimplementasikan di repo `saaretail` (SaaS core `/saas`, POS
> Retail `/app`, 4 vertikal `/app/workspace/vertical/*`, provisioning, billing, event bus, report,
> CMS, white-label, keamanan/CSP, Web Push, test suite). Yang masih terbuka: enam aplikasi
> standalone di `apps/*`, remote `linducip2208/saas-core`, integrasi repo POS eksternal, live
> sandbox/SMTP, operasi MySQL produksi/PITR, dan device/Flutter.

Versi blueprint: 1.0.0 · Tanggal: 2026-12-19
Target repositori: `https://github.com/linducip2208/saas-core` (**belum ada/404 saat audit —
BLOCKED untuk push ke remote tersebut; implementasi awal disimpan di working tree repo host**).

## 1. Executive Summary

Membangun satu monorepo berisi enam aplikasi Laravel independen: `apps/saas-core` (control
plane komersial), `apps/pos-retail`, `apps/pos-resto`, `apps/pos-bengkel`, `apps/pos-laundry`,
`apps/pos-apotek`; shared packages (`packages/*`), infrastructure (`infrastructure/*`), test
suite terpusat (`tests/*`), dan dokumentasi (`docs/SAAS_CORE`). Stack: PHP 8.3/Laravel 13,
MySQL 8.4 (database terisolasi per company×product), Redis (queue/cache), Blade/Tailwind
frontend lokal. Legacy repo hanya referensi read-only; tidak ada merge kode/database legacy.

Status implementasi nyata sesi ini: **PHASE 0 audit + PHASE 1 blueprint + PHASE 2 kerangka
monorepo/fondasi awal**. Enam aplikasi lengkap, provisioning nyata, laporan, print, test E2E,
security, performance, deployment belum selesai — tidak diklaim production ready/100.

## 2. System Architecture

```
[Browser/Flutter] → HTTPS → apps/saas-core (Super Admin, Marketplace, Billing, Provisioning)
                                   │ API Core v1 (Sanctum/API key, HMAC events)
        ┌──────────────────────────┼───────────────────────────┬──────────────┐
        ▼                          ▼                           ▼              ▼
 apps/pos-retail            apps/pos-resto             apps/pos-bengkel   apps/pos-laundry   apps/pos-apotek
 (DB company_retail)        (DB company_resto)         (DB company_bengkel) ...
        └────────── Redis queue/cache (prefix per tenant/product) ──────────┘
                              MySQL 8.4 master `saas_core_master`
                              + DB operasional per company × product
```

## 3. Monorepo Architecture

- `apps/<app>`: Laravel app independen (composer.json, routes, config, migrations, tests,
  `.env.example`, deployment README).
- `packages/*`: library PHP via path repository Composer (`shared-auth`, `tenant-management`,
  `permissions`, `subscription`, `billing`, `integration-sdk`, `reporting`, `shared-ui`).
- `infrastructure/*`: skrip provisioning DB, backup/restore, deployment, monitoring.
- `tests/*`: unit, integration, isolation, security, e2e.
- Aturan: tidak ada runtime coupling wajib antar app; kontrak lewat API/event; package
  versioned di composer path repository.

## 4. Application Boundaries

| App | Tanggung jawab utama | Database |
|---|---|---|
| `saas-core` | Marketplace, customer, plan, subscription, billing, payment, license, provisioning, super admin, audit master | `saas_core_master` |
| `pos-retail` | POS retail: produk, barcode, variant, purchasing, sales, return, shift, inventory, branch | `{company}_retail` |
| `pos-resto` | Menu, resep, meja, reservasi, order, KDS, split/merge bill, food cost | `{company}_resto` |
| `pos-bengkel` | Kendaraan, work order, job card, mekanik, sparepart, estimasi, warranty | `{company}_bengkel` |
| `pos-laundry` | Order intake, timbang, paket, workflow produksi, pickup/delivery, deposit | `{company}_laundry` |
| `pos-apotek` | Obat, batch, expiry, FEFO, resep, dispensing, return, recall, valuasi | `{company}_apotek` |

## 5. Database Architecture

- Master hanya metadata komersial/registry (bukan transaksi operasional POS).
- 1 company × 1 product = 1 database MySQL (nama unik `c_{companyCode}_{product}`).
- Kredensial DB per tenant terenkripsi (AES via APP_KEY/KMS); user DB least privilege per DB.
- Registry koneksi di `tenant_databases` (host, port, database, username_enc, password_enc,
  product, company, status, health, last_migrated_at, backup_retention).
- Semua migrasi additive, pre-backup wajib sebelum migrasi destruktif.
- Branch di dalam DB produk (`branches`), semua tabel operasional wajib `branch_id` + index FK.

## 6. Entity Relationship (master)

```
companies 1—N company_users N—1 users
companies 1—N subscriptions N—1 plans N—N plan_features
companies 1—N orders N—1 products
payments N—1 orders
invoices N—1 subscriptions
provisioning_jobs N—1 companies / products
tenant_databases N—1 companies / products
domains N—1 companies / products
licenses N—1 subscriptions / products
audit_logs N—1 companies
```

Tenant DB: `branches 1—N users`, `branches 1—N warehouses 1—N stock_balances`,
`products 1—N product_variants/batches`, `orders 1—N order_items`, `orders 1—N payments`,
`stock_movements` ledger append-only, `journal_entries` double-entry append-only.

## 7. Company & Tenant Architecture

Company = legal/billing account (profil, NPWP, alamat, timezone, status). Company user
roles: owner, admin, finance, branch_manager, cashier, auditor. Tenant = kombinasi
company×product (`tenant_databases`). Provisioning membuat DB, user, migrasi, seed role,
branch default, admin user, domain/app URL, health check, aktivasi lisensi.

## 8. Product Subscription Architecture

Plans per produk atau bundle (`plan_prices` multi-cycle monthly/quarterly/yearly), trial,
entitlement fitur, limit outlet/user/device/transaksi/storage/API, prorasi upgrade/downgrade,
grace period, dunning, suspension/reactivation, cancel. Satu company dapat memiliki banyak
subscription produk sekaligus (dihitung per produk).

## 9. Multi-Branch Architecture

Satu DB produk dapat banyak branch. Permission `branch.access` per user×branch; semua query
operasional difilter `branch_id` dari konteks server-side; transfer stok antar branch
terotorisasi dengan workflow draft→approved→in_transit→received; laporan lintas branch hanya
untuk role dengan `branch.all`.

## 10. Authentication & Authorization

- SaaS Core: email+password (Argon2id/bcrypt), email verification, MFA TOTP opsional, lockout,
  session secure/httpOnly, API Sanctum token, API key SHA-256 + revoked.
- POS apps: SSO via OAuth2/OIDC-style authorization code dari SaaS Core atau token API Core
  yang divalidasi server-side; RBAC permission granular; deny-by-default middleware.
- Semua aksi sensitif → audit log append-only.

## 11. Tenant & Branch Isolation

Database switch ditentukan server dari token/sesi (bukan input client); setiap switch
memakai `try/finally restore`; Redis/cache key prefix `company:{id}:product:{slug}`;
file storage prefix `company/{uuid}/{product}/`; job payload membawa company/product ID
yang direvalidasi worker; export/download memeriksa owner scope; test negatif lintas
tenant/branch wajib.

## 12. SaaS Marketplace

Katalog produk publik, detail, perbandingan, paket harga, keranjang multi-produk, checkout,
registrasi company + verifikasi email, dashboard pelanggan, langganan aktif, invoice,
riwayat pembayaran, status provisioning real-time, akses aplikasi.

## 13. Product Catalog

`products` (slug unik, nama, kategori, deskripsi, versi, status draft/published/deprecated,
repo_url, docs_url, icon, fitur). `product_versions` rilis + migrasi kompatibel. `product_plans`
harga & limit per produk. Admin CRUD + publish lifecycle tervalidasi.

## 14. Subscription Plans

`plans` per produk (kode, nama, harga bulanan/kuartalan/tahunan, trial_days, grace_days,
limits JSON, features N—N). Add-on per unit (outlet/user/storage/transaksi), bundle discount.
Snapshot harga pada subscription agar perubahan harga tidak mengubah kontrak berjalan.

## 15. Billing & Payments

Invoice bernomor unik, line items, diskon, pajak, credit note, refund; payment gateway
adapter (`PaymentGatewayInterface`), sandbox/test mode; webhook signature verified (HMAC/
SHA512), idempotency key unik per provider+event, nominal+currency check; rekonsiliasi;
dunning scheduler; semua dalam transaksi DB; status `pending/paid/failed/refunded/expired`.

## 16. Automatic Provisioning

Job queue (`ProvisionTenantProductJob`): verifikasi payment+subscription → buat record
`tenant_databases` pending → generate nama DB unik valid → buat DB+user (via procedure
DEFINER atau admin terbatas) → migrasi produk → seed role+admin+branch default → registrasi
domain/URL → health check → aktifkan lisensi → update status active → notifikasi. Idempotent
(unique company_id+product_id), retry backoff 3x, lock, rollback/drop DB bila gagal sebelum
active, log per langkah, dapat diretry admin. Produk tidak pernah berstatus ready sebelum
health check lulus.

## 17. Database Lifecycle Management

Registry koneksi terenkripsi; rotasi password; migrasi bertahap dengan status per tenant;
backup pre-migrasi terenkripsi; restore drill wajib; suspend menghentikan akses tanpa
menghapus data; archive/deletion request manual dengan retensi; hapus DB hanya setelah
backup terverifikasi dan persetujuan eksplisit.

## 18. Domain & Application Access

Single domain SaaS Core (`/app/saas`), produk di path/route per produk atau subdomain
terverifikasi (`{product}.{domain}` / custom domain TXT verified). Resolver host memetakan
domain/tenant+product ke DB; tidak ada DB switch untuk path pusat. Custom domain hanya
dipakai setelah verifikasi kepemilikan.

## 19. API Architecture

REST JSON versioned `/api/v1`; envelope `{data,meta,message,code}`; auth Bearer Sanctum
atau API key; header konteks opsional `X-Product`, `X-Branch-Id`; middleware: auth →
membership → subscription/entitlement → branch access → throttle/plan quota; error codes
400/401/402/403/404/409/422/429/500; idempotency key untuk mutasi pembayaran; OpenAPI docs.

## 20. Shared Packages

- `shared-auth`: login/throttle/MFA helpers, token parsing, tenant identity DTO.
- `tenant-management`: tenant context resolver, DB registry contract, connection switch.
- `permissions`: permission registry, role matrix, branch-scoped check.
- `subscription`: plan/feature entitlement resolver, quota evaluation.
- `billing`: Money value object (integer minor unit), invoice line/tax/proration calculator.
- `integration-sdk`: event envelope + HMAC signer/verifier + idempotent consumer contract.
- `reporting`: report definition/filter/result contract + CSV/print formatter contract.
- `shared-ui`: design tokens + Blade component conventions (tanpa CDN wajib).
Semua dipublikasikan via path repository Composer `packages/<name>`.

## 21-25. Spesifikasi POS

- **POS Retail**: dashboard, products/categories/brands/units/variants/barcodes/bundles,
  supplier, purchasing/goods receiving/returns, POS sales/returns, discount/tax/multi-payment,
  shift/cash in-out/expenses, inventory adjustment/transfer/multi-branch, customer/receivable,
  supplier/payable, employee/RBAC, promo/loyalty, notification/settings, reporting + print.
- **POS Resto**: menu/category/modifier/recipe/ingredients, table & floor layout, reservation,
  dine-in/takeaway/delivery, order/KDS/tickets/status, split/merge bill, partial payment,
  discount/service charge/tax, shift/cash, purchasing/inventory/transfer, recipe/food cost/
  waste, staff/branch, reporting + print (kitchen ticket, bill, receipt).
- **POS Bengkel**: customer/vehicle/history, service category/package, sparepart/inventory,
  supplier/purchasing, work order/job card/inspection, service advisor/mechanic, estimate &
  customer approval, labor/part cost, invoice/payment, warranty/reminder, receivable/expense/
  cash, branch/RBAC, reporting + print (WO, estimate, invoice).
- **POS Laundry**: customer/service catalog (weight/unit/package/pricing rules), order intake
  & items, barcode/QR tracking, workflow washing→drying→ironing→packing→QC→ready, delivery/
  pickup/express, discount/deposit/payment/receivable, cash/expense/inventory consumables,
  branch/staff/notification, reporting + print (receipt, label, pickup receipt, invoice).
- **POS Apotek**: medicine catalog/generic/brand/generic active ingredient/dosage/unit/
  barcode, batch/lot/expiry/FEFO, stock/purchasing/supplier/receiving, sales/non-prescription,
  prescription validation workflow + audit, dispensing, returns/adjustment/expired/recall,
  min-stock & purchase suggestion, multi-payment/cash/branch/RBAC, reporting + print.
  Tidak ada rekomendasi klinis/fitur tanpa validasi farmasis.

## 26. Reporting Architecture

Setiap app punya `ReportDefinition` (key, nama, kategori, query service, filter, kolom
numerik, izin); query backend dahulu; output HTML/PDF/XLSX/CSV/print dari satu hasil query;
filter tanggal, branch (authorized), user, produk/kategori, search, pagination, summary,
detail, total; export async untuk dataset besar; rekonsiliasi angka vs sumber transaksi;
test setiap laporan (termasuk angka kosong/negatif/multi-currency).

## 27. Printout Architecture

`DocumentTemplate` per tipe dokumen; ukuran A4/A5/thermal 58/80mm; data: logo, identitas
company/branch, nomor dokumen, tanggal, operator, customer/supplier, item, qty, harga,
diskon, pajak, total, pembayaran, footer, tanda tangan; print browser & PDF; reprint
tercatat audit; nomor dokumen unik dan immutable.

## 28. Audit Trail

Tabel `audit_logs` (company, product, branch, user, action, entity_type, entity_id,
before/after JSON, ip, user_agent, correlation_id, timestamp) append-only; akses baca
terbatas; semua mutasi uang/stok/role/subscription/login/admin tercatat; tidak menyimpan
password/token/secret di detail audit.

## 29. Security Architecture

Password hashing kuat, session secure, CSRF, XSS escaping/sanitizer, SQL prepared statement,
mass-assignment allowlist, upload MIME+size+path guard, SSRF allowlist, rate limit,
webhook signature + replay protection, encryption at rest untuk kredensial DB, secret
management env/KMS, principle of least privilege DB user, error generik tanpa bocor data,
dependency scan & pentest sebelum production.

## 30. Backup & Recovery

Backup master + per tenant DB (mysqldump konsisten/--single-transaction + gzip + enkripsi),
retensi kebijakan, off-site storage, monitoring kegagalan, restore drill wajib terverifikasi
(schema, table count, record count, FK, koneksi aplikasi), PITR binlog bila tersedia,
runbook incident & rollback.

## 31. Queue & Scheduler

Redis queue dengan nama queue per prioritas (`provisioning`, `billing`, `reports`,
`notifications`); job idempotent + timeout/retry/backoff/DLQ; scheduler Laravel untuk
recurring billing, dunning, expiry, provisioning retry, usage collector, backup, report
schedule, event outbox; monitoring failed jobs + alert.

## 32. Monitoring

Health endpoint per app (`/up`, `/api/health`), metrics DB/queue/cache/storage, log
terstruktur correlation ID, alert kegagalan provisioning/payment/backup, dashboard admin
kesiapan sistem, audit error tracking.

## 33. Deployment Architecture

Setiap app dapat dideploy independen (Nginx vhost/subdomain, PHP-FPM pool, env masing-masing,
Composer/Node build); shared infrastructure Redis/MySQL; CI matrix per app (lint, test,
migration check, security); zero-downtime migration strategy additive; rollback rilis;
rahasia di secret manager; TLS wajib; jangan deploy otomatis production tanpa otorisasi.

## 34. Automated Testing

Per app: unit, feature, integration, DB migration (SQLite/MySQL test), API contract, RBAC,
tenant isolation, branch isolation, billing/provisioning edge case, report numeric accuracy,
print/PDF/XLSX/CSV, negative security; lintas app: provisioning end-to-end, payment webhook
replay/currency, expired subscription, cross-tenant/branch denial, independent deploy test;
e2e browser 3 viewport; load/performance; regression suite wajib hijau sebelum rilis.

## 35. Continuous Execution Protocol

Cycle: AUDIT → PLAN → IMPLEMENT → MIGRATE → TEST → FIX → SECURITY AUDIT → REGRESSION →
DOCUMENT → NEXT MODULE. Tidak berhenti di dokumen/UI/CRUD; tidak menandai selesai tanpa
bukti test; blocker eksternal dicatat eksplisit; setiap milestone di-commit dan diuji ulang.

## 36. Acceptance Criteria

Skor per fitur berbasis bukti: Functional 25, Backend/DB 20, Security/Isolation 20,
Automated test 15, UI/UX 10, Docs/Ops 10. Status: NOT STARTED/IN PROGRESS/IMPLEMENTED/
TESTING/FAILED/VERIFIED/PRODUCTION READY. Nilai 100 hanya untuk VERIFIED/PRODUCTION READY
dengan seluruh acceptance checklist fitur terpenuhi. Target enam aplikasi production ready.

## 37. Production Readiness Checklist

- [ ] Remote `linducip2208/saas-core` tersedia & branch main terhubung (saat ini 404).
- [ ] Enam apps Laravel independen lengkap + migration + test masing-masing.
- [ ] Master DB + isolasi DB company×product + registry koneksi terenkripsi.
- [ ] Marketplace, checkout, payment gateway sandbox/live, webhook verified/idempotent.
- [ ] Provisioning otomatis idempotent + retry + rollback + health check + notifikasi.
- [ ] RBAC + MFA/SSO + API contract + API key + rate limit + audit.
- [ ] Modul bisnis 5 POS + laporan + print/PDF/XLSX/CSV + multi-branch.
- [ ] Test unit/feature/integration/isolation/security/e2e/regression/performance hijau.
- [ ] Backup/restore drill nyata + off-site + monitoring + runbook.
- [ ] Deployment guide per app + CI + secret management + TLS/domain.
- [ ] Security audit/pentest/dependency scan bersih; tidak ada blocker kritis tersembunyi.

## Keputusan & blocker aktual (jujur)

- Repo target `https://github.com/linducip2208/saas-core` belum ada (GitHub 404) — belum bisa
  push ke remote target; implementasi awal ada di repo host existing (`saaretail`).
- Legacy repos di `D:\project laravel\` (`posresto`, `bengkel`, `laundrypro`, `posapotek`,
  `pos-retail`) bersifat read-only reference; tidak disalin/di-merge ke proyek baru ini.
- Enam aplikasi baru belum diimplementasikan penuh; yang dibuat pada milestone awal ini
  adalah blueprint, struktur monorepo, shared package contracts, dan rencana test.

## 38-50. ADDENDUM ENTERPRISE (CMS, White-Label, Engines, AI, Offline, Support, Reseller, Reliability)

- **CMS**: dua scope — central SaaS CMS (landing/product/pricing/blog/category/tag/media/banner/
  menu/SEO/sitemap/form/promo/testimonial/jadwal publish) dan tenant white-label CMS (logo,
  favicon, warna, identitas, kontak, branch, login/receipt/email/document branding, custom
  domain, halaman, tema, media, riwayat versi/rollback). Sanitasi HTML, upload allowlist,
  permission publishing, CMS tidak boleh melewati otorisasi transaksi POS.
- **White-label**: tenant > reseller > default; custom domain hanya setelah verifikasi
  kepemilikan; isolasi aset per tenant/product; preview brand; export/import tema terkontrol.
- **Accounting/Inventory/Reporting/Document/Notification/Workflow/Audit engines**:
  double-entry `JournalLedger`, stock ledger FEFO `InventoryLedger`, report definition/result
  `ReportResult`, dokumen A4/A5/thermal 58/80/PDF/print + reprint audit, notifikasi adapter
  (in-app/email/WA/SMS/push) retry+log, workflow state machine tervalidasi, audit append-only.
- **Support/Reseller/Affiliate/Add-on/Analytics/AI**: ticket+KB+FAQ+status page; reseller
  margin/commission/payout teraudit; affiliate/referral; add-on marketplace; analytics event
  historis; AI provider adapter dengan batas akses tenant/user, biaya, audit, rekomendasi
  menampilkan basis data dan tidak mengeksekusi transaksi high-impact tanpa approval.
- **Offline-first POS**: status koneksi, antrean lokal persisten, sync idempotent dengan
  idempotency key, retry, deteksi/resolusi konflik tanpa menimpa transaksi keuangan/stok
  diam-diam; definisi tegas workflow online-only.
- **Deployment independen**: tiap app punya versi, env, migrasi, health check, rollback,
  release note, CI/CD matrix; update satu POS tidak memaksa rilis POS lain.
- **Performance/reliability**: index, pagination, cache tenant-aware, queue, concurrency
  lock anti oversell/double payment/double post, slow query log, load test + target
  p50/p95/p99 realistis, monitoring/alert.
- **Compliance**: perlindungan data pribadi Indonesia (UU PDP) & regulasi farmasi; retensi,
  ekspor, penghapusan, audit akses; keputusan klinis/dispensing tetap pada tenaga berwenang.

### Diagram alur utama (Mermaid)

```mermaid
sequenceDiagram
  Customer->>SaaS Core: Checkout multi-product
  SaaS Core->>Payment Gateway: Create payment
  Payment Gateway-->>SaaS Core: Webhook signed (idempotent)
  SaaS Core->>BillingEngine: Verify amount/currency/reference
  BillingEngine->>Subscription: Activate
  BillingEngine->>TenantProvisioner: provision(company, product)
  TenantProvisioner->>MySQL: create DB + least-privilege user
  TenantProvisioner->>MySQL: run product migrations + seed
  TenantProvisioner->>HealthCheck: verify schema/connection
  HealthCheck-->>Customer: application ready
```

```mermaid
flowchart LR
  Master[(saas_core_master)] --> CompanyA[Company A]
  CompanyA --> DB1[(company_a_retail)]
  CompanyA --> DB2[(company_a_resto)]
  CompanyA --> DB3[(company_a_bengkel)]
  CompanyB[Company B] --> DB4[(company_b_retail)]
  CompanyB --> DB5[(company_b_apotek)]
```

## 51. Checkpoint progres terkini (2026-12-19)

- Selesai: Phase 0 audit referensi, Phase 1 blueprint, Phase 2 fondasi monorepo/shared package,
  Phase 3 awal control-plane billing/provisioning + POS core (`InventoryLedger`, `SalesEngine`,
  workflow Resto/Bengkel/Laundry/Apotek) + `JournalLedger`; unit suite **48 passed / 211 assertions**.
- Belum: HTTP Laravel apps lengkap, auth/SSO, UI, CMS/white-label runtime, engine laporan/
  print/dokumen penuh, migration tiap app, queue/DB registry nyata, test isolation/E2E/
  security/performance, backup restore drill, deployment & remote `saas-core` (masih 404).
