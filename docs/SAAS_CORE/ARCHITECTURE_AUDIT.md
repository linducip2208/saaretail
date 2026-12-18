# 36 — ARCHITECTURE AUDIT & VALIDATION

Tanggal: 2026-12-18 · Versi: 2.35.0 · Metode: pemeriksaan silang 36 dokumen + addendum
(`TENANT_PLAN_AND_BRANCH_BILLING.md`, `COMPLETE_REPORTING_CATALOG_AND_PRINT_BLUEPRINT.md`)
vs kode/migrasi/test.

Status tambahan v2.35.0: MySQL 8.4.9 live terverifikasi; 12 migration central pending
diterapkan (`saas:migrate-central`) dan 6 migration tenant baru diterapkan ke `toko_demo` &
`asap_uji` (`saas:tenant-migrate` + pre-backup); plan per aplikasi/cabang
(`product_plans`, `product_subscriptions`, `product_branch_seats`, `product_invoice_items`,
`tenant_usage_records`) teruji `TenantPlanBillingTest`; gap MySQL lanjutan tercatat di
`docs/TODO.md` § MYSQL PRODUCTION READINESS (queue worker/scheduler, test suite MySQL,
hardening grant provisioner, restore drill, pembersihan tabel legacy central, env produksi).

## 1. Checklist dokumen (wajib ada)

| # | Dokumen | Ada | Isi aktual |
|---:|---|---|---|
| 01 | MASTER_ARCHITECTURE_AND_IMPLEMENTATION_BLUEPRINT.md | ✓ | arsitektur + fase |
| 02 | EXECUTIVE_SUMMARY.md | ✓ | status & blocker |
| 03 | REPOSITORY_INVENTORY.md | ✓ | 13 produk/repo aktual |
| 04 | SYSTEM_CONTEXT.md | ✓ | aktor/batas/status |
| 05 | APPLICATION_ECOSYSTEM.md | ✓ | peran platform vs 5 POS |
| 06 | PRODUCT_REGISTRY_ARCHITECTURE.md | ✓ | 13 registry, lifecycle |
| 07 | COMPANY_TENANT_ARCHITECTURE.md | ✓ | profil + product tenant |
| 08 | DATABASE_ARCHITECTURE.md | ✓ | central/tenant/product tenant |
| 09 | DATABASE_ISOLATION_STANDARD.md | ✓ | DB per product tenant |
| 10 | APPLICATION_ISOLATION_STANDARD.md | ✓ | isolasi + matriks uji |
| 11 | BRANCH_LOCATION_ARCHITECTURE.md | ✓ | outlet/warehouse/snapshot |
| 12 | INVENTORY_STOCK_ARCHITECTURE.md | ✓ | ledger/saldo/2 mode |
| 13 | CENTRAL_WAREHOUSE_AND_STOCK_TRANSFER.md | ✓ | workflow transfer |
| 14 | USER_ROLE_PERMISSION_MATRIX.md | ✓ | platform + 11 industri |
| 15 | AUTHENTICATION_AUTHORIZATION.md | ✓ | auth/guard/middleware |
| 16 | TENANT_PROVISIONING_WORKFLOW.md | ✓ | company + product tenant |
| 17 | SUBSCRIPTION_LICENSE_BILLING.md | ✓ | subscription/license/billing |
| 18 | PAYMENT_INTEGRATION.md | ✓ | adapter + replay/currency |
| 19 | API_INTEGRATION_STANDARD.md | ✓ | endpoint/versi/keamanan |
| 20 | EVENT_BUS_ARCHITECTURE.md | ✓ | inbox/outbox/retry/DLQ |
| 21 | FINANCIAL_REPORTING_ARCHITECTURE.md | ✓ | rumus/completeness/scope |
| 22 | REPORT_PRINT_EXPORT_STANDARD.md | ✓ | HTML/PDF/XLSX/CSV/print |
| 23 | DASHBOARD_ARCHITECTURE.md | ✓ | platform/company/retail |
| 24 | CMS_WHITE_LABEL_ARCHITECTURE.md | ✓ | CMS + runtime branding |
| 25 | SECURITY_ARCHITECTURE.md | ✓ | kontrol + gap |
| 26 | CACHE_QUEUE_STORAGE_ISOLATION.md | ✓ | key/context/storage |
| 27 | BACKUP_DISASTER_RECOVERY.md | ✓ | backup/restore/gap |
| 28 | PERFORMANCE_SCALABILITY.md | ✓ | optimasi/gap |
| 29 | DATABASE_MIGRATION_STRATEGY.md | ✓ | aditif/pre-backup |
| 30 | TESTING_ACCEPTANCE_STANDARD.md | ✓ | piramida/kriteria |
| 31 | FEATURE_SCORING_100.md | ✓ | skor aktual bukti |
| 32 | IMPLEMENTATION_ROADMAP.md | ✓ | prioritas/blocker |
| 33 | DEPLOYMENT_OPERATIONS_GUIDE.md | ✓ | deploy/ops |
| 34 | TECHNICAL_DECISION_RECORDS.md | ✓ | ADR-001..012 |
| 35 | TECHNICAL_DEBT.md | ✓ | TD-01..25 |
| 36 | ARCHITECTURE_AUDIT.md | ✓ | dokumen ini |
| A1 | COMPLETE_REPORTING_CATALOG_AND_PRINT_BLUEPRINT.md | ✓ | addendum katalog 46 laporan + 30 planned |
| A2 | TENANT_PLAN_AND_BRANCH_BILLING.md | ✓ | plan per aplikasi/cabang + MySQL |

## 2. Konsistensi keputusan

| Pemeriksaan | Hasil |
|---|---|
| Definisi tenant/product tenant/database konsisten (Company 1 DB? → DB per Product Tenant, legacy Retail dikecualikan eksplisit) | VALID |
| Tidak ada konflik "DB per cabang" — cabang di dalam DB product tenant, gudang di `warehouses` | VALID |
| Semua 5 POS terdaftar; 6 rencana aplikasi tidak diklaim terintegrasi | VALID |
| Alur stok: branch → warehouse → ledger → transfer status terdokumentasi & diimplementasi host | VALID |
| Semua laporan punya aturan isolasi (company + outlet scope backend, export sama) | VALID |
| Semua API punya auth/authz (token+membership+entitlement, API key, signature event) | VALID |
| Setiap fitur punya acceptance criteria & bukti test/skor | VALID |
| Roadmap sesuai dependency (eksternal ditandai BLOCKED) | VALID |
| Dokumen sesuai kode aktual (nama tabel/service/migration/command dicek) | VALID |
| Tidak ada keputusan kritis bertentangan yang belum diselesaikan | VALID |

## 3. Temuan & tindak lanjut

- Tidak ada konflik arsitektur kritis terbuka di host.
- Gap implementasi (bukan konflik): aplikasi eksternal belum di-mount, lingkungan QA/load/
  MySQL/payment/Flutter belum tersedia — tercatat di `IMPLEMENTATION_ROADMAP.md` &
  `TECHNICAL_DEBT.md`, bukan diklaim selesai.
- Implementasi inventory ledger/transfer (v2.34.0) menambah tabel/kolom aditif; test
  `InventoryArchitectureTest` wajib lulus sebelum rilis.

**Status validasi arsitektur: VALID** untuk cakupan host/SAAS CORE; integrasi aplikasi POS
eksternal tetap **BLOCKED** sampai migration bundle/repo tersedia.
