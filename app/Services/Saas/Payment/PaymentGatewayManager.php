<?php

namespace App\Services\Saas\Payment;

use App\Models\Saas\SaasPaymentGateway;

/**
 * Resolver payment gateway SaaS CORE.
 *
 * Sumber utama: tabel `saas_payment_gateways` (dikelola dari admin
 * `/saas/payment-gateways`) + peta driver di `config('saas.payment_drivers')`.
 * Tidak ada provider yang di-hardcode di controller; menambah driver baru cukup
 * mendaftarkan kelas adapter di config. Env/config lama tetap didukung sebagai
 * fallback kompatibilitas untuk webhook tanpa record DB.
 */
class PaymentGatewayManager
{
    /** @var array<string,string>|null */
    private ?array $drivers = null;

    /** @return array<string,string> */
    public function drivers(): array
    {
        return $this->drivers ??= (array) config('saas.payment_drivers', []);
    }

    /** @return array<string,string> */
    public function driverLabels(): array
    {
        return (array) config('saas.payment_driver_labels', []);
    }

    /**
     * Resolve adapter berdasarkan gateway code (DB) atau nama driver (env fallback).
     *
     * @param  array<string,mixed>|null  $overrideConfig  opsional untuk test/adapter langsung
     */
    public function adapter(string $provider, ?array $overrideConfig = null): ?PaymentProviderAdapter
    {
        $code = strtolower(trim($provider));
        if ($code === '') {
            return null;
        }

        $gateway = null;
        try {
            $gateway = SaasPaymentGateway::where('code', $code)->where('active', true)->first();
        } catch (\Throwable) {
            // Tabel belum dimigrasi pada instalasi lama: lanjut ke fallback config.
        }

        if ($gateway) {
            return $this->make($gateway->driver, $gateway->code, $overrideConfig ?? $gateway->driverConfig());
        }

        // Fallback kompatibilitas: kode = nama driver + kredensial env/config.
        if (isset($this->drivers()[$code])) {
            return $this->make($code, $code, $overrideConfig ?? $this->legacyConfig($code));
        }

        return null;
    }

    public function checkoutDriver(string $gatewayCode): ?PaymentCheckoutDriver
    {
        $adapter = $this->adapter($gatewayCode);

        return $adapter instanceof PaymentCheckoutDriver ? $adapter : null;
    }

    /**
     * Bangun adapter dari peta driver config tanpa switch hardcoded per provider.
     *
     * @param  array<string,mixed>  $config
     */
    public function make(string $driver, string $code, array $config): ?PaymentProviderAdapter
    {
        $class = $this->drivers()[$driver] ?? null;
        if (! is_string($class) || ! class_exists($class) || ! is_subclass_of($class, PaymentProviderAdapter::class)) {
            return null;
        }

        return new $class($code, $config);
    }

    /** @return array<string,mixed> */
    private function legacyConfig(string $driver): array
    {
        return match ($driver) {
            'tripay' => [
                'api_key' => (string) config('saas.tripay_api_key', ''),
                'private_key' => (string) config('saas.tripay_private_key', ''),
                'merchant_code' => (string) config('saas.tripay_merchant_code', ''),
                'mode' => (string) config('saas.tripay_mode', 'sandbox'),
                'base_url' => (string) config('saas.tripay_base_url', ''),
            ],
            'midtrans' => ['webhook_secret' => (string) config('saas.midtrans_server_key', '')],
            'manual' => ['webhook_secret' => (string) config('saas.webhook_secret', '')],
            default => [],
        };
    }
}
