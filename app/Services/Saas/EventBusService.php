<?php

namespace App\Services\Saas;

use App\Models\Saas\CompanyWebhook;
use App\Models\Saas\EventInbox;
use App\Models\Saas\EventOutbox;
use App\Models\Saas\FinancialSourceStatus;
use App\Models\Saas\SaasAuditLog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Cross-product event bus: outbox/inbox, signed delivery, idempotency,
 * retry/backoff, dead-letter, replay, audit.
 */
class EventBusService
{
    public const SUPPORTED_EVENTS = [
        'sale.completed', 'sale.refunded', 'payment.received', 'payment.refunded',
        'expense.recorded', 'purchase.received', 'inventory.summary',
        'outlet.created', 'outlet.updated', 'financial.period.closed',
        // Domain-specific product events (blueprint 5 produk POS).
        'resto.order.completed', 'resto.order.refunded', 'resto.purchase.received',
        'workshop.service.invoiced', 'workshop.service.refunded', 'workshop.purchase.received',
        'laundry.order.completed', 'laundry.order.refunded', 'laundry.purchase.received',
        'pharmacy.sale.dispensed', 'pharmacy.sale.refunded', 'pharmacy.purchase.received',
        'pharmacy.expiry.writeoff',
    ];

    public function __construct(private FinancialReportService $financial) {}

    public function sign(string $rawBody, ?string $secret = null): string
    {
        return hash_hmac('sha256', $rawBody, $secret ?: (string) config('app.key'));
    }

    public function verify(string $rawBody, string $signature, ?string $secret = null): bool
    {
        return hash_equals($this->sign($rawBody, $secret), $signature);
    }

    /** @param array<string,mixed> $context */
    public function publish(string $eventType, array $payload, array $context = [], ?string $correlationId = null, ?string $eventId = null): EventOutbox
    {
        if (! in_array($eventType, self::SUPPORTED_EVENTS, true)) {
            throw new \InvalidArgumentException('Event tidak didukung: '.$eventType);
        }
        return EventOutbox::firstOrCreate(
            ['event_id' => $eventId ?: (string) Str::uuid()],
            [
                'event_type' => $eventType,
                'event_version' => 'v1',
                'company_tenant_id' => $context['company_tenant_id'] ?? null,
                'product_tenant_id' => $context['product_tenant_id'] ?? null,
                'product_id' => $context['product_id'] ?? null,
                'payload' => $payload,
                'correlation_id' => $correlationId,
                'status' => 'pending',
                'attempts' => 0,
                'available_at' => now(),
            ]
        );
    }

    /**
     * Terima event dari POS (inbox idempoten), proses ke financial ledger, lalu outbox untuk webhook.
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $context
     */
    public function ingest(string $eventType, array $payload, array $context, ?string $eventId = null, ?string $correlationId = null): array
    {
        if (! in_array($eventType, self::SUPPORTED_EVENTS, true)) {
            throw new \InvalidArgumentException('Event tidak didukung: '.$eventType);
        }
        $eventId = $eventId ?: ($payload['event_id'] ?? (string) Str::uuid());
        $existing = EventInbox::where('consumer', 'core')->where('event_id', $eventId)->first();
        if ($existing) {
            return ['duplicate' => true, 'inbox' => $existing];
        }
        $inbox = EventInbox::create([
            'consumer' => 'core',
            'event_id' => $eventId,
            'event_type' => $eventType,
            'event_version' => 'v1',
            'company_tenant_id' => $context['company_tenant_id'] ?? null,
            'product_tenant_id' => $context['product_tenant_id'] ?? null,
            'product_id' => $context['product_id'] ?? null,
            'payload' => $payload,
            'correlation_id' => $correlationId,
            'status' => 'received',
        ]);
        try {
            $this->financial->applyEvent($inbox);
            $inbox->update(['status' => 'processed', 'processed_at' => now(), 'attempts' => 1, 'last_error' => null]);
            // Teruskan ke outbox untuk subscriber webhook company.
            $this->publish($eventType, $payload, $context, $correlationId, $eventId);
            SaasAuditLog::create([
                'tenant_id' => $context['company_tenant_id'] ?? null,
                'action' => 'event.ingested',
                'detail' => $eventType.' event '.$eventId.' diterima.',
            ]);
        } catch (\Throwable $e) {
            $inbox->update(['status' => 'failed', 'attempts' => $inbox->attempts + 1, 'last_error' => substr($e->getMessage(), 0, 1000)]);
            throw $e;
        }

        return ['duplicate' => false, 'inbox' => $inbox->fresh()];
    }

