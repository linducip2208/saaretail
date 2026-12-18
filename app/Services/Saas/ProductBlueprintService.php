<?php

namespace App\Services\Saas;

use App\Models\Saas\Product;
use App\Models\Saas\ProductDomainBlueprint;
use App\Models\Saas\ProductFeatureBlueprint;
use App\Models\Saas\ProductReadinessSnapshot;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Product Domain Blueprint: katalog fitur, workflow, entitas, area akuntansi,
 * dan event contract per produk POS. Readiness dihitung berbasis status fitur
 * (contracted/verified) — tidak ada skor tanpa bukti.
 */
class ProductBlueprintService
{
    public const FEATURE_STATUSES = ['planned', 'in_progress', 'contracted', 'verified', 'blocked'];

    public function __construct(private ProductRegistryService $registry) {}

    public static function defaults(): array
    {
        $f = static fn (string $moduleKey, string $moduleName, array $features): array => array_map(
            fn ($feat) => [
                'module_key' => $moduleKey,
                'module_name' => $moduleName,
                'feature_key' => $feat[0],
                'feature_name' => $feat[1],
                'description' => $feat[2] ?? null,
            ],
            $features
        );

        return [
            'pos-retail' => [
                'tagline' => 'Retail OS lengkap: kasir, stok, pembelian, retur, outlet, laporan keuangan.',
                'summary' => 'POS Retail mempertahankan seluruh alur retail: inventory, purchasing, sales, returns, stock management, multi-outlet, dan financial reports.',
                'core_entities' => ['products', 'product_variants', 'categories', 'brands', 'suppliers', 'customers', 'orders', 'order_items', 'payments', 'returns', 'stock_movements', 'outlets', 'shifts', 'expenses', 'journal_entries'],
                'workflows' => [
                    ['key' => 'procure_to_stock', 'name' => 'Procure to Stock', 'steps' => ['purchase_order', 'goods_receiving', 'stock_in', 'supplier_payable']],
                    ['key' => 'order_to_cash', 'name' => 'Order to Cash', 'steps' => ['pos_checkout', 'payment', 'receipt', 'sales_journal', 'cash_drawer']],
                    ['key' => 'return_to_stock', 'name' => 'Return to Stock', 'steps' => ['sales_return', 'refund_or_exchange', 'stock_return', 'journal_reversal']],
                    ['key' => 'stock_control', 'name' => 'Stock Control', 'steps' => ['stock_opname', 'adjustment', 'transfer', 'low_stock_alert']],
                ],
                'accounting_areas' => ['sales_revenue', 'cogs', 'inventory_valuation', 'cash_management', 'receivables', 'payables', 'profit_loss', 'balance_sheet', 'outlet_report'],
                'event_contracts' => ['sale.completed', 'sale.refunded', 'payment.received', 'payment.refunded', 'expense.recorded', 'purchase.received', 'inventory.summary', 'outlet.created', 'outlet.updated', 'financial.period.closed'],
                'integration_notes' => 'POS Retail legacy terdaftar sebagai Product Tenant (shared company DB) dan kontrak API Core v1 + event bus siap. Verifikasi aplikasi tetap di repo posretail.',
                'features' => array_merge(
                    $f('inventory', 'Inventory', [
                        ['inventory_master', 'Master produk & varian', 'Produk, varian, kategori, brand, satuan, barcode.'],
                        ['stock_levels', 'Stok per outlet', 'Level stok real-time per outlet/gudang.'],
                        ['stock_movements', 'Kartu stok / mutasi', 'Semua mutasi stok tercatat dan dapat diaudit.'],
                        ['stock_opname', 'Stock opname', 'Penghitungan fisik dan penyesuaian stok.'],
                        ['stock_transfer', 'Transfer antar outlet', 'Transfer stok dengan status kirim/terima.'],
                        ['low_stock_alerts', 'Peringatan stok minimum', 'Alert dan reorder point.'],
                    ]),
                    $f('purchasing', 'Purchasing', [
                        ['suppliers', 'Master supplier', 'Data supplier, kontak, termin.'],
                        ['purchase_orders', 'Purchase order', 'PO, approval, dan status penerimaan.'],
                        ['goods_receiving', 'Penerimaan barang', 'Receiving parsial/lengkap dan update stok.'],
                        ['purchase_returns', 'Retur pembelian', 'Retur ke supplier dan penyesuaian utang.'],
                        ['supplier_payables', 'Utang supplier', 'Pembayaran dan aging utang supplier.'],
                    ]),
                    $f('sales', 'Sales & POS', [
                        ['pos_checkout', 'Kasir / checkout', 'Transaksi penjualan cepat dengan barcode.'],
                        ['sales_orders', 'Order penjualan', 'Order manual, hold, dan riwayat transaksi.'],
                        ['payments', 'Pembayaran multi-metode', 'Tunai, kartu, QRIS, transfer, split payment.'],
                        ['discounts', 'Diskon & promo', 'Diskon produk, transaksi, member, happy hour.'],
                        ['tax', 'Pajak penjualan', 'Pajak inklusif/eksklusif per transaksi.'],
                        ['receipts', 'Struk & cetak ulang', 'Struk thermal, email struk, cetak ulang.'],
                    ]),
                    $f('returns', 'Returns', [
                        ['sales_returns', 'Retur penjualan', 'Retur dengan alasan dan inspeksi barang.'],
                        ['refunds', 'Refund & pengembalian dana', 'Refund tunai/non-tunai dan credit note.'],
                        ['exchange', 'Tukar barang', 'Penukaran barang dengan selisih harga.'],
                    ]),
                    $f('outlets', 'Outlets', [
                        ['multi_outlet', 'Multi-outlet', 'Banyak toko dalam satu company.'],
                        ['outlet_pricing', 'Harga per outlet', 'Harga khusus per outlet.'],
                        ['cashier_shifts', 'Shift kasir', 'Buka/tutup shift, kas awal/akhir.'],
                    ]),
                    $f('financial', 'Financial Reports', [
                        ['general_ledger', 'Jurnal umum', 'Journal entry otomatis dan manual.'],
                        ['cash_flow', 'Arus kas', 'Laporan arus kas per outlet.'],
                        ['profit_loss', 'Laba rugi', 'Pendapatan, HPP, beban, laba bersih.'],
                        ['balance_sheet', 'Neraca', 'Aset, liabilitas, ekuitas.'],
                        ['financial_reports', 'Laporan keuangan konsolidasi', 'Laporan lintas outlet dan produk via Report Center.'],
                    ]),
                ),
            ],
            'pos-resto' => [
                'tagline' => 'Restaurant POS: floor plan, meja, order, kitchen workflow, menu, resep, purchasing, sales, akuntansi restoran.',
                'summary' => 'POS RestO mempertahankan workflow restoran end-to-end dari reservasi/meja hingga kitchen display, resep, food cost, dan laporan restoran.',
                'core_entities' => ['tables', 'reservations', 'menus', 'menu_categories', 'modifiers', 'orders', 'order_items', 'kitchen_tickets', 'recipes', 'ingredients', 'suppliers', 'purchase_orders', 'outlets', 'shifts', 'expenses'],
                'workflows' => [
                    ['key' => 'dine_in', 'name' => 'Dine-in Order to Payment', 'steps' => ['table_assignment', 'order_capture', 'kitchen_ticket', 'serve', 'payment', 'table_release']],
                    ['key' => 'kitchen_flow', 'name' => 'Kitchen Workflow', 'steps' => ['fire_order', 'station_routing', 'preparing', 'ready', 'served']],
                    ['key' => 'recipe_cost', 'name' => 'Recipe & Food Cost', 'steps' => ['recipe_definition', 'ingredient_deduction', 'food_cost_calculation', 'margin_report']],
                    ['key' => 'purchasing', 'name' => 'Restaurant Purchasing', 'steps' => ['purchase_order', 'receiving', 'ingredient_stock', 'supplier_payable']],
                ],
                'accounting_areas' => ['restaurant_revenue', 'service_charge', 'food_cost_cogs', 'beverage_cost', 'kitchen_waste', 'cash_management', 'receivables', 'profit_loss', 'outlet_report'],
                'event_contracts' => ['resto.order.completed', 'resto.order.refunded', 'resto.purchase.received', 'expense.recorded', 'payment.received', 'payment.refunded', 'financial.period.closed'],
                'integration_notes' => 'Kontrak event dan blueprint siap; provisioning aplikasi POS RestO menunggu migration bundle repo posresto di-mount di host.',
                'features' => array_merge(
                    $f('restaurant_workflows', 'Restaurant Workflows', [
                        ['floor_plan', 'Floor plan & area', 'Denah meja per area/lantai.'],
                        ['reservations', 'Reservasi meja', 'Reservasi, waiting list, dan estimasi waktu.'],
                        ['order_types', 'Tipe order', 'Dine-in, takeaway, delivery.'],
                        ['split_bill', 'Split bill', 'Pembagian tagihan per item/porsi.'],
                        ['table_transfer', 'Pindah & gabung meja', 'Transfer dan merge meja.'],
                    ]),
                    $f('tables', 'Tables', [
                        ['table_management', 'Manajemen meja', 'Meja, kapasitas, status kosong/terisi.'],
                        ['qr_order', 'QR order', 'Pelanggan order dari QR meja.'],
                        ['table_status', 'Status meja real-time', 'Terisi, reserved, cleaning.'],
                    ]),
                    $f('orders', 'Orders', [
                        ['order_management', 'Order restoran', 'Order per meja/takeaway/delivery.'],
                        ['modifiers', 'Modifier & catatan', 'Level pedas, topping, catatan dapur.'],
                        ['order_course', 'Course & timing', 'Appetizer, main, dessert firing.'],
                    ]),
                    $f('kitchen', 'Kitchen Workflow', [
                        ['kds', 'Kitchen Display System', 'Layar dapur dengan antrian tiket.'],
                        ['ticket_workflow', 'Status tiket dapur', 'New, preparing, ready, served.'],
                        ['station_routing', 'Routing per station', 'Grill, fry, bar, cold kitchen.'],
                        ['prep_timer', 'Timer persiapan', 'Estimasi dan SLA waktu saji.'],
                    ]),
                    $f('menus', 'Menus', [
                        ['menu_categories', 'Kategori menu', 'Kategori dan urutan tampilan.'],
                        ['menu_items', 'Item menu', 'Harga, foto, deskripsi, ketersediaan.'],
                        ['menu_modifiers', 'Modifier menu', 'Grup pilihan dan harga tambahan.'],
                        ['combo_menu', 'Paket & combo', 'Bundling menu dengan harga khusus.'],
                        ['availability_schedule', 'Jadwal ketersediaan', 'Menu per jam/waktu layanan.'],
                    ]),
                    $f('recipes', 'Recipes & Ingredients', [
                        ['recipe_bom', 'Resep / BOM', 'Komposisi bahan per menu.'],
                        ['ingredient_usage', 'Pemakaian bahan', 'Deduksi bahan otomatis dari penjualan.'],
                        ['food_cost', 'Food cost & margin', 'HPP per menu dan margin.'],
                        ['yield', 'Yield & waste', 'Faktor rendemen dan susut bahan.'],
                    ]),
                    $f('purchasing', 'Purchasing', [
                        ['suppliers', 'Supplier bahan', 'Master supplier dan termin.'],
                        ['purchase_orders', 'Purchase order', 'PO bahan baku.'],
                        ['goods_receiving', 'Penerimaan bahan', 'Receiving dan koreksi kualitas.'],
                        ['ingredient_stock', 'Stok bahan', 'Stok per gudang/outlet.'],
                    ]),
                    $f('sales', 'Sales', [
                        ['pos_cashier', 'Kasir restoran', 'Checkout meja/takeaway/delivery.'],
                        ['payment_methods', 'Pembayaran', 'Tunai, kartu, QRIS, e-wallet.'],
                        ['discounts_tax', 'Diskon & pajak', 'Diskon, service charge, PB1/pajak.'],
                    ]),
                    $f('accounting', 'Restaurant Accounting', [
                        ['revenue_recognition', 'Pengakuan pendapatan', 'Pendapatan per order/outlet.'],
                        ['cogs_food_cost', 'HPP & food cost', 'HPP bahan dan food cost %.'],
                        ['expense_tracking', 'Beban operasional', 'Beban outlet dan dapur.'],
                        ['profit_loss', 'Laba rugi restoran', 'Laporan laba rugi per outlet.'],
                        ['outlet_report', 'Laporan outlet', 'Perbandingan performa outlet.'],
                    ]),
                ),
            ],
            'pos-bengkel' => [
                'tagline' => 'Workshop POS: kendaraan pelanggan, service order, mekanik, spare part, work order, invoice, akuntansi bengkel.',
                'summary' => 'POS Bengkel mempertahankan alur bengkel dari intake kendaraan, diagnosis, estimasi, work order, mekanik, spare part, hingga invoice dan akuntansi workshop.',
                'core_entities' => ['customers', 'vehicles', 'service_orders', 'work_orders', 'mechanics', 'spare_parts', 'estimates', 'invoices', 'payments', 'warranties', 'suppliers', 'purchase_orders', 'outlets'],
                'workflows' => [
                    ['key' => 'vehicle_service', 'name' => 'Vehicle Service Flow', 'steps' => ['vehicle_intake', 'diagnosis', 'estimate', 'customer_approval', 'work_order', 'qc', 'invoice', 'payment', 'vehicle_delivery']],
                    ['key' => 'mechanic_assignment', 'name' => 'Mechanic Assignment', 'steps' => ['assign_mechanic', 'labor_tracking', 'progress_update', 'commission']],
                    ['key' => 'parts_flow', 'name' => 'Spare Parts Flow', 'steps' => ['parts_request', 'stock_check', 'purchase', 'issue_to_work_order', 'return_unused']],
                ],
                'accounting_areas' => ['service_revenue', 'parts_revenue', 'parts_cogs', 'mechanic_labor_cost', 'commission', 'receivables', 'payables', 'warranty_liability', 'profit_loss', 'outlet_report'],
                'event_contracts' => ['workshop.service.invoiced', 'workshop.service.refunded', 'workshop.purchase.received', 'expense.recorded', 'payment.received', 'payment.refunded', 'financial.period.closed'],
                'integration_notes' => 'Kontrak event dan blueprint siap; provisioning aplikasi POS Bengkel menunggu migration bundle repo bengkel di-mount di host.',
                'features' => array_merge(
                    $f('customer_vehicles', 'Customer & Vehicles', [
                        ['customers', 'Master pelanggan', 'Pelanggan perorangan/perusahaan.'],
                        ['vehicles', 'Master kendaraan', 'Merek, model, tahun, plat, nomor rangka/mesin.'],
                        ['vehicle_history', 'Riwayat servis kendaraan', 'Riwayat pekerjaan, part, dan keluhan.'],
                        ['reminders', 'Pengingat servis & pajak', 'Pengingat berbasis KM/tanggal.'],
                    ]),
                    $f('service_orders', 'Service Orders', [
                        ['service_orders', 'Manajemen service order', 'Service order end-to-end per kendaraan.'],
                        ['service_intake', 'Intake & keluhan', 'Registrasi servis dan keluhan pelanggan.'],
                        ['diagnosis', 'Diagnosis', 'Temuan pemeriksaan awal.'],
                        ['estimation', 'Estimasi biaya', 'Estimasi jasa dan spare part.'],
                        ['customer_approval', 'Persetujuan pelanggan', 'Approval estimasi sebelum kerja.'],
                        ['jobcard', 'Job card', 'Kartu pekerjaan per kendaraan.'],
                    ]),
                    $f('mechanics', 'Mechanics', [
                        ['mechanic_master', 'Master mekanik', 'Data mekanik dan keahlian.'],
                        ['assignment', 'Penugasan mekanik', 'Assign mekanik ke work order.'],
                        ['productivity', 'Produktivitas mekanik', 'Jam kerja dan jumlah job selesai.'],
                        ['commission', 'Komisi mekanik', 'Perhitungan komisi jasa.'],
                    ]),
                    $f('spare_parts', 'Spare Parts', [
                        ['parts_master', 'Master spare part', 'Kode, nama, satuan, harga, lokasi rak.'],
                        ['parts_stock', 'Stok spare part', 'Stok per gudang/outlet.'],
                        ['parts_purchasing', 'Pembelian spare part', 'PO dan penerimaan part.'],
                        ['parts_returns', 'Retur spare part', 'Retur ke supplier dan retur dari work order.'],
                    ]),
                    $f('work_orders', 'Work Orders', [
                        ['work_order_tracking', 'Tracking work order', 'Status antre, dikerjakan, selesai.'],
                        ['checklist', 'Checklist pekerjaan', 'Checklist per jenis servis.'],
                        ['progress', 'Progress & update', 'Update progres ke pelanggan.'],
                        ['quality_control', 'Quality control', 'Pemeriksaan akhir sebelum serah terima.'],
                    ]),
                    $f('invoices', 'Invoices', [
                        ['invoice_generation', 'Invoice servis', 'Invoice jasa + part + pajak.'],
                        ['payments', 'Pembayaran', 'Tunai, transfer, kartu, DP.'],
                        ['warranty', 'Garansi pekerjaan/part', 'Klaim garansi dan masa berlaku.'],
                        ['tax', 'Pajak & faktur', 'Pajak penjualan/faktur pajak.'],
                    ]),
                    $f('workshop_accounting', 'Workshop Accounting', [
                        ['service_revenue', 'Pendapatan jasa', 'Pendapatan jasa per work order.'],
                        ['parts_cogs', 'HPP spare part', 'HPP part yang terpakai.'],
                        ['mechanic_cost', 'Biaya mekanik', 'Upah/komisi mekanik.'],
                        ['profit_loss', 'Laba rugi bengkel', 'Laporan laba rugi per outlet.'],
                        ['outlet_report', 'Laporan outlet', 'Perbandingan performa outlet.'],
                    ]),
                ),
            ],
            'pos-laundry' => [
                'tagline' => 'Laundry POS: order laundry, timbang, layanan, tahap proses, pickup, delivery, akuntansi laundry.',
                'summary' => 'POS Laundry mempertahankan alur laundry dari intake order, penimbangan, layanan, tahap pencucian hingga pickup/delivery dan laporan keuangan laundry.',
                'core_entities' => ['customers', 'laundry_orders', 'order_items', 'services', 'packages', 'weighings', 'processing_stages', 'pickup_schedules', 'deliveries', 'couriers', 'payments', 'expenses', 'outlets'],
                'workflows' => [
                    ['key' => 'laundry_order', 'name' => 'Laundry Order Flow', 'steps' => ['order_intake', 'weighing', 'service_selection', 'payment', 'processing', 'quality_check', 'ready_for_pickup', 'pickup_or_delivery']],
                    ['key' => 'processing', 'name' => 'Processing Stages', 'steps' => ['washing', 'drying', 'ironing', 'folding', 'packing', 'quality_check']],
                    ['key' => 'pickup_delivery', 'name' => 'Pickup & Delivery', 'steps' => ['schedule_pickup', 'courier_assignment', 'delivery', 'proof_of_delivery']],
                ],
                'accounting_areas' => ['laundry_revenue', 'weight_based_revenue', 'detergent_cogs', 'utility_cost', 'courier_cost', 'cash_management', 'receivables', 'profit_loss', 'outlet_report'],
                'event_contracts' => ['laundry.order.completed', 'laundry.order.refunded', 'laundry.purchase.received', 'expense.recorded', 'payment.received', 'payment.refunded', 'financial.period.closed'],
                'integration_notes' => 'Kontrak event dan blueprint siap; provisioning aplikasi POS Laundry menunggu migration bundle repo laundrypro (private) di-mount di host.',
                'features' => array_merge(
                    $f('laundry_orders', 'Laundry Orders', [
                        ['order_intake', 'Intake order laundry', 'Order kiloan/satuan/express.'],
                        ['customers', 'Pelanggan laundry', 'Data pelanggan dan alamat.'],
                        ['order_tracking', 'Tracking order', 'Status order real-time.'],
                        ['qr_label', 'QR / label order', 'Label per order dan scan status.'],
                        ['express_service', 'Layanan express', 'Prioritas dan biaya tambahan.'],
                    ]),
                    $f('weighing', 'Weighing', [
                        ['weight_based_pricing', 'Harga berbasis berat', 'Tarif per kg dengan pembulatan.'],
                        ['unit_pricing', 'Harga satuan', 'Tarif per item (selimut, sepatu, dll).'],
                        ['scale_input', 'Input timbangan', 'Input berat manual/timbangan digital.'],
                    ]),
                    $f('services', 'Services', [
                        ['service_catalog', 'Katalog layanan', 'Cuci kering, setrika, dry clean.'],
                        ['packages', 'Paket layanan', 'Paket hemat dan langganan.'],
                        ['addons', 'Add-on layanan', 'Pewangi, parfum, anti-bakteri.'],
                    ]),
                    $f('processing_stages', 'Processing Stages', [
                        ['washing', 'Tahap pencucian', 'Status dan catatan pencucian.'],
                        ['drying', 'Tahap pengeringan', 'Status pengeringan.'],
                        ['ironing', 'Tahap setrika', 'Status setrika dan QC.'],
                        ['folding', 'Tahap lipat & packing', 'Lipat, packing, label.'],
                        ['quality_check', 'Quality check', 'Pemeriksaan noda/kerusakan.'],
                        ['stage_tracking', 'Tracking tahap proses', 'Riwayat perpindahan tahap.'],
                    ]),
                    $f('pickup_delivery', 'Pickup & Delivery', [
                        ['pickup_schedule', 'Jadwal pickup', 'Penjemputan ke pelanggan.'],
                        ['delivery', 'Pengantaran', 'Pengantaran order selesai.'],
                        ['courier', 'Kurir', 'Penugasan dan tracking kurir.'],
                        ['proof_of_delivery', 'Bukti terima', 'Tanda tangan/foto bukti terima.'],
                    ]),
                    $f('laundry_accounting', 'Laundry Accounting', [
                        ['revenue', 'Pendapatan laundry', 'Pendapatan per order/layanan.'],
                        ['cogs_supplies', 'HPP bahan & perlengkapan', 'Detergen, plastik, hanger.'],
                        ['expense_tracking', 'Beban operasional', 'Listrik, air, sewa, gaji.'],
                        ['profit_loss', 'Laba rugi laundry', 'Laporan laba rugi per outlet.'],
                        ['outlet_report', 'Laporan outlet', 'Perbandingan performa outlet.'],
                    ]),
                ),
            ],
            'pos-apotek' => [
                'tagline' => 'Pharmacy POS: obat, batch, FEFO, kedaluwarsa, resep, pembelian, dispensing, stok, akuntansi apotek.',
                'summary' => 'POS Apotek mempertahankan alur apotek: master obat, batch/expiry, FEFO, resep & racikan, pembelian, dispensing, stok, dan laporan keuangan apotek.',
                'core_entities' => ['medicines', 'medicine_categories', 'units', 'batches', 'suppliers', 'purchase_orders', 'prescriptions', 'patients', 'doctors', 'dispensing', 'stock_movements', 'returns', 'outlets', 'expenses'],
                'workflows' => [
                    ['key' => 'dispensing', 'name' => 'Prescription to Dispensing', 'steps' => ['prescription_intake', 'verification', 'fefo_picking', 'compounding', 'dispensing', 'payment', 'counseling_log']],
                    ['key' => 'batch_control', 'name' => 'Batch & Expiry Control', 'steps' => ['goods_receiving', 'batch_registration', 'expiry_monitoring', 'fefo_picking', 'quarantine_recall', 'writeoff']],
                    ['key' => 'purchasing', 'name' => 'Pharmacy Purchasing', 'steps' => ['purchase_order', 'receiving_with_batch', 'supplier_payable', 'purchase_return']],
                ],
                'accounting_areas' => ['pharmacy_revenue', 'prescription_revenue', 'medicine_cogs', 'expiry_writeoff', 'controlled_substance_log', 'receivables', 'payables', 'margin_report', 'profit_loss', 'outlet_report'],
                'event_contracts' => ['pharmacy.sale.dispensed', 'pharmacy.sale.refunded', 'pharmacy.purchase.received', 'pharmacy.expiry.writeoff', 'expense.recorded', 'payment.received', 'payment.refunded', 'financial.period.closed'],
                'integration_notes' => 'Kontrak event dan blueprint siap; provisioning aplikasi POS Apotek menunggu migration bundle repo apotik di-mount di host.',
                'features' => array_merge(
                    $f('medicines', 'Medicines', [
                        ['medicine_master', 'Master obat', 'Nama generik/paten, bentuk sediaan, kekuatan.'],
                        ['categories', 'Kategori obat', 'Kategori dan golongan obat.'],
                        ['units', 'Satuan & kemasan', 'Tablet, strip, botol, box, konversi.'],
                        ['storage', 'Kondisi penyimpanan', 'Suhu/chiller dan lokasi rak.'],
                    ]),
                    $f('batches', 'Batches', [
                        ['batch_tracking', 'Batch / lot', 'Nomor batch dan tanggal produksi.'],
                        ['expiry_date', 'Kedaluwarsa', 'Tanggal kedaluwarsa per batch.'],
                        ['stock_by_batch', 'Stok per batch', 'Saldo stok per batch/outlet.'],
                    ]),
                    $f('fefo', 'FEFO & Expiry', [
                        ['fefo_picking', 'FEFO picking', 'Pengambilan stok earliest expiry first.'],
                        ['expiry_alert', 'Alert kedaluwarsa', 'Peringatan batch mendekati expiry.'],
                        ['quarantine_recall', 'Karantina & recall', 'Blokir batch bermasalah dan recall.'],
                    ]),
                    $f('prescriptions', 'Prescriptions', [
                        ['prescription_intake', 'Resep masuk', 'Resep dokter, pasien, item obat.'],
                        ['doctors', 'Master dokter', 'Data dokter peresep.'],
                        ['patients', 'Master pasien', 'Identitas dan riwayat resep.'],
                        ['compounding', 'Racikan', 'Resep racikan dan komposisi.'],
                        ['verification', 'Verifikasi resep', 'Verifikasi farmasis sebelum dispensing.'],
                    ]),
                    $f('purchasing', 'Purchasing', [
                        ['suppliers', 'Supplier/distributor', 'Master PBF/distributor.'],
                        ['purchase_orders', 'Purchase order', 'PO dengan batch dan expiry.'],
                        ['goods_receiving', 'Penerimaan barang', 'Receiving per batch/expiry.'],
                        ['purchase_returns', 'Retur pembelian', 'Retur ke distributor.'],
                    ]),
                    $f('dispensing', 'Dispensing & Sales', [
                        ['dispensing', 'Dispensing obat', 'Penyerahan obat bebas/resep.'],
                        ['prescription_link', 'Kaitkan penjualan ke resep', 'Dispensing wajib terhubung resep.'],
                        ['controlled_log', 'Log obat terkontrol', 'Pencatatan obat keras/psikotropika.'],
                        ['payments', 'Pembayaran', 'Tunai, kartu, BPJS/asuransi.'],
                    ]),
                    $f('stock', 'Stock Management', [
                        ['stock_opname', 'Stock opname', 'Penghitungan fisik per batch.'],
                        ['adjustment', 'Penyesuaian stok', 'Koreksi dan alasan penyesuaian.'],
                        ['transfer', 'Transfer antar outlet', 'Mutasi stok antar cabang.'],
                        ['stock_card', 'Kartu stok', 'Riwayat mutasi per obat/batch.'],
                    ]),
                    $f('pharmacy_accounting', 'Pharmacy Accounting', [
                        ['revenue', 'Pendapatan apotek', 'Pendapatan obat/resep/racikan.'],
                        ['cogs', 'HPP obat', 'HPP per batch FEFO.'],
                        ['margin_report', 'Margin per produk', 'Margin dan kontribusi produk.'],
                        ['expiry_writeoff', 'Write-off kedaluwarsa', 'Beban obat kedaluwarsa.'],
                        ['profit_loss', 'Laba rugi apotek', 'Laporan laba rugi per outlet.'],
                        ['outlet_report', 'Laporan outlet', 'Perbandingan performa outlet.'],
                    ]),
                ),
            ],
        ];
    }

