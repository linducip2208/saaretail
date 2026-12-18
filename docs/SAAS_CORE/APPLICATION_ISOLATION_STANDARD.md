# 10 — APPLICATION ISOLATION STANDARD

## Lapisan isolasi

`Company → Product → Product Tenant → Application → Branch/Outlet → Warehouse/Work Area →
User Access Scope → Transaction → Report/Export`.

## Aturan wajib per aplikasi

1. **Data**: aplikasi hanya membaca/menulis DB Product Tenant miliknya; tidak ada akses
   langsung lintas produk. Komunikasi lintas produk hanya via API Core + Event Bus.
2. **File/media**: upload produk/varian lewat `TenantFiles::dir()` → `pt/{productTenantSlug}/...`
   (non-legacy) atau `t/{companySlug}/...` (company/legacy retail); path tenant lain ditolak,
   `image_url` null, `deleteOwned` hanya file sendiri; migrasi media legacy idempoten.
3. **Branch/outlet**: `outlets.id` immutable; `X-Branch-Id`/filter `outlet_id` divalidasi
   terhadap outlet tenant + pivot `user_outlet`; request di luar scope → 403.
4. **Inventory**: saldo stok per `(outlet, warehouse, product/variant, batch)`; transfer
   antar cabang/gudang wajib lewat workflow + ledger; tidak boleh update saldo tanpa movement.
5. **Reporting/export**: laporan company difilter `company_tenant_id` + `allowedOutletIds`
   user backend; HTML/PDF/XLSX/CSV/print memakai data sama; export tidak boleh lebih luas.
6. **API**: token + membership + entitlement produk (`X-Product`); API key `X-Api-Key`
   hash SHA-256 + revoked + tenant mismatch 403.
7. **Event**: signature HMAC raw body, inbox unik `(consumer,event_id)`, entry key unik,
   payload tidak mempercayai product_tenant_id dari client.
8. **Cache/queue**: key memuat tenant/scope; job membawa tenant/product context & dipulihkan
   dengan aman (lihat `CACHE_QUEUE_STORAGE_ISOLATION.md`).

## Matriks uji isolasi

| Skenario | Status | Bukti |
|---|---|---|
| Retail vs RestO (DB/event/media) | host PASS | `ProductTenantTest`, `ProductMediaIsolationTest`, `ProductBlueprintTest` |
| Tenant A vs B (DB/laporan/API) | PASS | `EventReportingTest`, `CompanyProfileAndApiTest` |
| Branch A vs B (laporan/export) | PASS | `CompanyProfileAndApiTest` |
| Manipulasi outlet_id/branch_id | PASS 403 | test yang sama |
| Manipulasi API key tenant | PASS 403/401 | test yang sama |
| File tenant/produk lain | PASS ditolak | `ProductMediaIsolationTest` |
| Konsolidasi hanya role berwenang | PASS | `CompanyProfileAndApiTest` |
| Aplikasi eksternal e2e | BLOCKED | migration bundle belum di-mount |
