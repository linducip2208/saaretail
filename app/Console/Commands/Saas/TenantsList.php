<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Tenant;
use Illuminate\Console\Command;

class TenantsList extends Command
{
    protected $signature = 'saas:tenants-list';

    protected $description = 'Daftar tenant beserta status provisioning dan langganan.';

    public function handle(): int
    {
        $rows = Tenant::with(['activeSubscription.plan'])->latest()->get()->map(fn ($t) => [
            substr((string) $t->getKey(), 0, 8),
            $t->company_name,
            $t->slug,
            $t->domains()->where('is_primary', true)->value('domain'),
            $t->status,
            $t->subscription_status,
            $t->activeSubscription?->plan?->slug.'/'.$t->activeSubscription?->status,
            $t->provisioned_at?->toDateTimeString(),
        ])->all();
        $this->table(['ID', 'Perusahaan', 'Slug', 'Domain', 'Status', 'Subs', 'Plan/Status', 'Provisioned'], $rows);
        return self::SUCCESS;
    }
}
