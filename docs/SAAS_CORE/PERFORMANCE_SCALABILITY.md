# 28 — PERFORMANCE & SCALABILITY

## Implementasi saat ini

- Pagination: daftar tenant/product tenant/CMS/leads, API products `per_page` maks 100,
  CMS posts maks 50, laporan platform limit daftar.
- Index: event `(status,available_at)`, inbox unik `(consumer,event_id)`, finance
  `(company_tenant_id,period,currency)` + `entry_key` unik, webhook `(tenant_id,active)`,
  API key `key_prefix`, blueprint `(product_id,feature_key)`, `stock_balances` unique scope,
  `warehouses(outlet_id,active)`.
- Streaming CSV (`streamDownload`) + XLSX temp file; laporan sync belum chunked.
- Connection cleanup di middleware/job (`finally restore`), lock provisioning, queue job.
- Rate limit API/leads/webhook + kuota API bulanan per plan; cache kuota.

## Bottleneck yang diketahui

- Report Center memuat data per request (consolidated entries + semua product tenant);
  dataset sangat besar butuh query agregasi/chunk/queue export async.
- `Product::availableProducts`/blueprint ensure seed melakukan beberapa query; bisa di-cache
  per deploy (belum).
- N+1 audit menyeluruh halaman produk existing belum; dashboard retail existing mungkin
  berat pada data besar.
- Belum ada Redis session/cache/queue terverifikasi, database pooling, read replica.

## Rencana skala

1. Tambah indeks komposit sesuai query laporan (mis. `financial_entries(company_tenant_id,
   occurred_on, currency)`).
2. Export async via job queue + signed download link + audit.
3. Cache registry/blueprint per versi; cache denah/dashboard dengan key tenant+outlet.
4. Load test k6/Artillery staging + APM (Telescope/Sentry/Prometheus) — BLOCKED環境 saat ini.
5. Jika kapasitas menuntut, dukung pemisahan DB product tenant lebih lanjut per region/cluster.

Status: **PARTIAL** — optimasi dasar ada; load test/APM/profiling produksi belum dijalankan.
