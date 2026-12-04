# Tenant Isolation — mekanisme berjalan

1. **Resolusi** (`ResolveTenant`, paling awal sebelum `RequirePair`):
   host → `tenant_domains.domain`; fallback header `X-Tenant-Slug` (klien
   tepercaya, API). Path central (`/saas*`, `/daftar`, `/verifikasi*`,
   webhook SaaS, `/__pair`, `/up`) tidak pernah di-switch.
2. **Koneksi**: `TenantDatabaseManager::useTenant()` memasang kredensial
   terdekripsi ke koneksi `tenant` + menjadikan default; `restoreCentral()`
   + purge tiap selesai. Mode sqlite testing memakai file per tenant.
3. **Otorisasi**: `EnsureTenantActive` (non-aktif → 404 generik, tanpa
   enumerasi), `CheckSubscription` (langganan mati → 402), guard outlet
   lama tetap berlaku di dalam tenant (multi-outlet per tenant utuh).
4. **MySQL**: user tenant grants spesifik-DB; central/pos_retail tak terlihat.
5. **Antrean/scheduler**: job provisioning me-restore central; job terjadwal
   tenant via `saas:for-each-tenant` (switch + purge per iterasi; target
   `saas:*` didelegasikan dengan identitas tenant di central).
6. **Storage/file**: konvensi prefix per slug (`storage/app/backups/{slug}`,
   `database/tenants/{db}.sqlite`); file `.env`/vendor tidak dibagikan
   antar tenant (satu codebase, data terpisah).

Uji: `tests/Feature/Saas/TenantIsolationTest.php` (A≠B produk/outlet,
`tenant_id` arbitrer diabaikan, header resolution).
