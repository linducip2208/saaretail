<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * License Client v3 — typed-key activation, server-signed payload, file lock.
 *
 * - .license.lock format: [16 nonce][16 tag][N ciphertext]
 *   ciphertext = AES-256-GCM(plaintext = json(signed_payload),
 *                            key      = HKDF-SHA256(APP_KEY + ":" + domain, "license-lock-v1"))
 * - Anti-tamper: payload signature verified against marketplace public RSA key.
 * - Heartbeat: cached 24h; grace 7d if marketplace unreachable.
 */
class LicenseClient
{
    private const HKDF_SALT     = 'license-lock-v1';
    private const HEARTBEAT_KEY = 'license:heartbeat:last';
    private const GRACE_KEY     = 'license:heartbeat:offline_since';

    public function isPaired(string $domain): bool
    {
        $payload = $this->readLock($domain);
        return $payload !== null;
    }

    /**
     * Normalisasi host untuk lisensi: lowercase, buang port, dan anggap
     * www.example.com ≡ example.com (1 lisensi = 1 domain, dengan/tanpa www).
     * Skema (http/https) tidak relevan karena getHost() tidak membawa skema.
     * Staging/dev subdomain lain (staging., dev.) dianggap domain BERBEDA
     * dan butuh instalasi + lisensi sendiri — kecuali bypass localhost.
     */
    public static function normalizeDomain(string $host): string
    {
        $host = strtolower(trim($host));
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        return $host;
    }

    /**
     * Returns decoded signed_payload data, or null if missing/tampered/invalid.
     * Performs heartbeat-on-stale (24h) with grace fallback (7d).
     */
    public function verify(string $domain): ?array
    {
        $domain = self::normalizeDomain($domain);
        $payload = $this->readLock($domain);
        if (!$payload) return null;

        $data = $payload['data'] ?? null;
        if (!$data) return null;

        // Domain mismatch (file moved)
        if (($data['domain'] ?? null) !== strtolower($domain)) {
            return null;
        }

        // Expiry
        if (!empty($data['expires_at']) && strtotime($data['expires_at']) < time()) {
            return null;
        }

        $this->maybeHeartbeat($data);

        // Fail-closed: heartbeat dapat menghapus lock (grace habis /
        // pencabutan server). Baca ulang agar status langsung berlaku.
        $fresh = $this->readLock($domain);
        if (!$fresh) return null;

        return $fresh['data'] ?? null;
    }

