# 32 — IMPLEMENTATION ROADMAP

## Sudah selesai (host)

1. Fondasi platform: identity, tenant lifecycle/provisioning, RBAC/MFA, product registry +
   entitlement + license, subscription/billing/payment adapter, notification, support,
   reseller, CMS, backup, monitoring.
2. Product Tenant terisolasi + adapter + event bus + consolidated reporting + Report Center
   + company profile + branch/location + warehouses + inventory ledger/transfer engine +
   white-label runtime/custom domain + RBAC industri + API Core lanjutan.
3. Dokumentasi arsitektur 36 dokumen + ADR + audit konsistensi.

## Roadmap lanjutan (prioritas)

| Prioritas | Pekerjaan | Ketergantungan | Status |
|---|---|---|---|
| P0 | Mount migration bundle RestO/Bengkel/Laundry/Apotek; provisioning e2e; adapter test | repo eksternal/akses | BLOCKED |
| P0 | Audit ulang `posretail`, verifikasi `ciptacms`, akses `laundrypro` | GitHub token/clone | BLOCKED |
| P1 | Implementasi fitur domain tiap POS di repo masing-masing dengan kontrak API/event + isolasi media/DB | repo eksternal | BLOCKED |
| P1 | Browser QA 3 viewport halaman baru (Product Tenant, Report Center, Blueprint, CMS, White-Label, RBAC, Warehouse) | Chrome lokal + server QA | BELUM |
| P1 | Load test konkuren + APM + optimasi query laporan | staging | BLOCKED |
| P1 | Restore MySQL produksi/staging + off-site backup + uji DR | MySQL/off-site | BLOCKED |
| P2 | Export async dataset besar, rekonsiliasi bank, kurs multi-currency, laporan pajak detail | desain + data | BELUM |
| P2 | Template email HTML kaya + routing custom domain aplikasi eksternal | app repo | BELUM |
| P2 | Pentest eksternal + dependency vulnerability scan | lingkungan/alat | BLOCKED |
| P2 | Pemetaan role industri ke endpoint aplikasi produk eksternal | app repo | BLOCKED |

## Definition of done

Seluruh fitur internal host tercakup test + isolasi + dokumen; aplikasi eksternal hanya
ditandai integrated setelah provisioning e2e, test repo, dan isolasi lulus. Target akhir
100/100 di `FEATURE_SCORING_100.md`; tidak ada klaim tanpa bukti.
