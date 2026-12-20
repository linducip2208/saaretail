---
title: Tambah User per Toko, Cabang & Aplikasi
description: Cara admin tenant menambah karyawan ke toko/aplikasinya dengan pilihan cabang/outlet dan aplikasi/produk, contoh Karyawan A untuk Toko A dan Karyawan B untuk Toko B + aplikasi B, serta isolasi membership dan scope aplikasi.
order: 3
updated: 2026-12-20
---

Satu **tenant (perusahaan/toko)** memiliki database operasional sendiri. Di dalamnya ada **cabang/outlet** dan **aplikasi/produk** yang diaktifkan lewat langganan (POS Retail, RestO, Bengkel, Laundry, Apotek). Akun karyawan terikat ke tenant melalui *membership* identitas pusat.

## Contoh: Karyawan A vs Karyawan B

| Karyawan | Perusahaan/Tenant | Cabang/Outlet | Aplikasi | Hasil |
|---|---|---|---|---|
| **Karyawan A** | Toko A | Cabang Toko A | POS Retail (atau aplikasi yang aktif di Toko A) | Hanya bisa masuk Toko A dan melihat data cabang yang ditugaskan |
| **Karyawan B** | Toko B | Cabang Toko B | Aplikasi B (mis. POS RestO / POS Bengkel / POS Apotek) | Hanya bisa masuk Toko B dan aplikasi B yang aktif untuk Toko B |

Kunci pemisahnya:

1. **Undang/buat Karyawan A hanya di Toko A**, dan **Karyawan B hanya di Toko B**. Membership identitas pusat disimpan per tenant, sehingga Karyawan A tidak bisa masuk ke Toko B (dan sebaliknya).
2. Jika satu orang memang bekerja di dua toko, gunakan email yang sama dan undang ke kedua toko; saat login ia memilih toko di `/pilih-toko`. Jika tidak ingin akses silang, gunakan email berbeda dan jangan undang ke toko lain.
3. **Cabang/outlet** membatasi cakupan data transaksi, laporan, dan API. Owner melihat semua outlet; non-owner hanya outlet yang dicentang di form pengguna.

## Cara menambah karyawan (UI saat ini)

Pastikan Anda login sebagai **owner/admin** tenant dan sudah memilih toko di `/pilih-toko`. Kedua menu ada di **Admin → Users & tim / Undangan tim**.

### 1. Undang lewat email (`/app/team/undangan`)

[shot:tenant-team-invitations|Halaman Undangan Tim — kirim tautan undangan 7 hari ke email karyawan|/app/team/undangan]

1. Buka `/app/team/undangan`.
2. Isi **email karyawan**, pilih **peran** (kasir, admin, manager, gudang, dll), lalu centang **cabang/outlet** dan **aplikasi/produk** yang boleh diakses.
3. Klik **Kirim undangan**. Sistem menyimpan undangan (berlaku 7 hari) dan mengirim tautan ke email.
4. Karyawan membuka tautan `/undangan/{token}`, mengisi nama dan password.
5. Setelah diterima, sistem otomatis membuat akun operasional tenant, membership pusat, peran role, `user_outlet`, dan scope aplikasi; karyawan lalu masuk ke `/pilih-toko` / `/lanjut` sesuai akunnya.

### 2. Buat pengguna langsung (`/app/team/users`)

[shot:tenant-team-users|Halaman Users & Tim — tambah pengguna, pilih role dan cabang/outlet, ubah, aktif/nonaktif, hapus|/app/team/users]

1. Buka `/app/team/users`.
2. Isi **nama, email, password**, pilih **role**.
3. Centang **outlet/cabang** yang boleh diakses. Kosongkan untuk owner (owner otomatis semua outlet).
4. Centang **aplikasi/produk** yang boleh diakses (kosongkan = semua aplikasi aktif tenant).
5. Klik **Buat pengguna**. Akun tenant, pivot role, pasangan `user_outlet`, scope aplikasi, serta identitas pusat (`GlobalUser` + `TenantMembership`) dibuat otomatis.
6. Untuk mengubah role/cabang/aplikasi atau reset password, klik ikon pensil → `/app/team/users/{id}/ubah`. Ikon pause mengaktifkan/menonaktifkan akun; ikon tempat sampah menghapus.

### 3. Atur hak akses role (`/app/team/roles`)

Matriks permission per role (Owner, Manager, Admin, Kasir, Gudang, dst) dapat diubah di `/app/team/roles`. Owner selalu memegang semua hak (`*`).

## Cakupan yang sudah berjalan

- **Isolasi tenant**: membership pusat per tenant; karyawan hanya bisa masuk tenant yang mengundangnya. Multi-toko didukung lewat `/pilih-toko`.
- **Scope outlet/cabang**: `user_outlet` + scope query (`OutletScope`/`MultiOutletScope`) membatasi data POS, laporan, dan API ke outlet yang ditugaskan. Owner selalu melihat semua outlet.
- **Kuota paket**: penambahan user dibatasi `max_users` plan tenant.

## Yang sudah diimplementasikan (v2.49.0)

- **Pilih cabang/outlet saat mengundang** di `/app/team/undangan` dan otomatis mengisi `user_outlet` saat undangan diterima.
- **Scope aplikasi/produk per user**: checkbox aplikasi (mis. hanya POS RestO untuk Karyawan B) di undangan, form tambah pengguna, dan edit pengguna (`/app/team/users/{id}/ubah`).
- **Enforcement scope aplikasi**: user yang dibatasi aplikasi B mendapat **403** saat membuka POS Retail atau aplikasi lain; UI `/app/workspace/vertical/{produk}` dan API `/api/v1/vertical/{produk}/...` hanya mengizinkan aplikasi yang tercantum di scope. Owner selalu mengakses semua aplikasi.
- **Test**: `TenantMemberScopeTest` menguji undangan dengan outlet + aplikasi, penerapan scope saat diterima, penolakan `/app`, `/pos`, dan API POS Retail, serta validasi aplikasi yang tidak berlangganan.

> Status lengkap ada di halaman [Roadmap & TODO](/docs/operations/roadmap-todo) dan file internal `docs/TODO.md`.
