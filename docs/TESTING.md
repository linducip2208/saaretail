# Testing POS Retail

## Ringkasan lapisan

| Lapisan | Perintah | Cakupan |
|---|---|---|
| PHP unit + feature | `php artisan test` | 440 tes, 0 failed, 0 risky (2026-12-04): 414 baseline + 26 SaaS (registrasi, provisioning, isolasi A≠B, langganan, billing/HMAC, lifecycle, panel) |
| Browser QA (Chrome asli) | `npm run qa:browser` | Login, dashboard website, CRUD halaman + RTE, pratinjau draf, upload media, brand/site, hapus-bersih, semua menu 200, logout; 0 JS error |
| Lint PHP | `php -l <file>` | dijalankan per file yang diubah |
| Frontend build | `npm run build` | Vite build harus hijau sebelum rilis |
| Cache view | `php artisan view:clear` | sebelum full suite agar blade baru ikut (jangan `view:cache` saat pengembangan) |

## Browser QA

- Membutuhkan server lokal: `php artisan serve --host=127.0.0.1 --port=8765`
  dan Chrome (dipakai via `puppeteer-core` — skrip memakai Chrome yang
  terinstal; tanpa hard-coded path).
- Viewport: default desktop 1366×900; `QA_VIEWPORT=mobile` (390×844) atau
  `QA_VIEWPORT=tablet` (768×1024, prefix screenshot `t-`).
- Memakai akun demo `owner@pos-retail.test / password` pada database lokal.
- Membuat 1 halaman CMS `QA Browser <timestamp>` + 1 file media `pixel.png`
  lalu **menghapus keduanya** — tidak meninggalkan data.
- Screenshot tiap tahap di `tests/Browser/shots/` (git-ignored).
- Kriteria lulus: semua 9 langkah OK **dan** `jsErrors` kosong. Satu
  `console.error` / request gagal / HTTP ≥400 tak terduga = FAIL.
- Catatan: pengecekan "draf terhapus → publik 404" dilakukan via Node
  (bukan console browser) agar tidak mengotori hitungan JS error.

## Tes SaaS (database per tenant)

- `tests/Feature/Saas/*`: `SaasTestCase` (RefreshDatabase + seed peran/server/
  plan) memakai sqlite `:memory:` untuk central dan file
  `database/tenants/*.sqlite` (git-ignored) per tenant — tanpa MySQL.
- Jangan purge koneksi default saat testing (`TenantDatabaseManager`
  melewati purge untuk sqlite `:memory:`) agar database tidak hilang antar tes.
- Model central (`SaasModel`) memakai koneksi `central` di produksi dan
  koneksi default saat testing.
- Jalankan parsial: `php artisan test --filter=Saas`.

## Menambah test

- Pola: guest→login, tanpa hak→403, happy path, guard relasi,
  slug otomatis, data terkunci lisensi bila relevan.
- `User::create([... 'role' => 'owner' ...])` = bypass owner (tanpa pivot).
  Untuk role lain, buat `Role`+`Permission` eksplisit meniru seeder.
- Hindari duplikat email antar-test dalam satu file (memoize helper `owner()`).

## Yang tidak diuji otomatis

- Alur kasir fisik (scan barcode, cetak struk) — terminal POS + printer.
- Webhook pembayaran sungguhan — dipakai fake HTTP di suite.
- Multi-server / load — di luar scope rilis ini.
