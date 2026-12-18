<?php

namespace App\Models\Saas;



class SubscriptionInvoice extends SaasModel
{
    protected $fillable = [
        'subscription_id', 'number', 'period_key', 'purpose', 'target_plan_id', 'target_billing_cycle',
        'amount', 'currency', 'subtotal', 'discount_amount', 'tax_amount', 'coupon_code', 'notes', 'status', 'due_at', 'paid_at',
        'company_name_snapshot', 'company_legal_name_snapshot', 'company_address_snapshot',
        'company_tax_id_snapshot', 'company_timezone_snapshot',
    ];

    protected static function booted(): void
    {
        static::creating(function (SubscriptionInvoice $invoice) {
            if (blank($invoice->company_name_snapshot) && $invoice->subscription_id) {
                $tenant = Subscription::find($invoice->subscription_id)?->tenant;
                $invoice->forceFill(app(\App\Services\Saas\LocationSnapshotService::class)->forTenant($tenant));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime', 'paid_at' => 'datetime',
            'subtotal' => 'integer', 'discount_amount' => 'integer', 'tax_amount' => 'integer',
        ];
    }

    public function payments()
    {
        return $this->hasMany(SubscriptionPayment::class, 'subscription_invoice_id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    public function productItems()
    {
        return $this->hasMany(ProductInvoiceItem::class, 'subscription_invoice_id');
    }
}
