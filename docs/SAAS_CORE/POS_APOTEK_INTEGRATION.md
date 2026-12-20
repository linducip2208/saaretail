# POS APOTEK — Integration & Isolation

- Repository: `https://github.com/linducip2208/apotik`
- Product Registry: `pos-apotek` (`POSAPOTEK`, published, tenant product).
- Blueprint 100/100 kontrak: medicines, batches, FEFO, expiration, prescriptions,
  purchasing, dispensing, stock, pharmacy accounting.
- Event domain: `pharmacy.sale.dispensed`, `pharmacy.sale.refunded`,
  `pharmacy.purchase.received`, `pharmacy.expiry.writeoff`, `expense.recorded`,
  `payment.received/refunded`, `financial.period.closed`.
- Isolasi: Product Tenant DB `pt_apotek_*` (adapter + migration bundle host
  `database/product-migrations/pos-apotek` tersedia), media `pt/{productTenantSlug}/...`; data obat,
  batch, resep, dispensing hanya di DB product tenant apotek milik company.
- Status integrasi host: dispensing FEFO otomatis mengirim event `pharmacy.sale.dispensed`
  (termasuk COGS dari batch terpakai) ke Event Bus (`VerticalEventPublisher`); UI/API host aktif.
- Status repo eksternal: audit GitHub fresh 2026-12-20 = **35/100 FAIL** (`d916b48`) karena tree
  repo terbaca **0 file** (0 controller/migrasi/test) — perbaiki/koreksi repo `linducip2208/apotik`
  sebelum dianggap terintegrasi. `implementation_score` blueprint tetap 0/100.
- Bukti host: `ProductBlueprintTest`, `ProductMediaIsolationTest`, `EventReportingTest`,
  `VerticalApiTest` (event `pharmacy.sale.dispensed` + COGS FEFO).
