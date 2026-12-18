# OPERATIONS GUIDE — SAAS CORE v2.32.0

## Rutin

- `php artisan schedule:work` / cron `schedule:run`: `saas:events:process` (tiap menit),
  `saas:monitor` (15 menit), `saas:billing-cycle` (harian).
- Queue worker: provisioning tenant/product tenant, outbox, notifikasi, retry.
- Health: `GET /up`, `GET /api/core/v1/health`, `php artisan saas:health`,
  `php artisan saas:monitor`.
- Audit: `/saas/audit`; log aktivitas admin & company; `saas:events:process` memantau outbox.

## Isolasi media produk

- Upload baru otomatis ke `pt/{productTenantSlug}/...` (product tenant non-legacy) atau
  `t/{companySlug}/...` (company/legacy retail).
- Migrasi foto lama per tenant:
  `php artisan saas:products:isolate-media --tenant={slug|id}` (idempoten; path milik tenant
  lain dihitung `foreign` dan tidak disalin).
- Sinkron template role industri tenant: `php artisan saas:rbac:seed-industry --tenant={slug|id}`
  (tanpa opsi = semua tenant; idempoten; tenant baru otomatis dapat saat provisioning).
- Gudang/area kerja dikelola di `/app/workspace` (per outlet) dan dibaca API Core `/warehouses`.
- Snapshot alamat/company tersimpan di order, purchase order, dan subscription invoice;
  perubahan alamat cabang/company setelahnya tidak mengubah dokumen historis.
- Jangan bagikan symlink storage publik lintas tenant tanpa kontrol; file produk bersifat
  public-disk untuk tampilan POS namun kepemilikan path divalidasi model/controller.

## Incident & perubahan

- Jangan `APP_KEY` regenerate setelah pairing; backup sebelum migrate (`saas:tenant-migrate`
  pre-backup otomatis).
- Jangan jalankan seeder demo di production; jangan hapus database existing.
- Product Tenant adapter belum tersedia → provisioning gagal aman; jangan buat skema manual.
- Restore backup: konfirmasi slug tenant + audit; uji di non-produksi dulu.

## Monitoring & batasan

- Event outbox dead-letter: cek `/saas/reports/provisioning`/`tenant_health`, tabel
  `event_outbox.status=dead_letter`, gunakan `replay`.
- Tidak ada APM/alert eksternal; monitoring masih command + halaman admin.
