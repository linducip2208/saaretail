<?php

namespace App\Console\Commands;

use App\Services\Saas\WebPushService;
use Illuminate\Console\Command;

class PushVapidKeys extends Command
{
    protected $signature = 'push:vapid-keys';

    protected $description = 'Generate pasangan kunci VAPID (P-256) untuk Web Push pelanggan (simpan ke env produksi).';

    public function handle(): int
    {
        try {
            $keys = WebPushService::generateKeyPair();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $oneLine = str_replace(["\r\n", "\n"], ['\n', '\n'], $keys['private_key']);
        $this->line('SAAS_VAPID_PRIVATE_KEY="'.$oneLine.'"');
        $this->line('SAAS_VAPID_PUBLIC_KEY='.$keys['public_key']);
        $this->line('SAAS_VAPID_SUBJECT=mailto:admin@domain-anda.id');
        $this->warn('Simpan private key hanya di server (jangan commit ke repository).');

        return self::SUCCESS;
    }
}
