# PERFORMANCE REPORT — SAAS CORE v2.36.1

Status: **PARTIAL (static review + smoke CLI; BELUM load test/benchmark formal).**

## Yang sudah ada / terverifikasi
- Index database: unique scope+report_key, tenant/product/status, usage unique,
  branch seat unique, product plans unique, inventory balance index, report exports tenant/status.
- Pagination pada tabel admin/tenant; chunk/limit pada laporan audit/provisioning; streaming
  CSV via `php://temp`; queue async untuk export; `Cache::lock` provisioning; connection
  restore di `finally`.
- Regression suite: **596 test** berjalan ~10-11 menit di Windows lokal (SQLite in-memory +
  file tenant); durasi ini test harness, bukan benchmark produksi.
- MySQL live `saas_central` ~6.86 MB, 24 migration central, tenant DB ~107 tabel; query
  `saas:launch-check`/health responsif.

## Belum dilakukan (jujur)
- Load test konkuren (checkout/stock locking multi-tenant), APM/query profiling, EXPLAIN
  seluruh query laporan/inventory, benchmark export dataset besar (jutaan baris), uji memori
  PHP-FPM/queue worker, uji `max_connections`/`wait_timeout` MySQL.
- Target p50/p95/p99, throughput, error rate, CPU/RAM belum diukur — tidak ada klaim angka.
- Rekomendasi: siapkan dataset representatif, k6/JMeter/Locust, slow query log + `EXPLAIN`,
  APM (Sentry/Telescope terbatas), uji API Core + POS checkout + report export paralel.
