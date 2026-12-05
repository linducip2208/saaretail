# SaaS Launch Checklist — Paket B siap jualan

Tanggal: 2026-12-05. Versi: 2.17.0.

## 1. Seeding & pre-flight (5 menit)

```bash
php artisan saas:migrate-central --force
php artisan db:seed --class=Database\\Seeders\\SaasSeeder --force
# Plans: starter (99rb/bln, 1 outlet/3 user), pro (249rb/bln, 3/10),
# business (499rb/bln, 10/50). Roles: superadmin, customer, billing.
php artisan saas:create-superadmin ops@domain.id --name Ops
php artisan saas:launch-check
# FAIL=0 → lanjut. WARN = masih bisa soft-launch invoice manual.
php artisan saas:launch-check --json  # untuk CI/monitoring
```

## 2. Infra produksi (sekali saja)

- Wildcard DNS `*.domain.id` + TLS ke instalasi ini; `SAAS_CENTRAL_DOMAIN` menunjuk apex.
- `APP_KEY` final — jangan diganti setelah tenant pertama (kredensial DB terenkripsi HKDF).
- Worker antrean wajib: `queue:work --tries=3` (provisioning async + job tenant).
- Scheduler: `* * * * * php artisan schedule:run` (backup mingguan, SEO, expiry, laporan).
- Per server MySQL baru: sebagai root jalankan `docs/saas_procedures.sql` + re-grant
  `EXECUTE` ke `saas_provisioner` (DROP+CREATE menghapus GRANT).
- Storage writable: `storage/app/backups`, `database/tenants` (sqlite dev).

## 3. Billing

- Manual (langsung bisa jual): `/saas/billing` → buat invoice → customer transfer → verifikasi → `active`.
- Otomatis: isi `SAAS_WEBHOOK_SECRET` (HMAC-SHA256, header `X-Saas-Signature`) dan/atau
  `MIDTRANS_SERVER_KEY` (SHA512 `order_id+status_code+gross_amount+serverKey`);
  daftarkan `https://domain.id/api/v1/webhooks/saas/{provider}` di dashboard provider.
- Trial/grace habis → `CheckSubscription` 402 (data utuh). Suspend via panel tanpa hapus data.

## 4. Alur customer

`/daftar` (pricing + form, validasi slug `^[a-z0-9][a-z0-9_]{2,31}$` + unik, slug uppercase
dinormalisasi) → verifikasi email 24 jam → provisioning otomatis
(database → migrasi → seeder role + outlet PUSAT → owner + health check → ACTIVE) →
password owner tenant via email → login di subdomain tenant.

## 5. Operasional harian

```bash
php artisan saas:health                        # DB + langganan semua tenant
php artisan saas:tenants-list
php artisan saas:backup-tenant {slug} --encrypt --keep=14
php artisan saas:restore-tenant {slug} --force # verifikasi tabel inti
php artisan saas:rotate-tenant-credentials {slug}
php artisan saas:for-each-tenant -- <command tenant>
```

## 6. Batasan jujur (sampaikan ke buyer)

- Backup `--encrypt` format v2 streaming (constant-memory); backup v1 lama tetap restore-able.
- SEO per-tenant via domain primer; tanpa kredensial gateway produksi, pembayaran online sungguhan menunggu pengisian secret.
- Printer thermal BLE + scan kamera butuh uji device fisik; app Flutter repo terpisah.
