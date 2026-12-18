# DOMAIN ARCHITECTURE — SAAS CORE

## 1. Satu domain tetap

Platform berjalan pada satu domain utama (`SAAS_CENTRAL_DOMAIN`, contoh produksi
`https://saasanda.com/`). Menambah tenant **tidak** membutuhkan subdomain, DNS, deploy,
build frontend, atau perubahan domain.

## 2. Peta path logis (kondisi aktual repo)

| Path | Fungsi | Status |
|---|---|---|
| `/` | Landing/marketing publik | ada |
| `/daftar` | Registrasi tenant baru | ada |
| `/login` | Login identitas pusat (satu pintu) | ada |
| `/pilih-toko` | Pemilih toko untuk multi-membership | ada |
| `/app` | Aplikasi POS Retail (Tillora) | ada |
| `/app/workspace` | Tenant Dashboard SaaS (company, cabang, produk, langganan) | **baru** |
| `/saas` | Admin Platform Superadmin | ada (alias `/platform`) |
| `/admin/platform/*` | Alias Admin Platform → `/saas/*` | **baru** |
| `/admin/*` | Kompatibilitas legacy → dialihkan ke `/app/*` | dipertahankan |
| `/api/v1/*` | API POS Retail (Flutter) | ada |
| `/api/core/v1/*` | API integrasi SaaS Core | **baru** |
| `/docs` | Dokumentasi publik/API | ada |
| `/retail`, `/resto` | Belum ada route aplikasi terpisah di repo ini; `app_route` produk tercatat di registry | belum (repo produk) |

Catatan jujur: spesifikasi menyebut contoh `/admin`, `/app`, `/retail`, `/resto`,
`/api/core`, `/api/retail`, `/api/resto`. Kondisi repo saat ini:
- Admin Platform kanonik = `/saas` (+ alias `/admin/platform/*`); `/admin` dipertahankan
  sebagai redirect legacy ke `/app` agar tidak memecah test & URL lama.
- POS Retail = `/app` + `/api/v1`.
- API Core = `/api/core/v1`.
- `/resto` dan `/api/resto/v1` disiapkan sebagai kontrak produk; implementasi ada di repo
  POS Resto terpisah.

## 3. Identifikasi tenant

1. **Web**: sesi login pusat + `session.tenant_id` + cookie `tenant_slug` httpOnly.
   Header `X-Tenant-Slug` dari client diabaikan di jalur web.
2. **API**: `X-Tenant-Slug` (atau subdomain/domain kustom bila ada di `tenant_domains`)
   memilih kandidat DB; otoritas akhir = token Sanctum DB tenant + membership pusat.
3. **Tidak ada** `tenant_id` dari query/body yang dipercaya.

## 4. Domain kustom (opsional, future)

Tabel `tenant_domains` + `ResolveTenant` sudah mendukung host → tenant (mis. domain kustom
terverifikasi). Ini fitur opsional; bukan ketergantungan inti. Subdomain default
`{slug}.{central_domain}` dibuat saat provisioning untuk kompatibilitas, namun tidak wajib
dipakai pengguna.

## 5. TLS & reverse proxy

- Semua path di bawah satu vhost Nginx + TLS; tidak perlu wildcard DNS per tenant.
- `/sw.js`, `/manifest.json` `Cache-Control: no-cache` (lihat `DEPLOYMENT.md`).
