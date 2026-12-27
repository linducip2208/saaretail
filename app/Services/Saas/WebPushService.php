<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasPushToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Web Push (VAPID + aes128gcm/RFC8291) tanpa layanan eksternal.
 * Kunci VAPID dibaca dari config saas.web_push (env SAAS_VAPID_PRIVATE_KEY/PUBLIC_KEY).
 * Pengiriman dilakukan untuk token pelanggan yang memiliki p256dh + auth.
 */
class WebPushService
{
    public function enabled(): bool
    {
        $private = trim((string) config('saas.web_push.private_key', ''));

        return $private !== '' && $this->privateKey() !== null;
    }

    /** Kunci publik VAPID dalam format base64url uncompressed P-256 (65 byte). */
    public function publicKey(): ?string
    {
        $configured = trim((string) config('saas.web_push.public_key', ''));
        if ($configured !== '') {
            return preg_replace('/\s+/', '', $configured);
        }
        $private = $this->privateKey();
        if (! $private) {
            return null;
        }
        $details = openssl_pkey_get_details($private);
        if (! $details || empty($details['ec']['x']) || empty($details['ec']['y'])) {
            return null;
        }

        return $this->b64urlEncode("\x04".$this->pad32($details['ec']['x']).$this->pad32($details['ec']['y']));
    }

    public function sendToRecord(SaasPushToken $record, string $title, string $body, array $payload = []): bool
    {
        $endpoint = (string) ($record->token ?: '');
        $p256dh = (string) ($record->p256dh ?? '');
        $auth = (string) ($record->auth ?? '');
        if ($endpoint === '' || $p256dh === '' || $auth === '') {
            return false;
        }

        return $this->send($endpoint, $p256dh, $auth, $title, $body, $payload);
    }

