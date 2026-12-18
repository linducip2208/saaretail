# LEGACY FEATURE PARITY MATRIX — READ-ONLY AUDIT

Tanggal: 2026-12-19. Sumber referensi lokal (tidak diubah/di-merge): `pos-retail`,
`posresto`, `bengkel`, `laundrypro`, `posapotek` di `D:\project laravel\`.

| Area | Legacy evidence (read-only) | Klasifikasi fitur baru | Status |
|---|---|---|---|
| POS Retail catalog, stock, purchasing, sales, shift, reports | `pos-retail`: 72 migrasi, 78 test, 471 route def | REQUIRED + IMPROVED (FEFO ledger, branch isolation, double-entry) | IN PROGRESS (shared ledger/sales selesai) |
| POS Resto menu, tables, KDS, recipe, split bill | `posresto`: 97 migrasi, 118 test, 580 route def | REQUIRED (state machine+split bill selesai di shared core) | IN PROGRESS |
| POS Bengkel work order, vehicle, mechanic, estimate | `bengkel`: 153 migrasi, 117 test, 418 route def | REQUIRED (workflow+estimate selesai di shared core) | IN PROGRESS |
| POS Laundry intake, weight/unit pricing, workflow, deposit | `laundrypro`: 29 migrasi, 27 test, 273 route def | REQUIRED (workflow+pricing/deposit selesai di shared core) | IN PROGRESS |
| POS Apotek medicine/batch/FEFO/prescription | `posapotek`: 80 migrasi, 40 test, 349 route def | REQUIRED (FEFO batch+prescription pharmacist guard selesai) | IN PROGRESS |
| Accounting & financial statements | legacy apps punya modul laporan/akuntansi masing-masing | IMPROVED → shared `packages/accounting` double-entry | IN PROGRESS (journal+reversal+trial balance selesai) |
| Reporting & printing | legacy reports/printout per app | REQUIRED → shared `packages/reporting` + document engine | NOT STARTED (kontrak awal) |
| CMS & white-label | legacy CMS/white-label per app/site | REQUIRED → SaaS Core CMS + tenant CMS | NOT STARTED |
| Settings, multi-branch, users/RBAC | legacy roles/permissions per app | REQUIRED + IMPROVED (central SSO + branch scope) | IN PROGRESS (shared matrix/claims) |
| AI/analytics/reseller/support/add-on | sebagian belum ada/sederhana di legacy | IMPROVED/WOW roadmap | NOT STARTED |
| Legacy DB/data | SQLite/MySQL lama masing-masing | REPLACED — DB baru per company×product; legacy read-only | NOT STARTED |

Catatan: audit ini inventaris tingkat modul berdasarkan struktur repo/test/migrasi lokal;
audit fitur baris-per-baris semua repo legacy tetap perlu dilengkapi sebelum final acceptance.
Tidak ada kode/database legacy yang disalin ke aplikasi baru.
