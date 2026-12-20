# POS RESTO — Integration & Isolation

- Repository: `https://github.com/linducip2208/posresto`
- Product Registry: `pos-resto` (`POSRESTO`, published, tenant product).
- Blueprint 100/100 kontrak: restaurant workflows, tables, orders, kitchen workflow (KDS),
  menus, recipes, purchasing, sales, restaurant accounting.
- Event domain: `resto.order.completed`, `resto.order.refunded`, `resto.purchase.received`,
  `expense.recorded`, `payment.received/refunded`, `financial.period.closed`.
- Isolasi: Product Tenant DB `pt_resto_*` (adapter + migration bundle host
  `database/product-migrations/pos-resto` tersedia), media `pt/{productTenantSlug}/...`,
  laporan company difilter `company_tenant_id` + entitlement.
- Status integrasi host: adapter + provisioning async via queue worker database terverifikasi di
  MySQL lokal (`toko_demo-pos-resto`, 10 tabel, active/health ok) + E2E browser order→kitchen→pay.
  Pembayaran order otomatis mengirim event `resto.order.completed` ke Event Bus (`VerticalEventPublisher`).
- Status repo eksternal: audit GitHub fresh 2026-12-20 = **66/100 WARNING** (`8d95750`) —
  `has_saas_core_integration=false` & `has_tenant_db_manager=false`; `implementation_score` blueprint
  tetap 0/100 sampai bukti implementasi repo eksternal diverifikasi.
- Bukti host: `ProductBlueprintTest`, `ProductTenantTest`, `ProductEventConnectivityTest`,
  `VerticalApiTest`, `VerticalWorkspaceUiTest`, `VerticalProductProvisioningTest`.
