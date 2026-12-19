# SAAS CORE PRICING ARCHITECTURE

## Sumber otoritatif
- **Paket aplikasi**: `product_plans` — unik `(product_slug, slug)`, harga `price_monthly`, `price_quarterly`, `price_yearly`, harga outlet tambahan, `included_outlets`, `max_users_per_outlet`, `max_devices_per_outlet`, `max_transactions_monthly`, `max_storage_mb`, `api_quota_monthly`, `trial_days`, `grace_days`, `features`, `active`, `sort_order`.
- **Add-on**: `plan_addons` — `code`, `name`, `description`, `feature_key`, `limit_value`, `price_monthly/quarterly/yearly`, `active`, dan **`product_slug` nullable (baru)**: null = semua produk; terisi = hanya produk tersebut.
- **Langganan tenant**: `product_subscriptions` (satu baris per tenant × produk), `product_branch_seats`, `product_invoice_items`, `tenant_usage_records`; engine `TenantPlanService` (quote, subscribe, changePlan, addBranch, cancel, scheduledChange, usage/quota, lifecycle) sudah teruji host.
- **Entitlement**: `EntitlementService` / `EntitlementResolver` unit-tested; `ProductRegistryService` memeriksa kuota produk.

## Aturan tampilan publik
1. Landing memanggil `ProductRegistryService::ensureDefaults()` dan `TenantPlanService::ensureDefaults()` lalu membaca DB.
2. Kartu paket dirender dari `product_plans` aktif per produk; label level (`Starter/Growth/Business/Enterprise`) dan deskripsi fitur diambil dari katalog + mapping label marketing. Tidak ada angka harga di view.
3. Toggle Bulanan/Tahunan mengganti teks harga dan href CTA dari atribut `data-monthly`/`data-yearly` yang dihasilkan server; CTA membawa `product`, `plan`, `cycle` ke `/daftar`.
4. Perbandingan paket hanya menampilkan nilai yang berasal dari field katalog (harga, outlet, user, storage, API, transaksi, trial, grace).
5. Enterprise: tidak ada harga fabrikasi; kartu "Hubungi Kami" dengan copy dari setting CMS (`enterprise_title`, `enterprise_tag`, `enterprise_description`, `enterprise_features`).
6. Add-on difilter: global (`product_slug` null) + milik produk terpilih. Harga 0 ditampilkan "Sesuai kontrak", bukan gratis palsu.
7. Produk tidak valid pada `/harga/{product}` → 404; produk non-tenant tidak dapat dijadikan paket berlangganan.

## Admin
- `/saas/plans` mengelola `Plan` pusat + add-on; form add-on kini punya pilihan produk (validasi `exists:central.saas_products,slug`).
- `/saas/product-plans` mengelola `product_plans` per produk (existing) termasuk harga/kuota/feature key.
- Tidak ada izin CMS (`cms.manage`) yang otomatis dapat mengubah harga; ubah harga/add-on butuh `plans.manage`.

## Batas yang belum selesai
- Harga final komersial belum ditetapkan pemilik bisnis; nilai default adalah katalog existing (`TenantPlanService::defaultPlans`), bukan keputusan pricing final.
- Add-on belum memiliki tabel kompatibilitas banyak produk (saat ini satu `product_slug` atau global) dan belum ada alur pembelian add-on langsung dari halaman publik.
- Proration/pajak mata uang mengikuti engine billing existing; belum diuji dengan payment gateway nyata.
