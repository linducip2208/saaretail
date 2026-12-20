# 35 — TECHNICAL DEBT (v2.34.0)

| ID | Area | Deskripsi | Prioritas |
|---|---|---|---|
| TD-01 | Auth | UI riwayat login untuk user tenant pusat belum. | P2 |
| TD-02 | Billing | Rekonsiliasi bank & laporan pajak detail belum. | P2 |
| TD-04 | Produk | Host adapter + event otomatis sudah tersedia untuk 4 vertikal; repo aplikasi eksternal belum memiliki kontrak SAAS CORE (audit WARNING/FAIL/NOT AUDITED). | P1 |
| TD-05 | Notifikasi | Adapter WA/push butuh endpoint eksternal; email HTML kaya belum. | P2 |
| TD-06 | Marketplace | Katalog publik mandiri & multi-tier komisi belum. | P2 |
| TD-08 | CMS | Blog/testimonial/FAQ sudah di CMS central; kategori lanjutan/SEO audit belum. | P2 |
| TD-10 | API Core | Kuota per endpoint/berat belum; rate limit per-key belum granular. | P2 |
| TD-11 | Queue | Monitoring failed jobs/Supervisor infra tanggung jawab deploy; queue product tenant eksternal belum diuji. | P2 |
| TD-12 | Browser QA | QA visual 3 viewport halaman baru (Product Tenant, Report Center, Blueprint, CMS, White-Label, RBAC, Warehouse) belum. | P2 |
| TD-13 | Backup | Restore MySQL produksi/off-site/RPO-RTO belum diuji; backup central otomatis belum. | P1 |
| TD-14 | Monitoring | Health command ada; APM/alert eksternal belum. | P2 |
| TD-15 | Product Tenant | Bundle migrasi host 4 vertikal tersedia; provisioning async RestO MySQL lokal terverifikasi. Audit repo eksternal: POS Apotek 35 FAIL (tree GitHub 0 file), Laundry private NOT AUDITED. | P1 |
| TD-16 | Report Center | Export async dataset besar belum; laporan inventory lintas cabang dari `stock_balances` belum terhubung. | P2 |
| TD-17 | Payment | Adapter provider lain (Xendit dll) & uji sandbox/live belum. | P2 |
| TD-18 | Event Bus | Rotasi secret per-produk event belum; live webhook eksternal belum. | P2 |
| TD-19 | White-label | Route custom domain untuk aplikasi produk eksternal & email HTML kaya belum; host tenant sudah. | P2 |
| TD-20 | Product Blueprints | `implementation_score` aplikasi eksternal 0/100 sampai bukti test repo di host; event transaksi host sudah otomatis masuk Event Bus (tidak otomatis menaikkan skor repo eksternal). | P1 |
| TD-21 | Location/History | Snapshot alamat dokumen produk eksternal belum; entity lokasi fisik sudah ada. | P1 |
| TD-22 | Performance | Load test/APM/profiling MySQL, cache Redis/pooling belum; N+1 audit menyeluruh belum. | P1 |
| TD-23 | Security | Pentest eksternal & dependency vulnerability scan belum. | P1 |
| TD-24 | Inventory | Engine ledger/transfer host Retail selesai; UI/API transfer penuh & reports per produk eksternal menunggu repo. | P1 |
| TD-25 | RBAC | Template role industri tenant selesai; pemetaan detail ke endpoint aplikasi eksternal menunggu repo. | P2 |

Catatan: tidak ada debt yang menghalangi operasi POS Retail existing di host; debt eksternal
ditandai dengan bukti.
