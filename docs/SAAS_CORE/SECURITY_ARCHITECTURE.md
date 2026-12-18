# SECURITY ARCHITECTURE — SAAS CORE

## 1. Kontrol yang terpasang (existing + sesi ini)

| Kontrol | Implementasi | Bukti test |
|---|---|---|
| Password hashing | bcrypt (cast `hashed`) | semua test auth |
| Brute-force lockout | 5 gagal / 5 menit per email+IP | `TenantWebLoginTest::test_lockout_after_repeated_failures` |
| Email verification | signed URL 24 jam | `CentralSecurityTest` |
| MFA TOTP + recovery | `Totp`, `CentralMfaController` | `TotpTest`, `CentralSecurityTest` |
| Reset password | broker `global_users`, respons generik | `CentralSecurityTest` |
| Session fixation | `session()->regenerate()` tiap login/MFA | `TenantWebLoginTest`, `CentralSecurityTest` |
| Token revocation | Sanctum delete token / revoke all / logout all devices | test API existing |
| CSRF | middleware web Laravel; `/pos/checkout` tidak dikecualikan | `PosCsrfRecoveryTest` |
| Tenant isolation | DB terpisah + membership + branch check | `TenantIsolationTest`, `CorePlatformTest` |
| Header tenant di web | `X-Tenant-Slug` hanya diterima di `api/*` | `CorePlatformTest` |
| Produk entitlement | middleware + service server-side (402/403) | `CorePlatformTest` |
| License token | HMAC-SHA256 APP_KEY, TTL 300 detik, cek status lisensi live | `CorePlatformTest` |
| Secret management | kredensial tenant `Crypt`, secret env tidak di-log, panel tidak menampilkan password | `ProvisioningTest` |
| Webhook billing | HMAC SHA256 raw body; Midtrans SHA512; secret kosong → 401 | `SubscriptionBillingTest` |
| Idempotency pembayaran | status invoice dicek; test alur verifikasi | `SubscriptionBillingTest` |
| Audit logging | `saas_audit_logs` + `CentralAuthService::audit` | `CentralSecurityTest` |
| Upload aman | ekstensi dari MIME, SVG disanitasi, base64 diverifikasi | `UploadSecurityTest`, `BrandUploadTest` |
| XSS | `HtmlSanitizer`, Blade escaping | `CmsTest`, `SecurityHardeningTest` |
| SQL injection | Eloquent/query binding; identifier provisioning divalidasi regex + bound param | `ProvisioningTest` |
| Rate limiting | login 10/menit, daftar 10/menit, webhook 30/menit, API 120/menit, Core 120/menit | route definitions |
| Error tidak bocor | QueryException API → pesan generik + request_id | `ApiSecurityTest` |
| Least privilege DB | user MySQL tenant hanya DB sendiri; provisioner hanya EXECUTE procedure | `docs/DATABASE_PER_TENANT.md` |
| Backup encryption | `BackupCrypto` streaming `.enc` | `BackupStreamingTest`, `TenantLifecycleTest` |

## 2. Ancaman yang tersisa / belum lengkap

1. **HA & off-site backup** central belum ada (infra).
2. **Session device tracking** web belum tersimpan per baris.
3. **OAuth2/OIDC** eksternal belum diimplementasikan; auth memakai kredensial pusat + MFA.
4. **Uji penetrasi eksternal / scanner SAST** belum dijalankan pada sesi ini; `pint` pre-existing
   dicatat di audit sebelumnya.
5. **Uji beban konkuren** multi-tenant belum dijalankan.
6. **Dunning/billing otomatis** belum ada (manual + webhook).
7. **SSRF**: tidak ada fitur fetch URL arbitrer baru; webhook hanya menerima inbound.
8. **File upload storage URL**: pastikan Nginx melindungi direktori tenant sesuai deploy guide.

## 3. Prinsip

- Semua keputusan akses (tenant, produk, cabang, langganan, lisensi, admin) ditegakkan
  server-side; UI hanya cermin.
- Fail-closed: konteks tidak valid → 401/402/403/404 generik tanpa enumerasi.
- Tidak ada secret hardcoded; `.env` tidak di-commit.
