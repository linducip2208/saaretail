# SAARETAIL DATABASE ARCHITECTURE

Central `saas_central`: tenants, users/memberships/roles, products, plans/product_plans,
subscriptions/product_subscriptions/branch_seats, invoices/payments, report definitions/runs/
exports/schedules, audit logs, provisioning jobs/logs. Tenant DB `retail_tenant_*` / `pt_*`:
outlets/branches, warehouses, products/variants, orders/order_items/payments, stock_movements/
stock_balances, purchasing, customers/suppliers, accounting journal/cash, roles/permissions.
Aturan: 1 company x 1 product = 1 DB; branch di dalam DB produk; kredensial DB terenkripsi;
cabang/tenant context server-side; transaksi atomik + lock; tanpa hapus data keuangan.
Master schema monorepo baru: `infrastructure/database/master_schema.sql`.
