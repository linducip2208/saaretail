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
        array $payload = []
    ): ?SaasNotification {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return null;
        }
        $tenant = $pt->tenant ?? Tenant::find($pt->tenant_id);
        if (! $tenant) {
            return null;
        }
        try {
            $results = $this->notifications->dispatch($event, [
                'tenant' => $tenant,
                'channels' => ['whatsapp'],
                'phone' => $phone,
                'title' => $title,
                'body' => $body,
                'payload' => $payload + [
                    'product' => $pt->product?->slug,
                    'product_tenant' => $pt->slug,
                ],
            ]);
            $first = $results[0] ?? null;

            return $first instanceof SaasNotification ? $first : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
