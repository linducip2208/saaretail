# 34 — TECHNICAL DECISION RECORDS (ADR)

Format: ID · Title · Context · Decision · Alternatives · Consequences/Security/Migration ·
Status · Date.

**ADR-001 Central SAAS CORE** — Context: banyak aplikasi POS perlu identitas/billing/
integrity bersama. Decision: SAAS CORE sebagai platform induk modular monolith Laravel 13;
aplikasi POS tetap mandiri. Alternatives: tiap aplikasi punya auth/billing sendiri (duplikasi,
tidak konsisten). Consequences: single source identity/entitlement/event/report; coupling
kontrak API harus dijaga. Status: Accepted (2026-12-18).

**ADR-002 One Company Multiple Products** — Decision: satu Company dapat berlangganan banyak
produk; registry extensible + entitlement per company/product + `outlet_products` mapping.
Alternatives: satu company satu produk. Consequences: butuh Product Tenant & isolasi bertingkat.

**ADR-003 One Product Tenant One Operational Database** — Decision: setiap `(company, product)`
= Product Tenant dengan DB operasional sendiri (`pt_*`); legacy POS Retail memakai DB company
existing dengan flag. Alternatives: satu DB bersama dengan `tenant_id/product_id` (risiko
kebocoran, migrasi bercampur, backup sulit). Consequences: provisioning/connection manager
per product tenant, biaya operasional lebih tinggi, isolasi & cleanup lebih kuat.

**ADR-004 Branch Isolation Within Product Database** — Decision: cabang (`outlets`) berada di
DB Product Tenant, ID immutable, alamat atribut, akses via `user_outlet`/`X-Branch-Id`;
tidak membuat DB per cabang secara default. Alternatives: DB per cabang (mahal, kompleks);
alamat sebagai identifier (tidak aman). Consequences: perlu filter backend + snapshot alamat.

**ADR-005 Independent Branch Stock** — Decision: saldo stok per branch/warehouse di
`stock_balances`, semua perubahan lewat `stock_movements` ledger; `products.current_stock`
ringkasan kompatibel. Alternatives: satu stok global per produk (salah untuk multi-cabang).
Consequences: transfer & opname wajib ledger; cegah stok negatif; laporan per cabang.

**ADR-006 Central Warehouse Support** — Decision: dukung mode central warehouse dengan gudang
pusat (warehouse/work_area/storage) dan transfer workflow `draft→requested→approved→
in_transit→received→completed` + pembatalan sebelum kirim; saldo pusat & cabang terpisah.
Alternatives: hanya independent stock (tidak cukup untuk distribusi). Consequences: butuh
dokumen transfer, ledger transfer_out/in, rekonsiliasi selisih.

**ADR-007 Product-Specific Inventory Domains** — Decision: prinsip inventory sama tetapi
implementasi domain berbeda (Retail SKU/varian; RestO ingredient/recipe/waste; Bengkel spare
part/work order; Laundry material konsumsi; Apotek batch/expiry/FEFO). Alternatives: paksa
satu struktur identik (tidak sesuai industri). Consequences: adapter/blueprint per produk;
produk eksternal menunggu repo di-mount.

**ADR-008 Centralized Reporting With Authorization** — Decision: laporan bisnis dari
`financial_entries` event; laporan platform dari tabel central; satu `ReportCenterService`
untuk HTML/PDF/XLSX/CSV/print; backend filter company + `allowedOutletIds`; tidak campur
omzet POS dengan pendapatan subscription. Alternatives: query langsung DB operasional tiap
produk (sulit isolasi/performa). Consequences: butuh event lengkap + status completeness.

**ADR-009 API-Based Product Integration** — Decision: integrasi produk via API Core v1
(token user + tenant/product/branch header, API key server-to-server) + event bertanda tangan
+ webhook; tidak ada akses langsung lintas DB. Alternatives: shared DB/remote DB user.
Consequences: kontrak/versioning/test integrasi wajib per repo.

**ADR-010 Tenant-Aware Cache, Queue, Storage** — Decision: key cache memuat scope; job bawa
ID tenant/product & restore context; file `TenantFiles` (`pt/`/`t/`) + guard model; lock
provisioning. Alternatives: path/key global (bocor). Consequences: audit semua cache/job baru.

**ADR-011 Immutable Company/Product/Branch Identity** — Decision: UUID/ID stabil untuk
company/product/product tenant/branch; alamat/identitas atribut dapat berubah tetapi dokumen
historis menyimpan snapshot (`LocationSnapshotService`). Alternatives: alamat/nama sebagai
kunci (riwayat rusak). Consequences: migrasi snapshot pada dokumen produk eksternal.

**ADR-012 Product-Specific User Permissions** — Decision: role platform terpisah dari role
tenant industri; `TenantRbacService` menyediakan 11 template role industri dengan mapping
permission tenant, auto-seed provisioning; role aplikasi eksternal dapat menambah permission
sendiri tanpa memaksa role yang sama ke semua produk. Alternatives: satu set role untuk semua
aplikasi (tidak sesuai mekanik/apoteker/operator laundry). Consequences: mapping endpoint app
eksternal menunggu repo; uji least privilege wajib.
