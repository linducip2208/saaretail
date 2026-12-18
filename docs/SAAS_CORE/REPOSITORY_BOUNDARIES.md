# REPOSITORY BOUNDARIES — SAAS CORE ECOSYSTEM

Audit 2026-12-19. Host: `D:\project laravel\saasreatail`, remote `origin`
`https://github.com/linducip2208/saaretail.git`, branch `main`.

| Repository | Peran | Akses / bukti | Status integrasi |
|---|---|---|---|
| `linducip2208/saaretail` | Host SAAS CORE + POS Retail legacy | clone lokal, branch `main`, suite host lulus | Production-ready host (dengan blocker eksternal) |
| `linducip2208/posretail` | Aplikasi POS Retail kanonik | public; audit GitHub sebelumnya 66/100 WARNING; belum di-mount di host | Legacy host aktif; audit ulang repo belum |
| `linducip2208/posresto` | POS RestO | public; audit GitHub 66/100 WARNING; migration bundle belum di-mount | BLOCKED |
| `linducip2208/bengkel` | POS Bengkel | public; audit GitHub 69/100 WARNING | BLOCKED |
| `linducip2208/laundrypro` | POS Laundry | private/404 — NOT AUDITED | BLOCKED |
| `linducip2208/apotik` | POS Apotek | public; audit GitHub 66/100 WARNING | BLOCKED |
| 6 aplikasi rencana (`goerp`, `multivendor`, `topup`, `hospital`, `message`, `jodohku`) | Rencana | hanya entri draft di registry | Tidak diklaim integrated |

Aturan boundary:
- Jangan menggabungkan kode aplikasi POS eksternal ke repo host; integrasi lewat kontrak
  API Core v1, event bus, dan migration bundle per produk.
- POS Retail legacy memakai DB company (`retail_tenant_*`) dengan flag
  `legacy_shared_company_db`; produk baru wajib DB terisolasi `pt_*`.
- Tidak ada file credential/secret yang di-commit; `.env` lokal tidak dilacak git.
- Branch kerja `main`, tanpa force push; commit atomik + regression test sebelum push.
