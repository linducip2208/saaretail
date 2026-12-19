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

- **Integrasi Tripay (v2.39.1) — gateway tidak hardcode**:
  - Semua gateway dikelola dari admin `/saas/payment-gateways` (`/saas/gateways`): kode gateway, driver
    (peta `config/saas.php → payment_drivers`), nama, mode, base URL, kredensial terenkripsi, channel default,
    aktif/nonaktif, gateway default. Tidak ada nama provider/channel yang di-hardcode di controller atau view billing.
    Kredensial tidak pernah ditampilkan ulang; update dengan field rahasia kosong mempertahankan nilai lama.
  - **SaaS billing**: tombol pembayaran generik di `/saas/billing`
    (`POST /saas/billing/invoices/{invoice}/pay`, body `gateway` opsional + `channel` opsional; channel kosong
    memakai default channel gateway; bila kosong juga -> error tanpa HTTP). Link pending untuk gateway yang sama
    dipakai ulang (idempoten) dan disimpan di `subscription_payments.payload`; tombol "Link Pembayaran" tersedia.
    Callback: `POST /api/v1/webhooks/saas/{gateway_code}`; adapter Tripay memverifikasi
    `X-Callback-Signature` HMAC-SHA256 raw body dengan private key gateway; `PAID` => lunas + subscription aktif;
    `FAILED`/`EXPIRED` => payment failed, invoice tetap pending; nominal/currency dicek; replay/duplikat aman;
    payment pending existing di-update (tidak membuat baris ganda). Fallback ENV `TRIPAY_*` tetap ada untuk
    kompatibilitas webhook lama tanpa record DB.
  - **POS**: format provider tersedia dari config `saas.pos_payment_formats` (termasuk `tripay`); preset
    `storage/app/payment-presets/tripay.json`; `POST /api/v1/payment/create` memakai channel dari request
    `method` atau kode payment method (tidak ada fallback hardcode `QRIS`), signature
    `HMAC-SHA256(merchant_code+merchant_ref+amount, private_key)`; callback `/api/v1/webhooks/{paymentMethodCode}`
    verifikasi `X-Callback-Signature`, status `PAID` → payment success, anti-replay, cek status `/transaction/detail`.
  - **Driver registry**: menambah provider baru cukup adapter + entri `payment_drivers` di config; controller,
    route, dan view admin tetap generik. Test lama Midtrans/manual memakai fallback ENV/config.
  - **ENV fallback**: `TRIPAY_MODE` (`sandbox|production`), `TRIPAY_API_KEY`, `TRIPAY_PRIVATE_KEY`,
    `TRIPAY_MERCHANT_CODE`, opsional `TRIPAY_BASE_URL`. Untuk produksi disarankan isi lewat admin agar terenkripsi di DB.
  - **Test**: `tests/Feature/Saas/TripayBillingTest.php` (3 test) + `tests/Feature/TripayPosTest.php` (2 test):
    Http::fake, kredensial DB (tanpa ENV), CRUD admin/enskripsi, channel default DB, signature valid/invalid,
    idempotensi, replay, mismatch nominal, missing config, tanpa channel -> error tanpa HTTP.
  - **Belum**: uji live sandbox/production dengan kredensial asli + callback HTTPS publik + rekonsiliasi transaksi nyata.

## Belum / blocker
- Uji live Tripay sandbox/production belum bisa dijalankan tanpa kredensial asli dan URL callback HTTPS publik yang dapat diakses Tripay. Kode & test lokal sudah siap; isi gateway lewat `/saas/payment-gateways` atau ENV `TRIPAY_*`.
- Pendaftaran baru membuat `Subscription` pusat sesuai plan pusat; langganan produk (`product_subscriptions`) tetap diaktifkan/diubah melalui workspace tenant (`TenantPlanController`) setelah tenant siap. Belum ada otomatisasi pembuatan `ProductSubscription` + provisioning DB produk non-retail langsung dari form publik.
- Email verifikasi/welcome email hanya diuji secara lokal dengan mailer test/fake; pengiriman SMTP nyata belum diverifikasi.
- Webhook gateway belum diuji dengan payload provider nyata.
