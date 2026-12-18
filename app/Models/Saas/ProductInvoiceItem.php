<?php

namespace App\Models\Saas;

class ProductInvoiceItem extends SaasModel
{
    protected $table = 'product_invoice_items';

    protected $fillable = [
        'subscription_invoice_id', 'tenant_id', 'product_slug', 'item_type', 'description',
        'quantity', 'unit_price', 'amount', 'metadata',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function invoice()
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }
}
