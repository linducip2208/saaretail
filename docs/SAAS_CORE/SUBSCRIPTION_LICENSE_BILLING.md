# 17 — SUBSCRIPTION, LICENSE & BILLING

## Subscription

`plans` (harga bulanan/kuartalan/tahunan, trial_days, max_outlets/users/products/storage/
transactions/api_quota, grace_days) → `subscriptions` (tenant_id, plan_id, billing_cycle,
status trial/active/past_due/expired/cancelled/suspended, auto_renew, trial_ends_at,
current_period_ends_at, grace_ends_at, scheduled_plan_id/cycle/at, dunning_attempts,
last_dunning_at) → `tenant_product_entitlements`, `tenant_addons`.
`SubscriptionService` menangani create/activate, change plan + proration + credit note,
checkout invoice `plan_checkout`, scheduled change, cancel; command
`saas:billing-cycle` membuat invoice recurring idempotent (`period_key`), dunning harian,
transisi expired/past_due. API Core `GET /subscription` mengembalikan status/plan/periode +
produk entitled. Bukti: `CommercialOpsTest`, `AdvancedPlatformTest`, `CorePlatformTest`.

## License

`product_licenses` (tenant_id, product_id, license_key unik, status active/suspended/revoked/
expired, device_limit, expires_at, issued_at) + `license_devices` (device_id, device_name,
platform, last_seen_at, revoked_at). `ProductLicenseService`: issue, renew, suspend, revoke,
activateDevice (device limit), validate + token HMAC pendek TTL (APP_KEY). API Core
`POST /licenses/validate` (produk entitled). Revoke dicek live. Gap: grace period offline.

## Billing

`subscription_invoices` (number unik, purpose, period_key, subtotal, discount, tax, coupon,
currency, status, due_at, paid_at, snapshot company identity), `subscription_payments`
(provider_code, reference, amount, currency, refunded_amount, status, payload, verified_at),
`billing_coupons`, `billing_credit_notes`.
PDF invoice branding white-label, CSV export invoices, coupon/tax/refund/credit note;
`saas:billing-cycle` recurring; webhook payment adapter (lihat `PAYMENT_INTEGRATION.md`).
Gap: rekonsiliasi bank otomatis, laporan pajak detail.
