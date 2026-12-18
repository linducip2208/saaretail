# SYSTEM CONTEXT — SAAS CORE v2.32.0

## Aktor

- **Admin Platform** (`auth:saas` + role/permission): mengelola Product Registry, tenant,
  product tenant, plan/billing, lisensi, reseller, CMS, laporan platform, audit.
- **Company Owner/Admin/Manager** (`auth` tenant + `tenant_memberships`): profil perusahaan,
  cabang, produk/entitlement, product tenant, API key/webhook, white-label, laporan company,
  support.
- **Company Staff** (kasir/operator/mekanik/dll): akses terbatas outlet yang ditugaskan;
  laporan keuangan hanya outlet yang accessible (backend filter) dan role manajerial.
- **Aplikasi POS** (Retail/RestO/Bengkel/Laundry/Apotek): memanggil API Core dengan token
  user + `X-Tenant-Slug`/`X-Product` atau API key company, mengirim event POS bertanda tangan.
- **Reseller** (`auth:saas` role reseller): branding white-label, referral/komisi.

## Batas sistem

- Central DB: platform metadata + event/ledger konsolidasi + CMS/white-label + audit.
- Product Tenant DB: data operasional produk (outlet, user, produk, transaksi, stok, dll).
- Aplikasi POS eksternal berada di repo masing-masing; di host ini hanya POS Retail legacy
  yang berjalan sebagai tenant DB company + blueprint/kontrak untuk 4 produk lain.

## Integrasi

- API Core v1 authenticated (`/api/core/v1/*`) dan API key integration (`/integration/context`).
- Event Bus `POST /api/core/v1/events` → inbox → financial ledger → outbox webhook company.
- Payment webhook `/api/v1/webhooks/saas/{provider}` dengan adapter HMAC/Midtrans.
- Report Center `/saas/reports*` (platform) dan `/app/workspace/reports*` (company) dengan
  HTML/PDF/XLSX/CSV/print, branding white-label.
- CMS publik `/api/core/v1/cms/*` + branding publik `/api/core/v1/branding/*`.
