<?php

namespace SaasCore\EntitlementEngine;

use DateTimeImmutable;

/**
 * Resolver entitlement terpusat: plan limits/features + addon bonus + status langganan
 * (trial/grace/active/expired). Dipakai semua aplikasi lewat kontrak yang sama.
 */
final class EntitlementResolver
{
    public function __construct(
        private readonly array $planLimits = [],
        private readonly array $planFeatures = [],
        private readonly array $addonLimits = [],
        private readonly array $addonFeatures = [],
    ) {}

    public function limit(string $key): ?int
    {
        $base = $this->planLimits[$key] ?? null;
        $bonus = 0;
        foreach ($this->addonLimits as $addon) {
            if (($addon['key'] ?? null) === $key && is_numeric($addon['value'] ?? null)) {
                $bonus += (int) $addon['value'];
            }
        }
        if ($base === null) {
            return $bonus > 0 ? $bonus : null;
        }

        return max(0, (int) $base) + $bonus;
    }

    public function feature(string $key): bool
    {
        if (! empty($this->planFeatures[$key])) {
            return true;
        }
        foreach ($this->addonFeatures as $addon) {
            if (($addon['key'] ?? null) === $key && ! empty($addon['enabled'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{active:bool, state:string, reason:?string}
     */
    public function subscriptionState(string $status, ?string $periodEnd, ?string $graceEnd, ?string $trialEnd, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');
        if (in_array($status, ['suspended', 'cancelled', 'expired'], true)) {
            return ['active' => false, 'state' => $status, 'reason' => 'SUBSCRIPTION_'.$status];
        }
        if ($status === 'trial' && $trialEnd !== null && new DateTimeImmutable($trialEnd) < $now) {
            return ['active' => false, 'state' => 'expired', 'reason' => 'TRIAL_EXPIRED'];
        }
        if (in_array($status, ['active', 'past_due'], true) && $periodEnd !== null && new DateTimeImmutable($periodEnd) < $now) {
            if ($graceEnd !== null && new DateTimeImmutable($graceEnd) >= $now) {
                return ['active' => true, 'state' => 'grace', 'reason' => 'PAST_DUE_IN_GRACE'];
            }

            return ['active' => false, 'state' => 'expired', 'reason' => 'PERIOD_EXPIRED'];
        }

        return ['active' => true, 'state' => $status, 'reason' => null];
    }
}
