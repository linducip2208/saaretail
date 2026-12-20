<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::created(function (Payment $payment) {
            if (in_array($payment->status, ['success', 'confirmed', 'completed'], true)) {
                \App\Services\JournalService::postPaymentReceived($payment);
                app(\App\Services\Saas\ProductEventPublisher::class)->publishPaymentReceivedAfterCommit((int) $payment->getKey());
            }
        });

        static::updated(function (Payment $payment) {
            if ($payment->wasChanged('status') && $payment->status === 'refunded') {
                app(\App\Services\Saas\ProductEventPublisher::class)->publishPaymentRefundedAfterCommit((int) $payment->getKey());
            }
        });
    }

    protected $fillable = [
        'order_id', 'payment_method_id', 'amount',
        'split_index', 'reference_number', 'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'payment_method_id' => 'integer',
            'split_index' => 'integer',
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}
