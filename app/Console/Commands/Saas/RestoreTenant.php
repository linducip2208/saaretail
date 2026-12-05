<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;

class RestoreTenant extends Command
{
    protected $signature = 'saas:restore-tenant
        {tenant : ID atau slug tenant}
        {--file= : Path file backup .sql.gz (default: terbaru di storage/app/backups/{slug})}
        {--force : Wajib dikonfirmasi eksplisit (mencegah overwrite tak sengaja)}';

    protected $description = 'Restore SATU database tenant dari backup terverifikasi ke database tenant itu sendiri.';

    public function handle(TenantDatabaseManager $db): int
    {
        $key = $this->argument('tenant');
        $tenant = Tenant::where('id', $key)->orWhere('slug', $key)->firstOrFail();
        $file = $this->option('file') ?: $this->latestBackup($tenant->slug);
        if (! $file || ! file_exists($file) || filesize($file) === 0) {
            $this->error('File backup tidak valid/tidak ditemukan.');
            return self::FAILURE;
        }
        $isEnc = str_ends_with($file, '.enc');
        $workFile = $file;
        if ($isEnc) {
            try {
                $workFile = \App\Support\Saas\BackupCrypto::decryptToTemp($file);
            } catch (\Throwable $e) {
                $this->error($e->getMessage());
                return self::FAILURE;
            }
        }
        if (! $this->option('force')) {
            $this->error('Restore menimpa database tenant. Ulangi dengan --force bila yakin.');
            return self::FAILURE;
        }

        if ($db->isSqliteMode()) {
            $dest = \App\Support\Saas\TenantPaths::file($tenant->database_name);
            if (! self::gunzipToFile($workFile, $dest)) {
                $this->error('Backup korup (bukan gzip valid).');
                if ($isEnc) {
                    @unlink($workFile);
                }
                return self::FAILURE;
            }
        } else {
            $tmp = tempnam(sys_get_temp_dir(), 'rs_').'.sql';
            if (! self::gunzipToFile($workFile, $tmp)) {
                $this->error('Backup korup (bukan gzip valid).');
                return self::FAILURE;
            }
            $user = Crypt::decryptString($tenant->database_username_enc);
            $pass = Crypt::decryptString($tenant->database_password_enc);
            $server = $tenant->databaseServer;
            $code = \App\Support\Saas\MysqlCnf::with([
                'host' => $server?->host ?: config('saas.tenant_db_host'),
                'port' => $server?->port ?: config('saas.tenant_db_port'),
                'user' => $user, 'pass' => $pass,
            ], function (string $cnf) use ($tenant, $tmp) {
                $cmd = sprintf('mysql --defaults-extra-file=%s %s < %s 2>%s',
                    escapeshellarg($cnf),
                    escapeshellarg($tenant->database_name), escapeshellarg($tmp),
                    \App\Support\Saas\MysqlCnf::nullDevice());
                exec($cmd, $o, $code);
                return $code;
            });
            @unlink($tmp);
            if ($code !== 0) {
                $this->error('Import restore gagal.');
                return self::FAILURE;
            }
        }

        // Verifikasi skema + record inti.
        try {
            $db->useTenant($tenant);
            $ok = \Illuminate\Support\Facades\DB::connection('tenant')->getSchemaBuilder()->hasTable('users')
                && \Illuminate\Support\Facades\DB::connection('tenant')->getSchemaBuilder()->hasTable('orders');
            if (! $ok) {
                $this->error('Verifikasi gagal: tabel inti hilang setelah restore.');
                if ($isEnc) {
                    @unlink($workFile);
                }
                return self::FAILURE;
            }
        } finally {
            $db->restoreCentral();
        }
        if ($isEnc) {
            @unlink($workFile);
        }
        SaasAuditLog::create(['tenant_id' => $tenant->getKey(), 'action' => 'tenant.restored', 'detail' => 'Restore dari '.basename($file).' terverifikasi.']);
        $this->info('Restore OK dan terverifikasi: '.$tenant->slug);
        return self::SUCCESS;
    }

    private function latestBackup(string $slug): ?string
    {
        $files = array_merge(
            glob(storage_path('app/backups/'.$slug.'/*.sql.gz')) ?: [],
            glob(storage_path('app/backups/'.$slug.'/*.sql.gz.enc')) ?: [],
        );
        if (! $files) {
            return null;
        }
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        return $files[0];
    }

    /**
     * Gunzip streaming (constant-memory): mengembalikan false bila bukan
     * gzip valid / terpotong, tanpa memuat seluruh file ke RAM.
     */
    private static function gunzipToFile(string $src, string $dest): bool
    {
        $gz = @gzopen($src, 'rb');
        if ($gz === false) {
            return false;
        }
        $out = @fopen($dest, 'wb');
        if ($out === false) {
            gzclose($gz);
            return false;
        }
        $ok = true;
        $wrote = 0;
        while (! gzeof($gz)) {
            $chunk = gzread($gz, 1048576);
            if ($chunk === false) {
                $ok = false;
                break;
            }
            if ($chunk !== '') {
                $wrote += strlen($chunk);
                if (fwrite($out, $chunk) === false) {
                    $ok = false;
                    break;
                }
            }
        }
        gzclose($gz);
        fclose($out);
        if (! $ok || $wrote === 0) {
            return false;
        }

        return true;
    }
}
