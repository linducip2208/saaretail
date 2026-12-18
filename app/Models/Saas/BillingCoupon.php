<?php

namespace App\Models\Saas;

class BillingCoupon extends SaasModel
{
    protected $fillable = ['code', 'name', 'type', 'value', 'max_uses', 'used_count', 'expires_at', 'active'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'active' => 'boolean'];
    }

    public function isUsable(): bool
    {
        if (! $this->active) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        return $this->max_uses === null || $this->used_count < $this->max_uses;
    }

    public function discountFor(int $amount): int
    {
        if (! $this->isUsable()) {
            return 0;
        }
        $discount = $this->type === 'percent'
            ? (int) floor($amount * min(100, max(0, (int) $this->value)) / 100)
            : (int) $this->value;

        return max(0, min($amount, $discount));
    }
}
