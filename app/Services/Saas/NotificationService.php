<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasNotification;
use App\Models\Saas\SaasNotificationPreference;
use App\Models\Saas\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Notification engine pusat: in-app, email, webhook, WhatsApp adapter,
 * push adapter. Adapter eksternal nonaktif (status skipped) bila kredensial
 * belum diisi; tidak pernah ada credential hardcoded.
 */
class NotificationService
{
    public const CHANNELS = ['in_app', 'email', 'webhook', 'whatsapp', 'push'];

    /**
     * @param  array{tenant?:?Tenant, title:string, body?:string, email?:?string, global_user_id?:?int, saas_user_id?:?int, phone?:?string, payload?:array, channels?:array}  $options
     */
    public function dispatch(string $event, array $options): array
    {
        $tenant = $options['tenant'] ?? null;
        $channels = $options['channels'] ?? ['in_app', 'email'];
        $title = $options['title'];
        $body = $options['body'] ?? '';
        $email = $options['email'] ?? null;
        $globalUserId = $options['global_user_id'] ?? null;
        $saasUserId = $options['saas_user_id'] ?? null;
        $phone = $options['phone'] ?? null;
        $payload = $options['payload'] ?? [];
        $results = [];

        foreach ($channels as $channel) {
            if (! in_array($channel, self::CHANNELS, true)) {
                continue;
            }
            [$chTitle, $chBody] = $this->applyTemplate($event, $channel, $title, $body, $tenant);
            $recipient = match ($channel) {
                'email' => $email,
                'whatsapp' => $phone,
                'webhook', 'push' => $tenant?->getKey() ? 'tenant:'.$tenant->getKey() : null,
                default => $globalUserId ? 'global:'.$globalUserId : ($saasUserId ? 'saas:'.$saasUserId : null),
            };
            if (in_array($channel, ['email', 'whatsapp'], true) && ! $recipient) {
                continue;
            }
            if ($this->preferenceDisabled($event, $channel, $globalUserId, $saasUserId)) {
                $results[] = $this->record($tenant?->getKey(), $globalUserId, $saasUserId, $event, $channel, $recipient, $chTitle, $chBody, $payload, 'skipped', 'Preferensi user menonaktifkan channel ini.');
                continue;
            }
            if ($this->rateLimited($event, $channel, (string) $recipient)) {
                $results[] = $this->record($tenant?->getKey(), $globalUserId, $saasUserId, $event, $channel, $recipient, $chTitle, $chBody, $payload, 'skipped', 'Rate limit notifikasi tercapai.');
                continue;
            }
            $record = $this->record($tenant?->getKey(), $globalUserId, $saasUserId, $event, $channel, $recipient, $chTitle, $chBody, $payload, 'queued');
            try {
                $ok = $this->deliver($channel, $recipient, $chTitle, $chBody, $event, $tenant, $payload, $options);
                $record->update([
                    'status' => $ok ? 'sent' : 'skipped',
                    'attempts' => 1,
                    'sent_at' => $ok ? now() : null,
                    'error' => $ok ? null : 'Adapter channel belum dikonfigurasi.',
                ]);
            } catch (\Throwable $e) {
                $record->update([
                    'status' => 'failed',
                    'attempts' => 1,
                    'error' => substr($e->getMessage(), 0, 1000),
                ]);
                Log::warning('Notification failed: '.$event.' via '.$channel, ['error' => $e->getMessage()]);
            }
            $results[] = $record->fresh();
        }

        return $results;
    }

    /** @return array{0:string,1:string} */
    private function applyTemplate(string $event, string $channel, string $title, string $body, ?Tenant $tenant): array
    {
        try {
            $template = \App\Models\Saas\SaasNotificationTemplate::where('event', $event)
                ->where('channel', $channel)->where('active', true)->first();
        } catch (\Throwable) {
            $template = null;
        }
        if (! $template) {
            return [$title, $body];
        }
        $vars = [
            '{title}' => $title,
            '{body}' => $body,
            '{event}' => $event,
            '{tenant}' => $tenant?->company_name ?? '',
        ];
        $subject = strtr((string) ($template->subject ?: $title), $vars);
        $renderedBody = strtr((string) $template->body, $vars);

        return [$subject !== '' ? $subject : $title, $renderedBody];
    }

    /** Coba ulang notifikasi berstatus failed (maks 3 percobaan). */
    public function retryFailed(int $limit = 50): array
    {
        $stats = ['retried' => 0, 'sent' => 0, 'failed' => 0];
        $rows = SaasNotification::where('status', 'failed')->where('attempts', '<', 3)->orderBy('id')->limit($limit)->get();
        foreach ($rows as $row) {
            $stats['retried']++;
            $tenant = $row->tenant_id ? Tenant::find($row->tenant_id) : null;
            $options = ['email' => $row->channel === 'email' ? $row->recipient : null, 'phone' => $row->channel === 'whatsapp' ? $row->recipient : null];
            try {
                $ok = $this->deliver($row->channel, $row->recipient, $row->title, (string) $row->body, $row->event, $tenant, $row->payload ?? [], $options);
                $row->update([
                    'attempts' => (int) $row->attempts + 1,
                    'status' => $ok ? 'sent' : 'failed',
                    'sent_at' => $ok ? now() : null,
                    'error' => $ok ? null : 'Adapter channel belum dikonfigurasi.',
                ]);
                $stats[$ok ? 'sent' : 'failed']++;
            } catch (\Throwable $e) {
                $row->update(['attempts' => (int) $row->attempts + 1, 'error' => substr($e->getMessage(), 0, 1000)]);
                $stats['failed']++;
            }
        }

        return $stats;
    }

