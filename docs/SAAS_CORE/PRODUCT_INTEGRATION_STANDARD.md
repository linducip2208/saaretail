# PRODUCT INTEGRATION STANDARD — SAAS CORE v2.32.0

## 1. Kontrak wajib aplikasi POS

1. **Identitas & tenant**: login/validasi via API Core, kirim `Authorization: Bearer`,
   `X-Tenant-Slug`, `X-Product`. Server memvalidasi membership + entitlement; client tidak
   pernah mengirim `company_id`/`product_tenant_id` sebagai dasar scope.
2. **Database terisolasi**: aplikasi berjalan pada database Product Tenant milik
   `(company, product)`. Kredensial hanya di server, tidak di source/frontend.
3. **Lisensi**: validasi `POST /api/core/v1/licenses/validate` (produk entitled, device limit,
   token HMAC pendek, revoke dicek live).
4. **Branch**: gunakan `outlets.id` immutable; alamat adalah atribut
   (`address/province/city/district/postal_code/timezone/location_notes`). `X-Branch-Id`
   divalidasi terhadap outlet + akses user.
5. **Event**: kirim event domain POS via `POST /api/core/v1/events` dengan signature
   HMAC-SHA256 raw body `X-Core-Signature`, `event_id` idempotent, `X-Product`, `X-Correlation-Id`.
   Event masuk inbox → financial ledger → outbox webhook company.
6. **Media**: upload produk/varian wajib lewat `TenantFiles::dir()` sehingga berada di
   `pt/{productTenantSlug}/...`; jangan referensi path tenant/produk lain.
7. **Report**: aplikasi dapat mengambil metadata laporan via API Core
   `/reports/metadata`/`/financial/summary`; laporan konsolidasi mengikuti scope backend.
8. **Health**: `/api/core/v1/health`; provisioning health check tabel wajib produk.

## 2. Adapter produk

`config('saas.product_adapters.<slug>')`:
- `migrations_path` (env `POS_*_MIGRATIONS_PATH`): wajib ada di host; jika tidak ada,
  provisioning gagal aman.
- `required_tables` (mis. `users`, `outlets`/`branches`) untuk health check.
- Blueprint fitur/workflow/akuntansi/event per produk di `ProductBlueprintService` +
  `PRODUCT_BLUEPRINTS.md`.

## 3. Peta status integrasi 5 POS (jujur)

| Produk | Repository | Blueprint/event | Media isolation | Provisioning end-to-end (host) | Event otomatis host | Audit repo (fresh 2026-12-20) |
|---|---|---|---|---|---|---|
| POS Retail | `linducip2208/posretail` | siap + legacy aktif | `t/{company}/` (legacy) / siap `pt/` | legacy company DB aktif | `sale.completed`, `payment.received`, refund/cancel, `expense.recorded`, `purchase.received` | 66/100 WARNING |
| POS RestO | `linducip2208/posresto` | siap | `pt/{slug}/` siap | adapter + bundle siap; async queue MySQL lokal terverifikasi | `resto.order.completed` saat bayar | 66/100 WARNING |
| POS Bengkel | `linducip2208/bengkel` | siap | `pt/{slug}/` siap | adapter + bundle siap | `workshop.service.invoiced` saat status `invoiced` | 69/100 WARNING |
| POS Laundry | `linducip2208/laundrypro` (private) | siap | `pt/{slug}/` siap | adapter + bundle siap | `laundry.order.completed` saat `delivered/picked_up/paid` | NOT AUDITED (private/404) |
| POS Apotek | `linducip2208/apotik` | siap | `pt/{slug}/` siap | adapter + bundle siap | `pharmacy.sale.dispensed` saat dispensing FEFO | 35/100 FAIL (tree GitHub 0 file) |

Implementasi aplikasi eksternal tidak diklaim selesai; `implementation_score` blueprint tetap
0/100 sampai bukti test repo produk tersedia di host. Audit fresh 2026-12-20 menemukan repo
`linducip2208/apotik` tidak berisi file yang terbaca (0 controller/migrasi/test) sehingga
berstatus FAIL sampai repo diperbaiki atau URL registry dikoreksi.

**Host event publisher (v2.51.0):** transaksi host POS Retail dan 4 vertikal memanggil
`ProductEventPublisher` / `VerticalEventPublisher` (idempoten, best-effort, hanya aktif saat
ada konteks tenant). Event masuk inbox → `FinancialReportService` → ledger konsolidasi dan
outbox webhook. Ini membuktikan koneksi host/adapter; kontrak di repo aplikasi eksternal tetap
belum terverifikasi (audit 13 kategori).

## 4. Dokumen per aplikasi

`POS_RETAIL_INTEGRATION.md`, `POS_RESTO_INTEGRATION.md`, `POS_BENGKEL_INTEGRATION.md`,
`POS_LAUNDRY_INTEGRATION.md`, `POS_APOTEK_INTEGRATION.md` (di folder ini).
