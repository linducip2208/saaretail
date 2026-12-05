<?php

namespace App\Support\Saas;

/**
 * Kredensial MySQL untuk proses anak (mysqldump/mysql) TANPA lewat argv.
 *
 * `--password=...` di baris perintah terlihat oleh user lain via daftar
 * proses (`/proc/PID/cmdline`, tasklist). Helper ini menulis option-file
 * sementara (0600) dan selalu menghapusnya (finally), lalu memanggil $fn
 * dengan path file tersebut untuk dipakai sebagai `--defaults-extra-file`
 * (wajib opsi PERTAMA mysqldump/mysql).
 */
final class MysqlCnf
{
    public static function nullDevice(): string
    {
        return PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    }

    /**
     * @param array{host?:mixed,port?:mixed,user?:mixed,pass?:mixed} $conn
     */
    public static function with(array $conn, callable $fn): mixed
    {
        $clean = fn ($v) => str_replace(["\r", "\n"], '', (string) ($v ?? ''));
        $cnf = tempnam(sys_get_temp_dir(), 'mycnf_');
        file_put_contents($cnf, "[client]\nhost={$clean($conn['host'] ?? '')}\nport={$clean($conn['port'] ?? 3306)}\nuser={$clean($conn['user'] ?? '')}\npassword={$clean($conn['pass'] ?? '')}\n");
        @chmod($cnf, 0600);
        try {
            return $fn($cnf);
        } finally {
            @unlink($cnf);
        }
    }
}
