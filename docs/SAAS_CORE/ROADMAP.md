# ROADMAP — SAAS CORE

## Selesai (v2.25.0 / sesi ini)

- Product Registry + versioning + lifecycle produk.
- Entitlement produk per tenant + limit `max_products` per plan.
- Mapping cabang → produk (`outlet_products`).
- License produk + device limit + signed short-lived token.
- Tenant lifecycle state machine + archive/deletion request.
- Tenant Dashboard `/app/workspace`.
- API Core v1 `/api/core/v1/*` dengan validasi membership, cabang, entitlement.
- Hardening header tenant di web + gating produk retail.
- Dokumentasi `docs/SAAS_CORE/*` + test suite Core Platform.

## Jangka pendek (P1)

1. Rekonsiliasi bank & laporan pajak/keuangan detail.
2. Verifikasi restore MySQL produksi berkala otomatis.
3. Integrasi repo POS Resto terhadap kontrak API Core (auth, context, entitlement, license, audit).
4. Katalog marketplace publik mandiri + multi-tier komisi reseller.
5. Browser QA visual halaman SaaS baru + uji beban konkuren multi-tenant.

## Jangka menengah (P2)

6. Adapter push/WA produksi + notifikasi event tambahan.
7. Blog/FAQ/testimonial/promotion admin terpadu di `/saas/cms`.
8. Analitik tenant lanjutan (API usage per endpoint, storage trend).
9. Session management web per perangkat + login history UI untuk user tenant.
10. API key/webhook tenant (settings integrasi).
11. White-label domain kustom opsional + email branding penuh.

## Jangka panjang (P3)

12. Multi-region / HA central DB, read replica, object storage untuk backup off-site.
13. Observability: metrics, tracing, alerting infra.
14. Chaos test failover DB.
15. OAuth2/OIDC eksternal (SSO enterprise).
