<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'outlet_id', 'warehouse_id', 'product_id', 'product_variant_id',
        'batch_number', 'expired_date', 'quantity',
    ];

    protected function casts(): array
    {
        return [
            'outlet_id' => 'integer', 'warehouse_id' => 'integer',
            'product_id' => 'integer', 'product_variant_id' => 'integer',
            'expired_date' => 'date', 'quantity' => 'decimal:2',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
