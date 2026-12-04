<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantDatabaseConnection;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class RotateTenantCredentials extends Command
{
    protected $signature = 'saas:rotate-tenant-credentials {tenant : ID atau slug tenant}';

    protected $description = 'Rotasi password user database tenant (MySQL) + update kredensial terenkripsi.';

    public function handle(TenantDatabaseManager $db): int
    {
        $key = $this->argument('tenant');
        $tenant = Tenant::where('id', $key)->orWhere('slug', $key)->firstOrFail();

        if ($db->isSqliteMode()) {
            $this->line('Mode sqlite: tidak ada user database — rotasi dilewati.');
            return self::SUCCESS;
        }

        if (! preg_match('/^[A-Za-z0-9_]{1,64}$/', $tenant->database_name)) {
            $this->error('Nama database tidak aman.');
            return self::FAILURE;
        }
        $user = Crypt::decryptString($tenant->database_username_enc);
        if (! preg_match('/^[A-Za-z0-9_]{1,64}$/', $user)) {
            $this->error('Nama user tidak aman.');
            return self::FAILURE;
        }

        $newPass = Str::random(32);
        $pdo = new \PDO(
            'mysql:host='.config('saas.provisioning.host').';port='.config('saas.provisioning.port'),
            config('saas.provisioning.username'),
            config('saas.provisioning.password'),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );
        $stmt = $pdo->prepare('CALL saas_central.saas_rotate_tenant_password(?, ?)');
        $stmt->execute([$user, $newPass]);
        $stmt->closeCursor();

        $tenant->update(['database_password_enc' => Crypt::encryptString($newPass)]);
        TenantDatabaseConnection::where('tenant_id', $tenant->getKey())->update(['rotated_at' => now()]);
        SaasAuditLog::create(['tenant_id' => $tenant->getKey(), 'action' => 'tenant.credentials_rotated', 'detail' => 'Password user DB dirotasi.']);
        $this->info('Kredensial dirotasi untuk '.$tenant->slug.'.');
        return self::SUCCESS;
    }
}
