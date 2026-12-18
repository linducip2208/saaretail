# TECHNICAL DEBT REGISTER — SAAS CORE

| ID | Area | Deskripsi | Dampak | Prioritas |
|---|---|---|---|---|
| TD-01 | Auth | Riwayat login tersimpan di `login_histories` + UI admin; UI riwayat untuk user tenant pusat belum ada. | Sedang | P2 |
| TD-02 | Billing | Kupon, pajak, refund/credit note, PDF, export CSV, prorasi, recurring, checkout sudah ada; belum ada rekonsiliasi bank & laporan pajak detail. | Komersial | P2 |
| TD-03 | Subscription | Lifecycle, recurring invoice, dunning, prorasi, add-on, scheduled plan change, checkout sudah ada. | - | Selesai |
| TD-04 | Product | Produk selain POS Retail masih katalog (`published`); implementasi aplikasi ada di repo terpisah (Resto dll). | Scope produk | P1 |
| TD-05 | Notifikasi | Engine multi-channel, template terpusat, rate limit, preferensi, riwayat, retry worker (maks 3x) sudah ada; adapter WA/push butuh konfigurasi endpoint eksternal. | Engagement | P2 |
| TD-06 | Marketplace/Reseller | Reseller, referral, komisi, payout, branding, marketplace + checkout invoice otomatis, add-on sudah ada; katalog publik mandiri & multi-tier komisi belum. | Komersial | P2 |
| TD-07 | Support Center | Sudah ada (`support_tickets`, pesan publik/internal, lampiran, KB, `/saas/support`, `/app/workspace/support`). | - | Selesai |
| TD-08 | CMS SaaS | CMS central (halaman, banner, leads) + API publik sudah ada; blog/testimonial/FAQ admin terpadu belum. | Marketing | P3 |
| TD-09 | Tenant provisioning | Belum membuat role/permission default lengkap di luar `RolePermissionSeeder` + membership owner; pembuatan company profile formal belum ada tabel terpisah (pakai tenant + outlets). | Minor | P2 |
| TD-10 | API Core | Rate limit global + kuota API bulanan per plan (`api_quota_monthly`) sudah ditegakkan; quota berbasis endpoint/berat belum. | Skala | P2 |
| TD-11 | Queue | Monitoring failed jobs + command `saas:monitor` ada; healthcheck Supervisor tetap tanggung jawab infra deploy. | Ops | P2 |
| TD-12 | Test browser | QA browser Playwright tersedia untuk UI retail; halaman SaaS baru (`/saas/products`, `/saas/licenses`, `/app/workspace`) baru diuji feature test, belum QA visual browser. | QA | P2 |
| TD-13 | Tenant migration | Pre-backup terenkripsi otomatis sebelum `saas:tenant-migrate` (opsional `--no-backup`); verifikasi restore otomatis tetap manual. | Keamanan data | P2 |
| TD-14 | Monitoring | Health endpoint `/up` + `saas:health`; belum ada integrasi APM/alert eksternal. | Ops | P2 |
| TD-15 | Product Tenant | Arsitektur + provisioning + UI/API selesai; adapter migrasi POS RestO/Bengkel/Laundry/Apotek menunggu bundle migrasi repo di-mount (gagal aman). | Integrasi produk | P1 |
| TD-16 | Report Center | Ekspor sinkron (HTML/PDF/XLSX/CSV) selesai; export async untuk dataset sangat besar (queue/chunk) belum. | Skala | P2 |
| TD-17 | Payment adapter | Generic HMAC + Midtrans selesai; adapter provider lain (Xendit/dll) dan uji sandbox live belum. | Komersial | P2 |
| TD-18 | Event bus | Signature event masuk memakai APP_KEY (kontrak host); rotasi/per-product secret belum. | Keamanan | P2 |
| TD-19 | Browser QA | Halaman Product Tenant/Report Center/Product Blueprint/CMS/White-Label baru diuji feature test; QA visual browser 3 viewport untuk halaman baru belum dijalankan. | QA | P2 |
| TD-20 | Product Blueprints | Blueprint 5 POS + readiness platform 100/100 selesai; implementation_score 0/100 sampai fitur diverifikasi dengan bukti di repo aplikasi masing-masing. | Integrasi produk | P1 |
| TD-21 | White-label | Branding reseller/tenant + custom domain TXT + PDF + email notifikasi selesai; penerapan ke halaman login publik/CSS runtime belum, domain verification HTTP otomatis belum (baru TXT + endpoint well-known). | White-label | P2 |
| TD-22 | Location/History | Alamat cabang/company lengkap tersedia; entity warehouse/work area dan snapshot alamat historis di dokumen transaksi lama belum diimplementasikan. | Data/history | P2 |
| TD-23 | Performance/DR | Belum ada load test konkuren/APM/profiling MySQL; export async dataset besar; restore MySQL produksi/off-site belum diuji. | Ops | P1 |
| TD-24 | External POS | Repo RestO/Bengkel/Laundry/Apotek belum di-mount; `implementation_score` 0/100; audit ulang posretail & ciptacms belum; laundrypro private. | Integrasi | P1 |

Catatan: tidak ada debt yang menghalangi operasi POS Retail yang sudah berjalan.
