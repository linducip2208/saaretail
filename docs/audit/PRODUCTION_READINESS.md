# Production Readiness — SAARETAIL v2.22.3

Keputusan: **SIAP SOFT-LAUNCH (invoice manual). BELUM SIAP auto-billing penuh.**

## 1. Gerbang yang lolos (bukti)

- `saas:launch-check` → FAIL=0 (13 cek; 3 WARN dev-wajar).
- Suite 494/494 (2124 assertions), Saas 76/76.
- Backup/restore per tenant terverifikasi sqlite + roundtrip terenkripsi.
- Deploy SaaS terdokumentasi (`DEPLOYMENT.md` §15 + `SAAS_LAUNCH_CHECKLIST.md`).

## 2. Pemblokir eksternal (satu-satunya penghalang produksi penuh)

| # | Pemblokir | Dampak | Kriteria buka |
|---|---|---|---|
| 1 | `SAAS_WEBHOOK_SECRET` kosong | Auto-billing HMAC mati; hanya invoice manual | isi secret + daftar webhook provider |
| 2 | `MIDTRANS_SERVER_KEY` kosong | Provider Midtrans nonaktif | isi key + uji sandbox |
| 3 | Wildcard DNS + TLS belum ada | Subdomain tenant tak resolve; apex+cookie tetap jalan | `*.domain.id` + cert |
| 4 | Worker + scheduler prod belum ada | Provisioning stuck `pending`, expiry/laporan mati | `queue:work` + cron `schedule:run` |
| 5 | `saas_procedures.sql` per server MySQL baru | Provisioning gagal di server tambahan | jalankan sebagai root + re-grant |
| 6 | HP fisik + keystore rilis | Cetak BLE/scan/kuota-UI belum teruji di device | uji device + `android/key.properties` aman |

Tidak ada pemblokir yang disembunyikan sebagai "lolos": item di atas
dilaporkan terbuka, bukan diklaim selesai.

## 3. Risiko sisa yang diterima sadar

- Jalur dump MySQL aktual (`MysqlCnf`) teruji unit-level, bukan E2E dump→restore.
- Tanpa uji beban konkuren; transaksi finansial mengandalkan guard status +
  idempotency `client_uuid` (teruji fungsional, bukan race).
- Rollback migrasi tenant: backup dulu (prosedur di DEPLOYMENT §13.4).
