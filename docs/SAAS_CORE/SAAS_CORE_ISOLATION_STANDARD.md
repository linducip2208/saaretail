# SAAS CORE ISOLATION STANDARD (Ringkasan)

Dokumen lengkap: `docs/SAAS_CORE_ISOLATION_STANDARD.md`.

Prinsip: Company → Product → Product Tenant (DB sendiri) → Branch/Outlet (ID immutable,
alamat atribut) → User Access Scope → Transaction → Report. Files di `pt/{productTenantSlug}/`
untuk product tenant, `t/{companySlug}/` untuk company/legacy retail; path tenant lain tidak
bisa dibaca/dihapus/ditampilkan. Laporan & export memakai scope backend (`company_tenant_id`,
`allowedOutletIds`). Bukti: `tests/Feature/Saas/*` (full suite 581 passed / 3394 assertions).
