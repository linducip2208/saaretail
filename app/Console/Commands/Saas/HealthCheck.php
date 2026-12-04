<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Tenant;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class HealthCheck extends Command
{
    protected $signature = 'saas:health {--tenant= : ID/slug satu tenant}';

    protected $description = 'Health check koneksi, skema inti, dan langganan tenant.';

    public function handle(TenantDatabaseManager $db, EntitlementService $ent): int
    {
        $query = Tenant::query();
        if ($slug = $this->option('tenant')) {
            $query->where(fn ($q) => $q->where('id', $slug)->orWhere('slug', $slug));
        }
        $bad = 0;
        $rows = [];
        foreach ($query->get() as $tenant) {
            $ok = true;
            $note = [];
            try {
                $db->useTenant($tenant);
                DB::connection('tenant')->getPdo();
                foreach (['users', 'orders', 'products', 'outlets'] as $t) {
                    if (! DB::connection('tenant')->getSchemaBuilder()->hasTable($t)) {
                        $ok = false;
                        $note[] = 'hilang:'.$t;
                    }
                }
            } catch (\Throwable $e) {
                $ok = false;
                $note[] = 'koneksi: '.substr($e->getMessage(), 0, 120);
            } finally {
                $db->restoreCentral();
            }
            $subOk = $ent->subscriptionActive($tenant);
            if (! $subOk) {
                $note[] = 'langganan nonaktif';
            }
            if (! $ok) {
                $bad++;
            }
            $rows[] = [$tenant->slug, $tenant->status, $ok ? 'OK' : 'FAIL', $subOk ? 'aktif' : 'nonaktif', implode('; ', $note)];
        }
        $this->table(['Slug', 'Status', 'DB', 'Subs', 'Catatan'], $rows);
        return $bad > 0 ? self::FAILURE : self::SUCCESS;
    }
}
