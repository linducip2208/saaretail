# SAAS CORE BILLING INTEGRATION

## Alur yang sudah terhubung
1. Pengunjung membuka `/` atau `/harga/{product}`; paket dari `product_plans` dan add-on dari `plan_addons` aktif.
2. CTA "Pilih Paket" membawa `product`, `plan`, `cycle` ke `/daftar?...` (contoh `product=pos-retail&plan=pro&cycle=yearly`).
3. `PublicController::registerForm()` menampilkan pilihan aplikasi, plan, dan siklus billing dengan nilai terpilih dari query; memakai `TenantPlanService::ensureDefaults()`.
4. Submit `/daftar` memvalidasi `product_slug` (exists produk), `plan_slug` (exists `central.plans`), `billing_cycle` (`monthly|quarterly|yearly`), membuat tenant + database + user MySQL + job provisioning, membuat global user & membership owner, dan `TenantProvisioner` menyimpan `subscriptions.billing_cycle` sesuai pilihan.
5. Untuk produk non-retail, `ProductRegistryService::activate($tenant, $productSlug, 'trial')` dipanggil dan entitlement produk aktif (diuji untuk `pos-resto`).
6. Form `/kontak` menyimpan `SaasLead` source `website-kontak`; pipeline lead admin/export sudah ada.

## Engine billing existing yang dipertahankan
- Invoice, payment verification, webhook HMAC, idempotency, refund, credit note, proration, scheduled plan change, dunning, coupon, reseller commission: lihat test host `CommercialOpsTest`, `TenantPlanBillingTest`, `EventReportingTest`, `BillingEngine` unit test. Perubahan sesi ini tidak mengubah logika tersebut.

## Bukti test
- `SaasLandingPricingTest::test_cms_managed_landing_and_authoritative_pricing`: harga mengikuti DB (ubah `ProductPlan` → tampilan berubah).
- `SaasLandingPricingTest::test_pricing_cta_register_preselects_product_plan_cycle_and_persists_cycle`: pilihan CTA terpilih di form, tenant tersimpan `billing_cycle=yearly`, entitlement `pos-resto` enabled.
- `SaasLandingPricingTest::test_admin_can_assign_addon_to_product_and_invalid_product_rejected`: add-on produk via admin, produk invalid ditolak.
- `SaasLandingPricingTest::test_contact_form_saves_cms_lead_and_honeypot_blocks_spam`.

- **Integrasi Tripay (v2.39.0)**:
  - **SaaS billing**: tombol/aksi `POST /saas/billing/invoices/{invoice}/tripay` di `/saas/billing`
    membuat transaksi Tripay closed payment (default channel `QRIS`, bisa diisi `BRIVA`/`OVO`/channel lain),
    menyimpan `reference` + `pay_url` di `subscription_payments.payload` (idempoten: link pending dipakai ulang),
    menampilkan tombol "Buka Link Pembayaran Tripay" & "Link Tripay" di halaman billing.
    Callback `POST /api/v1/webhooks/saas/tripay` diverifikasi HMAC-SHA256 raw body dengan
    `X-Callback-Signature` + `TRIPAY_PRIVATE_KEY`; status `PAID` => invoice paid, subscription active;
    `FAILED`/`EXPIRED` => payment failed, invoice tetap pending; nominal/currency dicek; replay/duplikat aman.
    Pembayaran pending existing di-update (tidak membuat baris ganda).
  - **POS**: provider dengan `api_format=tripay` (preset `storage/app/payment-presets/tripay.json`) memakai
    `POST /api/v1/payment/create` → Tripay `/transaction/create` (signature `HMAC-SHA256(merchant_code+merchant_ref+amount, private_key)`),
    callback `/api/v1/webhooks/{paymentMethodCode}` dengan verifikasi `X-Callback-Signature`, status `PAID` → payment success,
    anti-replay tidak menurunkan status terminal, cek status via `/transaction/detail`.
  - **ENV**: `TRIPAY_MODE` (`sandbox|production`), `TRIPAY_API_KEY`, `TRIPAY_PRIVATE_KEY`,
    `TRIPAY_MERCHANT_CODE`, opsional `TRIPAY_BASE_URL`. Sandbox default `https://tripay.co.id/api-sandbox`,
    production `https://tripay.co.id/api`.
  - **Test**: `tests/Feature/Saas/TripayBillingTest.php` + `tests/Feature/TripayPosTest.php`
    (Http::fake; signature valid/invalid, idempotensi, replay, mismatch nominal, missing config).
  - **Belum**: uji live sandbox/production dengan kredensial asli + callback HTTPS publik + rekonsiliasi transaksi nyata.

## Belum / blocker
- Uji live Tripay sandbox/production belum bisa dijalankan tanpa `TRIPAY_API_KEY`, `TRIPAY_PRIVATE_KEY`,
  `TRIPAY_MERCHANT_CODE`, dan URL callback HTTPS publik yang dapat diakses Tripay. Kode & test lokal sudah siap.
- Checkout dan pembayaran live provider Midtrans/Tripay belum dijalankan.
- Pendaftaran baru membuat `Subscription` pusat sesuai plan pusat; langganan produk (`product_subscriptions`) tetap diaktifkan/diubah melalui workspace tenant (`TenantPlanController`) setelah tenant siap. Belum ada otomatisasi pembuatan `ProductSubscription` + provisioning DB produk non-retail langsung dari form publik.
- Email verifikasi/welcome email hanya diuji secara lokal dengan mailer test/fake; pengiriman SMTP nyata belum diverifikasi.
- Webhook gateway belum diuji dengan payload provider nyata.
