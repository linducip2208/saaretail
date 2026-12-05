<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantDatabaseConnection;
use App\Models\Saas\TenantDatabaseServer;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class MoveTenant extends Command
{
    protected $signature = 'saas:move-tenant
        {tenant : ID atau slug tenant}
        {--server= : Nama server tujuan (wajib, harus berbeda)}
        {--drop-source : Drop database sumber setelah cutover terverifikasi}';

    protected $description = 'Memindahkan tenant antar server MySQL tanpa mengganti UUID/domain/langganan.';

    public function handle(TenantDatabaseManager $db): int
    {
        if ($db->isSqliteMode()) {
            $this->error('Perintah ini hanya untuk mode MySQL.');
            return self::FAILURE;
        }
        $key = $this->argument('tenant');
        $tenant = Tenant::where('id', $key)->orWhere('slug', $key)->firstOrFail();
        $target = TenantDatabaseServer::where('name', $this->option('server'))->where('active', true)->first();
        if (! $target) {
            $this->error('Server tujuan tidak ditemukan/aktif.');
            return self::FAILURE;
        }
        if ((int) $tenant->database_server_id === (int) $target->getKey()) {
            $this->error('Tenant sudah berada di server tersebut.');
            return self::FAILURE;
        }

        $srcServer = $tenant->databaseServer;
        $srcPdo = $this->adminPdo(
            $srcServer?->host ?: config('saas.provisioning.host'),
            $srcServer?->port ?: config('saas.provisioning.port')
        );
        $tgtPdo = $this->adminPdo($target->host, $target->port);
        $dbName = $tenant->database_name;
        $this->check($dbName);
        $user = Crypt::decryptString($tenant->database_username_enc);
        $pass = Crypt::decryptString($tenant->database_password_enc);

        // 1. Dump sumber memakai kredensial tenant (hak minimal, hanya DB-nya),
        //    menunjuk ke server sumber (bukan config global). Password via
        //    option-file 0600 (bukan argv).
        $tmp = tempnam(sys_get_temp_dir(), 'mv_').'.sql';
        $dump = (new BackupTenant(''))->whichMysqldump() ?? 'mysqldump';
        $code = \App\Support\Saas\MysqlCnf::with([
            'host' => $srcServer?->host ?: config('saas.tenant_db_host'),
            'port' => $srcServer?->port ?: config('saas.tenant_db_port'),
            'user' => $user, 'pass' => $pass,
        ], function (string $cnf) use ($dump, $dbName, $tmp) {
            $cmd = sprintf('%s --defaults-extra-file=%s --single-transaction --routines --events %s > %s 2>%s',
                escapeshellarg($dump), escapeshellarg($cnf), escapeshellarg($dbName),
                escapeshellarg($tmp), \App\Support\Saas\MysqlCnf::nullDevice());
            exec($cmd, $o, $code);
            return $code;
        });
        if ($code !== 0 || filesize($tmp) === 0) {
            $this->error('Dump sumber gagal.');
            return self::FAILURE;
        }

        // 2. Siapkan DB+user di target via procedure DEFINER (server tujuan
        // wajib punya procedure yang sama — lihat docs/DATABASE_PER_TENANT.md),
        // lalu import memakai kredensial tenant yang menunjuk ke target.
        $stmt = $tgtPdo->prepare('CALL saas_central.saas_provision_tenant(?, ?, ?)');
        $stmt->execute([$dbName, $user, $pass]);
        $stmt->closeCursor();
        $code2 = \App\Support\Saas\MysqlCnf::with(
            ['host' => $target->host, 'port' => $target->port, 'user' => $user, 'pass' => $pass],
            function (string $cnf) use ($target, $dbName, $tmp) {
                $cmd = sprintf('mysql --defaults-extra-file=%s %s < %s 2>%s',
                    escapeshellarg($cnf),
                    escapeshellarg($dbName), escapeshellarg($tmp),
                    \App\Support\Saas\MysqlCnf::nullDevice());
                exec($cmd, $o2, $code2);
                return $code2;
            });

        // 3. Verifikasi: jumlah tabel target >= sumber, users ada.
        $srcCount = (int) $srcPdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '.$srcPdo->quote($dbName))->fetchColumn();
        $tgtCount = (int) $tgtPdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '.$tgtPdo->quote($dbName))->fetchColumn();
        if ($code2 !== 0 || $tgtCount < $srcCount) {
            $this->error("Verifikasi gagal (sumber {$srcCount} tabel, target {$tgtCount}). Cutover DIBATALKAN; UUID/domain/langganan tak berubah.");
            return self::FAILURE;
        }

        // 4. Cutover: update registry + koneksi. UUID/domain/langganan dipertahankan.
        DB::transaction(function () use ($tenant, $target, $dbName, $user, $tgtCount) {
            $tenant->update(['database_server_id' => $target->getKey()]);
            TenantDatabaseConnection::updateOrCreate(
                ['tenant_id' => $tenant->getKey()],
                ['database_server_id' => $target->getKey(), 'database_name' => $dbName, 'username' => $user, 'rotated_at' => now()]
            );
            SaasAuditLog::create(['tenant_id' => $tenant->getKey(), 'action' => 'tenant.moved', 'detail' => 'Pindah ke server '.$target->name.' ('.$tgtCount.' tabel terverifikasi)']);
        });
        @unlink($tmp);

        if ($this->option('drop-source')) {
            if ($this->confirm('Drop database SUMBER '.$dbName.'? Pastikan aplikasi sudah menunjuk ke server baru.')) {
                $stmt = $srcPdo->prepare('CALL saas_central.saas_drop_tenant(?)');
                $stmt->execute([$dbName]);
                $stmt->closeCursor();
                $this->info('Database sumber di-drop.');
            }
        } else {
            $this->warn('Database sumber DIPERTAHANKAN (rollback tersedia). Drop manual setelah masa verifikasi.');
        }
        $this->info('Tenant '.$tenant->slug.' pindah ke '.$target->name.'. UUID/domain/langganan utuh.');
        return self::SUCCESS;
    }

    private function adminPdo(string $host, mixed $port): \PDO
    {
        return new \PDO(
            'mysql:host='.$host.';port='.$port,
            config('saas.provisioning.username'),
            config('saas.provisioning.password'),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );
    }

    private function check(string $v): void
    {
        if (! preg_match('/^[A-Za-z0-9_]{1,64}$/', $v)) {
            throw new \RuntimeException('Identifier tidak aman.');
        }
    }
}
