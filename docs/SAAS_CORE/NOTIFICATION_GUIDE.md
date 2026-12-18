# NOTIFICATION GUIDE

Engine pusat: `App\Services\Saas\NotificationService`, tabel `saas_notifications`
(riwayat pengiriman) + `saas_notification_preferences` (preferensi user).

## Channel
| Channel | Aktif bila | Keterangan |
|---|---|---|
| `in_app` | selalu | tercatat & tampil di `/saas/notifications` dan ringkasan `/app/workspace` |
| `email` | ada alamat email | dikirim via `Mail` Laravel; gagal tercatat `failed` |
| `webhook` | `SAAS_NOTIFICATION_WEBHOOK_URL` diisi | POST JSON + header `X-Saas-Signature` HMAC-SHA256(raw body, APP_KEY) |
| `whatsapp` | `SAAS_WHATSAPP_ENDPOINT` + `SAAS_WHATSAPP_TOKEN` diisi | adapter HTTP generik; kosong → `skipped` |
| `push` | `SAAS_PUSH_ENDPOINT` diisi | adapter HTTP generik; kosong → `skipped` |

Tidak ada credential hardcoded; channel tanpa konfigurasi berstatus `skipped` (bukan
diklaim terkirim).

## Event yang dikirim sistem
- `tenant.registered`, `tenant.provisioned`, `tenant.suspended`, `tenant.reactivated`, `tenant.archived`
- `trial.ending`, `subscription.past_due`, `subscription.expired`
- `subscription.request_approved`, `subscription.request_rejected`
- `invoice.created`, `payment.received`, `payment.failed`, `billing.refunded`
- `support.reply`, `security.login_locked`

## Preferensi user
Tenant owner/admin dapat mengatur checkbox per event × channel (`in_app`, `email`) di
`/app/workspace` bagian **Preferensi notifikasi** (disimpan per `global_users`).
Bila preferensi `enabled=false`, notifikasi event+channel tersebut berstatus `skipped`.

## Rate limit & retry
- Rate limit default 60 notifikasi/menit per event+channel+recipient
  (`SAAS_NOTIFICATION_RATE_LIMIT`); kelebihan → `skipped`.
- Setiap baris mencatat `status`, `attempts`, `error`, `sent_at`, `payload`.
- Belum ada worker retry otomatis; kegagalan dapat diproses ulang manual dari data baris
  (roadmap: job retry backoff).

## Monitoring
- Admin: `/saas/notifications` (filter status & event).
- Tenant: 10 notifikasi `in_app` terbaru di `/app/workspace`.

## Template & retry (v1.2)
- `saas_notification_templates`: override subject/body per `event+channel` dengan placeholder
  `{title}`, `{body}`, `{tenant}`, `{event}`; dikelola di `/saas/notifications`.
- `saas:notifications:retry` (terjadwal tiap 5 menit) mencoba ulang baris `failed`
  maksimal 3 percobaan; juga tersedia tombol **Retry failed** di panel.

## Test
`CommercialOpsTest::test_notification_preferences_skip_and_unconfigured_adapters`,
`test_billing_cycle_command_transitions_and_notifications`,
`AdvancedPlatformTest::test_notification_template_rendering_and_retry_failed`.
