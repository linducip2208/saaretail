# PERFORMANCE AUDIT — SAAS CORE v2.32.0

## Yang sudah diterapkan

- Pagination pada daftar (tenant, product tenant, CMS/leads, report platform limit 200,
  API products per_page max 100, posts per_page max 50).
- Index database: unique/event keys, `event_inbox(consumer,event_id)`,
  `event_outbox(event_id)`, `financial_entries(company_tenant_id,period,currency)`,
  `financial_entries(entry_key)` unique, `company_webhooks(tenant_id,active)`,
  `company_api_keys(key_prefix)`, `product_feature_blueprints(product_id,feature_key)` unique,
  `tenant_branding_profiles(tenant_id)` unique, `saas_cms_posts(status,published_at)`.
- Connection cleanup: `TenantDatabaseManager::restoreCentral()`,
  `ProductTenantDatabaseManager::restore()`, `resolveTenant` finally, API key middleware finally.
- Queue: provisioning/outbox/notifications/billing cycle; command terjadwal tiap menit
  (`saas:events:process`) / 15 menit (`saas:monitor`) / billing cycle.
- Report exports memakai streamDownload CSV dan XLSX temp file; tidak memuat seluruh data
  export sekaligus untuk CSV.
- Cache lock provisioning per product tenant; quota API key per tenant/bulan.

## Gap terukur (belum diverifikasi)

- Belum ada load test konkuren / APM / profiling query nyata di MySQL produksi.
- Export laporan besar (ribuan baris) masih sinkron; async/chunked export belum.
- N+1 audit menyeluruh belum dijalankan pada semua halaman produk existing.
- Redis/pooling production belum diverifikasi; default cache/file/queue.

Status: **PARTIAL** — optimasi dasar + pagination/indeks ada, verifikasi performa produksi
BLOCKED lingkungan eksternal.
