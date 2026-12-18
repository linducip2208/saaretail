# POS RESTO — Integration & Isolation

- Repository: `https://github.com/linducip2208/posresto`
- Product Registry: `pos-resto` (`POSRESTO`, published, tenant product).
- Blueprint 100/100 kontrak: restaurant workflows, tables, orders, kitchen workflow (KDS),
  menus, recipes, purchasing, sales, restaurant accounting.
- Event domain: `resto.order.completed`, `resto.order.refunded`, `resto.purchase.received`,
  `expense.recorded`, `payment.received/refunded`, `financial.period.closed`.
- Isolasi: Product Tenant DB `pt_resto_*` (wajib migration bundle repo), media
  `pt/{productTenantSlug}/...`, laporan company difilter `company_tenant_id` + entitlement.
- Status integrasi nyata: **BLOCKED** — migration bundle repo posresto belum di-mount di host;
  provisioning ditolak aman (`ProductAdapterRegistry`) tanpa skema palsu. Audit repo GitHub
  terakhir: 66/100 WARNING (`8d95750`). `implementation_score` 0/100 (belum ada bukti test repo
  aplikasi di host).
- Bukti host: `ProductBlueprintTest` (blueprint, event, isolasi path media), `ProductTenantTest`.
