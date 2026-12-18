# PRODUCT DOMAIN BLUEPRINTS — 5 PRODUK POS (SAAS CORE v2.31.0)

Blueprint platform per produk mendefinisikan entitas inti, workflow, area akuntansi,
event contract, dan fitur wajib. Readiness dihitung berbasis status fitur:
- `platform_score` = fitur `contracted`/`verified` / total fitur wajib (kontrak platform).
- `implementation_score` = fitur `verified` yang menyertakan bukti repo aplikasi / total fitur.
Tidak ada skor implementasi tanpa bukti; blueprint 100/100 **bukan** klaim aplikasi repo
eksternal sudah terintegrasi penuh.

Sumber kode: `ProductBlueprintService::defaults()`, tabel `product_domain_blueprints`,
`product_feature_blueprints`, `product_readiness_snapshots`. UI admin:
`/saas/product-blueprints` (permission `products.view`, update `products.manage`). API Core:
`GET /api/core/v1/product-blueprints` dan `GET /api/core/v1/product-blueprints/{product}`.

## POS Retail (`pos-retail`)

- Tagline: Retail OS lengkap: kasir, stok, pembelian, retur, outlet, laporan keuangan.
- Entitas: products, product_variants, categories, brands, suppliers, customers, orders,
  order_items, payments, returns, stock_movements, outlets, shifts, expenses, journal_entries.
- Workflow: procure_to_stock, order_to_cash, return_to_stock, stock_control.
- Area akuntansi: sales_revenue, cogs, inventory_valuation, cash_management, receivables,
  payables, profit_loss, balance_sheet, outlet_report.
- Event contract: sale.completed, sale.refunded, payment.received, payment.refunded,
  expense.recorded, purchase.received, inventory.summary, outlet.created, outlet.updated,
  financial.period.closed.
- Fitur wajib: inventory (master, stok, mutasi, opname, transfer, low stock), purchasing
  (supplier, PO, receiving, retur, payable), sales (checkout, order, pembayaran, diskon,
  pajak, struk), returns (retur, refund, exchange), outlets (multi-outlet, harga outlet,
  shift kasir), financial (jurnal, arus kas, laba rugi, neraca, laporan konsolidasi).

## POS RestO (`pos-resto`)

- Tagline: Restaurant POS: floor plan, meja, order, kitchen workflow, menu, resep,
  purchasing, sales, akuntansi restoran.
- Entitas: tables, reservations, menus, menu_categories, modifiers, orders, order_items,
  kitchen_tickets, recipes, ingredients, suppliers, purchase_orders, outlets, shifts, expenses.
- Workflow: dine_in, kitchen_flow, recipe_cost, purchasing.
- Area akuntansi: restaurant_revenue, service_charge, food_cost_cogs, beverage_cost,
  kitchen_waste, cash_management, receivables, profit_loss, outlet_report.
- Event contract: resto.order.completed, resto.order.refunded, resto.purchase.received,
  expense.recorded, payment.received, payment.refunded, financial.period.closed.
- Fitur wajib: restaurant workflows (floor plan, reservasi, tipe order, split bill, transfer
  meja), tables (manajemen meja, QR order, status real-time), orders (order, modifier, course),
  kitchen (KDS, status tiket, routing station, timer), menus (kategori, item, modifier,
  combo, jadwal), recipes (BOM, ingredient usage, food cost, yield/waste), purchasing
  (supplier, PO, receiving, stok bahan), sales (kasir, pembayaran, diskon/pajak/service),
  accounting (revenue recognition, COGS/food cost, beban, laba rugi, laporan outlet).

## POS Bengkel (`pos-bengkel`)

- Tagline: Workshop POS: kendaraan pelanggan, service order, mekanik, spare part, work order,
  invoice, akuntansi bengkel.
- Entitas: customers, vehicles, service_orders, work_orders, mechanics, spare_parts,
  estimates, invoices, payments, warranties, suppliers, purchase_orders, outlets.
- Workflow: vehicle_service, mechanic_assignment, parts_flow.
- Area akuntansi: service_revenue, parts_revenue, parts_cogs, mechanic_labor_cost, commission,
  receivables, payables, warranty_liability, profit_loss, outlet_report.
- Event contract: workshop.service.invoiced, workshop.service.refunded,
  workshop.purchase.received, expense.recorded, payment.received, payment.refunded,
  financial.period.closed.
