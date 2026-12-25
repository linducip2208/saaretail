<?php

namespace App\Services\Saas;

use App\Exceptions\Saas\QuotaExceededException;
use App\Models\Saas\LicenseDevice;
use App\Models\Saas\Product;
use App\Models\Saas\ProductLicense;
use App\Models\Saas\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * License Engine terpisah dari Subscription.
 *
 * - Subscription = hak komersial.
 * - Entitlement = akses produk/fitur.
 * - License = aktivasi aplikasi + batas perangkat.
 *
 * Token validasi ditandatangani HMAC-SHA256 dengan APP_KEY dan berumur
 * pendek (default 300 detik); tidak ada license key hardcoded.
 */
class ProductLicenseService
{
    public const TOKEN_TTL = 300;

    public function issue(Tenant $tenant, Product|string $product, int $deviceLimit = 1, ?\DateTimeInterface $expiresAt = null): ProductLicense
    {
        $product = $product instanceof Product ? $product : Product::where('slug', $product)->firstOrFail();
        if (! app(EntitlementService::class)->hasProduct($tenant, $product->slug)) {
            throw ValidationException::withMessages(['product' => 'Tenant belum memiliki entitlement produk ini.']);
        }

        return ProductLicense::create([
            'tenant_id' => $tenant->getKey(),
            'product_id' => $product->getKey(),
            'license_key' => 'LIC-'.strtoupper(Str::random(32)),
            'status' => 'active',
            'device_limit' => max(1, $deviceLimit),
            'activated_at' => now(),
            'expires_at' => $expiresAt ?: now()->addYear(),
        ]);
    }

    public function renew(ProductLicense $license, ?\DateTimeInterface $expiresAt = null): ProductLicense
    {
        $license->update([
            'status' => 'active',
            'revoked_at' => null,
            'expires_at' => $expiresAt ?: now()->addYear(),
        ]);

        return $license->fresh();
    }

    public function suspend(ProductLicense $license): ProductLicense
    {
        $license->update(['status' => 'suspended']);

        return $license->fresh();
    }

    public function revoke(ProductLicense $license): ProductLicense
    {
        $license->update(['status' => 'revoked', 'revoked_at' => now()]);

        return $license->fresh();
    }

    public function activateDevice(ProductLicense $license, string $deviceId, ?string $deviceName = null, ?string $platform = null): LicenseDevice
    {
        $deviceId = trim($deviceId);
        if ($deviceId === '') {
            throw ValidationException::withMessages(['device_id' => 'device_id wajib diisi.']);
        }
        if (! $license->isUsableOrInGrace()) {
            throw ValidationException::withMessages(['license' => 'Lisensi tidak aktif atau kedaluwarsa.']);
        }
        $existing = LicenseDevice::where('product_license_id', $license->getKey())
            ->where('device_id', $deviceId)->first();
        if ($existing) {
            if ($existing->revoked_at !== null) {
                throw ValidationException::withMessages(['device_id' => 'Perangkat ini sudah dicabut.']);
            }
            $existing->update(['last_seen_at' => now(), 'device_name' => $deviceName ?: $existing->device_name, 'platform' => $platform ?: $existing->platform]);

            return $existing->fresh();
        }
        $active = LicenseDevice::where('product_license_id', $license->getKey())
            ->whereNull('revoked_at')->count();
        if ($active >= (int) $license->device_limit) {
            throw new QuotaExceededException(
                QuotaExceededException::DEVICE,
                'Batas perangkat lisensi tercapai ('.$license->device_limit.'). Cabut perangkat lain terlebih dahulu.'
            );
        }

        return LicenseDevice::create([
            'product_license_id' => $license->getKey(),
            'device_id' => $deviceId,
            'device_name' => $deviceName,
            'platform' => $platform,
            'last_seen_at' => now(),
        ]);
    }

    public function revokeDevice(ProductLicense $license, string $deviceId): ?LicenseDevice
    {
        $device = LicenseDevice::where('product_license_id', $license->getKey())
            ->where('device_id', $deviceId)->first();
        $device?->update(['revoked_at' => now()]);

        return $device?->fresh();
    }

    public function validate(Tenant $tenant, Product|string $product, string $licenseKey): array
    {
        $product = $product instanceof Product ? $product : Product::where('slug', $product)->first();
        if (! $product) {
            return ['valid' => false, 'reason' => 'PRODUCT_NOT_FOUND'];
        }
        $license = ProductLicense::where('tenant_id', $tenant->getKey())
            ->where('product_id', $product->getKey())
            ->where('license_key', $licenseKey)->first();
        if (! $license) {
            return ['valid' => false, 'reason' => 'LICENSE_NOT_FOUND'];
        }
        if (! $license->isUsable() && ! $license->isWithinGrace()) {
            $expired = $license->status === 'active'
                && $license->revoked_at === null
                && $license->expires_at !== null
                && $license->expires_at->isPast();

            return [
                'valid' => false,
                'reason' => $expired ? 'LICENSE_EXPIRED' : 'LICENSE_INACTIVE',
                'status' => $license->status,
            ];
        }
        if (! app(EntitlementService::class)->hasProduct($tenant, $product->slug)) {
            return ['valid' => false, 'reason' => 'PRODUCT_NOT_ENTITLED'];
        }

        return [
            'valid' => true,
            'license_id' => $license->getKey(),
            'status' => $license->status,
            'expires_at' => $license->expires_at?->toIso8601String(),
            'grace' => $license->isWithinGrace(),
            'grace_until' => $license->graceUntil()?->toIso8601String(),
            'device_limit' => $license->device_limit,
            'token' => $this->signedToken($license),
            'token_expires_at' => now()->addSeconds(self::TOKEN_TTL)->toIso8601String(),
        ];
    }

    public function signedToken(ProductLicense $license, ?int $ttl = null): string
    {
        $ttl ??= self::TOKEN_TTL;
        $payload = [
            'lid' => $license->getKey(),
            'tid' => $license->tenant_id,
            'pid' => $license->product_id,
            'exp' => now()->addSeconds($ttl)->getTimestamp(),
            'grace' => $license->isWithinGrace(),
        ];
        $body = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $body, (string) config('app.key'));

        return $body.'.'.$sig;
    }

    public function verifyToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }
        [$body, $sig] = $parts;
        $expected = hash_hmac('sha256', $body, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return null;
        }
        $json = base64_decode(strtr($body, '-_', '+/'), true);
        $payload = $json ? json_decode($json, true) : null;
        if (! is_array($payload) || ($payload['exp'] ?? 0) < time()) {
            return null;
        }
        $license = ProductLicense::find($payload['lid'] ?? null);
        if (! $license || ! $license->isUsableOrInGrace()) {
            return null;
        }

        return $payload;
    }
}
