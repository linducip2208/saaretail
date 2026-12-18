# 26 — CACHE, QUEUE & STORAGE ISOLATION

## Cache

- Kuota API per tenant/bulan: key `api-quota:{tenantId}:{YYYYMM}`.
- Rate limit notifikasi per event/channel/recipient.
- Lock provisioning: `tenant-provision-{id}`, `product-tenant-provision-{id}` (mencegah
  provisioning ganda; release di `finally`).
- Aturan wajib: setiap cache data tenant/company/product harus memuat ID scope di key; data
  personal memuat user ID; jangan cache data berizin tanpa scope. Saat ini cache aplikasi
  retail/SaaS memakai file/database default; Redis lintas-request belum diverifikasi.

## Queue / Background Job

- Jobs: `ProvisionTenantJob`, `ProvisionProductTenantJob`, `ProcessEventOutbox` (command
  scheduler), `RetryNotifications`, `ProcessBillingCycle`, backup/monitor commands.
- Job membawa ID tenant/product tenant dan memulihkan context di dalam job; koneksi
  di-switch + `finally restore`.
- Worker harus memanggil restore context setelah tiap job; jangan menyimpan state tenant
  statis lintas job. Queue driver default database/file; Redis/worker production belum diuji.

## Storage

- `TenantFiles::dir($folder)`: `pt/{productTenantSlug}/...` untuk product tenant non-legacy;
  `t/{companySlug}/...` untuk company/legacy POS Retail; tanpa konteks = folder lokal single
  tenant.
- MediaService/CMS, Website, Portal payment proof, product/variant upload memakai helper ini
  (kecuali support attachment central bernama tiket unik + otorisasi download).
- Guard model `Product`/`ProductVariant` menolak path asing; `image_url` tidak menampilkan
  path tenant/produk lain; `deleteOwned` hanya file milik scope; command
  `saas:products:isolate-media` memigrasi file legacy per tenant (foreign tidak disalin).
- Bukti: `ProductMediaIsolationTest`, `TenantFileIsolationTest`.

## Gap

- Context queue product tenant eksternal belum diuji end-to-end; Redis/pooling/APM belum;
  cache invalidation antar-request belum diaudit menyeluruh.
