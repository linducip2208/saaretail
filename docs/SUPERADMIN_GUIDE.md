# Superadmin SaaS — panduan panel `/saas`

Guard `saas` (`saas_users`), terpisah dari admin toko. Peran: `superadmin`
(operasional penuh) dan `customer` (hanya tenant miliknya via
`owner_saas_user_id`). Tanpa akses ke data transaksi tenant (hanya metadata
+ operasi resmi yang diaudit di `saas_audit_logs`).

Buat superadmin pertama: `php artisan saas:create-superadmin email@x.id`
(password tampil sekali bila `--password` tidak diisi).

Halaman: `/saas` (ringkasan + alert), `/saas/tenants` (+ detail: domain,
langganan, invoice, provisioning log, status migrasi, usage; aksi retry/
suspend/reactivate/ganti plan), `/saas/servers` (CRUD server DB + hitung
tenant; server baru wajib punya procedure provisioning),
`/saas/plans` (CRUD + toggle fitur), `/saas/billing` (invoice manual +
verifikasi pembayaran), `/saas/audit`.