    /** @return Collection<int, ProductDomainBlueprint> */
    public function ensureDefaults(): Collection
    {
        $this->registry->ensureDefaults();
        $out = collect();
        $sort = 0;
        foreach (self::defaults() as $slug => $data) {
            $product = Product::where('slug', $slug)->first();
            if (! $product) {
                continue;
            }
            $blueprint = ProductDomainBlueprint::firstOrCreate(
                ['product_id' => $product->getKey()],
                [
                    'tagline' => $data['tagline'],
                    'summary' => $data['summary'],
                    'core_entities' => $data['core_entities'],
                    'workflows' => $data['workflows'],
                    'accounting_areas' => $data['accounting_areas'],
                    'event_contracts' => $data['event_contracts'],
                    'integration_notes' => $data['integration_notes'] ?? null,
                    'readiness_note' => 'Blueprint platform 100% siap saat seluruh fitur wajib berstatus contracted/verified; verifikasi implementasi aplikasi dilakukan terpisah di repo produk.',
                ]
            );
            foreach ($data['features'] as $feat) {
                $sort++;
                ProductFeatureBlueprint::firstOrCreate(
                    ['product_id' => $product->getKey(), 'feature_key' => $feat['feature_key']],
                    [
                        'module_key' => $feat['module_key'],
                        'module_name' => $feat['module_name'],
                        'feature_name' => $feat['feature_name'],
                        'description' => $feat['description'],
                        'priority' => 'required',
                        'status' => 'contracted',
                        'evidence' => 'blueprint:docs/SAAS_CORE/PRODUCT_BLUEPRINTS.md#'.$slug.'/'.$feat['feature_key'],
                        'sort_order' => $sort,
                    ]
                );
            }
            $out->push($blueprint->fresh());
        }

        return $out;
    }

