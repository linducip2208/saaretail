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

## Operasional harian

- Monitoring: `/up`, `/api/core/v1/health`, `php artisan saas:health`, `saas:monitor`;
  cek event outbox dead-letter, provisioning jobs, backup terbaru, log error.
- Perawatan: `saas:products:isolate-media --tenant=`, `saas:rbac:seed-industry --tenant=`,
  `saas:product-tenants:backfill`, `saas:rotate-tenant-credentials`.
- Incident: jangan hapus DB untuk menangani error; restore backup ke non-produksi dulu;
  suspension = metadata gating, bukan hapus data.
- Larangan: seeder demo di production, force push main, migrasi destructive, menyimpan secret
  di source/log.
