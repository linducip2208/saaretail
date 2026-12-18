<?php

namespace App\Services\Saas;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Otentikasi identitas pusat: email+password → keanggotaan tenant.
 *
 * - Sumber kebenaran kata sandi = global_users (dibuat saat registrasi,
 *   undangan, atau migrasi-malas dari password tenant lama).
 * - TIDAK pernah memindai SEMUA database tenant saat login; hanya tenant
 *   dari direktori, atau pindaian terbatas bila direktori basi.
 * - Kode tenant header/subdomain TIDAK dipakai di sini; resolusi tenant
 *   terjadi SETELAH identitas terbukti, via membership tervalidasi.
 */
class CentralAuthService
{
    public const MAX_SCAN_TENANTS = 100;

    public const LOCKOUT_ATTEMPTS = 5;

    public const LOCKOUT_SECONDS = 300;

    public function __construct(private TenantDatabaseManager $db) {}

    private function lockKey(string $email, ?string $ip): string
    {
        return 'central-login-fail:'.strtolower($email).':'.($ip ?: '-');
    }

    public function isLockedOut(string $email, ?string $ip): bool
    {
        return (int) cache()->get($this->lockKey($email, $ip), 0) >= self::LOCKOUT_ATTEMPTS;
    }

    public function recordFailure(string $email, ?string $ip): void
    {
        $key = $this->lockKey($email, $ip);
        cache()->add($key, 0, now()->addSeconds(self::LOCKOUT_SECONDS));
        cache()->increment($key);
    }

    public function clearFailures(string $email, ?string $ip): void
    {
        cache()->forget($this->lockKey($email, $ip));
    }

    public function findGlobal(string $email): ?GlobalUser
    {
        try {
            return GlobalUser::where('email', strtolower(trim($email)))->first();
        } catch (\Throwable) {
            // Database central belum ada (instalasi tunggal legacy).
            return null;
        }
    }