    public function blueprintFor(Product $product): ?ProductDomainBlueprint
    {
        if (! ProductDomainBlueprint::where('product_id', $product->getKey())->exists()) {
            $this->ensureDefaults();
        }

        return ProductDomainBlueprint::with('features')->where('product_id', $product->getKey())->first();
    }

    public function readiness(Product $product): array
    {
        $features = ProductFeatureBlueprint::where('product_id', $product->getKey())->get();
        $total = $features->count();
        $covered = $features->whereIn('status', ['contracted', 'verified'])->count();
        $verified = $features->where('status', 'verified')->whereNotNull('evidence')->count();
        $blocked = $features->where('status', 'blocked')->count();
        $platformScore = $total > 0 ? (int) round($covered / $total * 100) : 0;
        $implementationScore = $total > 0 ? (int) round($verified / $total * 100) : 0;
        $blueprint = ProductDomainBlueprint::where('product_id', $product->getKey())->first();
        $blueprintComplete = $blueprint && $blueprint->core_entities && $blueprint->workflows
            && $blueprint->accounting_areas && $blueprint->event_contracts;

        return [
            'product_id' => $product->getKey(),
            'product_slug' => $product->slug,
            'product_name' => $product->name,
            'blueprint_complete' => (bool) $blueprintComplete,
            'platform_score' => $platformScore,
            'implementation_score' => $implementationScore,
            'coverage_total' => $total,
            'coverage_ready' => $covered,
            'evidence_verified' => $verified,
            'blocked' => $blocked,
            'by_status' => [
                'planned' => $features->where('status', 'planned')->count(),
                'in_progress' => $features->where('status', 'in_progress')->count(),
                'contracted' => $features->where('status', 'contracted')->count(),
                'verified' => $features->where('status', 'verified')->count(),
                'blocked' => $blocked,
            ],
            'platform_status' => $platformScore === 100 && $blueprintComplete ? 'blueprint_complete' : ($total > 0 ? 'incomplete' : 'not_defined'),
            'implementation_status' => $implementationScore === 100 ? 'verified' : ($verified > 0 ? 'partially_verified' : 'not_verified'),
            'honest_note' => 'platform_score = kontrak/blueprint platform (fitur contracted/verified). implementation_score = fitur verified dengan bukti repo aplikasi. Tidak ada skor tanpa bukti.',
        ];
    }

