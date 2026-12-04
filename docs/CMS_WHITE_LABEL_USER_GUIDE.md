# Panduan Pengguna — CMS & White Label

Untuk pemilik lisensi (buyer): mengganti brand dan mengelola konten website
tanpa menyentuh kode. Semua menu ada di panel admin grup **Website & Brand**.

## 1. Setup pertama (checklist buyer)

1. Login sebagai Owner → buka **Website & Brand → Identitas Brand**.
2. Isi **Nama Bisnis** + **Nama Perusahaan/Badan Hukum**.
3. Unggah **Logo Utama** (PNG/SVG, maks 2 MB). Favicon opsional.
4. Atur 3 warna: primer, sekunder, aksen (klik kotak warna).
5. Isi email, telepon, WhatsApp (angka saja, mis. `62812...`), alamat.
6. Media sosial: satu per baris format `Label|https://...`.
7. Klik **Simpan**. Periksa halaman **Checklist buyer** di atas form — kosong = selesai.

Efeknya: nama + logo + warna tampil di panel admin, halaman login,
struk (nama), situs publik, dan aplikasi Flutter (via `/api/v1/brand`).

## 2. Website & konten (CMS)

> **Satu jalan masuk (Tillora)**: topbar → menu **Website** (Identitas
>   brand, Pengaturan website, Status lisensi, Halaman, Artikel CMS,
>   Banner, Menu navigasi, Pustaka media). Seluruh `/admin/*` otomatis
>   dialihkan ke padanannya di `/app` — tidak ada panel ganda.

- **Website & Brand → Pengaturan Website**: saklar `Aktifkan halaman CMS`.
  Matikan bila hanya butuh POS — kasir/transaksi tidak terpengaruh.
- **Halaman** (`/halaman/{slug}`): profil, syarat, kebijakan, dsb.
  Status `Published` + tanggal terbit ≤ hari ini = tampil publik. `Draft` = tersembunyi.
- **Konten Landing** (bagian Pengaturan Website): badge/judul/sub-judul/
  tagline hero, saklar tampil section (statistik, testimoni, liputan media,
  FAQ, harga), dan 4 angka statistik. Judul boleh pakai `<br>`/`<span>`
  (skrip & atribut berbahaya otomatis dibuang).
- **Blog** (`/app/blog-posts`): tulis, ubah, hapus artikel + kelola kategori.
  Tidak perlu lagi buka Filament untuk konten blog.
- **Kategori Artikel** + **Artikel CMS** (`/artikel/{slug}`): berita/promo.
- **Banner**: hero/sidebar/promo/popup, dengan jadwal tayang opsional.
- **Menu Navigasi**: lokasi `header`/`footer`/`sidebar`, item bisa bertingkat
  (isi kolom Induk) dan buka di tab baru.
- **Pustaka Media**: unggah via **Unggah Media** (gambar ≤5 MB, otomatis
  diperkecil bila >1920px) atau lihat semua di **Pustaka Media**.
  File yang masih dipakai halaman/artikel/banner/logo **tidak bisa dihapus**
  (sistem menolak dengan pesan lokasi pemakaian).
- SEO per halaman: isi SEO Title + SEO Description + OG Image.

Konten yang disimpan otomatis dibersihkan dari skrip berbahaya.

## 3. Pengguna, role & hak akses (di /app)

- Buka **Admin → Users & tim** (`/app/team/users`): tambah pengguna,
  ubah role, assign outlet, aktif/nonaktif, hapus. Butuh permission
  `view/create/edit/delete-sistem` sesuai aksinya.
- **Admin → Hak akses role** (`/app/team/roles`): centang permission per role.
  Hak Super Admin (`*`) milik Owner tidak bisa dicabut; akun sendiri tidak
  bisa dinonaktifkan/dihapus; owner aktif terakhir dilindungi.
