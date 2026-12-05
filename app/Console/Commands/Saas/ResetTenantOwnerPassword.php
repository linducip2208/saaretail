<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Reset password owner tenant (pemulihan akses kasir).
 * Password baru ditampilkan di console (bukan log file) + tercatat di audit
 * central TANPA nilai passwordnya.
 */
class ResetTenantOwnerPassword extends Command
{
    protected $signature = 'saas:reset-tenant-owner-password
        {tenant : ID atau slug tenant}
        {--email= : Override email owner (default owner_email tenant)}
        {--password= : Password baru (default: acak 12 karakter)}';

    protected $description = 'Reset password owner di database tenant (pemulihan akses).';

    public function handle(TenantDatabaseManager $db): int
    {
        $key = $this->argument('tenant');
        $tenant = Tenant::where('id', $key)->orWhere('slug', $key)->first();
        if (! $tenant) {
            $this->error('Tenant tidak ditemukan.');
            return self::FAILURE;
        }
        $email = $this->option('email') ?: $tenant->owner_email;
        if (! $email) {
            $this->error('Email owner tidak ada. Isi --email=.');
            return self::FAILURE;
        }
        $plain = $this->option('password') ?: Str::random(12);
        if (strlen($plain) < 8) {
            $this->error('Password minimal 8 karakter.');
            return self::FAILURE;
        }
        try {
            $db->useTenant($tenant);
            $exists = DB::connection('tenant')->table('users')->where('email', $email)->exists();
            if (! $exists) {
                $this->error("User {$email} tidak ada di tenant {$tenant->slug}.");
                return self::FAILURE;
            }
            DB::connection('tenant')->table('users')->where('email', $email)
                ->update(['password' => Hash::make($plain), 'updated_at' => now()]);
        } finally {
            $db->restoreCentral();
        }
        if (! $tenant->owner_email) {
            $tenant->update(['owner_email' => $email]);
        }
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'action' => 'tenant.owner_password_reset',
            'detail' => "Password owner {$email} di-reset via console.",
        ]);
        $this->info("Password owner {$email} (@{$tenant->slug}) di-reset.");
        $this->line("Password baru: {$plain}");
        return self::SUCCESS;
    }
}
