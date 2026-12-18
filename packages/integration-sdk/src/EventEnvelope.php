<?php

namespace SaasCore\IntegrationSdk;

/**
 * Envelope event standar lintas aplikasi + signature HMAC SHA-256 + idempotency.
 */
final class EventEnvelope
{
    public function __construct(
        public readonly string $eventId,
        public readonly string $eventType,
        public readonly int $version,
        public readonly string $companyId,
        public readonly string $productSlug,
        public readonly ?string $branchId,
        public readonly string $occurredAt,
        public readonly string $correlationId,
        public readonly array $payload,
    ) {}

    public static function create(
        string $eventType,
        string $companyId,
        string $productSlug,
        array $payload,
        ?string $branchId = null,
        ?string $eventId = null,
        ?string $correlationId = null,
        int $version = 1
    ): self {
        return new self(
            $eventId ?: bin2hex(random_bytes(16)),
            $eventType,
            $version,
            $companyId,
            $productSlug,
            $branchId,
            gmdate('c'),
            $correlationId ?: bin2hex(random_bytes(8)),
            $payload
        );
    }

    public function toJson(): string
    {
        return json_encode([
            'event_id' => $this->eventId,
            'event_type' => $this->eventType,
            'version' => $this->version,
            'company_id' => $this->companyId,
            'product_slug' => $this->productSlug,
            'branch_id' => $this->branchId,
            'occurred_at' => $this->occurredAt,
            'correlation_id' => $this->correlationId,
            'payload' => $this->payload,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function signRaw(string $raw, string $secret): string
    {
        return hash_hmac('sha256', $raw, $secret);
    }

    public static function verifyRaw(string $raw, string $signature, string $secret): bool
    {
        return $signature !== '' && hash_equals(self::signRaw($raw, $secret), $signature);
    }
}
