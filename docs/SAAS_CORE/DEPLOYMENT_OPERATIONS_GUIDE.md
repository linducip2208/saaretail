# 33 — DEPLOYMENT & OPERATIONS GUIDE

## Deploy (ringkas; detail `DEPLOYMENT_GUIDE.md` bagian 13)

- Server: `/var/www/pos-retail`, Nginx + PHP 8.3 FPM + Supervisor; MySQL 8; Redis opsional.
- Env wajib: `APP_KEY` (jangan regenerate setelah pairing), `APP_URL`,
  `DB_*`, `CENTRAL_DB_CONNECTION=mysql`, `CENTRAL_DB_DATABASE`, `SAAS_*`,
  `PROVISION_DB_*`, `SAAS_WEBHOOK_SECRET`, `MIDTRANS_SERVER_KEY` (opsional),
  `POS_*_MIGRATIONS_PATH` (untuk produk eksternal).
- Urutan rilis: backup DB central/tenant → deploy kode → `composer install --no-dev`
  → `npm ci && npm run build` (wajib jika CSS/JS berubah) → migrate central
  (`saas:migrate-central`) → migrate tenant per tenant / product tenant (pre-backup) →
  `php artisan view:cache` → restart PHP-FPM/queue worker/scheduler.
- Nginx: `/sw.js` & `/manifest.json` `Cache-Control: no-cache`; HTTPS wajib; storage symlink
  dan batas upload sesuai; jangan expose `.env`/backup/private storage.
- Worker: `queue:work` (Supervisor) + scheduler `schedule:run` (events process tiap menit,
  monitor 15 menit, billing cycle harian, collect usage, retry notifications).

## Status verifikasi MySQL 2026-12-18

- MySQL 8.4.9 aktif (127.0.0.1:3306); `central` = `saas_central`, `provisioning` OK,
  tenant DB `retail_tenant_toko_demo_76c8db` & `retail_tenant_asap_uji_fd6763` OK.
- Migration central 2026_12_18_000001..000013 + migration tenant 6 file baru sudah
  diterapkan; pre-backup `.sql.gz.enc` tersimpan di `storage/app/backups/{slug}/`.
- Katalog 15 `product_plans` (termasuk quota/overage) + 79 `report_definitions` sudah
  di-seed; `saas:launch-check` kini mengecek semua migration central + koneksi/skema baru
  tenant DB (fail=0, warn=3).
- Backup terenkripsi baru `asap_uji` & `toko_demo` (2026-12-19 00:00) terverifikasi dapat
  didekripsi + gunzip berisi 107 tabel termasuk `stock_balances`/`warehouses`; restore
  import nyata ke DB scratch/PITR belum.
- Belum: queue worker/scheduler MySQL, test/CI MySQL terpisah, hardening grant
  provisioner via root, procedure charset, pembersihan tabel retail legacy di
  `saas_central`, restore import drill/PITR, mail/webhook/payment produksi — daftar
  lengkap di `docs/TODO.md`.

## Operasional harian

- Monitoring: `/up`, `/api/core/v1/health`, `php artisan saas:health`, `saas:monitor`;
  cek event outbox dead-letter, provisioning jobs, backup terbaru, log error.
- Perawatan: `saas:products:isolate-media --tenant=`, `saas:rbac:seed-industry --tenant=`,
  `saas:product-tenants:backfill`, `saas:rotate-tenant-credentials`.
- Incident: jangan hapus DB untuk menangani error; restore backup ke non-produksi dulu;
  suspension = metadata gating, bukan hapus data.
- Larangan: seeder demo di production, force push main, migrasi destructive, menyimpan secret
  di source/log.
