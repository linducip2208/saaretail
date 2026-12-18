# 23 — DASHBOARD ARCHITECTURE

## Dashboard platform `/saas` dan `/saas/products`

- Data aktual dari central DB: total company/tenant, tenant active, product, product tenant,
  subscription active/trial, invoice pending/paid, payment verified, license active, audit
  aplikasi, provisioning/health, event outbox, audit log.
- Produk dashboard `/saas/products`: metrik registry, skor audit per produk/kategori
  (evidence-based; NOT AUDITED = null), tabel perbandingan, aktivitas audit terbaru.
- Filter/summary dihitung di backend; tidak ada data dummy; akses sesuai permission
  (`products.view`, `tenants.manage`, `billing.view`, `reports.view`).
- Bukti: `ProductManagementAuditTest`, browser QA Product Management 3 viewport PASS.

## Dashboard company `/app/workspace`

- Company profile, subscription/usage report + limit plan, produk & entitlement, Product
  Tenant status/health, marketplace plan/checkout/permintaan, cabang & gudang, API key/webhook,
  white-label/custom domain, notifikasi & preferensi, support, link Report Center.
- Data dibatasi tenant aktif (TenantContext/tenant DB); non-manager tidak melihat form
  mutasi; outlet/report di-scope.
- Bukti: `CorePlatformTest`, `CompanyProfileAndApiTest`, `WhiteLabelPlatformTest`.

## Dashboard aplikasi POS (retail)

- `/app` dashboard retail existing: KPI penjualan/stok/order hari ini, grafik, quick actions,
  low stock, transaksi terbaru; data dari DB tenant; tidak diubah pada v2.30–v2.34 kecuali
  peningkatan media/format/isolasi.

## Gap

- Dashboard aplikasi eksternal (RestO/Bengkel/Laundry/Apotek) berada di repo masing-masing,
  belum di-mount; browser QA visual halaman SaaS baru belum dijalankan; APM/realtime belum.