    public function snapshot(Product $product, ?int $userId = null): ProductReadinessSnapshot
    {
        $readiness = $this->readiness($product);

        return ProductReadinessSnapshot::create([
            'product_id' => $product->getKey(),
            'platform_score' => $readiness['platform_score'],
            'implementation_score' => $readiness['implementation_score'],
            'coverage_total' => $readiness['coverage_total'],
            'coverage_ready' => $readiness['coverage_ready'],
            'evidence_verified' => $readiness['evidence_verified'],
            'checklist' => $readiness,
            'generated_by_saas_user_id' => $userId,
        ]);
    }

    public function updateFeature(Product $product, string $featureKey, string $status, ?string $evidence = null): ProductFeatureBlueprint
    {
        if (! in_array($status, self::FEATURE_STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Status fitur tidak valid.']);
        }
        $feature = ProductFeatureBlueprint::where('product_id', $product->getKey())->where('feature_key', $featureKey)->firstOrFail();
        if ($status === 'verified' && trim((string) $evidence) === '') {
            throw ValidationException::withMessages(['evidence' => 'Status verified wajib menyertakan bukti.']);
        }
        $feature->update([
            'status' => $status,
            'evidence' => $evidence !== null && trim($evidence) !== '' ? $evidence : $feature->evidence,
        ]);

        return $feature->fresh();
    }

    public function publicPayload(Product $product): array
    {
        $blueprint = $this->blueprintFor($product);
        $readiness = $this->readiness($product);

        return [
            'product_slug' => $product->slug,
            'product_name' => $product->name,
            'tagline' => $blueprint?->tagline,
            'summary' => $blueprint?->summary,
            'core_entities' => $blueprint?->core_entities ?? [],
            'workflows' => $blueprint?->workflows ?? [],
            'accounting_areas' => $blueprint?->accounting_areas ?? [],
            'event_contracts' => $blueprint?->event_contracts ?? [],
            'features' => ($blueprint?->features ?? collect())->map(fn ($f) => [
                'module_key' => $f->module_key,
                'module_name' => $f->module_name,
                'feature_key' => $f->feature_key,
                'feature_name' => $f->feature_name,
                'description' => $f->description,
                'priority' => $f->priority,
                'status' => $f->status,
            ])->values()->all(),
            'readiness' => $readiness,
        ];
    }
}
