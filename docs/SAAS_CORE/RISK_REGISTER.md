# RISK REGISTER — SAAS CORE

Skala: Likelihood (L) 1-5, Impact (I) 1-5, Score = L×I.

| ID | Risiko | L | I | Score | Mitigasi saat ini | Status |
|---|---|---|---|---|---|---|
| R-01 | Kebocoran koneksi tenant antar request/queue | 2 | 5 | 10 | `ResolveTenant`/`EnsureTenantSession` restoreCentral di `finally`, purge koneksi tenant, test isolasi A≠B | Termitigasi |
| R-02 | Akses data tenant lain via header/ID | 2 | 5 | 10 | Header `X-Tenant-Slug` hanya API + validasi token Sanctum & membership; `tenant_id` client diabaikan; `EnsureCoreTenant` cek membership | Termitigasi |
| R-03 | Tenant nonaktif/langganan mati tetap akses | 1 | 4 | 4 | `EnsureTenantActive` (404), `CheckSubscription` (402), gating produk retail | Termitigasi |
| R-04 | Provisioning gagal separuh jalan | 2 | 4 | 8 | Lock cache, idempotensi, log per langkah, cleanup DB/file, retry manual, tenant baru `active` setelah health check | Termitigasi |
| R-05 | Kredensial DB tenant bocor | 2 | 5 | 10 | Enkripsi `Crypt` (APP_KEY), tidak ditampilkan di panel/API, tidak di log (test `ProvisioningTest`) | Termitigasi |
| R-06 | Webhook pembayaran palsu | 2 | 4 | 8 | HMAC SHA256 raw body / signature Midtrans SHA512, tolak secret kosong 401, idempotensi status invoice | Termitigasi (uji live BLOCKED) |
| R-07 | APP_KEY berubah setelah provisioning | 1 | 5 | 5 | Dokumentasi + `saas:launch-check`; lock v3 legacy juga bergantung APP_KEY | Prosedural |
| R-08 | Migrasi tenant merusak data | 2 | 4 | 8 | Migrasi aditif, pelacakan per tenant, backup/restore per tenant; pre-backup otomatis belum ada (TD-13) | Sebagian |
| R-09 | Batas plan tidak ditegakkan di backend | 1 | 3 | 3 | `EntitlementService` + `QuotaExceededException` 402 di checkout/upload/outlet/user/produk; test | Termitigasi |
| R-10 | Produk baru butuh ubah kode core | 2 | 3 | 6 | Product Registry + slug stabil + API Core; integrasi aplikasi tetap repo terpisah | Sebagian |
| R-11 | Backup tidak terverifikasi | 2 | 4 | 8 | Enkripsi streaming + roundtrip test SQLite; verifikasi restore MySQL produksi belum dijalankan (BLOCKED server) | Sebagian |
| R-12 | Single point of failure DB central | 2 | 5 | 10 | Registry multi-server untuk tenant DB; HA central belum diimplementasikan | Terbuka (infra) |
| R-13 | XSS/upload berbahaya | 2 | 4 | 8 | Sanitizer HTML/SVG, ekstensi dari MIME, test upload security | Termitigasi |
| R-14 | Brute-force login | 3 | 3 | 9 | Lockout 5x/5 menit per email+IP, throttle route, audit | Termitigasi |
| R-15 | Ketergantungan layanan eksternal (Midtrans/WhatsApp) | 3 | 2 | 6 | Adapter nonaktif bila secret kosong; alur manual tetap jalan | Diterima |

## Risiko terbuka yang perlu keputusan bisnis/infra

1. **R-12**: HA/failover database central dan backup off-site terenkripsi.
2. **R-11**: uji restore MySQL produksi berkala (butuh server MySQL nyata).
3. **TD-02/03**: penagihan otomatis & dunning membutuhkan kebijakan komersial (grace period, read-only).
