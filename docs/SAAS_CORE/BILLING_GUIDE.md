# BILLING GUIDE

## Model data (central)
- `plans`: harga bulanan (`price_monthly`), kuartalan (`price_quarterly`), tahunan (`price_yearly`),
  trial_days, grace_days, batas outlet/user/produk/storage/transaksi.
- `subscriptions`: tenant, plan, billing_cycle (`monthly|quarterly|yearly`), status
  (`trial|active|past_due|suspended|cancelled`), trial_ends_at, current_period_ends_at, grace_ends_at.
- `subscription_invoices`: nomor unik `INV-...`, amount, status (`pending|paid|...`), due_at, paid_at.
- `subscription_payments`: provider_code (`manual|midtrans|...`), reference, amount,
  status (`pending|verified|failed`), payload, verified_at.

## Alur manual (admin)
1. `/saas/billing` → buat invoice untuk subscription (amount, due_days).
   Sistem membuat invoice `pending` + payment `manual` `pending`.
2. Setelah dana diterima, admin klik **Verifikasi** (`POST /saas/billing/payments/{payment}/verify`):
   - payment → `verified`, invoice → `paid`, subscription → `active`,
   - `current_period_ends_at` diperpanjang sesuai siklus (bulan/kuartal/tahun),
   - `tenant.subscription_status` → `active`, audit `billing.payment_verified`.

## Webhook provider
`POST /api/v1/webhooks/saas/{provider}`
- **Generik**: `X-Saas-Signature` = HMAC-SHA256(raw body, `SAAS_WEBHOOK_SECRET`).
  Body: `invoice_number`, `reference`, `amount`, `status` (`paid|failed`).
  Validasi invoice ada & nominal cocok (422 bila tidak).
- **Midtrans**: signature `SHA512(order_id + status_code + gross_amount + MIDTRANS_SERVER_KEY)`;
  `transaction_status` capture/settlement → paid, lainnya → failed.
  Bila `MIDTRANS_SERVER_KEY` kosong → 401 (provider nonaktif).
- Setiap callback dicatat sebagai `subscription_payments` + audit `billing.webhook`.
  Idempotensi: invoice yang sudah `paid` tetap `paid`; pembayaran diverifikasi status invoice.

## 5. Billing lanjutan (v1.1)

- **Kupon**: `/saas/billing` → kupon (`percent`/`fixed`, `max_uses`, `expires_at`, aktif/nonaktif).
  Kupon diterapkan saat invoice dibuat; `used_count` bertambah; kupon invalid ditolak.
- **Pajak**: field `tax_percent` (0-100) dihitung dari subtotal setelah diskon.
- **Invoice PDF**: `GET /saas/billing/invoices/{invoice}/pdf`; **Export CSV**:
  `GET /saas/billing/export`.
- **Refund**: `POST /saas/billing/payments/{payment}/refund` `{amount, reason}` →
  membuat `billing_credit_notes` (`CN-...`), menambah `refunded_amount`, status payment
  `partially_refunded`/`refunded`; refund melebihi sisa ditolak.
- **Idempotensi**: verifikasi payment berulang tidak memperpanjang periode dua kali;
  webhook paid untuk invoice yang sudah `paid` mengembalikan `{duplicate:true}` tanpa
  mencatat payment/perpanjangan baru.
- **Prorasi**: ganti plan di `/saas/tenants/{id}` via `SubscriptionService::changePlan`:
  sisa nilai langganan aktif dihitung kredit; selisih positif → invoice, negatif → credit note.
- **Permintaan tenant**: `/app/workspace` mengirim `subscription_requests`
  (upgrade/downgrade/renew/cancel); admin approve/reject di `/saas/billing`.
- **Dashboard finance**: ringkasan paid/pending/MRR/ARR/refund/failed payments di `/saas/billing`.

- **Recurring & checkout (v1.2)**: `saas:billing-cycle` membuat invoice perpanjangan H-3
  (`purpose=renewal`, `period_key` idempoten) untuk langganan `active` + `auto_renew`;
  checkout marketplace membuat invoice `purpose=plan_checkout` (`target_plan_id`,
  `target_billing_cycle`) dan plan baru aktif setelah invoice lunas (verifikasi admin/webhook).
- **Dunning**: langganan `past_due` mendapat pengingat `payment.reminder` maksimal 1x/hari
  (`dunning_attempts`, `last_dunning_at`).

## Yang belum ada (jujur)
- Rekonsiliasi bank, laporan pajak detail, add-on billing prorasi terpisah.
- Kode status payment: pending → verified/failed/partially_refunded/refunded.

## Verifikasi
`SubscriptionBillingTest` (invoice manual, verifikasi, webhook HMAC, Midtrans signature).
Uji webhook live dengan provider nyata = BLOCKED (butuh kredensial).
