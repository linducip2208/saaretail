# Feature Scorecard — SAARETAIL v2.22.3 (berbasis bukti)

Rubrik: fungsional 25 + logika bisnis 20 + keamanan/otorisasi 15 +
integritas DB 15 + tes otomatis 15 + UI/API 10 = 100.
100 = semua kriteria §ACCEPTANCE lolos + tanpa cacat kritis/tinggi.
Skor di bawah jujur mencantumkan alasan, bukan klaim.

## SAAS PLATFORM

| ID | Fitur | F | B | S | D | T | U | Total | Catatan |
|---|---|---|---|---|---|---|---|---|---|
| S-01 | Registrasi + provisioning | 25 | 20 | 13 | 15 | 15 | 8 | **96** | −2 keamanan: captcha/anti-spam registrasi publik belum ada |
| S-02 | Login satu domain + picker | 25 | 20 | 15 | 15 | 15 | 9 | **99** | −1 UI: picker multi-toko fungsional, belum uji aksesibilitas formal |
| S-03 | Lockout/suspend/MFA/password | 25 | 20 | 15 | 15 | 15 | 9 | **99** | −1 UI: enrol MFA butuh QR di device nyata (teruji via kode TOTP) |
| S-04 | API login kompatibel | 25 | 20 | 15 | 15 | 15 | 10 | **100** | — |
| S-05 | Isolasi tenant | 25 | 20 | 15 | 15 | 15 | 10 | **100** | per-proses + fail-closed teruji |
| S-06 | Provisioning transaksional | 25 | 20 | 13 | 15 | 15 | 8 | **96** | −2 keamanan: tanpa rate-limit khusus endpoint `/daftar` (throttle global standar) |
| S-07 | Backup/restore (+enkripsi) | 25 | 18 | 13 | 15 | 13 | 8 | **92** | −2 logika: retensi keep=14 tanpa verifikasi integritas berkala; −2 keamanan: kunci enkripsi dari APP_KEY (rotasi tak didukung); −2 tes: jalur MySQL E2E belum |
| S-08 | Kuota plan server-side | 25 | 20 | 15 | 15 | 15 | 8 | **98** | −2 UI: layar khusus kode kuota di Flutter belum (P1 repo terpisah) |
| S-09 | Superadmin + billing manual | 25 | 18 | 13 | 15 | 13 | 8 | **92** | −2 logika: denda/keterlambatan & refund belum ada; −2 keamanan: verifikasi manual mengandalkan operator; −2 tes: webhook live belum |
| S-10 | Kredensial di luar argv | 25 | 20 | 15 | 15 | 15 | 10 | **100** | unit + pola seragam 5 command |

## RETAIL CORE (basis: suite hijau + QA + audit sampel)

| ID | Fitur | Total | Catatan |
|---|---|---|---|
| R-01 | Checkout idempoten | **95** | −5: race konkuren sesungguhnya belum diuji beban |
| R-02 | Split-bill + jurnal | **95** | −5: sama (kasus tepi split parsial multi-outlet minim) |
| R-03 | Isolasi outlet | **98** | −2: 121 endpoint belum diaudit satu-per-satu (sampel + scope global hijau) |
| R-04 | Upload aman | **100** | v2.22.3 + 11 tes |
| R-05 | Kontrak Flutter | **95** | −5: sisi device (cetak/scan/offline-fisik) butuh HP |
| R-06 | UI Tillora + PWA | **97** | −3: QA 9/9 oleh sesi paralel (artefak log ada, tak dieksekusi ulang sesi ini) |

## Rata-rata tertimbang (bobot bisnis: SaaS 60%, retail 40%)

SaaS ≈ 97.2 · Retail ≈ 96.7 → **≈ 97/100** untuk lingkup yang dapat
diverifikasi tanpa infrastruktur eksternal. Pemblokir eksternal (B-01..B-04)
dilaporkan terpisah dan TIDAK dihitung sebagai lolos.
