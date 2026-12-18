# ADMIN RBAC & MFA GUIDE

## Role & permission
Seeder `SaasSeeder` membuat role + permission (`saas_role_permissions`):

| Role | Permission utama |
|---|---|
| superadmin | `*` (semua, tetap) |
| administrator | semua permission operasional |
| finance | billing.view/manage, plans.view, audit.view, tenants.view |
| support | support.manage, tenants.view, audit.view |
| sales | resellers.manage, plans.view, tenants.view, billing.view |
| technical_ops | products.manage, servers.manage, plans.manage, tenants.manage, monitoring.view |
| auditor | audit.view, billing.view, tenants.view, monitoring.view |
| reseller | reseller.view (dashboard `/reseller`) |
| customer | tanpa akses panel admin |

Middleware `saas.can:{permission}` (`EnsureSaasPermission`) memeriksa
`SaasUser::hasPermission()`; superadmin selalu lolos. Permission dapat diubah di
`/saas/staff` (role selain superadmin).

## Manajemen staf (`/saas/staff`, permission `staff.manage`)
- Tambah staf: nama, email, password (min 8), role, aktif.
- Ubah staf: nama, role, status aktif, reset password opsional.
- Tidak bisa menonaktifkan akun sendiri.

## MFA Admin Platform
- `/saas/keamanan`: aktifkan TOTP (secret + otpauth URI) dengan kode authenticator;
  menghasilkan 8 recovery code sekali pakai (hash).
- Login: setelah password benar, jika MFA aktif diarahkan ke `/saas/mfa` untuk kode
  TOTP/recovery sebelum sesi admin aktif.
- Nonaktifkan MFA membutuhkan password saat ini.
- Lockout login admin: 5 gagal / 5 menit per email+IP.
- Riwayat login/logout/gagal/MFA tercatat di `login_histories` dan tampil di `/saas/keamanan`.

## Test
`CommercialOpsTest::test_staff_roles_permissions_and_login_history`,
`test_saas_admin_mfa_enable_challenge_and_verify`.
