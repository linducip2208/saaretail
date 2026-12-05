<?php

namespace App\Support\Saas;

/**
 * Enkripsi at-rest untuk file backup.
 *
 * Format v2 (streaming, constant-memory): MAGIC "SBS2" + header secretstream
 * (24 byte) + rangkaian chunk terenkripsi. Kunci diturunkan dari APP_KEY —
 * APP_KEY tidak boleh berubah setelah backup dibuat (sudah aturan repo).
 *
 * Format v1 legacy (IV 16 byte + AES-256-CBC) tetap didukung untuk dekripsi
 * agar backup lama tetap bisa di-restore.
 */
final class BackupCrypto
{
    private const MAGIC = 'SBS2';

    private const CHUNK = 65536;

    public static function key(): string
    {
        return hash_hkdf('sha256', (string) config('app.key'), 32, 'saas-backup-v1');
    }

    public static function encryptFile(string $plainPath, string $encPath): void
    {
        if (! function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push')) {
            self::encryptFileLegacy($plainPath, $encPath);

            return;
        }
        $in = fopen($plainPath, 'rb');
        if ($in === false) {
            throw new \RuntimeException('Backup tidak bisa dibaca.');
        }
        $out = fopen($encPath, 'wb');
        if ($out === false) {
            fclose($in);
            throw new \RuntimeException('Backup terenkripsi tidak bisa ditulis.');
        }
        try {
            [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push(self::key());
            fwrite($out, self::MAGIC.$header);
            while (! feof($in)) {
                $chunk = fread($in, self::CHUNK);
                if ($chunk === false) {
                    throw new \RuntimeException('Backup gagal dibaca saat enkripsi.');
                }
                // fread bisa kembalikan string kosong tepat di EOF — lewati
                // agar tidak ada chunk kosong non-final yang merusak framing.
                if ($chunk === '' && feof($in)) {
                    break;
                }
                $tag = feof($in)
                    ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL
                    : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
                $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, '', $tag);
                fwrite($out, $cipher);
                if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                    break;
                }
            }
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    /** @return string path file hasil dekripsi (temp, pemanggil wajib hapus) */
    public static function decryptToTemp(string $encPath): string
    {
        $head = @file_get_contents($encPath, false, null, 0, 4);
        if ($head !== self::MAGIC) {
            return self::decryptToTempLegacy($encPath);
        }
        if (! function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_pull')) {
            throw new \RuntimeException('Backup v2 butuh ekstensi sodium.');
        }
        $in = fopen($encPath, 'rb');
        if ($in === false) {
            throw new \RuntimeException('Backup terenkripsi tidak valid.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'bk_').'.sql.gz';
        $out = fopen($tmp, 'wb');
        if ($out === false) {
            fclose($in);
            throw new \RuntimeException('Temp dekripsi tidak bisa ditulis.');
        }
        try {
            if (fread($in, 4) !== self::MAGIC) {
                throw new \RuntimeException('Backup terenkripsi tidak valid.');
            }
            $header = fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            if ($header === false || strlen($header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) {
                throw new \RuntimeException('Backup terenkripsi tidak valid.');
            }
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, self::key());
            $block = self::CHUNK + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
            $sawFinal = false;
            while (! feof($in)) {
                $cipher = fread($in, $block);
                if ($cipher === false) {
                    throw new \RuntimeException('Dekripsi backup gagal (file korup).');
                }
                if ($cipher === '') {
                    break;
                }
                $res = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $cipher);
                if ($res === false) {
                    throw new \RuntimeException('Dekripsi backup gagal (kunci salah/file korup).');
                }
                [$plain, $tag] = $res;
                fwrite($out, $plain);
                if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                    $sawFinal = true;
                    break;
                }
            }
            if (! $sawFinal) {
                throw new \RuntimeException('Dekripsi backup gagal (file terpotong).');
            }
        } catch (\Throwable $e) {
            fclose($in);
            fclose($out);
            @unlink($tmp);
            throw $e;
        }
        fclose($in);
        fclose($out);

        return $tmp;
    }

    private static function encryptFileLegacy(string $plainPath, string $encPath): void
    {
        $iv = random_bytes(16);
        $data = file_get_contents($plainPath);
        $cipher = openssl_encrypt($data, 'AES-256-CBC', self::key(), OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            throw new \RuntimeException('Enkripsi backup gagal.');
        }
        file_put_contents($encPath, $iv.$cipher);
    }

    private static function decryptToTempLegacy(string $encPath): string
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
