<?php

namespace SaasCore\NotificationEngine;

use PDO;

/**
 * Dispatcher notifikasi multi-channel dengan template sederhana, validasi channel,
 * dan log status per pengiriman (retry external dilakukan worker terpisah).
 */
final class NotificationDispatcher
{
    private const CHANNELS = ['in_app', 'email', 'whatsapp', 'sms', 'push', 'webhook'];

    public function __construct(
        private readonly PDO $pdo,
        private readonly array $adapters = [],
    ) {}

    /** @param array<string,string|int> $vars */
    public function dispatch(string $companyId, string $channel, string $template, string $recipient, array $vars = []): array
    {
        if (! in_array($channel, self::CHANNELS, true)) {
            throw new \InvalidArgumentException('CHANNEL_UNSUPPORTED');
        }
        $body = preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', fn ($m) => (string) ($vars[$m[1]] ?? ''), $template);
        $status = 'queued';
        $error = null;
        if (isset($this->adapters[$channel])) {
            try {
                ($this->adapters[$channel])($recipient, $body);
                $status = 'sent';
            } catch (\Throwable $e) {
                $status = 'failed';
                $error = substr($e->getMessage(), 0, 240);
            }
        }
        $this->pdo->prepare('INSERT INTO notifications (company_id, channel, recipient, body, status, error, created_at) VALUES (?,?,?,?,?,?,?)')
            ->execute([$companyId, $channel, $recipient, $body, $status, $error, gmdate('Y-m-d H:i:s')]);

        return ['status' => $status, 'channel' => $channel, 'body' => $body, 'error' => $error];
    }
}
