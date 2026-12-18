# RESELLER, REFERRAL & WHITE-LABEL GUIDE

## Model
- `resellers`: profil reseller (nama, kode unik, email/telepon, `commission_percent`,
  `user_id` opsional ke akun guard `saas` role `reseller`, branding white-label:
  `brand_name`, `logo_url`, `primary_color`, `email_from_name`).
- `tenants.reseller_id`: atribusi tenant ke reseller.
- `reseller_commissions`: komisi per invoice lunas (`amount`, `rate`, status
  `pending → approved → paid`).
- `reseller_payouts`: catatan pembayaran komisi manual.

## Alur
1. Admin membuat reseller di `/saas/resellers` (permission `resellers.manage`).
2. Tautan registrasi: `/daftar?ref={KODE}` (form juga menerima field `ref`/`reseller_code`).
3. Tenant baru teratribusi otomatis (`tenants.reseller_id`).
4. Saat invoice tenant diverifikasi lunas (manual/webhook), komisi dibuat otomatis
   `pending = floor(amount * commission_percent / 100)` (idempoten per invoice).
5. Admin menyetujui (`approve`) lalu menandai dibayar (`pay`), dan mencatat payout.
6. Reseller dengan user role `reseller` login di `/saas/masuk` lalu membuka `/reseller`
   untuk melihat kode referral, tenant, komisi, payout, dan URL branding.

## White-label
- Branding publik: `GET /api/core/v1/branding/{code}` →
  `{reseller_code, brand_name, logo_url, primary_color, email_from_name}`.
- Dipakai untuk halaman publik/aplikasi/email branding; tidak mengubah identitas tenant
  atau isolasi data. Domain kustom tenant tetap opsional (`tenant_domains`).

## Batasan
- Checkout marketplace otomatis dengan payment gateway belum ada; permintaan upgrade
  tenant masuk ke `subscription_requests` dan diproses admin.
- Komisi belum mendukung tier/multi-level atau periode hold.

## Test
`CommercialOpsTest::test_reseller_referral_commission_and_branding`.
