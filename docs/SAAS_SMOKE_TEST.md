# SaaS Smoke Test — end-to-end tenant baru (MySQL lokal)

Tanggal: 2026-12-05. Lingkungan: dev lokal (`saas_central` MySQL 127.0.0.1:3306).
Tujuan: buktikan alur jualan Paket B dari nol tanpa mock.

## Perintah & hasil

```bash
# 1. Seed kanonis (menambah role customer yang hilang di DB dev lama)
php artisan db:seed --class=Database\Seeders\SaasSeeder --force
# → DONE 162 ms

# 2. Pre-flight
php artisan saas:launch-check
# → FAIL=0 WARN=3 → "Siap soft-launch (invoice manual)"
#    WARN = Webhook HMAC kosong, Midtrans kosong, Mail log (dev)

# 3. Buat tenant dari nol (sinkron, tanpa worker)
php artisan saas:create-tenant "Toko Asap Uji" asap_uji owner@asap.local --sync
# → Tenant ... (asap_uji)
#    Database: retail_tenant_asap_uji_fd6763
#    Domain: asap_uji.pos-retail.test
#    Provisioning sukses. Tenant asap_uji ACTIVE.

# 4. Health pasca-provisioning
php artisan saas:health --tenant=asap_uji
# → asap_uji | active | OK | aktif | (tanpa catatan)

# 5. Backup terenkripsi format v2 (streaming secretstream)
php artisan saas:backup-tenant asap_uji --encrypt
# → Backup OK: .../retail_tenant_asap_uji_fd6763_20261205_134343.sql.gz.enc (15995 byte)

# 6. Restore + verifikasi skema inti
php artisan saas:restore-tenant asap_uji --force
# → Restore OK dan terverifikasi: asap_uji

# 7. Health pasca-restore
php artisan saas:health --tenant=asap_uji
# → asap_uji | active | OK | aktif
```

## Keputusan

- Provisioning → health → backup `--encrypt` → restore → health: **semua OK
  di MySQL sungguhan** (bukan sqlite test).
- Tenant smoke `asap_uji` dipertahankan (ACTIVE, trial starter) di samping
  `toko_demo` — tidak ada perintah hapus tenant yang aman (suspend by
  design; hapus manual meninggalkan orphan invoice/migration-status/audit).
- WARN tersisa = kredensial gateway produksi + mail prod — di luar kode.
