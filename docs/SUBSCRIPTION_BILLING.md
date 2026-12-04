# Subscription & Billing — alur berjalan

Plan (`plans`: starter/pro/business + `max_outlets/users/storage/transactions`
+ `feature_entitlements`) → `subscriptions` (trial/active/past_due/
suspended/cancelled) → `subscription_invoices` → `subscription_payments`
(manual/HMAC webhook) → `usage_metrics`.

- Registrasi: trial sesuai plan (`trial_days`); trial kedaluwarsa atau grace
  habis → `CheckSubscription` 402 (data utuh).
- Tagihan: superadmin buat invoice manual (`/saas/billing`) → pembayaran
  `pending` → verifikasi manual (transfer) atau webhook HMAC-SHA256
  (`POST /api/v1/webhooks/saas/{provider}`, header `X-Saas-Signature`,
  secret `SAAS_WEBHOOK_SECRET`, amount harus cocok) → invoice `paid`,
  langganan `active` + periode diperpanjang.
- Entitlement terpusat di `EntitlementService` (tidak ada hardcode limit di
  controller/view): batas outlet (`OpsController@outletStore`) dan user
  (`TeamController@userStore`) ditegakkan saat konteks tenant aktif;
  instalasi tunggal legacy tidak terdampak.
- Suspend (`POST /saas/tenants/{id}/suspend`) menonaktifkan akses tanpa
  menghapus data; reaktivasi mengembalikan periode.
