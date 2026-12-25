# 35 — TECHNICAL DEBT (diperbarui v2.52.0, 2026-12-25)

> Gap internal yang dapat dibuktikan dari repo ditutup pada v2.52.0
> (`InternalGapClosureTest` 7 test, `FinanceBankImportTest` 3 test,
> `RetailCommsFinanceTest`). Sisa item di bawah adalah batasan eksternal
> atau backlog produk yang tidak dapat diverifikasi tanpa kredensial,
> perangkat, server, atau repo eksternal.

| ID | Area | Status v2.52.0 | Sisa / Catatan |
|---|---|---|---|
| TD-01 | Auth | **SELESAI** | UI `/app/team/keamanan` + `TeamController::security`; test isolasi user. |
| TD-02 | Billing/Finance | **SEBAGIAN** | Rekonsiliasi bank manual `/app/bank-statements` selesai (toggle matched + tipe/ID transaksi + isolasi outlet, test). Laporan `tax_summary`/`reconciliation` tersedia di Report Center; rekonsiliasi otomatis bank vs mutasi belum. |
| TD-04 | Produk | **EKSTERNAL** | Kontrak + event host siap; repo eksternal belum terintegrasi penuh. |
| TD-05 | Notifikasi | **SEBAGIAN** | Email laporan harian HTML brand-aware + lampiran XLSX selesai (`DailyReportMail`, test). WA/push tetap butuh endpoint eksternal. |
| TD-06 | Marketplace | **BACKLOG** | Katalog publik mandiri & multi-tier komisi belum diimplementasikan (bukan blocker fitur host). |
| TD-08 | CMS | **SELESAI** | Audit SEO `/saas/cms/seo-audit` + `CmsSeoAuditService` (meta title/description, cover/OG, konten tipis, duplikasi, skor) + test. |
| TD-10 | API Core | **SELESAI** | Rate limit per-key/tenant (`ThrottleCoreApiKey`), kolom `rate_limit_per_minute` + UI, bobot endpoint berat, header `X-RateLimit-*`, test bucket & limit kustom. |
| TD-11 | Queue | **SEBAGIAN** | Monitoring failed jobs `/saas/antrian` (retry/hapus/audit) selesai + test. Supervisor/cron staging-produksi tetap tanggung jawab deploy. |
| TD-12 | Browser QA | **SEBAGIAN** | QA axe/Lighthouse/screenshot sudah ada; visual 3 viewport halaman baru belum diulang penuh di sesi ini. |
| TD-13 | Backup | **EKSTERNAL** | Restore drill MySQL lokal & backup terenkripsi terverifikasi; off-site/PITR/restore produksi tetap butuh infrastruktur. |
| TD-14 | Monitoring | **EKSTERNAL** | `saas:health`/`saas:monitor` ada; APM/alert eksternal belum. |
| TD-15 | Product Tenant | **EKSTERNAL** | Provisioning host + vertikal lokal teruji; repo eksternal Apotek/Laundry/RestO/Bengkel belum. |
| TD-16 | Report Center | **SEBAGIAN** | Katalog + export async + 12 laporan inventory tersedia; benchmark dataset jutaan baris belum. |
| TD-17 | Payment | **EKSTERNAL** | Adapter Tripay/Midtrans/manual + test adapter; sandbox/live & provider lain butuh kredensial. |
| TD-18 | Event Bus | **SELESAI** | Rotasi secret webhook + tampil sekali + audit + test (`rotateWebhook`). Live webhook eksternal tetap butuh endpoint penerima. |
| TD-19 | White-label | **SEBAGIAN** | Custom domain host terverifikasi; route custom domain app eksternal tetap menunggu repo. |
| TD-20 | Product Blueprints | **EKSTERNAL** | `implementation_score` 0/100 untuk repo eksternal sampai bukti test repo tersedia. |
| TD-21 | Location/History | **EKSTERNAL** | Entity lokasi host selesai; snapshot dokumen produk eksternal menunggu repo. |
| TD-22 | Performance | **SEBAGIAN** | Load smoke lokal + CI build/test ada; load staging/APM/profiling MySQL belum. |
| TD-23 | Security | **SEBAGIAN** | CI lint/test/validate ditambahkan; pentest independen & dependency scan menyeluruh tetap eksternal. |
| TD-24 | Inventory | **SEBAGIAN** | Engine ledger/transfer/opname host selesai; UI/API transfer detail lintas produk eksternal menunggu repo. |
| TD-25 | RBAC | **SEBAGIAN** | Template role & scope host selesai; mapping endpoint app eksternal menunggu repo. |

## Bukti penutupan gap internal v2.52.0

- `php artisan test --compact tests/Feature/Saas/InternalGapClosureTest.php tests/Feature/FinanceBankImportTest.php tests/Feature/RetailCommsFinanceTest.php tests/Feature/Saas/CorePlatformTest.php tests/Feature/Saas/CmsPlatformTest.php tests/Feature/Saas/CompanyProfileAndApiTest.php tests/Feature/Saas/CentralSecurityTest.php tests/Feature/Saas/TenantMemberScopeTest.php tests/Feature/Saas/AdminThemeMetronicTest.php tests/Feature/AdminSidebarSmokeTest.php tests/Feature/TilloraPageAuditTest.php` → **57 test / 618 assertion lulus**.
- `InternalGapClosureTest` mencakup: honeypot + time-trap registrasi, riwayat login tenant, rotasi secret webhook + isolasi tenant/role, rate limit API per-key, grace period lisensi, audit SEO CMS, monitoring antrian.
- Full suite feature dijalankan terpisah pada CI (workflow `.github/workflows/monorepo-foundation.yml`).

Catatan: tidak ada debt yang menghalangi operasi POS Retail existing di host; debt eksternal
ditandai dengan bukti.
