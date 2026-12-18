# PAYMENT PROVIDER ADAPTERS — SAAS CORE v2.30.0

## 1. Arsitektur

- Interface `App\Services\Saas\Payment\PaymentProviderAdapter`:
  - `name(): string`
  - `verifyWebhook(Request $request): array` — verifikasi kriptografis + normalisasi
    `{provider, invoice_number, reference, amount, currency, status, event_key}`.
- `PaymentGatewayManager::adapter($provider)`:
  - `midtrans` → `MidtransPaymentAdapter`
  - lainnya → `ManualPaymentAdapter($provider)` (generic HMAC-SHA256 raw body dengan
    `SAAS_WEBHOOK_SECRET`).
- `BillingController::webhook(Request $request, $provider, PaymentGatewayManager)` memanggil
  adapter lalu `applyGatewayPayment()`.

## 2. Verifikasi signature

### Generic / manual (`POST /api/v1/webhooks/saas/{provider}`)

- Header `X-Saas-Signature` = HMAC-SHA256 raw body dengan `config('saas.webhook_secret')`.
- Secret kosong atau signature kosong/salah → 401 `Unauthorized.` (generik, tanpa bocor detail).
- Body tervalidasi: `invoice_number`, `reference`, `amount` (integer ≥ 1), `currency`
  (opsional, 3 huruf, default IDR), `status` (`paid|failed`).
- `event_key = reference|invoice_number|status`.

### Midtrans

- `signature_key = SHA512(order_id + status_code + gross_amount + MIDTRANS_SERVER_KEY)`,
  dibandingkan `hash_equals` dengan lowercase input.
- `capture`/`settlement` → `paid`; status lain → `failed`.
- `MIDTRANS_SERVER_KEY` kosong → provider nonaktif (401).
- `event_key = order_id|status_code|transaction_status`.

## 3. Perlindungan server-side (`applyGatewayPayment`)

1. Invoice dicari dari `invoice_number`; tidak ada atau nominal tidak sama persis → 422.
2. Currency webhook harus sama dengan currency invoice (case-insensitive, default IDR);
   beda → 422 dan invoice tidak berubah.
3. Replay/duplikat:
   - `payment_webhook_events` unik `(provider, event_key)` → callback identik mengembalikan
     `{ok: true, duplicate: true}` tanpa menambah payment/event;
   - invoice sudah `paid` dan status `paid` → duplicate tanpa memperpanjang periode dua kali.
4. Dalam transaksi DB: catat `payment_webhook_events`, buat `subscription_payments`
   (verified/failed + currency), update invoice + subscription + tenant status, komisi
   reseller, aktivasi checkout plan bila relevan, audit `billing.webhook`.
5. Setelah commit: dispatch notifikasi `payment.received` / `payment.failed`.

## 4. Batasan jujur

- Adapter live sandbox/production Midtrans dan provider lain belum diuji dengan kredensial
  nyata (BLOCKED environment). Yang diuji: verifikasi HMAC generic, validasi currency,
  replay/duplikat, dan alur paid (SQLite test harness).
- Adapter provider baru cukup mengimplementasikan `PaymentProviderAdapter` dan didaftarkan
  di `PaymentGatewayManager`; tidak perlu mengubah controller billing.

## 5. Bukti test

`EventReportingTest::test_payment_webhook_currency_and_replay_protection` — currency salah
422 + invoice tetap pending; paid IDR valid → paid; replay identik → duplicate, jumlah
payment dan `payment_webhook_events` tetap 1.
