# POS APOTEK — Integration & Isolation

- Repository: `https://github.com/linducip2208/apotik`
- Product Registry: `pos-apotek` (`POSAPOTEK`, published, tenant product).
- Blueprint 100/100 kontrak: medicines, batches, FEFO, expiration, prescriptions,
  purchasing, dispensing, stock, pharmacy accounting.
- Event domain: `pharmacy.sale.dispensed`, `pharmacy.sale.refunded`,
  `pharmacy.purchase.received`, `pharmacy.expiry.writeoff`, `expense.recorded`,
  `payment.received/refunded`, `financial.period.closed`.
- Isolasi: Product Tenant DB `pt_apotek_*`, media `pt/{productTenantSlug}/...`; data obat,
  batch, resep, dispensing hanya di DB product tenant apotek milik company.
- Status integrasi nyata: **BLOCKED** — migration bundle repo apotik belum di-mount; audit
  repo GitHub terakhir 66/100 WARNING (`d916b48`). `implementation_score` 0/100.
- Bukti host: `ProductBlueprintTest`, `ProductMediaIsolationTest`, `EventReportingTest`
  (mapping event/laporan IDR; isolasi company).
