# POS LAUNDRY — Integration & Isolation

- Repository: `https://github.com/linducip2208/laundrypro` (private)
- Product Registry: `pos-laundry` (`POSLAUNDRY`, published, tenant product).
- Blueprint 100/100 kontrak: laundry orders, weighing, services, processing stages
  (washing/drying/ironing/folding/QC), pickup, delivery, laundry accounting.
- Event domain: `laundry.order.completed`, `laundry.order.refunded`,
  `laundry.purchase.received`, `expense.recorded`, `payment.received/refunded`,
  `financial.period.closed`.
- Isolasi: Product Tenant DB `pt_laundry_*` (adapter + migration bundle host
  `database/product-migrations/pos-laundry` tersedia), media `pt/{productTenantSlug}/...`; foto
  laundry terpisah dari bengkel/retail/apotek.
- Status integrasi host: transisi order ke `delivered`/`picked_up`/`paid` otomatis mengirim event
  `laundry.order.completed` ke Event Bus (`VerticalEventPublisher`); UI/API host aktif.
- Status repo eksternal: repo private/404 pada audit GitHub fresh 2026-12-20 (**NOT AUDITED**);
  `implementation_score` 0/100.
- Bukti host: `ProductBlueprintTest`, `ProductMediaIsolationTest`, `VerticalApiTest`,
  `VerticalWorkspaceUiTest`.
