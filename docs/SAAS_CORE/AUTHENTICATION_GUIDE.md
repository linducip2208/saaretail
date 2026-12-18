# AUTHENTICATION GUIDE

## Akun & peran
- **Identitas pusat** (`global_users`): satu email = satu manusia, dipakai lintas toko.
- **Membership** (`tenant_memberships`): menghubungkan user ke tenant dengan `role`
  (`owner`, `admin`, `manager`, `kasir`, dst) dan status `active`.
- **Admin Platform**: `saas_users` + role `superadmin` (terpisah total dari user toko).

## Login web
1. `GET /login` → form email+password.
2. `POST /login` → redirect `/lanjut` → `/app` (1 toko), `/pilih-toko` (>1 toko),
   verifikasi email, atau MFA challenge.
3. Logout `POST /logout` (membersihkan guard web + central + cookie tenant).

## Login API
`POST /api/v1/login` — lihat `API_REFERENCE.md`. Token Sanctum disimpan di DB tenant.
Cabut token: `DELETE /api/v1/tokens`; logout: `POST /api/v1/logout`.

## Registrasi tenant
`POST /daftar` (form `/daftar`): company_name, slug, owner_name, owner_email, password,
plan_slug, opsional product_slug. Email verifikasi dikirim; provisioning berjalan async.

## Keamanan
- Lockout 5 percobaan gagal / 5 menit (email+IP).
- Email verification 24 jam; reset password 60 menit (respons selalu generik).
- MFA TOTP: `/mfa/kelola` → scan/entry secret → verifikasi kode → 8 recovery code.
- `POST /mfa/keluar-semua-perangkat` mencabut token API semua tenant milik user.
- Jangan bagikan token; gunakan HTTPS.

## Troubleshooting
- `403 EMAIL_UNVERIFIED`: verifikasi email.
- `403 MFA_REQUIRED` di API: login via web untuk challenge MFA.
- `409 MULTIPLE_TENANTS`: ulangi login dengan `tenant_slug`/`X-Tenant-Slug`.
- `403 TENANT_FORBIDDEN`: email tidak punya membership aktif di tenant tersebut.
- `402 SUBSCRIPTION_INACTIVE`: langganan tenant tidak aktif; hubungi owner/admin.
