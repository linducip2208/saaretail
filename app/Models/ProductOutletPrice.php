<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOutletPrice extends Model
{
    protected $fillable = [
        'product_id', 'outlet_id', 'selling_price', 'member_price', 'wholesale_price',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'member_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
