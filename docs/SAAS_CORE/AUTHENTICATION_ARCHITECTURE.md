# AUTHENTICATION ARCHITECTURE — SAAS CORE

## 1. Guard & identitas

| Guard | Model | Penyimpanan | Dipakai |
|---|---|---|---|
| `central` | `GlobalUser` | central `global_users` | identitas pusat, MFA, verifikasi, reset password |
| `web` | `User` | DB tenant | sesi operasional POS Retail |
| `api` (Sanctum) | `User` | token di DB tenant | API mobile/Flutter & API Core |
| `saas` | `SaasUser` | central `saas_users` | panel Admin Platform `/saas` |
| `customer` | `Customer` | DB tenant | portal pelanggan |

Satu manusia = satu `global_users`; akses ke banyak toko lewat `tenant_memberships`
(`role`, `active`, `accepted_at`).

## 2. Registrasi & verifikasi

- `/daftar` membuat/memakai ulang `global_users` (email sama wajib password cocok), tenant
  `pending`, membership owner, langganan trial, lalu provisioning async.
- Email verifikasi: tautan bertanda tangan 24 jam (`/verifikasi-email/{id}/{hash}`),
  throttle kirim ulang 6/menit.
- Undangan anggota: owner/manager membuat `tenant_invitations` (token acak di-hash SHA256,
  berlaku 7 hari); penerima membuat password atau login bila sudah punya identitas pusat.

## 3. Login web (satu domain)

1. `POST /login` (throttle 10/menit) → `CentralAuthService::authenticate`.
2. Lockout 5 kegagalan / 5 menit per email+IP (`cache`).
3. Password diverifikasi ke `global_users`; akun tenant lama dimigrasi-malas bila cocok.
4. Akun nonaktif/suspended → pesan generik.
5. Belum verifikasi → halaman notice; MFA aktif → challenge TOTP/recovery.
6. `/lanjut` → 0 membership (legacy single-DB) / 1 membership auto-enter / >1 picker.
7. `enterTenant`: cek tenant `active`, langganan aktif, user tenant aktif; login guard `web`;
   set `session.tenant_id`, regenerate session, set cookie `tenant_slug` httpOnly (1 tahun).

## 4. Otorisasi request

- Web: `EnsureTenantSession` memvalidasi tenant `active` + membership aktif + langganan aktif
  + entitlement produk `pos-retail`; gagal → bersihkan sesi + redirect `/pilih-toko`/`/login`.
- API retail: token Sanctum di DB tenant hasil switch `ResolveTenant`; membership tervalidasi
  saat login & `EnsureCoreTenant` untuk API Core.
- Admin: `EnsureSaasAdmin` mewajibkan guard `saas` + `active` + role `superadmin`.
- Tenant Dashboard `/app/workspace`: mutasi hanya owner/admin/manager.

## 5. MFA, sesi, token

- TOTP RFC 6238 (`App\Support\Totp`), 8 recovery code sekali pakai (hash), kelola di `/mfa/kelola`.
- Logout membersihkan guard `web` + `central`, invalidasi sesi, hapus cookie `tenant_slug`.
- `POST /mfa/keluar-semua-perangkat` mencabut seluruh token API lintas tenant milik user.
- `DELETE /api/v1/tokens` mencabut semua token user; `GET /api/v1/tokens` daftar sesi API.
- Sanctum token abilities & expiration mengikuti `config/sanctum.php`.

## 6. Kontrak mobile (Flutter)

- Login: `POST /api/v1/login` → `{token,user}` (1 tenant) atau `409 MULTIPLE_TENANTS`.
- Pilih toko: ulangi login dengan header `X-Tenant-Slug` (divalidasi membership).
- Semua request terautentikasi: `Authorization: Bearer <token>` + `X-Tenant-Slug` untuk multi-tenant.
- API Core: tambahan `X-Product`, `X-Branch-Id` opsional; lihat `API_REFERENCE.md`.

## 7. Yang belum diimplementasikan

- Daftar sesi perangkat web tersimpan (device/session tracking per baris) — baru audit login.
- OAuth2/OIDC eksternal (Google/Microsoft SSO) — belum; login kredensial pusat + MFA sudah ada.
