<?php

namespace App\Models\Saas;

use Illuminate\Support\Facades\Crypt;

class SaasPaymentGateway extends SaasModel
{
    protected $table = 'saas_payment_gateways';

    protected $fillable = [
        'code', 'driver', 'name', 'mode', 'base_url', 'api_key_encrypted',
        'private_key_encrypted', 'webhook_secret_encrypted', 'merchant_code',
        'default_channel', 'settings', 'active', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_default' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function decryptApiKey(): ?string
    {
        return $this->api_key_encrypted ? Crypt::decryptString($this->api_key_encrypted) : null;
    }

    public function decryptPrivateKey(): ?string
    {
        return $this->private_key_encrypted ? Crypt::decryptString($this->private_key_encrypted) : null;
    }

    public function decryptWebhookSecret(): ?string
    {
        return $this->webhook_secret_encrypted ? Crypt::decryptString($this->webhook_secret_encrypted) : null;
    }

    /** @return array<string,mixed> */
    public function driverConfig(): array
    {
        return [
            'api_key' => (string) ($this->decryptApiKey() ?? ''),
            'private_key' => (string) ($this->decryptPrivateKey() ?? ''),
            'webhook_secret' => (string) ($this->decryptWebhookSecret() ?? ''),
            'merchant_code' => (string) ($this->merchant_code ?? ''),
            'base_url' => (string) ($this->base_url ?? ''),
            'mode' => (string) ($this->mode ?: 'sandbox'),
            'default_channel' => (string) ($this->default_channel ?? ''),
            'settings' => is_array($this->settings) ? $this->settings : [],
        ];
    }

    public static function defaultGateway(): ?self
    {
        return static::where('active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }
}