    private function deliver(string $channel, ?string $recipient, string $title, string $body, string $event, ?Tenant $tenant, array $payload, array $options): bool
    {
        switch ($channel) {
            case 'in_app':
                return true;
            case 'email':
                if (! $recipient) {
                    return false;
                }
                $brand = $tenant
                    ? app(\App\Services\Saas\WhiteLabelService::class)->brandForTenant($tenant)
                    : \App\Services\Saas\WhiteLabelService::DEFAULT_BRAND;
                $emailBody = $body !== '' ? $body : $title;
                if (! empty($brand['email_footer'])) {
                    $emailBody .= "\n\n--\n".$brand['email_footer'];
                }
                if (empty($brand['hide_platform_branding'])) {
                    $emailBody .= "\nDikirim oleh ".($brand['brand_name'] ?? 'SAAS CORE');
                }
                Mail::raw($emailBody, function ($m) use ($recipient, $title, $brand) {
                    $m->to($recipient)->subject($title);
                    if (! empty($brand['email_from_address'])) {
                        $m->from($brand['email_from_address'], $brand['email_from_name'] ?? null);
                    }
                });
                return true;
            case 'webhook':
                $url = (string) config('saas.notification_webhook_url', '');
                if ($url === '') {
                    return false;
                }
                $json = json_encode(['event' => $event, 'title' => $title, 'body' => $body, 'tenant_id' => $tenant?->getKey(), 'payload' => $payload]);
                $sig = hash_hmac('sha256', (string) $json, (string) config('app.key'));
                Http::withHeaders(['X-Saas-Signature' => $sig, 'Content-Type' => 'application/json'])
                    ->timeout(5)->withBody((string) $json, 'application/json')->post($url);
                return true;
            case 'whatsapp':
                $endpoint = (string) config('saas.whatsapp_endpoint', '');
                $token = (string) config('saas.whatsapp_token', '');
                if ($endpoint === '' || $token === '' || ! $recipient) {
                    return false;
                }
                Http::withToken($token)->timeout(5)->post($endpoint, [
                    'to' => $recipient, 'message' => $title."\n\n".$body,
                ]);
                return true;
            case 'push':
                $sent = false;
                $endpoint = (string) config('saas.push_endpoint', '');
                $tokens = array_values((array) ($payload['device_tokens'] ?? []));
                if ($endpoint !== '') {
                    Http::timeout(5)->post($endpoint, [
                        'title' => $title, 'body' => $body, 'event' => $event, 'tenant_id' => $tenant?->getKey(),
                        'device_tokens' => $tokens,
                    ]);
                    $sent = true;
                }
                if ($tokens !== [] && $tenant) {
                    $webPush = app(\App\Services\Saas\WebPushService::class);
                    if ($webPush->enabled()) {
                        $records = \App\Models\Saas\SaasPushToken::where('tenant_id', $tenant->getKey())
                            ->whereIn('token', $tokens)
                            ->whereNotNull('p256dh')->whereNotNull('auth')->get();
                        foreach ($records as $record) {
                            if ($webPush->sendToRecord($record, $title, $body, ['url' => $payload['tracking_url'] ?? $payload['approval_url'] ?? '/', 'event' => $event] + $payload)) {
                                $sent = true;
                            }
                        }
                    }
                }
                return $sent;
        }

        return false;
    }

    private function record(?string $tenantId, ?int $globalUserId, ?int $saasUserId, string $event, string $channel, ?string $recipient, string $title, string $body, array $payload, string $status, ?string $error = null): SaasNotification
    {
        return SaasNotification::create([
            'tenant_id' => $tenantId,
            'global_user_id' => $globalUserId,
            'saas_user_id' => $saasUserId,
            'event' => $event,
            'channel' => $channel,
            'recipient' => $recipient,
            'title' => $title,
            'body' => $body,
            'status' => $status,
            'attempts' => $status === 'queued' ? 0 : 1,
            'payload' => $payload,
            'error' => $error,
            'sent_at' => $status === 'sent' ? now() : null,
        ]);
    }

    private function preferenceDisabled(string $event, string $channel, ?int $globalUserId, ?int $saasUserId): bool
    {
        if ($globalUserId) {
            $pref = SaasNotificationPreference::where('user_type', 'global')
                ->where('user_id', $globalUserId)->where('event', $event)->where('channel', $channel)->first();
            if ($pref && ! $pref->enabled) {
                return true;
            }
        }
        if ($saasUserId) {
            $pref = SaasNotificationPreference::where('user_type', 'saas')
                ->where('user_id', $saasUserId)->where('event', $event)->where('channel', $channel)->first();
            if ($pref && ! $pref->enabled) {
                return true;
            }
        }

        return false;
    }

    private function rateLimited(string $event, string $channel, string $recipient): bool
    {
        $limit = (int) config('saas.notification_rate_limit_per_minute', 60);
        if ($limit <= 0) {
            return false;
        }
        $key = 'notif-rate:'.sha1($event.'|'.$channel.'|'.$recipient.'|'.now()->format('YmdHi'));
        if (! cache()->has($key)) {
            cache()->put($key, 1, now()->addMinute());

            return false;
        }
        $count = (int) cache()->increment($key);

        return $count > $limit;
    }
}
