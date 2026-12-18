# WHITE-LABEL & CUSTOM DOMAIN — SAAS CORE v2.31.0

## 1. Resolusi branding

`WhiteLabelService::brandForTenant(Tenant)` memilih branding dengan urutan:
1. **Tenant branding profile** (`tenant_branding_profiles`) — hanya jika profil aktif dan
   memiliki minimal satu field branding bermakna (display_name berbeda dari nama company,
   logo/favicon, warna, email, footer, invoice prefix, custom domain, atau hide branding).
2. **Reseller branding** (`resellers`) — jika tenant terhubung ke reseller aktif dengan
   `white_label_enabled=true`.
3. **Default SAAS CORE** — brand_name memakai nama company.

`brandForReseller(Reseller)` mengembalikan field lengkap: brand_name, tagline, description,
logo_url, favicon_url, login_background_url, primary_color, secondary_color, accent_color,
theme JSON, email_from_name/address, email_footer, invoice_prefix, support_email,
support_phone, website_url, custom_domain, hide_platform_branding.

## 2. Admin reseller

`/saas/resellers` (permission `resellers.manage`):
- CRUD field branding lengkap di atas + kode referral, komisi, user login, aktif.
- Custom domain tervalidasi format domain; saat domain diisi/diganti, token
  `saas-verify-<random>` dibuat dan status verifikasi di-reset.
- Tombol **Verifikasi Domain** memeriksa TXT record domain:
  `saas-verify=<token>` (atau `<token>`).
- Audit log: `reseller.created/updated`, `reseller.domain_verify`.

## 3. Company workspace (tenant branding)

`/app/workspace` bagian **White-Label & Custom Domain** (owner/admin/manager):
- Field: display_name, logo_url, favicon_url, primary_color, secondary_color, accent_color,
  email_from_name, email_from_address, email_footer, invoice_prefix, custom_domain,
  hide_platform_branding, active.
- Custom domain menghasilkan token verifikasi; tombol **Verifikasi Domain** memeriksa TXT.
- Audit log: `company.branding_updated`, `company.domain_verify`.
- Isolasi: profil selalu di-scope ke tenant aktif; resource company lain tidak dapat diubah.

## 4. Verifikasi domain

- `DomainVerificationResolver` (interface) → default `DnsDomainVerificationResolver`
  memakai `dns_get_record($domain, DNS_TXT)`. Dapat di-bind fake di test.
- Endpoint fallback HTTP: `GET /.well-known/saas-domain-verification/{token}` mengembalikan
  `text/plain` berisi `saas-verify=<token>` selama token cocok dengan profil/reseller.
- Domain dianggap terverifikasi hanya setelah TXT cocok (`custom_domain_verified_at` /
  `domain_verified_at` terisi).

## 5. API publik branding

- `GET /api/core/v1/branding/{code}` — branding reseller aktif by kode referral.
- `GET /api/core/v1/branding/domain/{domain}` — branding tenant/reseller hanya jika domain
  terverifikasi (404 bila belum).
- `GET /api/core/v1/branding/resolve?tenant={slug}` — branding aktif untuk tenant aktif
  (company profile > reseller > default).

## 6. Penerapan ke dokumen

- Invoice PDF (`saas.invoice-pdf`): logo, nama brand, tagline, warna utama, invoice prefix,
  email footer; teks "Dikelola dengan SAAS CORE" dihilangkan bila `hide_platform_branding`.
- Report PDF (`reports.pdf`): logo, nama brand, tagline, warna header, footer brand.
- Report Center PDF company memakai `brandForTenant()` otomatis.
- Email notifikasi (`NotificationService::deliver`): `from` address/name brand bila diatur,
  footer email brand ditambahkan; baris "Dikirim oleh <brand>" muncul bila
  `hide_platform_branding=false`.

## 7. Bukti test

`WhiteLabelPlatformTest` (2 test / 49 assertion):
- CRUD reseller white-label, token, verifikasi TXT gagal/sukses, branding publik by code &
  domain, well-known endpoint, domain invalid ditolak, ganti domain reset verifikasi.
- Fallback reseller → override tenant, cross-company isolation, non-manager 403, verifikasi
  domain tenant, branding di invoice PDF & report PDF, route PDF menghasilkan `%PDF`.
