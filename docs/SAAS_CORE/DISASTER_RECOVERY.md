# DISASTER RECOVERY — SAAS CORE

## 1. Tujuan pemulihan (target)

| Metrik | Target | Catatan |
|---|---|---|
| RPO central | ≤ 24 jam (harian) / ≤ 1 jam bila binlog | tergantung kebijakan backup infra |
| RPO tenant | ≤ 24 jam per tenant (jadwal harian) | `saas:backup-tenant` |
| RTO | ≤ 4 jam untuk restore satu tenant; ≤ 8 jam central | prosedur runbook |
| Retensi backup | 14 hari lokal + salinan off-site terenkripsi | kebijakan operasional |
| Verifikasi restore | minimal bulanan (sampling) | wajib sebelum dianggap sukses |

Catatan jujur: angka di atas adalah target operasional; verifikasi restore MySQL produksi
belum dijalankan pada sesi ini (tidak ada server MySQL produksi di environment).

## 2. Skenario & respons

### A. Database tenant rusak/hilang
1. Identifikasi tenant (`/saas/tenants` atau `saas:tenants-list`).
2. Hentikan akses tenant bila perlu (suspend via panel → 404 untuk request tenant).
3. Ambil backup terakhir dari `storage/app/backups/{slug}/` (atau off-site).
4. `php artisan saas:restore-tenant {slug} --force` (mendukung `.sql.gz` dan `.sql.gz.enc`).
5. `php artisan saas:health --tenant={slug}`; cek login & data kunci.
6. Reactivate tenant; catat insiden di audit.

### B. Central DB rusak
1. Restore dump `saas_central` terakhir (backup infra).
2. Pastikan `APP_KEY` sama dengan saat backup dibuat (kredensial tenant terenkripsi).
3. Jalankan `php artisan saas:migrate-central` bila perlu.
4. Cek `saas:launch-check`, lalu verifikasi beberapa tenant via `saas:health`.
5. Tenant DB tidak terdampak; akses pulih setelah central pulih.

### C. Server DB tenant mati
1. Tambahkan/aktifkan server pengganti di `/saas/servers`.
2. `php artisan saas:move-tenant {slug} --server={id}` (atau restore backup ke server baru).
3. Update kredensial via `saas:rotate-tenant-credentials` bila perlu.
4. `saas:health --tenant={slug}`.

### D. APP_KEY hilang/berubah
- Kredensial DB tenant tidak bisa didekripsi → pulihkan `APP_KEY` dari backup secret.
- Bila benar-benar hilang: prosedur darurat rotasi kredensial DB tenant + update
  `tenants.database_*_enc` dengan APP_KEY baru (belum ada command otomatis; butuh runbook manual
  dengan akses root MySQL). Ini risiko R-07 (dokumentasi wajib).

### E. Kehilangan file upload tenant
- Restore direktori `storage/app/public/t/{slug}` dari backup file server/object storage.
- Path file tenant terpisah per slug (lihat `TenantFiles`).

## 3. Latihan & verifikasi

- Test otomatis: `TenantLifecycleTest::test_backup_and_restore_sqlite`,
  `test_encrypted_backup_and_restore_roundtrip`, `BackupStreamingTest`.
- Produksi: lakukan restore sampling ke database staging secara berkala dan catat hasil.
- Jangan pernah mengklaim backup sukses tanpa uji restore.
