# API Compatibility — Flutter × Laravel v2.22.3

## 1. Paritas route vs dokumen (audit 2026-12-06, perintah nyata)

```bash
php artisan route:list --path=api/v1 --json   # → 121 route
```

dibandingkan terhadap `docs/API.md` (kontrak inti) +
`docs/API_CONTRACT_MOBILE_PARITY.md` (14 grup modul).
Hasil: semua endpoint v2.14 (PO `order`/`cancel`, `stock-transfers/{id}`,
`returns/{id}/reject`, `DELETE suppliers/{id}`) tercakup di dokumen paritas.
Tidak ada endpoint yatim yang dipakai kontrak tapi hilang dari route.

## 2. Kontrak yang dijaga (ardino, tanpa versi mayor)

- Auth: `POST /api/v1/login` 1-tenant → `{token, user}` (kompatibel mundur);
  multi-tenant → 409 `MULTIPLE_TENANTS + tenants`; hint asing → 403
  `TENANT_FORBIDDEN`. Flutter: pemilih toko + header opsional.
- Envelope: list `{data, meta}`; `per_page` cap 100; error 422
  `{message, errors}`; kode `TRANSACTION_LIMIT_REACHED` /
  `STORAGE_LIMIT_REACHED` via 402 (backend; layar khusus Flutter = P1 terbuka
  di repo terpisah).
- Idempotency: `client_uuid` ganda → `200 {duplicate:true}`; guard status
  (`ordered/received/approved/rejected`) idempoten 200.
- Branding Flutter: `GET /api/v1/brand` publik mengirim `name` (alias
  `business_name`) — diverifikasi live.
- Offline: `POST /orders/sync-batch` (maks 50) + status per-order
  (`created`/`duplicate`), pola `MobileParityApiTest` hijau.

## 3. Batasan jujur

- Repo Flutter terpisah (`posretailflutter`) tidak ada di workspace ini;
  kompatibilitas diverifikasi dari sisi backend (kontrak + tes) + probe
  401-vs-404 bersejarah, bukan build APK/instrumentasi HP di sesi ini.
- Printer BLE/cetak struk & kamera: butuh HP fisik (P1 terbuka).