    /** Proses outbox: kirim ke company webhook aktif dengan signature & retry/DLQ. */
    public function processOutbox(?string $eventId = null, int $limit = 50): array
    {
        $stats = ['processed' => 0, 'delivered' => 0, 'failed' => 0, 'dead_letter' => 0];
        $query = EventOutbox::whereIn('status', ['pending', 'failed'])
            ->where('attempts', '<', 3)
            ->where(fn ($q) => $q->whereNull('available_at')->orWhere('available_at', '<=', now()));
        if ($eventId) {
            $query->where('event_id', $eventId);
        }
        foreach ($query->orderBy('id')->limit($limit)->get() as $event) {
            $stats['processed']++;
            $webhooks = CompanyWebhook::where('tenant_id', $event->company_tenant_id)->where('active', true)->get()
                ->filter(fn ($w) => empty($w->events) || in_array($event->event_type, (array) $w->events, true));
            $ok = true;
            $errors = [];
            foreach ($webhooks as $webhook) {
                try {
                    $body = json_encode([
                        'event_id' => $event->event_id,
                        'event_type' => $event->event_type,
                        'event_version' => $event->event_version,
                        'occurred_at' => $event->created_at?->toIso8601String(),
                        'correlation_id' => $event->correlation_id,
                        'data' => $event->payload,
                    ]);
                    $secret = Crypt::decryptString($webhook->secret_enc);
                    $res = Http::withHeaders([
                        'X-Core-Event' => $event->event_type,
                        'X-Core-Event-Id' => $event->event_id,
                        'X-Core-Event-Version' => $event->event_version,
                        'X-Core-Correlation-Id' => (string) $event->correlation_id,
                        'X-Core-Signature' => $this->sign((string) $body, $secret),
                    ])->timeout(5)->withBody((string) $body, 'application/json')->post($webhook->url);
                    if (! $res->successful()) {
                        throw new \RuntimeException('HTTP '.$res->status());
                    }
                    $webhook->update(['last_status' => 'ok', 'last_called_at' => now(), 'last_error' => null]);
                } catch (\Throwable $e) {
                    $ok = false;
                    $errors[] = $webhook->id.': '.$e->getMessage();
                    $webhook->update(['last_status' => 'failed', 'last_called_at' => now(), 'last_error' => substr($e->getMessage(), 0, 500)]);
                }
            }
            $attempts = $event->attempts + 1;
            if ($ok) {
                $event->update(['status' => 'delivered', 'attempts' => $attempts, 'delivered_at' => now(), 'last_error' => null]);
                $stats['delivered']++;
            } else {
                $dead = $attempts >= 3;
                $event->update([
                    'status' => $dead ? 'dead_letter' : 'failed',
                    'attempts' => $attempts,
                    'last_error' => substr(implode(' | ', $errors), 0, 1000),
                    'available_at' => now()->addMinutes($attempts * 2),
                ]);
                $stats[$dead ? 'dead_letter' : 'failed']++;
            }
        }

        return $stats;
    }

    public function replay(string $eventId): ?EventOutbox
    {
        $event = EventOutbox::where('event_id', $eventId)->first();
        if (! $event) {
            return null;
        }
        $event->update(['status' => 'pending', 'attempts' => 0, 'available_at' => now(), 'last_error' => null, 'delivered_at' => null]);
        SaasAuditLog::create(['action' => 'event.replayed', 'detail' => 'Replay event '.$eventId.'.']);

        return $event->fresh();
    }
}