- Matriks baku: Owner penuh; Manager lihat/buat/edit (konten, transaksi,
  stok, laporan); Admin lihat + kelola master/transaksi; Kasir POS saja;
  Gudang stok & pembelian. Struktur role diubah di **Tim → Hak akses role**
  (`/app/team/roles`).

## 4. Lisensi & domain

- Lihat status: **Website & Brand → Status Lisensi** (domain, masa berlaku,
  heartbeat terakhir). Atau `php artisan license:status`.
- Pindah domain: install di domain baru → buka `/__pair` → aktivasi ulang.
- Nonaktifkan: tombol **Nonaktifkan Lisensi** di halaman yang sama
  (butuh hak `license-manage`); aplikasi meminta pairing ulang.
- Server lisensi mati sementara: aplikasi tetap jalan (grace 7 hari).
  Detail: `docs/LICENSE_BUSINESS_RULES.md`.

## 5. Banyak outlet, satu brand

- Tambah outlet di menu outlet seperti biasa — semua outlet otomatis
  memakai brand global. Tidak ada pengaturan logo/warna per outlet
  (ditolak oleh desain).
- Yang boleh beda per outlet: nama outlet, alamat, telepon, pajak/struk.

## 6. Hak akses (matriks)

Satu antarmuka Tillora untuk semua — menu & halaman otomatis mengikuti role:

/app                        | Owner | Manager | Admin | Kasir | Gudang
---|---|---|---|---|---
Dashboard (ringkasan)       | ✓ | ✓ | ✓ | ✓ | ✓
POS (kasir, hold, refund)   | ✓ | ✓ | ✓ | ✓ | —
Sales (transaksi, shift)    | ✓ | ✓ | ✓ | — | —
Catalog & Inventori         | ✓ | ✓ | ✓ | lihat | ✓
Purchasing                  | ✓ | ✓ | ✓ | — | ✓
People (pelanggan, tim)     | ✓ | ✓ | ✓ | — | —
Reports                     | ✓ | ✓ | ✓ | — | —
Marketing                   | ✓ | ✓ | — | — | —
Tools                       | ✓ | ✓ | ✓ | sebagian | ✓
Website & CMS               | ✓ | isi | lihat | — | —
Admin (pengaturan)          | ✓ | ✓ | — | — | —

| Peran | Website | Brand | Lisensi | Master data |
|---|---|---|---|---|
| Owner | penuh | kelola | kelola | penuh |
| Manager | lihat/buat/edit | — | — | lihat/buat/edit |
| Admin | lihat | — | — | lihat |
| Kasir/Gudang | — | — | — | — (kasir lihat stok via menu Inventori, bukan Master data) |

Halaman di luar haknya mengembalikan 403. Kelola role & hak detail di
**Admin → Users & tim** dan **Hak akses role** (butuh `edit-sistem`).

## 7. Backup & restore

- Backup rutin: database + folder `storage/app/public` (logo & media) + `.env`.
  Perintah: `php artisan pos:backup-database` (lihat DEPLOYMENT.md §11).
- Restore = install baru → restore DB + `storage/app/public` → pairing ulang.

## 8. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Semua halaman mengarah ke `/__pair` | Belum pairing / lock kedaluwarsa / pindah domain | Buka `/__pair`, aktivasi ulang |
| Logo tidak tampil | File belum ada di `storage/app/public` / symlink putus | Upload ulang; `php artisan storage:link` |
| Halaman CMS 404 | `cms_enabled` mati / status Draft / tanggal terbit masa depan | Cek Pengaturan Website + status konten |
| File media tidak bisa dihapus | Masih dirujuk konten published/brand | Buka pemakaian yang disebut di pesan error |
| Warna tidak berubah | Format hex salah | Pakai `#RRGGBB`, tersimpan otomatis fallback bila salah |
| WhatsApp salah nomor | Masih nomor default | Isi di Identitas Brand (satu sumber untuk semua halaman) |
