# PRODUCTION READINESS — SAAS CORE v2.36.1

> **Catatan pembaruan v2.59.0 (2026-12-26):** daftar di bawah adalah snapshot v2.36.1. Status host
> kini mencakup lisensi grace period, rekonsiliasi bank manual, pre-paid wallet, QR lokal/Bengkel/
> Laundry, notifikasi email/push pelanggan + Web Push VAPID, CSP strict penuh (`script-src-attr
> 'none'`), multi-currency + sinkron kurs + laporan lintas kurs, event alert plan, serta harga per
> outlet. Blocker eksternal/operasional (live payment/SMTP, MySQL prod/PITR, Supervisor staging,
> repo POS eksternal, Flutter/device, load/pentest staging, CI MySQL) tetap belum selesai.

Status keseluruhan: **READY WITH BLOCKERS (host SAAS CORE + POS Retail); bukan 100/100 penuh.**
Sumber kebenaran: `MASTER_FINALIZATION_100.md`, `FINAL_AUDIT.md`, `FEATURE_COMPLETION_MATRIX.md`.

## Siap (dengan bukti)
- [x] Identity pusat/SSO satu domain, MFA, verifikasi, reset, lockout, undangan, membership.
- [x] Company/Tenant lifecycle, profil legal/alamat/timezone, domain white-label terverifikasi.
- [x] Product Registry 13 produk + Product Tenant DB provisioning (Retail legacy host;
      produk baru `pt_*`) dengan retry/lock/log/rollback/health.
- [x] Subscription/Plan/Billing/Invoice/Payment/Refund/Proration/Dunning/Recurring + Plan per
      aplikasi & cabang, scheduled change, quota/overage estimate.
- [x] License/device + token HMAC; RBAC platform (12 role, 56 permission) + tenant (16 role).
- [x] API Core v1, API key company, Event Bus outbox/inbox HMAC, webhook payment adapter.
- [x] Inventory ledger/saldo per gudang-batch + transfer workflow + 12 laporan inventory.
- [x] Report Center 79 definisi (49 available + 30 planned), PDF/XLSX/CSV/print, export async,
      scheduler, otorisasi download & isolasi tenant.
- [x] MySQL 8.4.9 live: 24 migration central + migration tenant baru; `saas:launch-check`
      fail=0 warn=3 (mail/webhook/Midtrans); backfill produk/entitlement/role selesai.
- [x] Backup terenkripsi terverifikasi integritas (decrypt + gunzip 107 tabel).
- [x] Suite regresi host lulus (596 test; lihat `TEST_EVIDENCE.md`).

## Belum siap / BLOCKED
- [x] Restore drill MySQL lokal (central + tenant terenkripsi) terverifikasi; [ ] PITR/off-site backup & staging produksi belum.
- [ ] Grant provisioner hardening + recreate procedure utf8mb4 + cleanup tabel legacy central
      (butuh root).
- [x] Queue worker database + job provisioning vertikal (`toko_demo-pos-resto`) terverifikasi lokal; [ ] Supervisor/cron aktif di staging/produksi.
- [ ] Live payment sandbox Midtrans/webhook (credential kosong).
- [ ] Provisioning host adapter 4 vertikal & event otomatis sudah tersedia/teruji; integrasi repo eksternal 4 POS tetap BLOCKED (POS Apotek repo kosong, Laundry private, RestO/Bengkel audit 66/69 WARNING).
- [ ] Flutter build/runtime/device test (toolchain/device tidak tersedia).
- [ ] Browser QA ulang 3 viewport untuk halaman plan/report/CMS/white-label terbaru.
- [ ] Load test/APM/performance benchmark & pentest/dependency scan eksternal.
- [ ] CI MySQL terpisah, SMTP/TLS/domain produksi, monitoring eksternal.

## Checklist rilis
1. `php artisan test --compact` hijau (lulus).
2. `php artisan saas:launch-check` fail=0 (warn diketahui).
3. Backup terenkripsi baru semua tenant + central, simpan off-site (belum off-site).
4. `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL`/domain+TLS, SMTP, webhook/payment secret.
5. Worker `queue:work` + cron `schedule:run` + monitoring.
6. Smoke test: login → `/app/workspace` → `/app/workspace/plans` → report → export → print.
7. Rollback & kontak insiden siap.
