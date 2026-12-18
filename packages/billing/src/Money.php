<?php

namespace SaasCore\Billing;

/**
 * Representasi uang berbasis integer minor unit (sen/rupiah tanpa desimal).
 * Melarang float untuk perhitungan finansial.
 */
final class Money
{
    public function __construct(public readonly int $minor, public readonly string $currency = 'IDR')
    {
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new \InvalidArgumentException('Currency harus ISO 4217 3 huruf.');
        }
    }

    public static function fromMajor(int|float|string $major, string $currency = 'IDR'): self
    {
        if (is_float($major)) {
            $major = number_format($major, 2, '.', '');
        }
        $clean = preg_replace('/[^0-9.\-]/', '', (string) $major);
        $negative = str_starts_with($clean, '-');
        $parts = explode('.', ltrim($clean, '-'), 2);
        $minor = ((int) ($parts[0] ?: '0')) * 100 + (int) str_pad(substr($parts[1] ?? '0', 0, 2), 2, '0');

        return new self($negative ? -$minor : $minor, $currency);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minor + $other->minor, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minor - $other->minor, $this->currency);
    }

    public function multiply(int $factor): self
    {
        return new self($this->minor * $factor, $this->currency);
    }

    public function percentage(int $percentBasisPoints): self
    {
        return new self((int) round($this->minor * $percentBasisPoints / 10000), $this->currency);
    }

    public function major(): string
    {
        $sign = $this->minor < 0 ? '-' : '';
        $abs = abs($this->minor);

        return $sign.intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    public function toArray(): array
    {
        return ['minor' => $this->minor, 'currency' => $this->currency, 'major' => $this->major()];
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException('Mata uang berbeda tidak boleh dijumlahkan.');
        }
    }
}
