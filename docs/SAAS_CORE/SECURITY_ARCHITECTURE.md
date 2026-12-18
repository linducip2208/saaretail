# 25 — SECURITY ARCHITECTURE

## Kontrol yang diterapkan

- **Auth**: password bcrypt; MFA TOTP + recovery; lockout login admin; sesi regenerate;
  verifikasi email; reset password token; token Sanctum; API key hash SHA-256 dapat dicabut.
- **Authorization**: middleware `saas.can`, `EnsureCoreTenant`, `EnsureTenantSession`,
  `EnsureProductEntitlement`, `EnsureTenantActive`, `CheckSubscription`, `EnsureReseller`;
  cek kepemilikan resource (404/403); scope outlet backend.
- **CSRF/XSS**: token CSRF form web; escaping Blade; `CmsService::sanitize`; SVG sanitizer
  existing; upload allowlist MIME + nama acak (media/tiket/logo).
- **Injection/SSRF**: Eloquent query binding; validasi URL/domain; URL menu allowlist;
  `TenantFiles` menolak path traversal `..`; guard path foto.
- **Secrets**: kredensial DB/secret webhook/reseller token terenkripsi `APP_KEY`; secret
  hanya env; tidak ditulis log; API key hanya plaintext sekali tampil.
- **Webhook/signature**: event HMAC-SHA256, webhook company HMAC per-secret, payment
  HMAC/Midtrans SHA512, replay/duplicate key protections.
- **File access**: storage scope tenant/product; support attachment disk local + download
  berotorisasi; delete media mempertimbangkan referensi.
- **Rate limit & audit**: throttle API/login/webhook/leads; `saas_audit_logs`,
  `login_histories`, audit provisioning/media/branding/domain/CMS/lead.
- **Monitoring**: `/up`, `saas:health`, `saas:monitor`, event dead-letter/outbox.

## Temuan & status

Tidak ada temuan Critical/High terbuka pada kode yang diaudit (F-01..F-05 fixed; kontrol
v1.1–v2.33 teruji di `SECURITY_AUDIT.md`). Belum: pentest eksternal, dependency
vulnerability scan, load/concurrency security test, secret management KMS.

## Prinsip

Jangan menonaktifkan middleware keamanan untuk test; jangan longgar authorization; jangan
menaruh credential di frontend/source; jangan klaim aman tanpa bukti.
