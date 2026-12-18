# EVENT BUS & CROSS-PRODUCT EVENTS — SAAS CORE v2.30.0

## 1. Tujuan

Menghubungkan produk POS (database terisolasi masing-masing) dengan SAAS CORE untuk:
- laporan finansial konsolidasi lintas produk,
- notifikasi/webhook ke company,
- integrasi pihak ketiga (ERP) via webhook company bertanda tangan,
- replay & audit bila pengiriman gagal.

## 2. Kontrak event yang didukung (`EventBusService::SUPPORTED_EVENTS`)

`sale.completed`, `sale.refunded`, `payment.received`, `payment.refunded`,
`expense.recorded`, `purchase.received`, `inventory.summary`, `outlet.created`,
`outlet.updated`, `financial.period.closed`.

### Format request masuk (`POST /api/core/v1/events`)

Header:
- `Authorization: Bearer <token>` (token API user company),
- `X-Tenant-Slug: <slug-company>`,
- `X-Product: <slug-produk>` (wajib; middleware `EnsureProductEntitlement` memeriksa
  entitlement produk),
- `X-Core-Signature: <hex HMAC-SHA256 raw body>` — secret default `APP_KEY`
  (`EventBusService::sign/verify`, perbandingan `hash_equals`),
- opsional `X-Correlation-Id`.

Body JSON:
```json
{
  "event_id": "uuid (opsional; jika kosong server membuat UUID)",
  "event_type": "sale.completed",
  "occurred_at": "2026-12-18",
  "currency": "IDR",
  "outlet_id": "1",
  "data": {
    "outlet_id": "1",
    "currency": "IDR",
    "occurred_at": "2026-12-18",
    "gross_sales": 100000,
    "discounts": 5000,
    "tax": 11000,
    "cogs": 60000,
    "cash_collected": 90000,
    "receivable": 11000
  }
}
```

Respons:
- 202 `{data: {event_id, duplicate: false, status: "processed", inbox_id}}` untuk event baru.
- 200 `{data: {..., duplicate: true}}` untuk `event_id` yang sudah pernah diterima (idempoten;
  tidak membuat entry finansial/outbox ganda).
- 401 `EVENT_SIGNATURE_INVALID` bila signature kosong/salah.
- 422 `EVENT_UNSUPPORTED` bila tipe event tidak didukung.
- 403 `PRODUCT_NOT_ENTITLED` / 400 `PRODUCT_REQUIRED` dari middleware entitlement.

`product_id` dan `product_tenant_id` diturunkan server-side dari `X-Product` + tenant token;
tidak pernah dipercaya dari body.

## 3. Skema

| Tabel | Fungsi |
|---|---|
| `event_inbox` | event masuk per consumer (`core`), unik `(consumer, event_id)`, status `received|processed|failed|dead_letter`, payload, error, attempts |
| `event_outbox` | event keluar untuk webhook company, unik `event_id`, status `pending|delivered|failed|dead_letter`, attempts, `available_at`, `delivered_at`, `last_error` |
| `company_webhooks` | URL webhook per company, `secret_enc` terenkripsi, filter `events` JSON (null = semua), `active`, status terakhir |
| `financial_entries` | ledger finansial immutable dari event, `entry_key` unik, currency, period, outlet, source event |
| `financial_source_status` | status sinkronisasi terakhir per company+product+outlet |

## 4. Pemrosesan

1. `ingest()` — cek duplikat inbox; simpan event; `FinancialReportService::applyEvent()`
   menulis entry finansial (idempoten via `entry_key = event_id:entry_type:outlet`);
   tandai inbox `processed`; publish ke outbox untuk diteruskan ke webhook company;
   audit `event.ingested`. Jika pemrosesan gagal, inbox `failed` + error dicatat lalu
   exception dilempar ulang.
2. `processOutbox()` (command `saas:events:process`, dijadwalkan tiap menit):
   - ambil outbox `pending|failed` dengan `attempts < 3` dan `available_at <= now()`;
   - kirim ke setiap webhook company yang aktif dan cocok filter event;
   - body JSON `{event_id, event_type, event_version, occurred_at, correlation_id, data}`;
   - header: `X-Core-Event`, `X-Core-Event-Id`, `X-Core-Event-Version`,
     `X-Core-Correlation-Id`, `X-Core-Signature` = HMAC-SHA256 raw body dengan secret
     webhook (terdekripsi dari `secret_enc`);
   - sukses 2xx → `delivered`; gagal → `failed` dengan backoff `attempts * 2` menit;
     mencapai 3 attempt → `dead_letter`;
   - status & error terakhir dicatat di `company_webhooks`.
3. `replay(eventId)` — reset outbox ke `pending`, attempts 0, audit `event.replayed`.

## 5. Webhook company & API key (workspace company)

- `/app/workspace` bagian API Credentials & Webhook:
  - buat API key (`sk_live_...`): plaintext hanya ditampilkan sekali via flash session;
    disimpan `key_hash` SHA-256 + prefix; dapat dicabut (`revoked_at`); audit
    `company.api_key_created`.
  - tambah webhook (URL tervalidasi, filter event dipisah koma, secret acak 40 char
    terenkripsi `APP_KEY`); toggle aktif/nonaktif; hapus; audit `company.webhook_created`.
  - semua aksi hanya owner/admin/manager dan dibatasi ke `tenant_id` company aktif
    (resource company lain → 404).

## 6. Bukti test

`tests/Feature/Saas/EventReportingTest.php`:
- signature salah 401, ingest idempoten, duplikat 200;
- pengiriman webhook dengan signature terverifikasi, retry, dead-letter, replay;
- manajemen API key/webhook + isolasi cross-company;
- event tidak didukung ditolak 422 (tercakup validasi service/endpoint).

Lihat `TEST_EVIDENCE.md` untuk angka eksekusi.
