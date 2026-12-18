# 14 — USER, ROLE & PERMISSION MATRIX

## Role platform SAAS CORE (`saas_roles` + `saas_role_permissions`, seeder `SaasSeeder`)

| Role | Fokus |
|---|---|
| superadmin | `*` (semua permission platform) |
| administrator | tenants, billing, plans, products, servers, support, resellers, staff, audit, monitoring, cms, reports |
| product_manager | products view/manage/audit, reports.view |
| auditor | audit, billing view, tenants view, monitoring, products view/audit, reports |
| viewer | products.view, reports.view |
| finance | billing view/manage, plans.view, audit, tenants.view, reports |
| support | support.manage, tenants.view, audit.view |
| sales | resellers, plans, tenants, billing.view, cms, reports |
| technical_ops | products view/manage/audit, servers, plans, tenants.manage, monitoring, reports |
| reseller | dashboard reseller + branding sendiri |

## Role tenant/industri (`TenantRbacService`, 16 role)

Dasar (RolePermissionSeeder): `owner`, `manager`, `admin`, `kasir`, `gudang`.
Industri v2.33.0 (auto-seed provisioning / `saas:rbac:seed-industry`):
`company_admin`, `finance_manager`, `branch_manager`, `branch_supervisor`, `cashier`,
`operational_staff`, `mechanic`, `laundry_operator`, `pharmacist`, `auditor`,
`read_only_user`. Permission tenant standar: view/create/edit/delete master-data,
transaksi, pembelian, finance, inventori, operasional; view/export laporan; marketing;
website; sistem; pos-access; dashboard-access.

Contoh pemetaan: cashier → view/create-transaksi, view-inventori, view-operasional,
pos-access (tanpa view-finance); pharmacist → transaksi + stok obat + laporan/export;
mechanic → transaksi servis + view stok; finance_manager → finance + laporan/export;
read_only → view saja.

## Aturan otorisasi

- Backend selalu menentukan scope; client tidak dipercaya untuk role/id.
- Least privilege: administrator aplikasi produk bukan otomatis admin platform.
- Outlet scope via `user_outlet`; resource tenant lain → 404; tanpa permission → 403.
- UI admin `/saas/rbac` menampilkan matriks; API Core `GET /rbac/roles` (owner/admin/manager).
- Bukti: `CommercialOpsTest`, `ProductManagementAuditTest`, `CompanyProfileAndApiTest`,
  `LocationHistoryAndRbacTest`.
