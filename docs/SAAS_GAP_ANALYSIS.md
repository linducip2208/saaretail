# SaaS Gap Analysis — apa yang hilang dari target database-per-tenant

> **ARSIP HISTORIS (diperbarui v2.59.0, 2026-12-26):** dokumen ini mencatat kondisi awal sebelum
> pembangunan. Seluruh gap G1–G9 (central DB, provisioning, tenant resolver/isolasi, migrasi per
> tenant, subscription/billing, panel `/saas`, backup/restore, keamanan, dan suite uji SaaS) sudah
> diimplementasikan dan diuji; lihat `CHANGELOG.md`, `docs/TODO.md`, dan `docs/SAAS_CORE/TEST_EVIDENCE.md`.

## G1. Central database (0 → 16 tabel)

Hilang: `tenants`, `tenant_domains`, `tenant_database_servers`,
`tenant_database_connections`, `tenant_provisioning_jobs`,
`tenant_provisioning_logs`, `saas_users`, `saas_roles`, `plans`,
`subscriptions`, `subscription_invoices`, `subscription_payments`
(mapping spec `payments`), `feature_entitlements`, `usage_metrics`,
`tenant_statuses`, `saas_audit_logs` (mapping spec `audit_logs`).

## G2. Provisioning otomatis (0 → engine penuh)

Hilang: alur register→bayar→job→CREATE DATABASE→CREATE USER→GRANT→
migrasi→seeder→owner→health check→ACTIVE; idempotency; lock konkuren;
retry admin; cleanup gagal; validasi identifier SQL.

## G3. Tenant resolver & isolasi koneksi

Hilang: middleware resolusi (subdomain/domain/konteks), manager koneksi
dinamis, purge anti-bocor antar request, propagasi tenant ke queue/
scheduler, uji `Tenant A ≠ Tenant B`.

## G4. Migrasi & lifecycle per tenant

Hilang: pelacakan versi skema per tenant, migrate massal/terpilih,
retry, laporan gagal, maintenance-mode per tenant.

## G5. Subscription & billing

Hilang: plan bulanan/tahunan, trial, aktivasi/perpanjangan, verifikasi
bayar, grace, suspend (tanpa hapus data), invoice, riwayat, entitlement
terpusat (outlet/user/storage/transaksi), enforcement di semua titik.

## G6. Superadmin SaaS

Hilang: panel `/saas` (dashboard, tenant, provisioning, server DB,
langganan, invoice, usage, backup, audit, alert). Superadmin ≠ admin toko.

## G7. Backup/restore & scaling

Hilang: backup per tenant terjadwal + terverifikasi + terenkripsi,
restore terisolasi, pindah tenant antar server MySQL tanpa kehilangan
UUID/domain/langganan/riwayat.

## G8. Keamanan & performa

Risiko baru yang wajib ditutup: IDOR lintas tenant, kebocoran koneksi,
secret di log, upload/storage lintas tenant, rate-limit per tenant,
webhook payment terverifikasi, N+1 di dashboard superadmin.

## G9. Uji otomatis SaaS (0 → 20 skenario)

Belum ada satu pun dari 20 skenario wajib §N (registrasi s.d. regresi POS).
Suite 414 eksisting adalah regresi single-DB dan harus tetap hijau.
