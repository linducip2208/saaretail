# Test Evidence — SAARETAIL v2.22.3

Tanggal bukti: 2026-12-06. Commit: `f886c76` (main tersinkron origin).
PHP 8.3.30, Laravel 13.45.0. Migrasi: 72 tenant + 11 central.
File tes: 89 Feature + 4 Unit.

## 1. Suite penuh (perintah + hasil aktual)

```bash
php artisan test
# → tests: 494, passed: 494, assertions: 2124
```

```bash
php artisan test --filter=Saas
# → tests: 76, passed: 76, assertions: 275
```

Semua tes dieksekusi sungguhan (bukan klaim): runner PHPUnit 12, exit code 0.
Tidak ada tes yang dilemahkan untuk lolos (Bukti: `TenantFileIsolationTest`
diperbaiki ke perilaku PRG yang benar `/login → /lanjut → /app`, bukan
asersi dilonggarkan).

## 2. Pre-flight SaaS

```bash
php artisan saas:launch-check --json
# → FAIL: 0, WARN: 3 (Mail=log driver dev, Webhook HMAC kosong, Midtrans kosong)
```

## 3. Cakupan per area (file tes → apa yang dibuktikan)

| Area | Tes | Bukti |
|---|---|---|
| Isolasi tenant (A≠B, bocor koneksi, file, header) | `TenantIsolationTest`, `TenantFileIsolationTest`, `TenantLifecycleTest::test_media_storage_prefixed_per_tenant` | 76/76 SaaS hijau |
| Provisioning + lifecycle (migrate, health, backup/restore sqlite, enkripsi, for-each, rotasi) | `TenantLifecycleTest`, `ProvisioningTest`, `BackupStreamingTest` | hijau |
| Identitas pusat, MFA TOTP (vektor RFC 6238), lockout, suspend, verifikasi, undangan | `TotpTest`, `CentralSecurityTest`, `CentralApiAuthTest`, `TenantWebLoginTest` | hijau |
| Kuota plan (blokir checkout & storage di cap, unlimited lolos) | `UsageEntitlementTest` (5), `SubscriptionBillingTest` | hijau |
| Checkout idempoten, split-bill, isolasi outlet API/export | `OrderIdempotencyTest`, `SplitBillTest`, `ApiOutletIsolationTest`, `ExportOutletIsolationTest`, `SecurityRegressionTest` | hijau |
| Kredensial MySQL di luar argv (cnf 0600, hapus-finally, newline-strip, hapus-saat-throw) | `MysqlCnfTest` (3) | hijau |
| Upload (ekstensi-dari-MIME, tolak polyglot base64, SVG spoof-disanitasi) | `UploadSecurityTest` (2), `BrandUploadTest` (9, +spoof) | hijau |
| PWA (manifest valid + ikon ada, SW cache-buster, tanpa bunny.net) | `PwaFontTest`, `CrawlCheckTest` | hijau |
| Browser QA 3 viewport | `tests/Browser/tillora-qa.js` + `qa-{tablet,mobile}.log` | 9/9 hijau (dijalankan sesi paralel, tercatat di TODO) |

## 4. Yang TIDAK dibuktikan oleh suite (jujur, bukan lolos)

- Jalur MySQL aktual (`mysqldump`/`mysql` via `MysqlCnf`): hanya tercakup
  unit-level (file cnf), bukan end-to-end dump→restore. Butuh server MySQL.
- Webhook billing sungguhan (HMAC/Midtrans): butuh secret + provider.
- Printer thermal BLE, scan kamera fisik, APK di HP fisik: butuh hardware.
- Beban konkuren nyata (race checkout): belum ada uji beban.

## 5. Analisis statis (2026-12-06, `vendor/bin/pint --test`, `composer validate`)

- `composer validate`: valid + 2 warning pre-existing (unbound `*` pada
  `barryvdh/laravel-dompdf`, `picqer/php-barcode-generator`) — sama seperti
  catatan scorecard historis; tak diubah (risiko churn dependensi).
- Pint: temuan kategori gaya (`fully_qualified_strict_types`,
  `unary_operator_spaces`, `ordered_imports`, …) merata di SELURUH repo,
  termasuk file yang tak pernah disentuh sesi ini (`CheckoutService`,
  `ResolveTenant`, `AuthController`). Disimpulkan kondisi pre-existing,
  bukan regresi perubahan v2.22.x — rewrite gaya massal sengaja TIDAK
  dilakukan (anti-churn, anti-konflik sesi paralel). Nol temuan fungsional.
