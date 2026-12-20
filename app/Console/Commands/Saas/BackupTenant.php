<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;

class BackupTenant extends Command
{
    protected $signature = 'saas:backup-tenant {tenant : ID atau slug tenant} {--encrypt : Enkripsi streaming at-rest (secretstream)} {--keep=14 : Pertahankan N file backup terbaru per tenant}';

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
            $src = \App\Support\Saas\TenantPaths::file($tenant->database_name);
            if (! file_exists($src)) {
                $this->error('File sqlite tenant tidak ada.');
                return self::FAILURE;
            }
            // Streaming copy (constant-memory) agar backup tenant besar
            // tidak memuat seluruh DB ke RAM.
            $in = fopen($src, 'rb');
            $gz = gzopen($file, 'wb');
            if ($in === false || $gz === false) {
                if ($in !== false) {
                    fclose($in);
                }
                $this->error('Backup gagal dibuka (I/O).');
                return self::FAILURE;
            }
            while (! feof($in)) {
                $chunk = fread($in, 1048576);
                if ($chunk === false) {
                    fclose($in);
                    gzclose($gz);
                    $this->error('Backup gagal dibaca.');
                    return self::FAILURE;
                }
                if ($chunk !== '') {
                    gzwrite($gz, $chunk);
                }
            }
            fclose($in);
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
            $conn = [
                'host' => $server?->host ?: config('saas.tenant_db_host'),
                'port' => $server?->port ?: config('saas.tenant_db_port'),
                'user' => $user, 'pass' => $pass,
            ];
            // Password via option-file 0600 (bukan argv): tak terlihat di
            // daftar proses. File cnf selalu dihapus (finally di helper).
            $code = \App\Support\Saas\MysqlCnf::with($conn, function (string $cnf) use ($dump, $tenant, $file) {
                $cmd = sprintf(
                    '%s --defaults-extra-file=%s --no-tablespaces --single-transaction --routines --events %s 2>%s | gzip > %s',
                    escapeshellarg($dump),
                    escapeshellarg($cnf),
                    escapeshellarg($tenant->database_name),
                    \App\Support\Saas\MysqlCnf::nullDevice(),
                    escapeshellarg($file)
                );
                exec($cmd, $out, $code);
                return $code;
            });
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
        $this->pruneOldBackups($tenant->slug, (int) $this->option('keep'));
        $this->info('Backup OK: '.$final.' ('.filesize($final).' byte)');
        return self::SUCCESS;
    }

    private function pruneOldBackups(string $slug, int $keep): void
    {
        $keep = max(1, $keep);
        $files = array_merge(
            glob(storage_path('app/backups/'.$slug.'/*.sql.gz')) ?: [],
            glob(storage_path('app/backups/'.$slug.'/*.sql.gz.enc')) ?: [],
        );
        if (count($files) <= $keep) {
            return;
        }
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($files, $keep) as $old) {
            @unlink($old);
        }
    }

    public function whichMysqldump(): ?string
    {
        foreach (['mysqldump', '/usr/bin/mysqldump', 'C:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\mysqldump.exe'] as $c) {
            $r = trim((string) shell_exec('where '.escapeshellarg($c).' 2>'.\App\Support\Saas\MysqlCnf::nullDevice()));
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
