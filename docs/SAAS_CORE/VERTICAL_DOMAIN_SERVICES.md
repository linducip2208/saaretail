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

## 2026-12-19 - API operasional 4 produk vertikal (/api/v1/vertical/*)

Prefix: `/api/v1/vertical/{product}` — auth `Authorization: Bearer <token tenant>` + header
`X-Tenant-Slug` (`auth:api` + `EnsureCoreTenant`), respons sukses `{ "data": ... }`, error
`{ "message": "...", "code": "..." }`.

| Produk | Endpoint utama |
|---|---|
| `pos-resto` | `GET summary`, `GET/POST tables`, `GET/POST menu-items`, `GET/POST orders`, `POST orders/{id}/transition`, `POST orders/{id}/pay`, `POST kitchen/{ticket}/transition` |
| `pos-bengkel` | `GET summary`, `GET/POST work-orders`, `POST work-orders/{id}/items`, `POST work-orders/{id}/transition` |
| `pos-laundry` | `GET summary`, `GET/POST services`, `GET/POST orders`, `POST orders/{id}/transition`, `POST orders/{id}/pickup` |
| `pos-apotek` | `GET summary`, `GET/POST medicines`, `GET/POST batches`, `GET/POST prescriptions`, `POST prescriptions/{id}/validate`, `POST prescriptions/{id}/dispense`, `GET expiring` |

- Akses produk: entitlement/langganan aktif (`403 PRODUCT_NOT_ENTITLED`), `ProductTenant` aktif
  (`409 PRODUCT_TENANT_NOT_PROVISIONED/NOT_ACTIVE`); koneksi `product_tenant` dikembalikan ke central.
- `validate`/`dispense` memakai role user tenant (`apoteker`/`pharmacist`); role lain 422
  `PHARMACIST_REQUIRED`. Dispensing FEFO mengabaikan batch expired dan rollback bila stok kurang.
- Uji: `tests/Feature/Saas/VerticalApiTest.php` (3 test / 134 assertions) — alur penuh 4 produk,
  validasi, state machine, FEFO, guard role, entitlement 403, tanpa token 401.
- **v2.46.0:** UI operasional `/app/workspace/vertical/{product}` tersedia (`docs/SAAS_CORE/VERTICAL_WORKSPACE_UI.md`),
  memakai service pada dokumen ini. Uji browser end-to-end UI vertikal dengan MySQL produksi/HP fisik
  dan uji isolasi MySQL fisik + async queue worker produksi tetap TODO.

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
