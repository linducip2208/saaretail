<?php

namespace SaasCore\SharedAuth;

/**
 * Klaim sesi/token internal lintas aplikasi (server-to-server) + tanda tangan HMAC.
 * Bukan pengganti Sanctum/OAuth2; kontrak payload yang ditandatangani & kedaluwarsa.
 */
final class SessionClaims
{
    public function __construct(
        public readonly string $companyId,
        public readonly string $userId,
        public readonly string $role,
        public readonly array $branchIds,
        public readonly int $issuedAt,
        public readonly int $expiresAt,
        public readonly array $products = [],
    ) {}

    public static function sign(array $claims, string $secret): string
    {
        $body = json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $payload = rtrim(strtr(base64_encode($body), '+/', '-_'), '=');
        $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $payload, $secret, true)), '+/', '-_'), '=');

        return $payload.'.'.$sig;
    }

    public static function verify(string $token, string $secret, ?int $now = null): self
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            throw new \RuntimeException('TOKEN_INVALID');
        }
        [$payload, $sig] = $parts;
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $payload, $secret, true)), '+/', '-_'), '=');
        if (! hash_equals($expected, $sig)) {
            throw new \RuntimeException('TOKEN_SIGNATURE_INVALID');
        }
        $claims = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true, 512, JSON_THROW_ON_ERROR);
        $now ??= time();
        if (($claims['exp'] ?? 0) < $now) {
            throw new \RuntimeException('TOKEN_EXPIRED');
        }
        if (empty($claims['company_id']) || empty($claims['user_id'])) {
            throw new \RuntimeException('TOKEN_CLAIMS_INVALID');
        }

        return new self(
            (string) $claims['company_id'],
            (string) $claims['user_id'],
            (string) ($claims['role'] ?? 'viewer'),
            array_map('intval', (array) ($claims['branch_ids'] ?? [])),
            (int) ($claims['iat'] ?? 0),
            (int) $claims['exp'],
            (array) ($claims['products'] ?? [])
        );
    }

    public function canBranch(int $branchId): bool
    {
        return $this->branchIds === [] || in_array($branchId, $this->branchIds, true);
    }
}
