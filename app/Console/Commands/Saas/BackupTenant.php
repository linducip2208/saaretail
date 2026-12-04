<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;

class BackupTenant extends Command
{
    protected $signature = 'saas:backup-tenant {tenant : ID atau slug tenant} {--encrypt : Enkripsi AES-256-CBC at-rest}';

    protected $description = 'Backup satu database tenant (terverifikasi) ke storage/app/backups.';

    public function handle(TenantDatabaseManager $db): int
    {
        $key = $this->argument('tenant');
        $tenant = Tenant::where('id', $key)->orWhere('slug', $key)->firstOrFail();

        $dir = storage_path('app/backups/'.$tenant->slug);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $stamp = now()->format('Ymd_His');
        $file = $dir.'/'.$tenant->database_name.'_'.$stamp.'.sql.gz';

        if ($db->isSqliteMode()) {
            $src = database_path('tenants/'.$tenant->database_name.'.sqlite');
            if (! file_exists($src)) {
                $this->error('File sqlite tenant tidak ada.');
                return self::FAILURE;
            }
            $gz = gzopen($file, 'wb');
            gzwrite($gz, file_get_contents($src));
            gzclose($gz);
        } else {
            $dump = $this->whichMysqldump();
            if (! $dump) {
                $this->error('mysqldump tidak ditemukan di PATH.');
                return self::FAILURE;
            }
            $user = Crypt::decryptString($tenant->database_username_enc);
            $pass = Crypt::decryptString($tenant->database_password_enc);
            $server = $tenant->databaseServer;
            $cmd = sprintf(
                '%s --host=%s --port=%s --user=%s --password=%s --single-transaction --routines --events %s 2>NUL | gzip > %s',
                escapeshellarg($dump),
                escapeshellarg((string) ($server?->host ?: config('saas.tenant_db_host'))),
                escapeshellarg((string) ($server?->port ?: config('saas.tenant_db_port'))),
                escapeshellarg($user),
                escapeshellarg($pass),
                escapeshellarg($tenant->database_name),
                escapeshellarg($file)
            );
            // Kredensial hanya hidup di proses anak, tidak ditulis ke log.
            exec($cmd, $out, $code);
            if ($code !== 0) {
                $this->error('mysqldump gagal (exit '.$code.').');
                return self::FAILURE;
            }
        }

        clearstatcache(true, $file);
        if (! file_exists($file) || filesize($file) === 0) {
            $this->error('Backup tidak valid (file kosong).');
            return self::FAILURE;
        }
        $final = $file;
        if ($this->option('encrypt')) {
            $enc = $file.'.enc';
            \App\Support\Saas\BackupCrypto::encryptFile($file, $enc);
            @unlink($file);
            $final = $enc;
        }
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'action' => 'tenant.backup',
            'detail' => 'Backup OK: '.basename($final).' ('.filesize($final).' byte)'.($this->option('encrypt') ? ' [terenkripsi]' : ''),
        ]);
        $this->info('Backup OK: '.$final.' ('.filesize($final).' byte)');
        return self::SUCCESS;
    }

    public function whichMysqldump(): ?string
    {
        foreach (['mysqldump', '/usr/bin/mysqldump', 'C:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\mysqldump.exe'] as $c) {
            $r = trim((string) shell_exec('where '.escapeshellarg($c).' 2>NUL'));
            if ($r !== '') {
                return strtok($r, "\r\n");
            }
            if (str_ends_with($c, '.exe') && file_exists($c)) {
                return $c;
            }
        }
        return null;
    }
}
