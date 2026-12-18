# SECURITY GUIDE

## Untuk operator/deployer
- Wajib HTTPS; cookie sesi `secure`, `http_only`, `same_site=lax`.
- `APP_KEY` disimpan di secret manager; backup terpisah; jangan regenerate setelah tenant ada.
- `LICENSE_DEV_BYPASS=false` di produksi.
- Batasi akses `/saas` (admin platform) — pertimbangkan IP allowlist / WAF.
- Pastikan `PROVISION_DB_*` hanya punya hak EXECUTE procedure; root MySQL tidak dipakai aplikasi.
- Backup `.enc` + kunci APP_KEY disimpan terpisah.
- Log Laravel tidak berisi password/secret; jangan aktifkan `APP_DEBUG=true` di produksi.
- Rotasi kredensial: `php artisan saas:rotate-tenant-credentials {slug}`.
- Review audit `/saas/audit` berkala.

## Untuk developer
- Semua akses data tenant lewat konteks tervalidasi (`TenantContext`/`EnsureTenantSession`/
  `EnsureCoreTenant`); selalu `restoreCentral()` di `finally`.
- Jangan menerima `tenant_id` dari input client.
- Gunakan `SaasModel` untuk tabel central (koneksi `central`); jangan menamai tabel central
  sama dengan tabel tenant.
- Semua keputusan bisnis (langganan, entitlement, kuota, lisensi, role) di backend.
- Validasi input dengan FormRequest/validate; gunakan binding; jangan interpolasi SQL.
- Upload: ekstensi dari MIME, sanitasi SVG/HTML, prefix tenant via `TenantFiles`.
- Webhook: verifikasi signature + nominal invoice; jangan percaya status dari client.
- Token lisensi: HMAC-SHA256 APP_KEY + TTL pendek; cek status lisensi live.

## Pelaporan & insiden
- Catat kejadian di `saas_audit_logs`; untuk insiden keamanan: suspend akun/tenant,
  cabut token (`DELETE /api/v1/tokens`, `/mfa/keluar-semua-perangkat`), rotasi kredensial DB tenant,
  periksa log request_id.

## Kontrol yang sudah diuji
Lihat `SECURITY_AUDIT.md` dan `TEST_REPORT.md` untuk daftar bukti test.
