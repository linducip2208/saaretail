# Security — catatan implementasi SaaS

- Kredensial tenant dienkripsi (`Crypt`, `APP_KEY`); tidak di-log, tidak di
  response, tidak ke browser/Flutter. Putar via `saas_provision_tenant`
  ulang + update `tenant_database_connections.rotated_at` (prosedur manual;
  otomatisasi rotasi terjadwal belum ada — lihat keterbatasan).
- Provisioning: `EXECUTE`-only (2 procedure DEFINER-root); pola GRANT tidak
  dipakai karena tidak bisa menurunkan hak spesifik-DB (terverifikasi).
- Webhook: HMAC-SHA256 wajib (`SAAS_WEBHOOK_SECRET`); tanpa secret → 401.
- Rate-limit: registrasi/login `throttle:10,1`, webhook `30,1`.
- Tenant gagal → 404 generik (anti-enumerasi); password hashing bcrypt(12);
  upload/SVG sanitizer tetap berlaku di tenant.
- Keterbatasan jujur: rotasi kredensial otomatis, retensi backup terenkripsi
  at-rest (gzip belum dienkripsi — gunakan enkripsi disk server), dan
  pemisahan storage file per tenant (konvensi prefix; driver terisolasi
  penuh belum diimplementasikan) belum ada.
