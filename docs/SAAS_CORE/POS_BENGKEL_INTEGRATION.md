# POS BENGKEL — Integration & Isolation

- Repository: `https://github.com/linducip2208/bengkel`
- Product Registry: `pos-bengkel` (`POSBENGKEL`, published, tenant product).
- Blueprint 100/100 kontrak: customer vehicles, service orders, mechanics, spare parts,
  work orders, invoices, workshop accounting.
- Event domain: `workshop.service.invoiced`, `workshop.service.refunded`,
  `workshop.purchase.received`, `expense.recorded`, `payment.received/refunded`,
  `financial.period.closed`.
- Isolasi: Product Tenant DB `pt_bengkel_*`, media `pt/{productTenantSlug}/...` — foto bengkel
  tidak dapat dibaca/dihapus/ditampilkan dari Product Tenant lain (diuji
  `ProductMediaIsolationTest`). Produk, pelanggan kendaraan, work order bengkel hanya di DB
  product tenant bengkel milik company tersebut.
- Status integrasi nyata: **BLOCKED** — migration bundle repo bengkel belum di-mount;
  audit repo GitHub terakhir 69/100 WARNING (`56847e2`). `implementation_score` 0/100.
- Bukti host: `ProductBlueprintTest` (5 produk termasuk event workshop → laporan konsolidasi),
  `ProductMediaIsolationTest` (folder bengkel vs laundry).
