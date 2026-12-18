# 18 — PAYMENT INTEGRATION

## Adapter

`PaymentProviderAdapter` (`name(): string`, `verifyWebhook(Request): array`) +
`PaymentGatewayManager`:
- `ManualPaymentAdapter($provider)` — HMAC-SHA256 raw body header `X-Saas-Signature` dengan
  `SAAS_WEBHOOK_SECRET`; body `{invoice_number, reference, amount, currency?, status: paid|failed}`.
- `MidtransPaymentAdapter` — signature SHA512(`order_id`+`status_code`+`gross_amount`+
  `MIDTRANS_SERVER_KEY`), `hash_equals`; `capture/settlement` → paid, lainnya failed.

## Alur server-side (`BillingController::webhook` → `applyGatewayPayment`)

1. Verifikasi signature kriptografis; gagal/kosong → 401 generik (tanpa bocor detail).
2. Invoice dicari dari `invoice_number`; tidak ada / nominal beda → 422.
3. Currency webhook harus sama dengan invoice (default IDR); beda → 422, invoice tidak berubah.
4. `payment_webhook_events` unik `(provider, event_key)` — replay/duplikat mengembalikan
   `{ok:true, duplicate:true}` tanpa menambah payment/extension; invoice sudah paid + callback
   paid → duplicate.
5. Transaksi DB: catat event, buat `subscription_payments` (verified/failed + currency),
   update invoice paid, perpanjang subscription sesuai billing cycle, update tenant status,
   komisi reseller, aktivasi checkout plan, audit `billing.webhook`; setelah commit dispatch
   notifikasi `payment.received/failed`.
6. Tidak pernah mengaktifkan subscription hanya berdasarkan redirect client; selalu webhook
   terverifikasi server-side.

## Status & gap

- Bukti: `EventReportingTest::test_payment_webhook_currency_and_replay_protection`,
  `CommercialOpsTest::test_webhook_duplicate_paid_is_idempotent`.
- BLOCKED: sandbox/live Midtrans & provider lain butuh kredensial; adapter Xendit/dll belum.
- Secret hanya env (`SAAS_WEBHOOK_SECRET`, `MIDTRANS_SERVER_KEY`), tidak di source/log.
