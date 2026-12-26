<?php

namespace App\Services\Saas;

use App\Models\Saas\ProductTenant;
use App\Models\Saas\SaasNotification;
use App\Models\Saas\Tenant;

/**
 * Notifikasi status pelanggan untuk aplikasi vertikal (Laundry/Bengkel/Resto).
 * Best-effort: memakai NotificationService pusat (channel WhatsApp) dan
 * mencatat outbox di saas_notifications meski adapter eksternal belum aktif.
 */
class VerticalCustomerNotifier
{
    public function __construct(private NotificationService $notifications) {}

    public function notify(
        ProductTenant $pt,
        ?string $phone,
        string $event,
        string $title,
        string $body,
        array $payload = [],
        ?string $email = null
    ): ?SaasNotification {
        $phone = trim((string) $phone);
        $email = trim((string) $email);
        $channels = [];
        if ($phone !== '') {
            $channels[] = 'whatsapp';
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $channels[] = 'email';
        }
        if ($channels === []) {
            return null;
        }
        $tenant = $pt->tenant ?? Tenant::find($pt->tenant_id);
        if (! $tenant) {
            return null;
        }
        $pushTokens = app(PushTokenService::class)->tokensFor(
            $tenant, $pt->product?->slug, $email !== '' ? $email : null, $phone !== '' ? $phone : null
        );
        if ((string) config('saas.push_endpoint', '') !== '' || $pushTokens !== []) {
            if (! in_array('push', $channels, true)) {
                $channels[] = 'push';
            }
        }
        $dispatchPayload = $payload;
        if ($pushTokens !== []) {
            $dispatchPayload['device_tokens'] = $pushTokens;
        }
        $dispatchPayload += [
            'product' => $pt->product?->slug,
            'product_tenant' => $pt->slug,
        ];
        try {
            $results = $this->notifications->dispatch($event, [
                'tenant' => $tenant,
                'channels' => $channels,
                'phone' => $phone !== '' ? $phone : null,
                'email' => $email !== '' ? $email : null,
                'title' => $title,
                'body' => $body,
                'payload' => $dispatchPayload,
            ]);
            $first = $results[0] ?? null;

            return $first instanceof SaasNotification ? $first : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
