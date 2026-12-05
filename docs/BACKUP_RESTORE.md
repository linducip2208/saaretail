# Backup, Restore & Scaling — prosedur berjalan

## Backup

- Per tenant: `php artisan saas:backup-tenant {slug} [--encrypt] [--keep=14]`
  (mysqldump `--single-transaction` kredensial tenant; sqlite: copy + gzip
  streaming 1 MB) → `storage/app/backups/{slug}/{db}_{ts}.sql.gz`;
  file kosong ditolak; tercatat di audit. Opsi `--encrypt` memakai format
  v2 streaming (`SBS2` + secretstream XChaCha20-Poly1305, constant-memory;
  backup v1 lama tetap bisa di-restore). Retensi otomatis: hanya N file
  terbaru dipertahankan (default 14).
- Terjadwal mingguan via `saas:for-each-tenant saas:backup-tenant`.
- Central: `pos:backup-database` harian (tetap).

## Restore

`php artisan saas:restore-tenant {slug} [--file=...] --force` — hanya ke
database tenant itu sendiri; gzip tidak valid ditolak; verifikasi tabel inti
pasca-restore; tercatat di audit. Tanpa `--force` ditolak (anti-overwrite
tak sengaja).

## Scaling / pindah server

`php artisan saas:move-tenant {slug} --server=NAMA [--drop-source]`:
dump (kredensial tenant) → `saas_provision_tenant` di target → import →
verifikasi jumlah tabel → cutover registry (`database_server_id` +
koneksi; UUID/domain/langganan dipertahankan) → sumber dipertahankan
kecuali `--drop-source` dikonfirmasi. Server target wajib punya procedure
+ user provisioner (lihat `docs/DEPLOYMENT.md`).