    /**
     * Activate against marketplace. Returns ['ok' => bool, 'data' => ?array, 'error' => ?string].
     */
    public function activate(string $activationKey, string $domain): array
    {
        $domain = self::normalizeDomain($domain);

        try {
            $resp = Http::timeout(config('license.http_timeout', 10))
                ->acceptJson()
                ->post($this->endpoint('/api/license/activate'), [
                    'activation_key' => $activationKey,
                    'domain'         => $domain,
                ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Tidak bisa menghubungi server lisensi: ' . $e->getMessage()];
        }

        if ($resp->status() === 422 || $resp->status() === 403 || $resp->status() === 404) {
            return ['ok' => false, 'error' => $resp->json('error') ?? 'Aktivasi gagal.'];
        }
        if (!$resp->successful()) {
            return ['ok' => false, 'error' => 'Server error (HTTP ' . $resp->status() . ').'];
        }

        $body = $resp->json();
        if (!($body['activated'] ?? false)) {
            return ['ok' => false, 'error' => $body['error'] ?? 'Aktivasi gagal.'];
        }

        $signed = $body['signed_payload'] ?? null;
        if (!$signed || !$this->verifySignature($signed)) {
            return ['ok' => false, 'error' => 'Server response signature gagal divalidasi. Hubungi support.'];
        }

        // Encrypt + write to lock file
        $this->writeLock($signed, $domain);

        // Reset heartbeat cache so we don't immediately ping again
        Cache::put(self::HEARTBEAT_KEY, now()->timestamp, now()->addDays(7));
        Cache::forget(self::GRACE_KEY);

        return ['ok' => true, 'data' => $signed['data']];
    }

    public function clearLock(): void
    {
        $path = config('license.lock_file');
        if (file_exists($path)) @unlink($path);
        Cache::forget(self::HEARTBEAT_KEY);
        Cache::forget(self::GRACE_KEY);
    }

    /**
     * Baca isi lock TANPA memicu heartbeat (dipakai `license:status`).
     * Mengembalikan ['data' => [...], 'signature' => ...] atau null bila file
     * tidak ada / tidak bisa didekripsi / signature tidak valid.
     */
    public function payload(string $domain): ?array
    {
        return $this->readLock(self::normalizeDomain($domain));
    }

    /**
     * Ringkasan state heartbeat untuk ditampilkan di CLI.
     */
    public function heartbeatState(): array
    {
        return [
            'last'          => Cache::get(self::HEARTBEAT_KEY),
            'offline_since' => Cache::get(self::GRACE_KEY),
            'interval'      => (int) config('license.heartbeat_interval', 86400),
            'grace'         => (int) config('license.heartbeat_grace', 604800),
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    // Heartbeat
    // ─────────────────────────────────────────────────────────────────

    private function maybeHeartbeat(array $data): void
    {
        $interval = config('license.heartbeat_interval', 86400);
        $last     = Cache::get(self::HEARTBEAT_KEY, 0);
        if ($last && (time() - $last) < $interval) return;

        try {
            $resp = Http::timeout(config('license.http_timeout', 10))
                ->acceptJson()
                ->post($this->endpoint('/api/license/heartbeat'), [
                    'installation_id' => $data['installation_id'],
                    'domain'          => $data['domain'],
                ]);
        } catch (\Throwable $e) {
            $this->markOffline();
            return;
        }

        $body = $resp->json();
        if (($body['ok'] ?? false) === true && ($body['status'] ?? '') === 'active') {
            Cache::put(self::HEARTBEAT_KEY, time(), now()->addDays(7));
            Cache::forget(self::GRACE_KEY);
            return;
        }

        // Server explicitly says revoked / expired / domain mismatch
        if (in_array($body['action'] ?? null, ['delete_license_file'], true)) {
            $this->clearLock();
            return;
        }

        // Otherwise treat as offline (5xx, non-decodable, etc.)
        $this->markOffline();
    }

    private function markOffline(): void
    {
        if (!Cache::has(self::GRACE_KEY)) {
            Cache::put(self::GRACE_KEY, time(), now()->addDays(30));
        }

        $offlineSince = Cache::get(self::GRACE_KEY, time());
        $grace        = config('license.heartbeat_grace', 604800);

        if ((time() - $offlineSince) > $grace) {
            // Grace expired — block until marketplace reachable again
            $this->clearLock();
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // Crypto
    // ─────────────────────────────────────────────────────────────────

    private function readLock(string $domain): ?array
    {
        $path = config('license.lock_file');
        if (!file_exists($path)) return null;

        $blob = file_get_contents($path);
        if ($blob === false || strlen($blob) < 32) return null;

        $nonce      = substr($blob, 0, 16);
        $tag        = substr($blob, 16, 16);
        $ciphertext = substr($blob, 32);

        $key = $this->deriveKey($domain);

        $plain = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
        );

        if ($plain === false) return null;

        $payload = json_decode($plain, true);
        if (!is_array($payload)) return null;

        if (!$this->verifySignature($payload)) return null;

        return $payload;
    }

    private function writeLock(array $signedPayload, string $domain): void
    {
        $path = config('license.lock_file');
        $dir  = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $plain = json_encode($signedPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $key   = $this->deriveKey($domain);
        $nonce = random_bytes(16);

        $cipher = openssl_encrypt(
            $plain,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            16
        );
        if ($cipher === false) {
            throw new \RuntimeException('Failed to encrypt license payload.');
        }

        file_put_contents($path, $nonce . $tag . $cipher, LOCK_EX);
        @chmod($path, 0600);
    }

    private function deriveKey(string $domain): string
    {
        $appKey = config('app.key');
        if (str_starts_with($appKey, 'base64:')) {
            $appKey = base64_decode(substr($appKey, 7));
        }
        $ikm = $appKey . ':' . strtolower($domain);

        return hash_hkdf('sha256', $ikm, 32, '', self::HKDF_SALT);
    }

    private function verifySignature(array $payload): bool
    {
        $data      = $payload['data'] ?? null;
        $signature = $payload['signature'] ?? null;
        if (!$data || !$signature) return false;

        $publicKeyPath = config('license.public_key_path');
        if (!file_exists($publicKeyPath)) {
            Log::error('marketplace.public.pem missing — cannot verify license signature.');
            return false;
        }

        $publicKey = openssl_pkey_get_public('file://' . $publicKeyPath);
        if ($publicKey === false) return false;

        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $sig  = base64_decode($signature, true);
        if ($sig === false) return false;

        $ok = openssl_verify($json, $sig, $publicKey, OPENSSL_ALGO_SHA256);

        return $ok === 1;
    }

    private function endpoint(string $path): string
    {
        return rtrim(config('license.server_url'), '/') . $path;
    }
}
