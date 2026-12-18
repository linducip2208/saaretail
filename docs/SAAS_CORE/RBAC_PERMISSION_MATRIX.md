# RBAC PERMISSION MATRIX — SAAS CORE v2.32.0

Implementasi: `saas_roles`, `saas_role_permissions`, middleware `saas.can:<permission>`,
`SaasSeeder`, serta role/permission tenant (`roles`, `permissions`, `role_user`, `user_outlet`,
`User::hasPermission/getAccessibleOutletIds`), `HasRoles`.

## Role platform (seeder)

| Role | Permission utama |
|---|---|
| superadmin | `*` |
| administrator | `tenants.manage`, billing view/manage, plans view/manage, products view/manage/audit, servers.manage, support.manage, resellers.manage, staff.manage, audit.view, monitoring.view, cms.manage, reports.view |
| product_manager | products.view/manage/audit, reports.view |
| auditor | audit.view, billing.view, tenants.view, monitoring.view, products.view/audit, reports.view |
| viewer | products.view, reports.view |
| finance | billing.view/manage, plans.view, audit.view, tenants.view, reports.view |
| support | support.manage, tenants.view, audit.view |
| sales | resellers.manage, plans.view, tenants.view, billing.view, cms.manage, reports.view |
| technical_ops | products.view/manage/audit, servers.manage, plans.manage, tenants.manage, monitoring.view, reports.view |
| reseller | dashboard reseller (`saas.reseller`), branding sendiri |

## Permission minimum (peta ke implementasi)

| Permission standar | Implementasi saat ini |
|---|---|
| company.view / company.update | workspace profile (owner/admin/manager); admin `tenants.manage` |
| product.view / product.manage | `products.view` / `products.manage` |
| tenant.view / tenant.manage | `tenants.view` (sebagian role) / `tenants.manage` |
| branch.view / branch.manage | workspace cabang (owner/admin/manager), API `/branches` scope user |
| user.view / user.manage | API Core `/users` role manajerial; UI user tenant existing; admin staff.manage |
| transaction.view/create/update/delete | permission modul POS existing (`create-inventori`, dll) + outlet scope |
| report.view / report.export / report.print | `reports.view` platform; workspace report owner/admin/manager/cashier scope outlet |
| financial.view / financial.manage | API `/financial/summary` role manajerial; report company |
| billing.view / billing.manage | `billing.view` / `billing.manage` |
| subscription.manage | owner/admin checkout/request; admin plans.manage/billing |
| license.manage | `products.manage` |
| integration.manage | API key/webhook workspace owner/admin/manager; admin resellers/integration |
| audit.view | `audit.view` |

## Matriks akses data kunci

| Aksi | Superadmin | Owner/Admin Company | Manager | Kasir/Staf | Auditor/Viewer |
|---|---|---|---|---|---|
| Kelola product registry | ✓ | – | – | – | – |
| Provision Product Tenant | ✓ | ✓ (entitled) | ✓ workspace (entitled) | – | – |
| Ubah profil company | ✓ | ✓ | ✓ | – | – |
| Tambah cabang | ✓ admin | ✓ (batas plan) | ✓ | – | – |
| Lihat laporan semua outlet | ✓ | ✓ | ✓ | hanya outlet assigned | platform read-only jika permission |
| Export PDF/CSV/XLSX laporan | ✓ | ✓ | ✓ | hanya outlet assigned | read-only |
| API key integration | ✓ | ✓ create/revoke | ✓ | – | – |
| White-label/branding | ✓ | ✓ | ✓ | – | – |
| CMS/White-label admin | cms.manage | – | – | – | sesuai permission |
| Audit log | audit.view | terbatas company | – | – | audit.view |

## Least privilege

- Administrator aplikasi produk tidak otomatis mendapat akses platform SAAS CORE.
- Resource tenant lain → 404; role tanpa permission → 403 (diuji).
- `X-Branch-Id`/`outlet_id` dimanipulasi di luar scope → 403 (`BRANCH_FORBIDDEN`).
- Bukti: `CommercialOpsTest`, `ProductManagementAuditTest`, `ProductTenantTest`,
  `CmsPlatformTest`, `WhiteLabelPlatformTest`, `CompanyProfileAndApiTest`.

## Template role industri tenant (v2.33.0)

`TenantRbacService` + `config/saas_industry_roles.php` (auto-seed saat provisioning, manual
`php artisan saas:rbac:seed-industry --tenant=slug`):
`company_admin`, `finance_manager`, `branch_manager`, `branch_supervisor`, `cashier`,
`operational_staff`, `mechanic`, `laundry_operator`, `pharmacist`, `auditor`,
`read_only_user`. Masing-masing dipetakan ke permission tenant (`view-transaksi`,
`create-transaksi`, `view-inventori`, `view-laporan`, `export-laporan`, `pos-access`, dst.).
Admin `/saas/rbac` menampilkan matriks; API Core `GET /rbac/roles` untuk owner/admin/manager.
Total role tenant baru: 5 role dasar + 11 industri = 16.

## Gap

Role industri sudah tersedia dan dipetakan ke permission tenant; pemetaan detail ke endpoint
aplikasi produk eksternal tetap menunggu app repo di-mount. Lihat `TECHNICAL_DEBT.md`.
