# TROUBLESHOOTING

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| 403 `TENANT_FORBIDDEN` di API Core | token user tidak punya membership aktif di tenant | undang user / aktifkan membership; pastikan `X-Tenant-Slug` benar |
| 403 `PRODUCT_NOT_ENTITLED` | produk belum diaktifkan untuk tenant | aktifkan di `/saas/tenants/{id}` atau `/app/workspace` |
| 403 `BRANCH_FORBIDDEN` | `X-Branch-Id` bukan outlet tenant / user tidak punya akses cabang | cek `outlets` & `user_outlet` |
| 402 `SUBSCRIPTION_INACTIVE` | trial habis / subscription suspended/cancelled | verifikasi pembayaran di `/saas/billing` atau perpanjang |
| 402 `PRODUCT_LIMIT_REACHED` | jumlah produk aktif = `plans.max_products` | naikkan plan / ubah limit plan |
| 402 `DEVICE_LIMIT_REACHED` | perangkat aktif lisensi penuh | cabut perangkat lain / naikkan `device_limit` |
| 402 `TRANSACTION_LIMIT_REACHED` | kuota transaksi bulanan habis | upgrade plan |
| 402 `STORAGE_LIMIT_REACHED` | kapasitas storage habis | hapus media / upgrade plan |
| Login gagal "Kredensial tidak valid" | password salah / email belum ada / user suspended | cek `global_users`; setelah 5x tunggu 5 menit |
| "Akun belum tergabung ke toko mana pun" | belum ada membership | minta undangan owner / admin buat membership |
| Tenant stuck `pending` | job provisioning gagal | lihat log job di `/saas/tenants/{id}` → Ulangi provisioning; cek queue worker & DB server |
| `/app` 403 produk tidak aktif | entitlement `pos-retail` nonaktif | aktifkan kembali produk POS Retail |
| Error DB saat migrasi central: table exists | tabel central bentrok nama tabel tenant (dev single-DB) | central table wajib berprefix (`saas_*`/`subscription_*`) |
| Webhook 401 | secret kosong / signature salah | isi `SAAS_WEBHOOK_SECRET` / `MIDTRANS_SERVER_KEY`; hitung ulang signature raw body |
| `APP_KEY` berubah → kredensial tenant gagal didekripsi | APP_KEY di-generate ulang | pulihkan APP_KEY lama dari secret manager; jangan generate ulang |
| Queue job tidak jalan | worker mati | restart `php artisan queue:work` via Supervisor |
| Migrasi tenant gagal sebagian | migrasi error di satu tenant | `php artisan saas:tenant-migrate --tenant={slug}`; lihat `tenant_migration_statuses`; restore backup bila perlu |

## Diagnostik
```bash
php artisan saas:launch-check
php artisan saas:health
php artisan saas:health --tenant={slug}
php artisan saas:tenants-list
tail -n 200 storage/logs/laravel.log
```
Sertakan `request_id` dari respons error API saat melapor.
