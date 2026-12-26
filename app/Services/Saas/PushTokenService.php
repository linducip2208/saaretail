<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasPushToken;
use App\Models\Saas\Tenant;
use InvalidArgumentException;

/**
 * Registry token push per pelanggan (email/telepon) dalam database central.
 * Token dipakai channel `push` NotificationService agar notifikasi vertikal
 * dikirim ke perangkat pelanggan yang terdaftar (bila endpoint push aktif).
 */
class PushTokenService
{
    public function register(
        Tenant $tenant,
        ?string $productSlug,
        string $contact,
        string $token,
        string $platform = 'web',
        ?string $p256dh = null,
        ?string $auth = null
    ): SaasPushToken {
        $contact = trim($contact);
        $token = trim($token);
        $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL) !== false;
        $phone = preg_replace('/[^0-9+]/', '', $contact) ?? '';
        if (! $isEmail && strlen($phone) < 6) {
            throw new InvalidArgumentException('Kontak email atau nomor telepon tidak valid.');
        }
        if ($token === '' || strlen($token) > 500) {
            throw new InvalidArgumentException('Token perangkat tidak valid.');
        }
        if (! in_array($platform, ['web', 'android', 'ios'], true)) {
            $platform = 'web';
        }
        $type = $isEmail ? 'email' : 'phone';
        $value = $isEmail ? strtolower($contact) : $phone;

        $record = SaasPushToken::where('tenant_id', $tenant->getKey())->where('token', $token)->first();
        if (! $record) {
            $record = new SaasPushToken(['tenant_id' => $tenant->getKey(), 'token' => $token]);
        }
        $record->fill([
            'product_slug' => $productSlug,
            'contact_type' => $type,
            'contact_value' => $value,
            'platform' => $platform,
            'active' => true,
            'last_used_at' => now(),
        ]);
        if ($p256dh !== null && trim($p256dh) !== '') {
            $record->p256dh = trim($p256dh);
        }
        if ($auth !== null && trim($auth) !== '') {
            $record->auth = trim($auth);
        }
        $record->save();

        return $record;
    }

    /** @return array<int,string> */
    public function tokensFor(Tenant|string $tenant, ?string $productSlug, ?string $email, ?string $phone): array
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->getKey() : $tenant;
        $contacts = [];
        $email = trim((string) $email);
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $contacts[] = strtolower($email);
        }
        $phoneNorm = preg_replace('/[^0-9+]/', '', (string) $phone) ?? '';
        if (strlen($phoneNorm) >= 6) {
            $contacts[] = $phoneNorm;
        }
        if ($contacts === []) {
            return [];
        }
        $tokens = SaasPushToken::where('tenant_id', $tenantId)
            ->where('active', true)
            ->whereIn('contact_value', array_values(array_unique($contacts)))
            ->where(function ($q) use ($productSlug) {
                $q->whereNull('product_slug');
                if ($productSlug) {
                    $q->orWhere('product_slug', $productSlug);
                }
            })
            ->pluck('token')->unique()->values()->all();
        if ($tokens !== []) {
            SaasPushToken::where('tenant_id', $tenantId)->whereIn('token', $tokens)->update(['last_used_at' => now()]);
        }

        return $tokens;
    }

    public function deactivate(Tenant|string $tenant, string $token): int
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->getKey() : $tenant;

        return SaasPushToken::where('tenant_id', $tenantId)->where('token', $token)->update(['active' => false]);
    }
}
