# 20 — EVENT BUS ARCHITECTURE

## Skema

- `event_inbox`: consumer default `core`, `event_id`, `event_type`, `event_version`,
  `company_tenant_id`, `product_tenant_id`, `product_id`, payload JSON, correlation_id,
  status (`received|processed|failed|dead_letter`), attempts, last_error, processed_at;
  unique `(consumer,event_id)`.
- `event_outbox`: `event_id` unique, tipe/versi, payload, context, correlation_id, status
  (`pending|delivered|failed|dead_letter`), attempts, available_at, last_error, delivered_at.
- `financial_entries` (immutable ledger hasil event, entry_key unik) dan
  `financial_source_status` (last event per company/product/outlet).
- `company_webhooks` (secret terenkripsi, filter event, active, last_status/error).

## Alur

1. `POST /api/core/v1/events` (auth user + `X-Product` entitled + `X-Core-Signature`
   HMAC-SHA256 raw body). Event type harus di `EventBusService::SUPPORTED_EVENTS` (event
   generik + `resto.*`, `workshop.*`, `laundry.*`, `pharmacy.*`).
2. `EventBusService::ingest`: duplikat `event_id` → 200 duplicate; simpan inbox; apply ke
   `FinancialReportService` (idempotent per entry_key); tandai processed; publish outbox;
   audit `event.ingested`.
3. `saas:events:process` (scheduler tiap menit) mengirim outbox ke webhook company aktif
   dengan header `X-Core-Event`, `X-Core-Event-Id`, `X-Core-Event-Version`,
   `X-Core-Correlation-Id`, `X-Core-Signature` (HMAC secret webhook); sukses → delivered;
   gagal → failed + backoff `attempts*2` menit; 3 attempt → dead_letter; `replay(eventId)`
   reset ke pending + audit.

## Jaminan

- Event tidak menyebabkan duplikasi transaksi/entry (unique keys).
- Kegagalan kirim tidak mencampur tenant; context dibawa di row outbox.
- Monitoring: status outbox/inbox, dead-letter, audit.
- Bukti: `EventReportingTest`, `ProductBlueprintTest`.
- Gap: rotasi secret event per produk belum; live webhook eksternal BLOCKED.
