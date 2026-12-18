# POS LAUNDRY — Integration & Isolation

- Repository: `https://github.com/linducip2208/laundrypro` (private)
- Product Registry: `pos-laundry` (`POSLAUNDRY`, published, tenant product).
- Blueprint 100/100 kontrak: laundry orders, weighing, services, processing stages
  (washing/drying/ironing/folding/QC), pickup, delivery, laundry accounting.
- Event domain: `laundry.order.completed`, `laundry.order.refunded`,
  `laundry.purchase.received`, `expense.recorded`, `payment.received/refunded`,
  `financial.period.closed`.
- Isolasi: Product Tenant DB `pt_laundry_*`, media `pt/{productTenantSlug}/...`; foto laundry
  terpisah dari bengkel/retail/apotek.
- Status integrasi nyata: **BLOCKED** — repo private/404 pada audit GitHub (NOT AUDITED),
  migration bundle belum di-mount. `implementation_score` 0/100.
- Bukti host: `ProductBlueprintTest`, `ProductMediaIsolationTest`.
