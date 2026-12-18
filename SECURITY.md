# Security Policy — SAAS CORE Monorepo

- Laporkan telah keamanan secara privat ke pemilik repository; jangan publikasi detail
  eksploit sebelum perbaikan tersedia.
- Jangan commit `.env`, password, API key, kredensial database, token, atau dump data pelanggan.
- Prinsip: least privilege DB per tenant/product; tenant/branch context ditentukan server;
  validasi otorisasi di backend; prepared statement; escape output; CSRF; rate limit;
  webhook signature + idempotency; audit trail append-only; enkripsi kredensial DB.
- Sebelum rilis: dependency audit, secret scan, isolation/negative security tests, pentest
  eksternal, review backup/restore, review permission matrix.
- Detail rancangan keamanan: `MASTER_SAAS_CORE_MONOREPO_BLUEPRINT.md` bagian 10, 11, 15, 28, 29.
