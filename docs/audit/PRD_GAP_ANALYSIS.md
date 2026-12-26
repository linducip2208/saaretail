# PRD Gap Analysis — audit 2026-12-06 (v2.23.0)

> **Pembaruan v2.59.0 (2026-12-26):** tabel di bawah adalah jejak audit historis v2.23.0.
> Sejak itu: **3.5.3 Harga per outlet (override) SELESAI** di v2.56.0 (`product_outlet_prices`,
> `ProductPriceResolver`, checkout server-side, UI `/app/product-pricing`, API POS, `ProductOutletPriceTest`).
> Email struk & aging AP juga sudah selesai (v2.24.0). Sisa yang masih terbuka: approval transfer
> (3.5.2), batch-FEFO khusus kasir retail (3.2.6), barcode label fisik (3.4.1), segmentasi
> dormant/churned (3.3.1), dan sisi Flutter/HP fisik.

Metode: baca `docs/PRD.md` Fitur Inti per baris, verifikasi di kode + tes.
Legenda: ✅ ada & teruji · 🟡 sebagian · ❌ belum ada (dengan rencana).

## Dikerjakan sesi ini (tutup gap)

| PRD | Status | Bukti |
|---|---|---|
| 3.1.2 Catatan per item | ✅ | `order_items.notes` (migrasi 2026_12_06_000001) + API/web/sync-batch/split/struk + `RetailPrdGapTest` 4/5 tes |
| 3.2.1 Gambar per varian | ✅ | `product_variants.image` (migrasi 2026_12_06_000002) + form Tillora + API read + tes |

## Sudah ada (terverifikasi, tanpa perubahan)

Split payment, hold/recall, offline sync-batch, idempotency, server-pricing,
lockForUpdate, opname, transfer draft→sent→received, retur supplier,
hutang + reminder jatuh tempo, auto-PO, expiry alert + FEFO console,
member tier/poin/reward, wholesale pricing, dashboard konsolidasi,
RBAC + custom role + audit log, export PDF (dompdf) + XLSX (SimpleXlsxService),
WA receipt (`WhatsAppService::sendReceipt`), PO approval threshold
(`ApprovalService`), barcode lookup, shift open/close.

## Gap tersisa (jujur, dengan alasan)

| PRD | Status | Alasan / rencana |
|---|---|---|
| 3.1.5 Email struk | ✅ v2.24.0 (`email-receipt`, PDF template = cetak thermal) | WA sudah ada |
| 3.4.4 Laporan aging AP 0-30/31-60/... | ✅ v2.24.0 (`supplier-payables/aging`, ter-scope outlet) | reminder + payable ter-track |
| 3.5.2 Approval transfer (request→approved) | 🟡 draft→sent→received berjalan | Alur ritel menyederhanakan approval; bila enterprise butuh, tambah status `approved` + guard (backend-only, estimasi kecil) |
| 3.5.3 Harga per outlet (override) | ✅ v2.56.0 | `product_outlet_prices` + `ProductPriceResolver` + checkout/API POS + UI `/app/product-pricing`; test `ProductOutletPriceTest` |
| 3.2.6 Batch-FEFO di kasir | 🟡 alert per-produk ada | Batch tracking per lot butuh skema baru; exipry per-produk menutup kasus ritel umum |
| 3.4.1 Generate barcode label | ❌ | Cetak label = domain printer fisik (Flutter); backend sudah sediakan nilai barcode |
| 3.3.1 Segmentasi dormant/churned | 🟡 `total_spent` + riwayat ada | Kueri segmentasi belum sebagai fitur; data mentah cukup |
| 3.1.1/3.1.5/3.1.7 sisi Flutter (scan kamera, cetak BLE, sync device, kategori shortcut) | ⏳ repo terpisah | Backend kontraktif siap (`/products/barcode`, sync-batch, held-carts); butuh HP fisik + repo `posretailflutter` |

Tidak ada gap yang disembunyikan sebagai selesai. Item ❌/🟡 di atas
adalah backlog jujur Fase 2 lanjutan (butuh Flutter atau keputusan produk).
