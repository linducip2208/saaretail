# Identitas Pusat SaaS — arsitektur berjalan

Satu manusia = satu `global_users` (central). Satu toko = satu database +
satu user MySQL khusus. Penghubung: `tenant_memberships`.

## Alur login (satu domain, tanpa kode toko)

1. `POST /login` email + password → verifikasi terhadap identitas pusat.
   Akun lama yang hanya ada di database tenant dimigrasi otomatis
   (password diverifikasi per tenant, membership dibuat).
2. Gagal 5x dalam 5 menit (per email+IP) → terkunci sementara (429).
3. Akun ditangguhkan/nonaktif → ditolak generik.
4. Email belum verifikasi → halaman verifikasi (tautan 24 jam).
5. MFA aktif → tantangan TOTP/kode pemulihan.
6. 0 membership → instalasi tunggal legacy (langsung masuk) atau
   ditolak dengan arahan minta undangan (bila ada tenant lain).
7. 1 membership → masuk otomatis ke toko (sesi `tenant_id` + cookie).
8. >1 membership → pemilih toko (`/pilih-toko`), lalu masuk.

Regenerasi sesi di setiap langkah masuk (anti-fixation).

## Otoritas tenant per request (web)

`EnsureTenantSession` (grup web, setelah session): baca `session.tenant_id`
→ validasi tenant aktif + membership aktif + langganan aktif →
switch koneksi. Gagal → buang sesi + arahkan pilih-toko/login.
Subdomain/header/cookie tetap didukung sebagai hint kompatibel
(terutama untuk API), tetapi otoritas web = sesi + membership.

## API seluler

`POST /api/v1/login` memakai identitas pusat + keanggotaan:
- 1 tenant → `{token, user}` seperti kontrak lama (kompatibel).
- >1 tenant tanpa petunjuk → `409 {code: MULTIPLE_TENANTS, tenants: [...]}`;
  aplikasi menampilkan pemilih toko lalu mengulang dengan header
  `X-Tenant-Slug` (server memvalidasi keanggotaan, 403 bila asing).
- Token tetap Sanctum per database tenant (otoritas = token itu sendiri).

## Verifikasi email, lupa password, MFA

- Verifikasi: tautan bertanda tangan 24 jam (`/verifikasi-email/...`).
- Lupa password: broker `global_users` + tabel `global_password_resets`.
- MFA TOTP (RFC 6238, tanpa dependensi): aktifkan via QR/entri manual,
  verifikasi ±1 langkah, 8 kode pemulihan sekali-pakai (hash).
- Kelola di `/mfa/kelola` (tautan "Keamanan & MFA" di menu profil):
  status, kode pemulihan tersisa, login terakhir, nonaktifkan,
  keluar dari semua perangkat (cabut semua token API).

## Keamanan sesi & perangkat

- Lockout brute-force per email+IP; audit `auth.*` ke `saas_audit_logs`.
- Suspensi: `active=false` / `suspended_at` → login & request ditolak.
- Logout = kedua guard (web + central) + invalidasi sesi + buang cookie.
- Daftar sesi aktif per-perangkat tidak disimpan (session driver file);
  yang tercatat: login terakhir + IP di profil global + riwayat audit.

## Undangan anggota

Owner/manager (`create-sistem`) mengundang via email + peran → tautan
7 hari (`/undangan/{token}`): penerima baru membuat password (email
otomatis terverifikasi = bukti kepemilikan email), penerima lama
masuk dulu lalu terima. Menerima = membership + akun operasional tenant
+ role pivot. Daftar/batalkan di `/app/team/undangan`.

## Registrasi tenant baru (`/daftar`)

Email baru → identitas pusat + verifikasi email + tenant + membership
owner + langganan trial. Email lama cocok password → tenant tambahan.
Email lama beda password → tolak (arahkan masuk dulu).
