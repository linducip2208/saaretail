# ENVIRONMENT CONFIGURATION

Daftar variabel lingkungan (nilai rahasia TIDAK dicantumkan di dokumen ini).

## Aplikasi
- `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE`
- `SAAS_CORE_API_VERSION` (default `1.0.0`), `SAAS_APP_VERSION` (default `2.25.0`)

## Database
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `CENTRAL_DB_CONNECTION`, `CENTRAL_DB_HOST`, `CENTRAL_DB_PORT`, `CENTRAL_DB_DATABASE`,
  `CENTRAL_DB_USERNAME`, `CENTRAL_DB_PASSWORD`
- `TENANT_DB_HOST`, `TENANT_DB_PORT`, `TENANT_DB_PREFIX` (default `retail_tenant_`)
- `PROVISION_DB_HOST`, `PROVISION_DB_PORT`, `PROVISION_DB_USERNAME`, `PROVISION_DB_PASSWORD`
- `SAAS_TENANT_SQLITE_DIR` (khusus test/dev mode sqlite)

## SaaS & billing
- `SAAS_CENTRAL_DOMAIN`
- `SAAS_TRIAL_PLAN`, `SAAS_TRIAL_DAYS`
- `SAAS_WEBHOOK_SECRET` (HMAC webhook billing generik)
- `MIDTRANS_SERVER_KEY` (kosong = provider Midtrans nonaktif)
- `SAAS_PRORATION_ENABLED` (default `true`)
- `SAAS_NOTIFICATION_WEBHOOK_URL` (kosong = channel webhook skipped)
- `SAAS_WHATSAPP_ENDPOINT`, `SAAS_WHATSAPP_TOKEN` (kosong = channel WhatsApp skipped)
- `SAAS_PUSH_ENDPOINT` (kosong = channel push skipped)
- `SAAS_NOTIFICATION_RATE_LIMIT` (default 60 per menit per event+channel+recipient)
- `GITHUB_TOKEN` (opsional; read-only untuk private repo / rate limit; jangan hardcode)
- `GITHUB_API_URL` (default `https://api.github.com`), `GITHUB_TIMEOUT` (default 20)

## Auth, queue, mail, cache
- `AUTH_GUARD` (default `web`), `SESSION_DRIVER`, `SESSION_SECURE_COOKIE`
- `QUEUE_CONNECTION` (`database`/`redis`), `CACHE_STORE`
- `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`
- `SANCTUM_STATEFUL_DOMAINS`, `SANCTUM_EXPIRATION` (bila diatur)

## Lisensi legacy
- `LICENSE_DEV_BYPASS` (hanya dev/test; produksi `false`)
- Variabel whitelabel/lisensi lain lihat `config/license.php` & `.env.example`.

## Aturan
- Jangan pernah commit `.env`.
- Jangan generate ulang `APP_KEY` setelah tenant ada (kredensial DB tenant & backup `.enc` terenkripsi dengan APP_KEY).
- `.env.production.example` tersedia sebagai template tanpa secret.
