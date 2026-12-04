# Security — catatan implementasi SaaS

- Kredensial tenant dienkripsi (`Crypt`, `APP_KEY`); rotasi via
  `saas:rotate-tenant-credentials` (procedure DEFINER-root); tidak di-log,
  tidak di response, tidak ke browser/Flutter.
- Provisioning: `EXECUTE`-only (2 procedure DEFINER-root); pola GRANT tidak
  dipakai karena tidak bisa menurunkan hak spesifik-DB (terverifikasi).
- Webhook: HMAC-SHA256 wajib (`SAAS_WEBHOOK_SECRET`); tanpa secret → 401.
- Rate-limit: registrasi/login `throttle:10,1`, webhook `30,1`.
- Tenant gagal → 404 generik (anti-enumerasi); password hashing bcrypt(12);
  upload/SVG sanitizer tetap berlaku di tenant.
- Keterbatasan jujur: tanpa pembayaran online sungguhan (webhook siap +
  verifikasi manual; kredensial gateway produksi belum diisi),
  `move-tenant` antar-server dan pengiriman SEO masih menunggu verifikasi
  lingkungan multi-server, dan file backup besar dimuat seluruhnya di memori
  saat enkripsi (cukup untuk skala tenant UKM; chunked-streaming bila perlu).
