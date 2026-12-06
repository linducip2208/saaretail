# Security Audit — SAARETAIL v2.22.3

Metode: baca kode aktual (bukan dokumen), perbaiki langsung, buktikan via tes.
Tanggal: 2026-12-06.

## 1. Secrets (diperbaiki v2.22.3)

Temuan: password MySQL tenant & operasional lewat argv (`--password=`,
`-p%s`, `set MYSQL_PWD=`) di 5 command → terlihat via daftar proses.
File: `BackupTenant`, `RestoreTenant`, `MoveTenant`, `BackupDatabase`,
`CloudBackup`.

Perbaikan: `App\Support\Saas\MysqlCnf::with()` — option-file sementara
0600, selalu dihapus (finally, termasuk saat throw), newline di-strip,
`nullDevice()` lintas-OS (Windows `NUL`, selainnya `/dev/null`; sebelumnya
`2>NUL` hardcoded membuat file bernama `NUL` di Linux).
Bukti: `tests/Unit/MysqlCnfTest.php` 3/3 + `TenantLifecycleTest` backup
roundtrip sqlite tetap hijau.

Sisa: kredensial tenant dienkripsi `Crypt(APP_KEY+domain)`, tak pernah
di-log (terverifikasi grep: tidak ada `Log::` membawa decrypt).
`APP_KEY` dilarang regenerate pasca-tenant (§15 DEPLOYMENT.md).

## 2. Upload (diperbaiki v2.22.3)

- `MediaService`: ekstensi paksa dari MIME sniffing server-side
  (`MIME_EXTENSIONS`, satu sumber; `ALLOWED_MIMES` yang terpisah dihapus).
  `evil.php` berisi JPEG → tersimpan `.jpg`.
- `ProductController::parseBase64Image`: verifikasi `getimagesizefromstring`
  cocok klaim (jpeg/png/webp); polyglot label-png-berisi-PHP → null → 422.
- `WebsiteController::brandUpdate`: deteksi SVG dari KONTEN finfo (bukan
  ekstensi klien) — menutup bypass stored-XSS `logo.png`-berisi-SVG yang
  sebelumnya lolos sanitizer dan tersimpan `.svg` mentah. File SVG brand
  kini ikut prefix tenant (`TenantFiles::dir('settings')`).
- `SvgSanitizer` (dipertahankan, diaudit): tolak DOCTYPE/ENTITY (XXE),
  parse tanpa `LIBXML_NOENT` + `LIBXML_NONET`, hapus script/foreignObject/
  iframe/animate*, buang `on*`, `javascript:`/`vbscript:`/`data:text/html`,
  URL remote, `style`/`style`-tag ekspresi. Tes: `BrandUploadTest` 9/9
  (termasuk XXE, billion-laughs, spoof ekstensi).

## 3. IDOR & otorisasi (diaudit, tanpa perubahan — sudah benar)

- Login API: membership divalidasi server-side; hint asing → 403
  `TENANT_FORBIDDEN`; multi-tenant tanpa hint → 409 `MULTIPLE_TENANTS`.
  Token Sanctum diterbitkan per-DB tenant; replay lintas tenant gagal
  (token tak ada di DB tenant lain).
- Web: `EnsureTenantSession` (sesi + membership + suspend + langganan),
  fail-closed ke pilih-toko/login. `tenant_id` dari client diabaikan
  (resolver: subdomain → header → cookie hanya sebagai konteks, otoritas
  tetap sesi+membership / token).
- `Controller::authorizeOutlet` fail-closed (wajib outlet → 422 bila kosong,
  403 bila asing). `CheckSubscription`: 402 + data utuh bila trial/grace habis.
- Throttle: login web/API 10/menit, API umum 120/menit, webhook 30/menit.

## 4. Belum diaudit mendalam (bukan klaim aman)

- Seluruh 121 endpoint API satu-per-satu untuk scoping outlet (sampel:
  `orders/today|history`, `reports/*`, `forecast`, `supplier-payables`
  terisolasi per kode + tes; sisanya mengandalkan `HasOutletScope`/policy).
- Uji beban konkuren (race checkout/stok) — belum ada.
- Ketergantungan eksternal: webhook provider asli, TLS/DNS prod.
