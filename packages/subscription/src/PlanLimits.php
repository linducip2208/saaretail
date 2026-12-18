<?php

namespace SaasCore\Subscription;

/**
 * Evaluasi limit/entitlement plan dan kuota pemakaian (soft/hard/overage).
 */
final class PlanLimits
{
    public function __construct(
        private readonly array $limits,
        private readonly array $features = [],
        private readonly int $softLimitPercent = 80,
    ) {}

    public function allowed(string $featureKey): bool
    {
        return (bool) ($this->features[$featureKey] ?? false);
    }

    public function limit(string $key): ?int
    {
        if (! array_key_exists($key, $this->limits) || $this->limits[$key] === null) {
            return null; // unlimited
        }

        return max(0, (int) $this->limits[$key]);
    }

    public function evaluate(string $key, int $used, int $overageUnitPrice = 0): array
    {
        $limit = $this->limit($key);
        if ($limit === null) {
            return ['key' => $key, 'used' => $used, 'limit' => null, 'percent' => null,
                'status' => 'unlimited', 'overage_units' => 0, 'overage_cost' => 0];
        }
        $percent = $limit > 0 ? round($used / $limit * 100, 1) : ($used > 0 ? 100.0 : 0.0);
        $status = $used >= $limit ? 'hard' : ($percent >= $this->softLimitPercent ? 'soft' : 'ok');
        $overage = max(0, $used - $limit);

        return ['key' => $key, 'used' => $used, 'limit' => $limit, 'percent' => $percent,
            'status' => $status, 'overage_units' => $overage, 'overage_cost' => $overage * max(0, $overageUnitPrice)];
    }
}