- Fitur wajib: customer_vehicles (pelanggan, kendaraan, riwayat, reminder), service_orders
  (manajemen service order, intake, diagnosis, estimasi, approval, job card), mechanics
  (master, assignment, produktivitas, komisi), spare_parts (master, stok, purchasing, retur),
  work_orders (tracking, checklist, progress, QC), invoices (invoice, pembayaran, garansi,
  pajak), workshop_accounting (pendapatan jasa, HPP part, biaya mekanik, laba rugi, outlet).

## POS Laundry (`pos-laundry`)

- Tagline: Laundry POS: order laundry, timbang, layanan, tahap proses, pickup, delivery,
  akuntansi laundry.
- Entitas: customers, laundry_orders, order_items, services, packages, weighings,
  processing_stages, pickup_schedules, deliveries, couriers, payments, expenses, outlets.
- Workflow: laundry_order, processing, pickup_delivery.
- Area akuntansi: laundry_revenue, weight_based_revenue, detergent_cogs, utility_cost,
  courier_cost, cash_management, receivables, profit_loss, outlet_report.
- Event contract: laundry.order.completed, laundry.order.refunded, laundry.purchase.received,
  expense.recorded, payment.received, payment.refunded, financial.period.closed.
- Fitur wajib: laundry_orders (intake, pelanggan, tracking, QR/label, express), weighing
  (harga berat, harga satuan, input timbangan), services (katalog, paket, add-on),
  processing_stages (washing, drying, ironing, folding, QC, stage tracking),
  pickup_delivery (jadwal pickup, delivery, kurir, proof of delivery), laundry_accounting
  (pendapatan, HPP bahan, beban, laba rugi, laporan outlet).

## POS Apotek (`pos-apotek`)

- Tagline: Pharmacy POS: obat, batch, FEFO, kedaluwarsa, resep, pembelian, dispensing, stok,
  akuntansi apotek.
- Entitas: medicines, medicine_categories, units, batches, suppliers, purchase_orders,
  prescriptions, patients, doctors, dispensing, stock_movements, returns, outlets, expenses.
- Workflow: dispensing, batch_control, purchasing.
- Area akuntansi: pharmacy_revenue, prescription_revenue, medicine_cogs, expiry_writeoff,
  controlled_substance_log, receivables, payables, margin_report, profit_loss, outlet_report.
- Event contract: pharmacy.sale.dispensed, pharmacy.sale.refunded, pharmacy.purchase.received,
  pharmacy.expiry.writeoff, expense.recorded, payment.received, payment.refunded,
  financial.period.closed.
- Fitur wajib: medicines (master, kategori, satuan/kemasan, penyimpanan), batches (batch/lot,
  expiry, stok per batch), fefo (FEFO picking, alert expiry, karantina/recall), prescriptions
  (resep masuk, dokter, pasien, racikan, verifikasi), purchasing (supplier/PBF, PO, receiving,
  retur), dispensing (dispensing, link resep, log obat terkontrol, pembayaran), stock
  (opname, adjustment, transfer, kartu stok), pharmacy_accounting (pendapatan, HPP, margin,
  write-off expiry, laba rugi, laporan outlet).

## Status jujur per produk (v2.31.0)

| Produk | Blueprint platform | Implementasi terverifikasi | Catatan |
|---|---|---|---|
| POS Retail | 100/100 blueprint_complete | 0/100 (belum diverifikasi di host ini) | Aplikasi ada di repo `posretail`; kontrak API/event siap |
| POS RestO | 100/100 blueprint_complete | 0/100 | Migration bundle repo belum di-mount; provisioning BLOCKED |
| POS Bengkel | 100/100 blueprint_complete | 0/100 | Migration bundle repo belum di-mount; provisioning BLOCKED |
| POS Laundry | 100/100 blueprint_complete | 0/100 | Repo private; migration bundle belum di-mount |
| POS Apotek | 100/100 blueprint_complete | 0/100 | Migration bundle repo belum di-mount; provisioning BLOCKED |

Event domain-specific (`resto.*`, `workshop.*`, `laundry.*`, `pharmacy.*`) sudah terdaftar
di `EventBusService` dan dipetakan ke ledger konsolidasi `FinancialReportService`, diuji
end-to-end lintas 5 produk di `ProductBlueprintTest`.
