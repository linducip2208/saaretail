<?php

namespace App\Services\Saas;

use App\Models\Saas\Tenant;

/**
 * Event alert proaktif plan: plan.limit_approached, plan.limit_reached,
 * plan.upgraded, plan.downgraded, plan.cancelled.
 * Dikirim lewat NotificationService pusat (in_app + email pemilik/billing tenant)
 * dan dideduplikasi per tenant/app/metrik/status/periode via cache.
 */
class PlanAlertService
{
    public function __construct(
        private NotificationService $notifications,
        private TenantPlanService $plans
    ) {}

    /**
     * Cek ringkasan kuota seluruh metrik aplikasi (transaksi, storage, API).
     * @return list<array<string,mixed>>
     */
    public function checkProductQuota(Tenant $tenant, string $productSlug): array
    {
        try {
            $summary = $this->plans->quotaSummary($tenant, $productSlug);
        } catch (\Throwable) {
            return [];
        }
        $period = (string) ($summary['period'] ?? now()->format('Y-m'));
        $fired = [];
        foreach (($summary['metrics'] ?? []) as $metric) {
            $status = (string) ($metric['status'] ?? 'ok');
            if (! in_array($status, ['soft', 'hard'], true)) {
                continue;
            }
            $key = (string) ($metric['metric_key'] ?? '');
            $alert = $this->fire(
                $tenant, $productSlug, $key, $status, $period,
                (int) ($metric['used'] ?? 0), $metric['limit'] ?? null,
                $metric['percent'] ?? null, (string) ($metric['label'] ?? $key),
                (string) ($summary['plan_slug'] ?? ''), (string) ($summary['plan_name'] ?? '')
            );
            if ($alert !== null) {
                $fired[] = $alert;
            }
        }

        return $fired;
    }

    public function checkTransactionQuota(Tenant $tenant, int $used, int $cap, float $softPercent = 80.0): ?array
    {
        if ($cap <= 0) {
            return null;
        }
        $percent = round($used / $cap * 100, 1);
        $status = $used >= $cap ? 'hard' : ($percent >= ($softPercent > 0 ? $softPercent : 80.0) ? 'soft' : 'ok');
        if ($status === 'ok') {
            return null;
        }

        return $this->fire(
            $tenant, 'pos-retail', 'transactions', $status, now()->format('Y-m'),
            $used, $cap, $percent, 'Transaksi bulan ini', '', ''
        );
    }

    public function checkApiQuota(Tenant $tenant, int $used, int $cap, float $softPercent = 80.0): ?array
    {
        if ($cap <= 0) {
            return null;
        }
        $percent = round($used / $cap * 100, 1);
        $status = $used >= $cap ? 'hard' : ($percent >= ($softPercent > 0 ? $softPercent : 80.0) ? 'soft' : 'ok');
        if ($status === 'ok') {
            return null;
        }

        return $this->fire(
            $tenant, 'api-core', 'api_calls', $status, now()->format('Y-m'),
            $used, $cap, $percent, 'API call', '', ''
        );
    }

    public function dispatchPlanChange(Tenant $tenant, string $event, array $payload): void
    {
        $labels = [
            'plan.upgraded' => 'Paket aplikasi di-upgrade',
            'plan.downgraded' => 'Paket aplikasi diturunkan',
            'plan.cancelled' => 'Langganan aplikasi dibatalkan',
        ];
        $product = (string) ($payload['product_slug'] ?? '-');
        $planName = (string) ($payload['plan_name'] ?? '-');
        $title = $labels[$event] ?? $event;
        $body = $title.' untuk aplikasi '.$product.' (plan '.$planName.')'
            .(! empty($payload['from_plan']) ? ', sebelumnya '.$payload['from_plan'] : '').'.';
        $this->send($tenant, $event, $title, $body, $payload);
    }

    private function fire(
        Tenant $tenant,
        string $productSlug,
        string $metricKey,
        string $status,
        string $period,
        int $used,
        mixed $limit,
        mixed $percent,
        string $label,
        string $planSlug,
        string $planName
    ): ?array {
        $event = $status === 'hard' ? 'plan.limit_reached' : 'plan.limit_approached';
        $dedupe = 'plan-alert:'.$tenant->getKey().':'.$productSlug.':'.$metricKey.':'.$status.':'.$period;
        if (cache()->has($dedupe)) {
            return null;
        }
        cache()->put($dedupe, true, now()->addDays(40));
        $title = $status === 'hard'
            ? 'Kuota '.$label.' tercapai'
            : 'Kuota '.$label.' mendekati batas';
        $body = 'Aplikasi '.$productSlug.($planName !== '' ? ' (plan '.$planName.')' : '')
            .': pemakaian '.$label.' '.$used
            .($limit !== null ? ' dari '.$limit : '')
            .($percent !== null ? ' ('.$percent.'%)' : '').'.';
        $payload = [
            'product_slug' => $productSlug, 'metric_key' => $metricKey,
            'used' => $used, 'limit' => $limit, 'percent' => $percent,
            'status' => $status, 'period' => $period,
            'plan_slug' => $planSlug, 'plan_name' => $planName,
        ];
        $this->send($tenant, $event, $title, $body, $payload);

        return ['event' => $event, 'metric_key' => $metricKey, 'status' => $status, 'used' => $used, 'limit' => $limit];
    }

    private function send(Tenant $tenant, string $event, string $title, string $body, array $payload): void
    {
        try {
            $this->notifications->dispatch($event, [
                'tenant' => $tenant,
                'channels' => ['in_app', 'email'],
                'email' => $tenant->billing_email ?: $tenant->owner_email,
                'title' => $title,
                'body' => $body,
                'payload' => $payload,
            ]);
        } catch (\Throwable) {
            // Alert tidak boleh menggagalkan transaksi/checkout.
        }
    }
}
