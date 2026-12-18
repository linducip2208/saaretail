# SUBSCRIPTION GUIDE

## Status langganan
`trial` → `active` → `past_due` → `suspended`/`cancelled`/`expired` (metadata).
Tenant `suspended`/nonaktif → 404; langganan tidak aktif → 402 `SUBSCRIPTION_INACTIVE`
(di web `abort(402)`), data tidak dihapus.

## Aturan aktif (`EntitlementService::subscriptionActive`)
- `trial`: aktif sampai `trial_ends_at` (null = tanpa batas waktu).
- `active`: aktif.
- `past_due`: aktif sampai `grace_ends_at` (null = tetap aktif).
- `suspended`/`cancelled`: tidak aktif.
- Tenant tanpa subscription: tidak aktif (kecuali instalasi single-DB legacy tanpa tenant).

## Batas plan (`plans`)
- `max_outlets`: ditegakkan saat tambah cabang (`TenantWorkspaceController::storeBranch`).
- `max_users`: `EntitlementService::canAddUser` (dipakai alur tim).
- `max_products`: ditegakkan `ProductRegistryService::activate` (402 PRODUCT_LIMIT_REACHED).
- `max_transactions_monthly`: ditegakkan checkout (402 TRANSACTION_LIMIT_REACHED).
- `max_storage_mb`: ditegakkan upload (402 STORAGE_LIMIT_REACHED).
- `null` = tanpa batas.
- `feature_entitlements`: fitur per plan (`pos`, `inventory`, `crm`, dll) via `limit($tenant,$key)`.

## Upgrade / downgrade / ganti plan
Admin: `/saas/tenants/{id}` → ganti plan + siklus (`monthly|quarterly|yearly`) →
subscription lama `cancelled`, subscription baru `active` dengan periode sesuai siklus.

## Trial
Registrasi → plan default `SAAS_TRIAL_PLAN` (default starter), `trial_ends_at = now + plan.trial_days`.
Setelah berakhir, `subscriptionActive` false sampai pembayaran diverifikasi.

## Scheduler lifecycle (`saas:billing-cycle`, harian 00:30)
- Trial berakhir ≤ 3 hari → notifikasi `trial.ending`.
- Trial lewat `trial_ends_at` → subscription `expired`, tenant `subscription_status=expired`,
  notifikasi `subscription.expired`.
- `active` lewat `current_period_ends_at` → `past_due` + `grace_ends_at = now + plan.grace_days`,
  notifikasi `subscription.past_due`.
- `past_due` lewat `grace_ends_at` → `expired`.
- Data tenant tidak dihapus; akses tetap ditolak 402 selama langganan tidak aktif.

## Prorasi & permintaan perubahan
- `SubscriptionService::changePlan` menghitung kredit sisa periode langganan aktif
  (`SAAS_PRORATION_ENABLED=true` default) → invoice selisih atau credit note.
- Tenant mengajukan upgrade/downgrade/renew/cancel lewat `/app/workspace`; admin
  approve/reject di `/saas/billing`.

## Add-on & scheduled plan change (v1.2)
- Add-on (`plan_addons`/`tenant_addons`) menambah limit numerik (mis. `max_outlets` +2)
  atau mengaktifkan fitur (`feature_key` + `limit_value` null); dihitung `EntitlementService::limit`.
  Aktivasi oleh admin di `/saas/tenants/{id}` atau via request tenant (`type=addon`).
- Scheduled plan change: `scheduled_plan_id`, `scheduled_billing_cycle`, `scheduled_at` pada
  subscription; dieksekusi `SubscriptionService::applyScheduled()` oleh `saas:billing-cycle`
  saat waktunya tiba.

## Yang belum ada
- Kebijakan read-only saat expired (saat ini 402 penuh).
- Multi-add-on bundling & harga add-on per siklus khusus.

## Test
`SubscriptionBillingTest`, `UsageEntitlementTest`, `CorePlatformTest` (limit produk),
`CommercialOpsTest` (lifecycle command, prorasi, request flow).
