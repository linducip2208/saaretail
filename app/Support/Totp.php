<?php

namespace App\Support;

/**
 * TOTP RFC 6238 (SHA-1, 30 detik, 6 digit) tanpa dependensi vendor.
 * Kompatibel dengan Google Authenticator / 1Password / Authy.
 */
final class Totp
{
    public const PERIOD = 30;

    public const DIGITS = 6;

    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function provisioningUri(string $secret, string $account, string $issuer = 'SaaS POS Retail'): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer.':'.$account)
            .'?secret='.$secret.'&issuer='.rawurlencode($issuer).'&algorithm=SHA1&digits=6&period=30';
    }

    public static function codeAt(string $secret, int $timestamp): string
    {
        $key = self::base32Decode($secret);
        $counter = (int) floor($timestamp / self::PERIOD);
        // 8-byte big-endian counter.
        $msg = pack('N*', 0, $counter);
        $hash = hash_hmac('sha1', $msg, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $code = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);
        return str_pad((string) ($code % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /** Verifikasi dengan toleransi ±1 langkah (jam client meleset). */
    public static function verify(string $secret, string $code, ?int $timestamp = null): bool
    {
        $code = trim($code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        $now = $timestamp ?? time();
        foreach ([-1, 0, 1] as $drift) {
            if (hash_equals(self::codeAt($secret, $now + $drift * self::PERIOD), $code)) {
                return true;
            }
        }
        return false;
    }

    public static function base32Decode(string $input): string
    {
        $map = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $input = strtoupper(rtrim($input, '='));
        $buffer = 0;
        $bits = 0;
        $out = '';
        $len = strlen($input);
        for ($i = 0; $i < $len; $i++) {
            $val = strpos($map, $input[$i]);
            if ($val === false) {
                throw new \InvalidArgumentException('Secret bukan base32 valid.');
            }
            $buffer = ($buffer << 5) | $val;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $out .= chr(($buffer >> $bits) & 0xFF);
            }
        }
        return $out;
    }

    private static function base32Encode(string $data): string
    {
        $map = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $buffer = 0;
        $bits = 0;
        $out = '';
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $buffer = ($buffer << 8) | ord($data[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $out .= $map[($buffer >> $bits) & 31];
            }
        }
        if ($bits > 0) {
            $out .= $map[($buffer << (5 - $bits)) & 31];
        }
        return $out;
    }
}
