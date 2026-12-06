# Feature Acceptance Criteria — SAARETAIL v2.22.3

Kriteria lolos = perintah/bukti reproduksibel di kolom Bukti.
"Hijau" = dieksekusi sesi ini atau tercatat dengan artefak.

## SAAS PLATFORM

| ID | Fitur | Kriteria | Bukti |
|---|---|---|---|
| S-01 | Registrasi `/daftar` + provisioning | slug valid → tenant+DB+owner+membership+ trial aktif; slug jahat/ganda ditolak | `CentralSecurityTest` (daftar*), `TenantLifecycleTest` |
| S-02 | Login satu domain | email+password → auto-masuk (1) / picker (>1); tanpa kode toko/subdomain | `TenantWebLoginTest` 7/7 |
| S-03 | Lockout, suspend, verifikasi, MFA, lupa password, logout-semua-device | 5x salah→429; suspend→generik; TOTP±1 langkah | `TotpTest`, `CentralSecurityTest` |
| S-04 | API login kompatibel | 1→token; multi→409+daftar; hint asing→403 | `CentralApiAuthTest` |
| S-05 | Isolasi tenant | A tak baca/tulis B (data+file+upload API); konteks pulih per request/job/iterasi | `TenantIsolationTest`, `TenantFileIsolationTest`, `for-each` |
| S-06 | Provisioning transaksional | gagal→cleanup+retry; idempoten bila aktif; file selalu segar | `ProvisioningTest`, `TenantLifecycleTest` |
| S-07 | Backup/restore per tenant (+enkripsi streaming) | roundtrip sqlite, roundtrip `.enc`, v1 legacy terbaca | `TenantLifecycleTest`, `BackupStreamingTest` |
| S-08 | Kuota plan server-side | cap transaksi/storage diblokir 402; unlimited lolos; snapshot harian | `UsageEntitlementTest`, panel usage |
| S-09 | Superadmin `/saas` + plans + billing manual + suspend tanpa hapus data | 6 halaman render; invoice→verifikasi→active | `TenantLifecycleTest::test_superadmin_panel_pages_render`, `SubscriptionBillingTest` |
| S-10 | Kredensial di luar argv | tak ada `--password=`/`-p` di proses anak; cnf 0600 + hapus-finally | `MysqlCnfTest` 3/3 |

## RETAIL CORE ( Bukti: suite + QA; audit kode sampel sesi ini)

| ID | Fitur | Kriteria | Bukti |
|---|---|---|---|
| R-01 | Checkout idempoten + harga dari server | retry `client_uuid`→duplicate; `unit_price` klien diabaikan | `OrderIdempotencyTest`, `CheckoutService` |
| R-02 | Split-bill + jurnal netral | induk terkurangi pro-rata; guard status | `SplitBillTest` |
| R-03 | Isolasi outlet API/export | `outlet_id` asing→403; export ter-scope | `ApiOutletIsolationTest`, `ExportOutletIsolationTest` |
| R-04 | Upload aman | ekstensi-dari-MIME; base64 terverifikasi; SVG dideteksi-dari-konten+disanitasi | `UploadSecurityTest`, `BrandUploadTest` 9/9 |
| R-05 | Kontrak Flutter | 121 route vs dokumen paritas; envelope + idempotency | `MobileParityApiTest`, audit §API_COMPATIBILITY |
| R-06 | UI Tillora + PWA | 3 viewport 9/9; manifest/SW valid | `tillora-qa.js` + log, `PwaFontTest` |

## TERBLOKIR EKSTERNAL (kriteria tak bisa dieksekusi di sini)

- B-01 webhook billing live (butuh secret+provider), B-02 MySQL E2E dump/restore
  (butuh server), B-03 printer BLE/scan/HP fisik (butuh device), B-04 uji beban
  konkuren (butuh harness beban + data volume).
