<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mesin lifecycle tenant dengan state machine eksplisit.
 * Transisi tidak sah ditolak; setiap perubahan tercatat di tenant_statuses
 * + saas_audit_logs. Data tenant tidak pernah dihapus otomatis.
 */
class TenantLifecycleService
{
    public const TRANSITIONS = [
        'pending' => ['provisioning', 'archived'],
        'provisioning' => ['pending', 'active', 'archived'],
        'trial' => ['active', 'past_due', 'suspended', 'expired', 'archived'],
        'active' => ['past_due', 'suspended', 'expired', 'archived'],
        'past_due' => ['active', 'suspended', 'expired', 'archived'],
        'suspended' => ['active', 'expired', 'archived'],
        'expired' => ['active', 'archived'],
        'archived' => ['deletion_pending'],
        'deletion_pending' => ['archived'],
    ];

    public function canTransition(Tenant $tenant, string $to): bool
    {
        if ($tenant->status === $to) {
            return true;
        }

        return in_array($to, self::TRANSITIONS[$tenant->status] ?? [], true);
    }

    public function transition(Tenant $tenant, string $to, string $reason = '', ?int $actorId = null, array $extra = []): Tenant
    {
        if (! array_key_exists($to, self::TRANSITIONS)) {
            throw ValidationException::withMessages(['status' => "Status tenant tidak dikenal: {$to}."]);
        }
        if (! $this->canTransition($tenant, $to)) {
            throw ValidationException::withMessages([
                'status' => "Transisi tenant {$tenant->status} → {$to} tidak diizinkan.",
            ]);
        }
        if ($tenant->status === $to) {
            return $tenant;
        }

        return DB::connection('central')->transaction(function () use ($tenant, $to, $reason, $actorId, $extra) {
            $attrs = array_merge(['status' => $to], $extra);
            $tenant->update($attrs);
            TenantStatus::create([
                'tenant_id' => $tenant->getKey(),
                'status' => $to,
                'reason' => $reason ?: null,
                'changed_by_saas_user_id' => $actorId,
            ]);
            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(),
                'saas_user_id' => $actorId,
                'action' => 'tenant.status.'.$to,
                'detail' => $reason ?: "Status tenant berubah menjadi {$to}.",
            ]);

            return $tenant->fresh();
        });
    }

    public function suspend(Tenant $tenant, string $reason = '', ?int $actorId = null): Tenant
    {
        $tenant = $this->transition($tenant, 'suspended', $reason, $actorId, [
            'suspended_at' => now(),
            'subscription_status' => 'suspended',
        ]);
        Subscription::where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])
            ->update(['status' => 'suspended']);

        return $tenant;
    }

    public function reactivate(Tenant $tenant, string $reason = '', ?int $actorId = null): Tenant
    {
        $tenant = $this->transition($tenant, 'active', $reason, $actorId, [
            'suspended_at' => null,
            'subscription_status' => 'active',
        ]);
        Subscription::where('tenant_id', $tenant->getKey())
            ->where('status', 'suspended')
            ->update(['status' => 'active', 'current_period_ends_at' => now()->addMonth()]);

        return $tenant;
    }

    public function archive(Tenant $tenant, string $reason = '', ?int $actorId = null): Tenant
    {
        return $this->transition($tenant, 'archived', $reason, $actorId, [
            'archived_at' => now(),
            'subscription_status' => 'archived',
        ]);
    }

    public function requestDeletion(Tenant $tenant, string $reason = '', ?int $actorId = null): Tenant
    {
        if ($tenant->status !== 'archived') {
            throw ValidationException::withMessages([
                'status' => 'Tenant harus diarsipkan sebelum masuk antrean penghapusan.',
            ]);
        }

        return $this->transition($tenant, 'deletion_pending', $reason, $actorId, [
            'deletion_requested_at' => now(),
        ]);
    }
}
