# Aturan Bisnis Lisensi — POS Retail (White Label)

**Model:** 1 LICENSE = 1 DOMAIN = 1 INSTALLATION = 1 BRAND = MULTIPLE OUTLETS.

## 1. Aturan mengikat

1. Satu kunci aktivasi hanya berlaku untuk **satu domain**.
2. Satu instalasi (satu folder + satu database + satu `.env`) = **satu lisensi**.
3. Satu instalasi = **satu identitas brand** (nama, logo, warna, kontak).
4. **Outlet tidak punya brand sendiri.** Outlet boleh punya nama, alamat, telepon, dan detail operasional — tidak boleh punya logo/identitas terpisah.
5. Contoh yang DIIZINKAN:
   - 1 bisnis, 10 outlet, 1 brand → 1 lisensi.
   - 1 bisnis, 50 outlet, 1 brand → 1 lisensi (batasnya kapasitas server, bukan lisensi).
6. Contoh yang DILARANG:
   - 2 brand berbeda dalam 1 instalasi.
   - 2 bisnis berbeda berbagi 1 lisensi.
   - 1 lisensi dipakai di 2 domain.

## 2. Aktivasi

1. Buka `https://domain-anda/__pair` di browser.
2. Masukkan activation key dari pembelian (huruf kapital otomatis).
3. Sistem menghubungi `LICENSE_SERVER_URL`, memverifikasi tanda tangan RSA, lalu menulis lock terenkripsi `storage/app/.license.lock`.
4. Kunci enkripsi = `HKDF(APP_KEY + ":" + domain)`.

**PENTING:**
- `APP_KEY` tidak boleh diganti setelah pairing (lock tidak bisa dibuka).
- Domain terdeteksi dari Host server — tidak bisa dipalsukan via form.
- Setiap aktivasi sukses dicatat di audit log (`license.activate`).

## 3. Cara kerja gate

- Semua request (web, api, panel admin) melewati `RequirePair` **sebelum** middleware auth — instalasi belum pairing selalu diarahkan ke `/__pair`, walau belum login.
- API (`/api/*`) yang belum pairing menerima JSON `403 {"code":"LICENSE_REQUIRED"}`.
- Webhook (`/api/v1/webhooks/*`) dikecualikan agar status pembayaran tidak menggantung.
- Lingkungan dev (`local/testing` + host `localhost`/`*.test`) + `LICENSE_DEV_BYPASS=true` melewati gate.

## 4. Heartbeat & grace (server lisensi mati)

- Heartbeat tiap 24 jam (`LICENSE_HEARTBEAT_INTERVAL`).
- Bila server tidak terjangkau (atau respons 5xx), instalasi **tetap berjalan normal** selama grace 7 hari (`LICENSE_HEARTBEAT_GRACE`).
- Grace habis → lock dihapus → request berikutnya diarahkan pairing ulang.
- Perintah server eksplisit `action: delete_license_file` (revoke) menghapus lock segera.
- **Kasir tidak pernah berhenti karena server lisensi mati** — gate hanya membaca file lock lokal; transaksi offline tetap jalan.

## 5. Pindah domain / ganti server

1. Backup `.env` dan database.
2. Install di domain baru.
3. Buka `https://domain-baru/__pair`, pairing ulang dengan key yang sama (atau key baru sesuai kebijakan marketplace).
4. Jangan copy `.license.lock` antar domain — lock terikat domain dan tidak akan terbuka.

## 6. Nonaktifkan / aktifkan ulang

- Lewat admin: **Website & Brand → Status Lisensi → Nonaktifkan Lisensi** (butuh permission `license-manage`). Tercatat di audit log (`license.deactivate`).
- Atau hapus file `storage/app/.license.lock`, lalu buka `/__pair`.
- Cek status kapan saja: `php artisan license:status [--domain=] [--json]`.

## 7. Batas & kapasitas

- Jumlah outlet per lisensi **tidak dibatasi lisensi** — batasnya praktis: performa server, database, dan operasional.
- Satu brand = satu skema warna + satu logo yang dipakai admin, login, struk, situs publik, dan aplikasi Flutter.

## 8. Yang BUKAN bagian lisensi ini

- Bukan langganan bulanan (SaaS).
- Bukan multi-tenant: tidak ada isolasi tenant, tidak ada provisioning otomatis.
- Tidak ada paket/plan bertingkat di dalam aplikasi.
- Dukungan buyer = patch versi + panduan (lihat DEPLOYMENT.md §13–14).
