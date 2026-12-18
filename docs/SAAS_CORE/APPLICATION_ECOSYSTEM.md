# 05 — APPLICATION ECOSYSTEM

## Dua lapis ekosistem

1. **SAAS CORE (platform induk)** — repo `saaretail` host:
   Company, Product Registry, Product Tenant & DB, Subscription/License/Billing/Payment,
   RBAC/MFA, API Core, Event Bus, Financial Reporting/Report Center, CMS, White-label, Audit.
2. **Aplikasi POS mandiri** — domain bisnis + database operasional masing-masing:
   - POS Retail (`posretail`)
   - POS RestO (`posresto`)
   - POS Bengkel (`bengkel`)
   - POS Laundry (`laundrypro` private)
   - POS Apotek (`apotik`)

## Relasi Company–Product

Satu Company dapat berlangganan banyak produk. Setiap `(company, product)` adalah Product
Tenant dengan DB sendiri (`product_tenants`). Branch/outlet berada di dalam DB Product
Tenant; warehouse/work area berada di bawah branch; stock balance per branch/warehouse.

## Kontrak antar aplikasi

- Shared identity: GlobalUser + TenantMembership; tenant user disinkronkan ke DB tenant.
- Produk memvalidasi license/entitlement via API Core.
- Event domain POS dikirim ke Event Bus untuk laporan konsolidasi + webhook company.
- Laporan operasional dihitung di aplikasi/DB produk masing-masing; SAAS CORE hanya
  mengonsolidasikan event (financial_entries) dengan dimensi product/outlet/currency dan
  status completeness.

## Status implementasi per aplikasi (jujur)

| Produk | Repository | Di host ini | Provisioning nyata |
|---|---|---|---|
| POS Retail | posretail | Aplikasi legacy berjalan + engine inventory/ledger/warehouse + Product Tenant legacy | aktif (shared company DB) |
| POS RestO | posresto | Blueprint, event contract, adapter registry, isolasi media | BLOCKED (bundle belum di-mount) |
| POS Bengkel | bengkel | Blueprint, event contract, adapter registry, isolasi media | BLOCKED |
| POS Laundry | laundrypro | Blueprint, event contract, adapter registry, isolasi media | BLOCKED (repo private) |
| POS Apotek | apotik | Blueprint, event contract, adapter registry, isolasi media | BLOCKED |

Tidak ada klaim aplikasi eksternal sudah terintegrasi penuh tanpa bukti repo & test e2e.
