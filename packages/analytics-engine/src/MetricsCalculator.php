<?php

namespace SaasCore\AnalyticsEngine;

/** Kalkulasi metrik SaaS dari data langganan aktual (integer minor unit). */
final class MetricsCalculator
{
    /**
     * @param array<int,array{mrr:int,status:string,tenure_months?:int}> $subscriptions
     * @return array{mrr:int,arr:int,active:int,trial:int,churned:int,churn_rate:float,arpa:int}
     */
    public function snapshot(array $subscriptions): array
    {
        $mrr = 0;
        $active = 0;
        $trial = 0;
        $churned = 0;
        foreach ($subscriptions as $sub) {
            $status = $sub['status'] ?? 'unknown';
            if ($status === 'active') {
                $mrr += max(0, (int) ($sub['mrr'] ?? 0));
                $active++;
            } elseif ($status === 'trial') {
                $trial++;
            } elseif (in_array($status, ['cancelled', 'expired', 'churned'], true)) {
                $churned++;
            }
        }
        $base = $active + $churned;

        return [
            'mrr' => $mrr,
            'arr' => $mrr * 12,
            'active' => $active,
            'trial' => $trial,
            'churned' => $churned,
            'churn_rate' => $base > 0 ? round($churned / $base * 100, 2) : 0.0,
            'arpa' => $active > 0 ? (int) round($mrr / $active) : 0,
        ];
    }

    /**
     * @param array<int,array{revenue:int,tenure_months:int}> $customers
     */
    public function averageLtv(array $customers): int
    {
        if ($customers === []) {
            return 0;
        }
        $total = 0;
        foreach ($customers as $c) {
            $total += max(0, (int) ($c['revenue'] ?? 0)) * max(1, (int) ($c['tenure_months'] ?? 1));
        }

        return (int) round($total / count($customers));
    }

    /**
     * @param array<int,string> $cohortStatuses status pelanggan kohort saat ini
     */
    public function retentionRate(array $cohortStatuses): float
    {
        if ($cohortStatuses === []) {
            return 0.0;
        }
        $retained = count(array_filter($cohortStatuses, fn ($s) => in_array($s, ['active', 'trial'], true)));

        return round($retained / count($cohortStatuses) * 100, 2);
    }
}
