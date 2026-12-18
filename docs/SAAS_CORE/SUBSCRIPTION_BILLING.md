# SUBSCRIPTION, BILLING & PAYMENT — SAAS CORE v2.32.0

## Subscription

`plans` (harga bulanan/kuartalan/tahunan, trial, max_outlets, max_users, max_products,
max_storage_mb, max_transactions_monthly, api_quota_monthly, grace_days), `subscriptions`
(status trial/active/past_due/expired/cancelled/suspended, billing_cycle, auto_renew,
trial_ends_at, current_period_ends_at, grace_ends_at, scheduled plan change),
`tenant_product_entitlements`, `tenant_addons`.
Layanan: `SubscriptionService` (create, proration, change plan, scheduled change,
activate checkout), `EntitlementService` (hasProduct, productLimit, quota usage),
`App\Console\Commands\Saas\ProcessBillingCycle` (`saas:billing-cycle`) untuk recurring
invoice idempotent (`period_key`), dunning harian, transisi status. Bukti: `CommercialOpsTest`,
`AdvancedPlatformTest`, `CorePlatformTest`.

## Billing

`subscription_invoices` (number unik, purpose, period_key, subtotal, discount, tax, coupon,
currency, status, due_at, paid_at), `subscription_payments` (provider, reference, amount,
currency, refunded_amount, status verified/failed, verified_at), `billing_coupons`,
`billing_credit_notes`. PDF invoice (`/saas/billing/invoices/{invoice}/pdf`) memakai branding
white-label; export CSV; coupon/refund/credit note; audit `billing.*`.
Gap: rekonsiliasi bank otomatis & laporan pajak detail belum.

## Payment adapter

- Interface `PaymentProviderAdapter` (`name`, `verifyWebhook`), manager `PaymentGatewayManager`:
  `ManualPaymentAdapter` (HMAC-SHA256 raw body `SAAS_WEBHOOK_SECRET`) dan
  `MidtransPaymentAdapter` (SHA512 order_id+status_code+gross_amount+serverKey).
- `applyGatewayPayment`: invoice valid, nominal & currency harus sama (beda → 422 tanpa ubah
  invoice), `payment_webhook_events` unik `(provider,event_key)` → replay duplicate 200 tanpa
  double payment/extension, transaksi DB mencatat payment + paid + perpanjangan subscription +
  komisi reseller + aktivasi checkout plan + audit + notifikasi.
- Bukti: `EventReportingTest::test_payment_webhook_currency_and_replay_protection`,
  `CommercialOpsTest` webhook paid idempotent.
- **BLOCKED**: sandbox/live Midtrans & provider lain belum diuji dengan kredensial nyata;
  provider tambahan (Xendit dll) belum ada.

## License

`product_licenses`, `license_devices`; issue/renew/suspend/revoke/device revoke; validasi
`POST /api/core/v1/licenses/validate` dengan token HMAC TTL pendek; bukti `CorePlatformTest`.
Gap: grace period offline validation belum.
