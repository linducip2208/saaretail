---
title: Staf, RBAC & Keamanan Admin
description: Kelola staf platform, matriks role-permission, MFA TOTP, kode pemulihan, riwayat login, dan permission khusus seperti cms.assets di /saas/staff, /saas/rbac, /saas/keamanan.
order: 7
updated: 2026-12-20
---

Keamanan panel `/saas` berlapis: autentikasi admin terpisah (`auth:saas`), permission granular, MFA, dan audit log.

[shot:saas-staff|Halaman Staf & Role: tambah staf, ubah role/status, dan atur permission per role|/saas/staff]

## Staf Admin (`/saas/staff`)

- Tambah staf baru: nama, email, password (minimal 8 karakter), role.
- Ubah role, aktif/nonaktifkan akun, dan reset password kapan saja.
- **Permission role** — daftar permission dipisahkan koma untuk setiap role (role `superadmin` otomatis memiliki semua permission `*`).

Daftar permission yang dikenal antara lain:

`tenants.view`, `tenants.manage`, `billing.view`, `billing.manage`, `plans.view`, `plans.manage`, `products.view`, `products.manage`, `products.audit`, `servers.manage`, `support.manage`, `resellers.manage`, `staff.manage`, `cms.manage`, `cms.assets`, `reports.view`, `monitoring.view`, `audit.view`, `reseller.view`.

## RBAC Matrix (`/saas/rbac`)

[shot:saas-rbac|RBAC Matrix: ringkasan role dan permission yang dimiliki setiap staf|/saas/rbac]

Halaman matriks membantu memeriksa role apa saja yang ada, permission yang melekat, dan staf yang memakainya. Gunakan sebagai acuan sebelum membuat role baru agar prinsip least privilege tetap terjaga.

## Keamanan & MFA (`/saas/keamanan`)

[shot:saas-security|Halaman keamanan admin: aktifkan/nonaktifkan MFA dan lihat riwayat login|/saas/keamanan]

- **MFA (TOTP)** — aktifkan dengan memindai secret ke aplikasi authenticator (Google Authenticator, Authy, 1Password, dsb) lalu masukkan kode 6 digit.
- **Kode pemulihan** — ditampilkan sekali saat aktivasi; simpan di tempat aman.
- **Nonaktifkan MFA** memerlukan password saat ini.
- **Riwayat login admin** — waktu, event, perangkat, IP, dan status berhasil/gagal.
- Setiap percobaan login dibatasi rate limit (`throttle:10,1`).

## Permission khusus `cms.assets`

Custom CSS/JS landing memiliki izin terpisah dari `cms.manage`:

- Hanya pengguna dengan permission `cms.assets` yang dapat mengubah aset kustom.
- Role bawaan `webmaster` memiliki izin ini; administrator tanpa `cms.assets` akan mendapat 403.
- Script kustom hanya dirender di publik bila flag `landing_custom_js_enabled=1` aktif.

## Praktik yang disarankan

1. Aktifkan MFA untuk semua superadmin dan staf.
2. Buat role sesuai tugas (misal auditor hanya `audit.view` + `reports.view`).
3. Periksa [Audit Log](/docs/saas-admin/operasional-pendukung) secara berkala.
4. Gunakan password unik dan jangan bagikan akun antar staf.
