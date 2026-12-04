<?php

namespace App\Support\Saas;

/**
 * Enkripsi at-rest untuk file backup (AES-256-CBC, IV acak di depan).
 * Kunci diturunkan dari APP_KEY — APP_KEY tidak boleh berubah setelah
 * backup dibuat (sudah menjadi aturan repo).
 */
final class BackupCrypto
{
    public static function key(): string
    {
        return hash_hkdf('sha256', (string) config('app.key'), 32, 'saas-backup-v1');
    }

    public static function encryptFile(string $plainPath, string $encPath): void
    {
        $iv = random_bytes(16);
        $data = file_get_contents($plainPath);
        $cipher = openssl_encrypt($data, 'AES-256-CBC', self::key(), OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            throw new \RuntimeException('Enkripsi backup gagal.');
        }
        file_put_contents($encPath, $iv.$cipher);
    }

    /** @return string path file hasil dekripsi (temp, pemanggil wajib hapus) */
    public static function decryptToTemp(string $encPath): string
    {
        $raw = file_get_contents($encPath);
        if ($raw === false || strlen($raw) < 17) {
            throw new \RuntimeException('Backup terenkripsi tidak valid.');
        }
        $plain = openssl_decrypt(substr($raw, 16), 'AES-256-CBC', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 16));
        if ($plain === false) {
            throw new \RuntimeException('Dekripsi backup gagal (kunci salah/file korup).');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'bk_').'.sql.gz';
        file_put_contents($tmp, $plain);
        return $tmp;
    }
}
