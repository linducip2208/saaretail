# 15 — AUTHENTICATION & AUTHORIZATION

## Autentikasi

- **Admin platform**: guard `saas` (`saas_users`), password bcrypt, TOTP MFA
  (`mfa_secret` terenkripsi, recovery codes), lockout 5 gagal/5 menit per email+IP,
  `login_histories`, session regenerate, CSRF.
- **Tenant web**: identitas pusat `global_users` + `tenant_memberships` + sesi tenant +
  cookie httpOnly `tenant_slug`; `/login` → `/lanjut` → `/app`; email verification; reset
  password broker central; MFA; picker multi-tenant `/pilih-toko`.
- **API user**: `POST /api/v1/login` (email+password global user, `tenant_slug`/`X-Tenant-Slug`
  opsional; multi-tenant 409 `MULTIPLE_TENANTS`); token Sanctum DB tenant; `auth:api`.
- **API key company**: `X-Api-Key: sk_live_...`; disimpan hash SHA-256 + prefix; dapat
  dicabut; `last_used_at`; tenant mismatch 403; hanya untuk `/api/core/v1/integration/*`.
- **Event masuk**: HMAC-SHA256 raw body `X-Core-Signature` (APP_KEY); `hash_equals`.
- **Webhook payment**: HMAC generic (`X-Saas-Signature`) / Midtrans SHA512 signature_key.

## Otorisasi

- `ResolveTenant`: host TenantDomain / custom domain `TenantBrandingProfile` terverifikasi /
  header API `X-Tenant-Slug` / cookie; fail-closed ke central.
- `EnsureCoreTenant`: tenant active + user + `tenant_memberships` aktif + tidak suspended +
  validasi `X-Branch-Id` terhadap outlet & `user_outlet`.
- `EnsureProductEntitlement`: `X-Product` wajib + entitlement aktif/plan.
- `EnsureTenantSession`: sesi + membership + tenant active + subscription + entitlement
  pos-retail; `EnsureTenantActive`, `CheckSubscription`.
- `saas.can:<permission>` untuk route admin; controller cek role manajerial untuk aksi
  sensitif (profile, branding, api key, webhook, provision, reports/users/financial API).
- Resource berdasarkan ID divalidasi kepemilikan (404/403); `outlet_id`/`branch_id` di luar
  scope → 403. Bukti test: `CentralSecurityTest`, `CentralApiAuthTest`, `TenantWebLoginTest`,
  `ApiOutletIsolationTest`, `CompanyProfileAndApiTest`, `WhiteLabelPlatformTest`.