    public function send(string $endpoint, string $p256dh, string $auth, string $title, string $body, array $payload = []): bool
    {
        if (! $this->enabled()) {
            return false;
        }
        try {
            $uaPublic = $this->b64urlDecode($p256dh);
            $authSecret = $this->b64urlDecode($auth);
            if (strlen($uaPublic) !== 65 || ord($uaPublic[0]) !== 4 || strlen($authSecret) < 16) {
                throw new RuntimeException('Subscription Web Push tidak valid.');
            }
            $url = $payload['url'] ?? $payload['tracking_url'] ?? $payload['approval_url'] ?? '/';
            $message = json_encode([
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'event' => $payload['event'] ?? null,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $bodyCipher = $this->encrypt((string) $message, $uaPublic, substr($authSecret, 0, 16));
            $headers = $this->vapidHeaders($endpoint) + [
                'TTL' => '3600',
                'Urgency' => 'normal',
                'Content-Encoding' => 'aes128gcm',
                'Content-Type' => 'application/octet-stream',
            ];
            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->withBody($bodyCipher, 'application/octet-stream')
                ->post($endpoint);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('WebPush gagal: '.$e->getMessage());

            return false;
        }
    }

    /** @return array{auth:string,encoding:string} */
    private function vapidHeaders(string $endpoint): array
    {
        $private = $this->privateKey();
        $publicKey = $this->publicKey();
        if (! $private || ! $publicKey) {
            throw new RuntimeException('Kunci VAPID belum dikonfigurasi.');
        }
        $parts = parse_url($endpoint);
        if (! $parts || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('Endpoint push tidak valid.');
        }
        $aud = $parts['scheme'].'://'.$parts['host'].(! empty($parts['port']) ? ':'.$parts['port'] : '');
        $subject = trim((string) config('saas.web_push.subject', ''));
        if ($subject === '') {
            $subject = 'mailto:support@'.(string) config('saas.central_domain', 'localhost');
        }
        $header = $this->b64urlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = $this->b64urlEncode(json_encode([
            'aud' => $aud,
            'exp' => time() + 43200,
            'sub' => $subject,
        ]));
        $unsigned = $header.'.'.$claims;
        $signature = '';
        if (! openssl_sign($unsigned, $signature, $private, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani VAPID JWT.');
        }
        $jwt = $unsigned.'.'.$this->b64urlEncode($this->derToRaw((string) $signature));

        return ['Authorization' => 'vapid t='.$jwt.', k='.$publicKey];
    }

    /** @return array<string,string> */
    private static function opensslOptions(): array
    {
        $candidates = [
            (string) (getenv('OPENSSL_CONF') ?: ''),
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'openssl.cnf',
            '/etc/ssl/openssl.cnf',
            '/usr/lib/ssl/openssl.cnf',
        ];
        foreach ($candidates as $path) {
            if ($path !== '' && is_file($path)) {
                return ['config' => $path];
            }
        }

        return [];
    }

    private function encrypt(string $plaintext, string $uaPublic, string $authSecret): string
    {
        $ephemeral = openssl_pkey_new(self::opensslOptions() + ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        if (! $ephemeral) {
            throw new RuntimeException('Gagal membuat kunci ephemeral.');
        }
        $details = openssl_pkey_get_details($ephemeral);
        $asPublic = "\x04".$this->pad32($details['ec']['x']).$this->pad32($details['ec']['y']);

        $spkiPrefix = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
        $der = $spkiPrefix.$uaPublic;
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
        $shared = openssl_pkey_derive($pem, $ephemeral, 32);
        if ($shared === false || strlen($shared) !== 32) {
            throw new RuntimeException('ECDH gagal.');
        }

        $prkKey = $this->hkdfExtract($authSecret, $shared);
        $ikm = $this->hkdfExpand($prkKey, "WebPush: info\x00".$uaPublic.$asPublic, 32);
        $salt = random_bytes(16);
        $prk = $this->hkdfExtract($salt, $ikm);
        $cek = $this->hkdfExpand($prk, "Content-Encoding: aes128gcm\x00", 16);
        $nonce = $this->hkdfExpand($prk, "Content-Encoding: nonce\x00", 12);

        $recordSize = 4096;
        if (strlen($plaintext) > $recordSize - 18) {
            $plaintext = substr($plaintext, 0, $recordSize - 18);
        }
        $tag = '';
        $cipher = openssl_encrypt($plaintext."\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cipher === false) {
            throw new RuntimeException('Enkripsi payload gagal.');
        }

        return $salt.pack('N', $recordSize).chr(65).$asPublic.$cipher.$tag;
    }

    /** @return \OpenSSLAsymmetricKey|null */
    private function privateKey()
    {
        $raw = trim((string) config('saas.web_push.private_key', ''));
        if ($raw === '') {
            return null;
        }
        $pem = str_replace(['\\n', "\r\n"], ["\n", "\n"], $raw);
        $key = @openssl_pkey_get_private($pem);

        return $key !== false ? $key : null;
    }

    public static function generateKeyPair(): array
    {
        $opts = self::opensslOptions();
        $key = openssl_pkey_new($opts + ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        if (! $key) {
            throw new RuntimeException('Gagal membuat kunci VAPID.');
        }
        openssl_pkey_export($key, $privatePem, null, $opts);
        $details = openssl_pkey_get_details($key);
        $raw = "\x04".str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT).str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        return [
            'private_key' => (string) $privatePem,
            'public_key' => rtrim(strtr(base64_encode($raw), '+/', '-_'), '='),
        ];
    }

    private function hkdfExtract(string $salt, string $ikm): string
    {
        return hash_hmac('sha256', $ikm, $salt, true);
    }

    private function hkdfExpand(string $prk, string $info, int $length): string
    {
        $output = '';
        $block = '';
        $counter = 1;
        while (strlen($output) < $length) {
            $block = hash_hmac('sha256', $block.$info.chr($counter), $prk, true);
            $output .= $block;
            $counter++;
        }

        return substr($output, 0, $length);
    }

    private function derToRaw(string $der): string
    {
        $offset = 2;
        if (ord($der[1]) & 0x80) {
            $offset += ord($der[1]) & 0x7f;
        }
        if (ord($der[$offset]) !== 0x02) {
            throw new RuntimeException('Format signature ECDSA tidak valid.');
        }
        $rLen = ord($der[$offset + 1]);
        $r = substr($der, $offset + 2, $rLen);
        $offset += 2 + $rLen;
        if (ord($der[$offset]) !== 0x02) {
            throw new RuntimeException('Format signature ECDSA tidak valid.');
        }
        $sLen = ord($der[$offset + 1]);
        $s = substr($der, $offset + 2, $sLen);
        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);

        return substr($r, -32).substr($s, -32);
    }

    private function pad32(string $bytes): string
    {
        return str_pad(substr($bytes, -32), 32, "\x00", STR_PAD_LEFT);
    }

    private function b64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function b64urlDecode(string $data): string
    {
        $data = strtr(trim($data), '-_', '+/');
        $pad = strlen($data) % 4;
        if ($pad) {
            $data .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($data, true);
        if ($decoded === false) {
            throw new RuntimeException('Base64url tidak valid.');
        }

        return $decoded;
    }
}
