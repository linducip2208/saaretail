# UI Operasional Vertikal di Panel Tenant

Tanggal: 2026-12-19 — v2.46.0

## Route
Prefix: `/app/workspace/vertical/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}` (middleware `auth` web,
sesi tenant existing + `EnsureTenantSession`). Link **Buka Operasional** muncul di `/app/workspace`
pada tabel Product Tenant bila status `active`.

Controller `TenantVerticalController`:
- Resolusi tenant dari `TenantContext`/request, cek entitlement produk (`403`), cek `ProductTenant`
  berstatus `active` (`409` bila belum/tidak aktif).
- Setiap operasi mengaktifkan database Product Tenant terisolasi via `ProductTenantDatabaseManager`,
  memanggil service domain `PosCore\Vertical\*`, lalu mengembalikan koneksi di `finally`.
- Error validasi/domain tampil sebagai flash error; sukses sebagai flash success.

## Fitur per produk
| Produk | Layar & aksi |
|---|---|
| POS RestO | Tambah meja, tambah menu (kategori auto), buat order (pilih meja/menu/qty/tamu; harga diambil dari DB), daftar order + transisi status + bayar (validasi nominal), Kitchen Display + transisi tiket, status meja, daftar menu |
| POS Bengkel | Work order baru (pelanggan/telepon/plat/merek + jasa + sparepart opsional), tambah item, daftar work order + estimasi + transisi status |
| POS Laundry | Tambah layanan, order laundry (layanan/qty/express/deposit/pickup-delivery/alamat; harga dari DB), jadwal pickup/delivery, daftar order + transisi tahap, daftar layanan & jadwal |
| POS Apotek | Tambah obat, tambah batch/expiry, resep baru (harga dari DB), validasi farmasis (role `apoteker`/`pharmacist`), dispensing FEFO, daftar batch/obat, peringatan kedaluwarsa ≤30 hari |

## Bukti otomatis
`tests/Feature/Saas/VerticalWorkspaceUiTest.php` (4 test / 178 assertions):
- RestO: meja/menu/order via HTTP web, total 57.750 (service+tax), kitchen ticket, transisi hingga
  served, bayar kurang ditolak, bayar cukup melunasi + meja available.
- Bengkel: work order 310.800 + tambah item 388.500, transisi sampai completed, transisi tidak valid
  ditolak, data pelanggan/kendaraan tampil.
- Laundry: order kiloan express 36.750 + deposit, pickup/delivery, transisi sampai paid (remaining 0).
- Apotek (user role apoteker): obat + 3 batch, resep, validasi, dispensing FEFO (B-EARLY lalu B-LATE),
  batch expired tidak tersentuh, log dispensing 2.

## Batas jujur (belum)
- Uji browser end-to-end UI vertikal dengan login nyata pada MySQL produksi/HP fisik belum dijalankan;
  test HTTP feature memakai SQLite testing.
- Uji isolasi MySQL fisik + async queue worker produksi tetap TODO.
