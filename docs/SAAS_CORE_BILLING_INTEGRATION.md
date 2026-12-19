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

## Belum / blocker
- Checkout dan pembayaran live belum dijalankan: butuh kredensial payment gateway (sandbox/production), konfigurasi callback URL, dan pengujian rekonsiliasi nyata.
- Pendaftaran baru membuat `Subscription` pusat sesuai plan pusat; langganan produk (`product_subscriptions`) tetap diaktifkan/diubah melalui workspace tenant (`TenantPlanController`) setelah tenant siap. Belum ada otomatisasi pembuatan `ProductSubscription` + provisioning DB produk non-retail langsung dari form publik.
- Email verifikasi/welcome email hanya diuji secara lokal dengan mailer test/fake; pengiriman SMTP nyata belum diverifikasi.
- Webhook gateway belum diuji dengan payload provider nyata.