    /**
     * Keanggotaan aktif milik user: hanya tenant aktif.
     *
     * @return \Illuminate\Support\Collection<int, TenantMembership>
     */
    public function memberships(GlobalUser $user)
    {
        try {
            return TenantMembership::with('tenant')
                ->where('global_user_id', $user->getKey())
                ->where('active', true)
                ->whereHas('tenant', fn ($q) => $q->where('status', 'active'))
                ->orderBy('id')
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * Tenant aktif tempat email terdaftar. Direktori dulu (cepat),
     * pindai database bila basi (dibatasi). Dipakai login web & API.
     *
     * @return \Illuminate\Support\Collection<int, Tenant>
     */
    public function candidateTenants(string $email)
    {
        $email = strtolower(trim($email));
        try {
            $candidates = Tenant::where('status', 'active')
                ->whereIn('id', TenantUserIndex::where('email', $email)->pluck('tenant_id'))
                ->get();
            if ($candidates->isNotEmpty()) {
                return $candidates;
            }
            if (! Tenant::query()->exists()) {
                return collect();
            }
            $found = collect();
            foreach (Tenant::where('status', 'active')->orderByDesc('provisioned_at')->limit(self::MAX_SCAN_TENANTS)->get() as $tenant) {
                $exists = false;
                try {
                    $this->db->useTenant($tenant);
                    $exists = DB::connection('tenant')->table('users')->where('email', $email)->exists();
                } catch (\Throwable) {
                } finally {
                    $this->db->restoreCentral();
                }
                if ($exists) {
                    $found->push($tenant);
                }
            }
            return $found;
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * Hasil otentikasi kata sandi pusat.
     *
     * @return array{status: string, user?: GlobalUser, memberships?: mixed}
     *   status: ok | invalid | locked | suspended | unverified
     */
    public function authenticate(string $email, string $password, ?string $ip = null): array
    {
        $email = strtolower(trim($email));
        if ($this->isLockedOut($email, $ip)) {
            app(LoginHistoryService::class)->record('central', null, $email, 'login_locked', false, null, request());
            return ['status' => 'locked'];
        }
        $user = $this->findGlobal($email);
        if ($user && Hash::check($password, $user->password)) {
            return $this->grant($user, $ip, 'central');
        }
        // Migrasi-malas: akun lama yang hanya ada di database tenant.
        $migrated = $this->lazyMigrate($email, $password, $ip);
        if ($migrated) {
            return $this->grant($migrated, $ip, 'tenant-legacy');
        }
        $this->recordFailure($email, $ip);
        app(LoginHistoryService::class)->record('central', $user?->getKey(), $email, 'login_failed', false, null, request());
        $this->audit($user?->getKey(), 'auth.login_failed', "Login gagal untuk {$email}.", $ip);
        if ($this->isLockedOut($email, $ip)) {
            try {
                app(NotificationService::class)->dispatch('security.login_locked', [
                    'title' => 'Akun terkunci sementara',
                    'body' => "Terlalu banyak login gagal untuk {$email} dari IP ".($ip ?: '-').'.',
                    'payload' => ['email' => $email, 'ip' => $ip],
                    'channels' => ['in_app'],
                ]);
            } catch (\Throwable) {
            }
        }
        return ['status' => 'invalid'];
    }

    private function grant(GlobalUser $user, ?string $ip, string $via): array
    {
        $user = $user->fresh();
        if (! $user || $user->isSuspended()) {
            return ['status' => 'suspended'];
        }
        $this->clearFailures($user->email, $ip);
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $ip])->save();
        $this->audit($user->getKey(), 'auth.login', "Login sukses via {$via}.", $ip);
        app(LoginHistoryService::class)->record('central', $user->getKey(), $user->email, 'login', true, null, request());
        $status = $user->hasVerifiedEmail() ? 'ok' : 'unverified';
        return ['status' => $status, 'user' => $user, 'memberships' => $this->memberships($user)];
    }

    /**
     * Buat identitas pusat dari kredensial tenant lama yang terbukti benar.
     * Hanya tenant AKTIF yang kata sandinya cocok yang diberi membership.
     */
    public function lazyMigrate(string $email, string $password, ?string $ip = null): ?GlobalUser
    {
        $email = strtolower(trim($email));
        $matched = collect();
        try {
            $tenants = Tenant::where('status', 'active')->orderByDesc('provisioned_at')->limit(self::MAX_SCAN_TENANTS)->get();
        } catch (\Throwable) {
            return null;
        }
        foreach ($tenants as $tenant) {
            $hash = null;
            try {
                $this->db->useTenant($tenant);
                $hash = DB::connection('tenant')->table('users')->where('email', $email)->value('password');
            } catch (\Throwable) {
                $hash = null;
            } finally {
                $this->db->restoreCentral();
            }
            if (is_string($hash) && $hash !== '' && Hash::check($password, $hash)) {
                $matched->push($tenant);
            }
        }
        if ($matched->isEmpty()) {
            return null;
        }
        try {
            return $this->createMigratedIdentity($matched, $email, $password, $ip);
        } catch (\Throwable) {
            return null;
        }
    }

    private function createMigratedIdentity($matched, string $email, string $password, ?string $ip): GlobalUser
    {
        $first = $matched->first();
        $name = null;
        try {
            $this->db->useTenant($first);
            $row = DB::connection('tenant')->table('users')->where('email', $email)->first();
            $name = $row->name ?? null;
        } catch (\Throwable) {
        } finally {
            $this->db->restoreCentral();
        }
        $user = GlobalUser::create([
            'name' => $name ?: explode('@', $email)[0],
            'email' => $email,
            'password' => $password, // cast hashed
            'email_verified_at' => now(), // terbukti menguasai akun via password
        ]);
        foreach ($matched as $tenant) {
            TenantMembership::firstOrCreate(
                ['tenant_id' => $tenant->getKey(), 'global_user_id' => $user->getKey()],
                ['role' => $this->tenantRole($tenant, $email), 'active' => true, 'accepted_at' => now()]
            );
        }
        $this->audit($user->getKey(), 'auth.migrated', 'Identitas pusat dibuat dari '.$matched->count().' akun tenant.', $ip);
        return $user->fresh();
    }

    private function tenantRole(Tenant $tenant, string $email): string
    {
        try {
            $this->db->useTenant($tenant);
            $role = DB::connection('tenant')->table('users')->where('email', $email)->value('role');
        } catch (\Throwable) {
            $role = null;
        } finally {
            $this->db->restoreCentral();
        }
        return is_string($role) && $role !== '' ? $role : 'kasir';
    }

    /**
     * Sinkron satu baris direktori dari data aktual database tenant.
     * Dipakai pasca-login, undangan, dan tambah user (oportunistik).
     */
    public function syncDirectory(Tenant $tenant, string $email): void
    {
        $email = strtolower(trim($email));
        try {
            $this->db->useTenant($tenant);
            $row = DB::connection('tenant')->table('users')->where('email', $email)->first();
        } catch (\Throwable) {
            return;
        } finally {
            $this->db->restoreCentral();
        }
        if (! $row) {
            return;
        }
        try {
            \App\Models\Saas\TenantUserIndex::updateOrCreate(
                ['tenant_id' => $tenant->getKey(), 'email' => $email],
                ['name' => $row->name ?? null, 'role' => $row->role ?? null, 'active' => (bool) ($row->active ?? true), 'last_seen_at' => now()]
            );
        } catch (\Throwable) {
        }
    }

    public function audit(?int $userId, string $action, string $detail, ?string $ip = null, ?string $tenantId = null): void
    {
        try {
            SaasAuditLog::create([
                'tenant_id' => $tenantId,
                'saas_user_id' => null,
                'global_user_id' => $userId,
                'action' => $action,
                'detail' => $detail,
                'ip' => $ip,
            ]);
        } catch (\Throwable) {
        }
    }
}
