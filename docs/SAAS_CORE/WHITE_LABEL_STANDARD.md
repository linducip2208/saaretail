# WHITE-LABEL STANDARD — SAAS CORE v2.32.0

Implementasi: `WhiteLabelService`, `Reseller`, `TenantBrandingProfile`, `DomainVerificationResolver`
(`DnsDomainVerificationResolver`), UI `/saas/resellers` & `/app/workspace`, API publik branding.

## Resolusi branding

`brandForTenant()`: tenant branding profile (jika aktif dan punya field bermakna) → reseller
branding aktif (`white_label_enabled`) → default SAAS CORE + nama company.

Field: brand_name, tagline, description, logo_url, favicon_url, login_background_url,
primary_color, secondary_color, accent_color, theme JSON, email_from_name, email_from_address,
email_footer, invoice_prefix, support_email, support_phone, website_url, custom_domain,
hide_platform_branding.

## Penerapan nyata

- Invoice PDF: logo, brand, tagline, warna, prefix nomor, footer; "Dikelola dengan SAAS CORE"
  hilang bila `hide_platform_branding`.
- Report PDF & company PDF: logo, brand, tagline, warna header, footer brand.
- Email notifikasi (`NotificationService`): `from` address/name brand, footer email, baris
  "Dikirim oleh <brand>" bila tidak hide.
- API publik: `GET /api/core/v1/branding/{code}`, `/branding/domain/{domain}`,
  `/branding/resolve?tenant=slug`.

## Custom domain

- Reseller/tenant menyimpan `custom_domain`; sistem membuat token
  `saas-verify-<random>`; status verifikasi di-reset saat domain berubah.
- Verifikasi DNS TXT `saas-verify=<token>` via resolver injectable (default
  `dns_get_record`); domain belum verified tidak di-resolve oleh API branding domain.
- Endpoint fallback `GET /.well-known/saas-domain-verification/{token}` → `text/plain`
  `saas-verify=<token>`.
- Isolasi: profil tenant di-scope tenant aktif; non-manager 403; validasi format domain.

## Bukti test

`WhiteLabelPlatformTest` (2 test): CRUD reseller lengkap, token & verifikasi TXT gagal/sukses,
domain invalid ditolak, ganti domain reset, public branding code/domain/resolve, well-known,
fallback reseller → override tenant, cross-company isolation, non-manager 403, branding di
invoice PDF & report PDF, route PDF `%PDF`. `EventReportingTest` CSS/XLSX/CSV report.

## Gap / BLOCKED

- Halaman login publik & CSS runtime aplikasi produk belum memakai branding dinamis;
  custom domain belum di-wire sebagai resolver host untuk halaman aplikasi (baru API +
  verifikasi + dokumen).
- Email template HTML kaya belum; saat ini raw text + footer/from.
