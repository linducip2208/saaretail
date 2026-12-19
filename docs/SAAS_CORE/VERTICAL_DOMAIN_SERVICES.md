# Vertical Domain Services (PosCore)

Tanggal: 2026-12-19 — v2.44.0

Paket `packages/pos-core/src/Vertical` menyediakan layanan domain PDO untuk 4 aplikasi vertikal.
Layanan berjalan di atas database Product Tenant terisolasi yang skemanya dibuat oleh
`database/product-migrations/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}`.

| Service | Operasi inti | Workflow yang dipakai |
|---|---|---|
| `RestoService` | `openOrder` (order + item + kitchen ticket + meja occupied), `transitionOrder`, `transitionKitchen`, `payOrder` | `RestoWorkflow` (bill service 5% + tax 10%, state order & kitchen) |
| `BengkelService` | `openWorkOrder` (reuse pelanggan by phone + kendaraan by plat, item labor/part, estimasi), `addItem`, `transition` + histori | `BengkelWorkflow` (estimasi diskon/pajak, transisi draft s/d paid) |
| `LaundryService` | `createOrder` (berat/satuan/paket, express, deposit), `transition` + histori, `schedulePickup` | `LaundryWorkflow` (harga, express %, deposit, transisi tahap) |
| `ApotekService` | `addBatch` (upsert batch/expiry), `createPrescription`, `validatePrescription`, `dispense` FEFO + log, `expiringSoon` | `ApotekWorkflow` (guard farmasis, FEFO, expiry) |

## Keamanan & konsistensi
- Semua operasi multi-tabel memakai transaksi PDO dan rollback saat gagal.
- `ApotekService::dispense` memakai guard `PHARMACIST_REQUIRED`, memilih batch FEFO (batch kedaluwarsa
  dilewati), update stok bersyarat `quantity >= take`, dan rollback seluruh resep bila stok kurang.
- `RestoService::payOrder` menolak pembayaran kurang (`PAYMENT_INSUFFICIENT`) dan mengembalikan meja
  ke `available` hanya setelah transisi valid.
- `BengkelService::addItem` hanya boleh saat work order `draft`/`estimated`.
- `LaundryService::transition('paid')` mengosongkan `remaining`; histori status tercatat.

## Bukti otomatis
`tests/Feature/Saas/VerticalDomainRuntimeTest.php` (4 test / 88 assertions):
- provisi nyata 4 Product Tenant lewat `ProductTenantProvisioner` (migrasi produk dijalankan),
  lalu service dijalankan memakai PDO koneksi `product_tenant`;
- RestO: total bill 76.230, 2 kitchen ticket, transisi order/kitchen, bayar kurang ditolak, bayar
  melepas meja + closed_at, transisi tidak valid ditolak;
- Bengkel: estimasi 310.800, reuse pelanggan/kendaraan, tambah item hitung ulang 388.500, alur
  draft→estimated→approved→in_progress→qc→rework→in_progress→qc→completed→invoiced→paid + histori;
- Laundry: total 74.250 (express 24.750, deposit 20.000, sisa 54.250), pickup/delivery, transisi
  tahap s/d paid (remaining 0, histori 9 baris);
- Apotek: upsert batch, guard kasir ditolak, FEFO B-EARLY lalu B-LATE, batch expired tidak tersentuh,
  log dispensing, batch mendekati expiry terdeteksi, stok kurang rollback penuh.

## Batas jujur (belum)
- Endpoint HTTP/API dan UI operasional untuk keempat aplikasi vertikal belum dibangun di host; service
  ini adalah lapisan domain backend yang siap dipakai controller/app terpisah.
- Belum ada uji dengan MySQL fisik/queue worker produksi.
