<?php

namespace App\Services;

use App\Models\ExchangeRate;

/**
 * Konversi mata uang berbasis tabel `exchange_rates` (kurs terhadap rupiah).
 * Semua perhitungan memakai kurs terbaru dengan effective_date <= tanggal
 * transaksi sehingga tidak pernah memakai kurs dari input klien.
 */
class CurrencyService
{
    public const BASE = 'IDR';

    public function base(): string
    {
        return self::BASE;
    }

    /** Kurs 1 unit mata uang asing dalam rupiah (BASE = 1). */
    public function rate(string $currency, ?string $date = null): ?float
    {
        $currency = strtoupper(trim($currency));
        if ($currency === '' || $currency === self::BASE) {
            return 1.0;
        }
        $rate = ExchangeRate::where('currency', $currency)
            ->whereDate('effective_date', '<=', $date ?: now()->toDateString())
            ->orderByDesc('effective_date')
            ->value('rate');

        return $rate !== null ? (float) $rate : null;
    }

    /** Konversi nominal antar mata uang; null bila kurs salah satu belum tersedia. */
    public function convert(float $amount, string $from, string $to, ?string $date = null): ?float
    {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));
        if ($from === $to) {
            return round($amount, 2);
        }
        $fromRate = $this->rate($from, $date);
        $toRate = $this->rate($to, $date);
        if ($fromRate === null || $toRate === null || $fromRate <= 0 || $toRate <= 0) {
            return null;
        }

        return round($amount * $fromRate / $toRate, 2);
    }

    /** Daftar mata uang aktif (IDR + mata uang dengan kurs terbaru). */
    public function currencies(?string $date = null): array
    {
        $date = $date ?: now()->toDateString();
        $rows = ExchangeRate::whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')->orderBy('currency')->get();
        $latest = [];
        foreach ($rows as $row) {
            $code = strtoupper((string) $row->currency);
            if (! isset($latest[$code])) {
                $latest[$code] = ['currency' => $code, 'rate' => (float) $row->rate, 'effective_date' => $row->effective_date?->toDateString()];
            }
        }
        ksort($latest);

        return array_values($latest);
    }
}
