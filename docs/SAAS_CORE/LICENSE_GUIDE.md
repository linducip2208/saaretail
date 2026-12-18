# LICENSE GUIDE

## Konsep
- **Subscription** = hak komersial (plan & periode).
- **Entitlement** = akses produk/fitur tenant (`tenant_product_entitlements`).
- **License** = aktivasi aplikasi + batas perangkat (`product_licenses`, `license_devices`).

## Menerbitkan lisensi
Admin `/saas/tenants/{id}` → bagian Lisensi → pilih produk, batas perangkat, berlaku (hari).
Syarat: tenant harus memiliki entitlement produk aktif (jika belum, aktifkan dulu).
Lisensi dibuat `active`, key `LIC-...` acak 32 karakter, `expires_at` default +1 tahun.

## Operasi admin
- **Perpanjang**: status `active`, `revoked_at=null`, `expires_at=+1 tahun`.
- **Suspend**: status `suspended` (validasi gagal).
- **Cabut**: status `revoked`, `revoked_at=now`; token pendek yang sudah terbit otomatis
  tidak valid karena verifikasi token mengecek status lisensi live.
- **Cabut perangkat**: `POST /saas/licenses/{license}/devices/{device}/revoke`.

## Validasi dari aplikasi produk
`POST /api/core/v1/licenses/validate` (header `Authorization`, `X-Tenant-Slug`, `X-Product`):
```json
{"license_key":"LIC-...","device_id":"hp-kasir-1","device_name":"HP Kasir 1","platform":"android"}
```
- Validasi: key milik tenant+produk, status usable (active, belum revoked, belum kedaluwarsa),
  entitlement produk aktif.
- Aktivasi perangkat: idempoten untuk `device_id` sama; perangkat baru ditolak 402
  `DEVICE_LIMIT_REACHED` bila jumlah perangkat aktif ≥ `device_limit`.
- Respons sukses menyertakan `token` HMAC-SHA256 (payload `lid,tid,pid,exp`) berlaku 300 detik,
  ditandatangani `APP_KEY`. Token diverifikasi server-side `ProductLicenseService::verifyToken`
  (cek signature, expiry, status lisensi).
- Gagal validasi → 422 `{data:{valid:false, reason: LICENSE_NOT_FOUND|LICENSE_INACTIVE|PRODUCT_NOT_ENTITLED}}`.

## Keamanan
- Tidak ada license key hardcoded / token permanen.
- `APP_KEY` tidak boleh diubah setelah lisensi/token diterbitkan.
- Offline validation policy: belum ada mode offline jangka panjang; token pendek untuk validasi
  online. (Legacy whitelabel v3 tetap ada untuk instalasi single-DB.)

## Test
`CorePlatformTest::test_license_issue_validate_device_limit_and_revoke`,
`test_core_api_license_validate_and_device_limit`, `test_superadmin_license_panel_and_issue`.
