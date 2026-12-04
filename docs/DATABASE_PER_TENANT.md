# Database per Tenant — arsitektur berjalan

Satu perusahaan = satu tenant = satu database MySQL + satu user MySQL khusus
yang HANYA bisa mengakses database itu (terverifikasi: `SHOW DATABASES`
dari user tenant hanya menampilkan DB-nya; akses `saas_central`/`pos_retail`
ditolak).

## Koneksi (`config/database.php`, `config/saas.php`)

| Koneksi | Dipakai | Kredensial |
|---|---|---|
| `central` | metadata SaaS (default connection) | `CENTRAL_DB_*` (`saas_central` / `saas_central`) |
| `tenant` | di-switch saat runtime per request/job/iterasi | didekripsi dari `tenants` (AES via `APP_KEY`), tidak pernah di-log |
| `provisioning` | `CALL` procedure DEFINER-root | `PROVISION_DB_*` (`saas_provisioner`, hak: hanya `EXECUTE` 2 procedure) |

`DB_*` (default) = central pada single-server; pada scale-out, default tetap
central dan tenant menunjuk DB masing-masing.

## Penamaan

- Database: `retail_tenant_{slug}_{md5-6}` (`TENANT_DB_PREFIX`, slug tervalidasi
  `/^[a-z0-9][a-z0-9_]{2,31}$/`).
- User: `rt_{md5-12}_user` pada host `%`, `localhost`, `127.0.0.1`.

## Least-privilege provisioning (MySQL)

Akun provisioning TIDAK punya `GRANT`/`CREATE USER`. Root mendelegasikan via
procedure `SQL SECURITY DEFINER` di `saas_central` (lihat skrip setup di
`docs/DEPLOYMENT.md` — wajib dijalankan per server MySQL baru):

- `saas_provision_tenant(db, user, pass)` — CREATE DATABASE + 3 user + GRANT
  spesifik-DB (bukan pola; pola tidak bisa menurunkan GRANT spesifik —
  temuan MySQL terverifikasi).
- `saas_drop_tenant(db)` — DROP untuk cleanup/rollback.

## Fail-closed

- Host tak dikenal → konteks central, bukan tenant orang lain.
- `tenant_id` dari client diabaikan; sumber kebenaran = `tenant_domains` +
  keanggotaan terautentikasi.
- `TenantDatabaseManager::restoreCentral()` + `purge('tenant')` tiap akhir
  request/job/iterasi scheduler mencegah bocor antar request (PHP-FPM,
  worker, scheduler).
