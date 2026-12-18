<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasMultiOutletScope;

class StockTransfer extends Model
{
    use HasFactory, HasMultiOutletScope;

    protected $fillable = [
        'transfer_number', 'from_outlet_id', 'to_outlet_id',
        'from_warehouse_id', 'to_warehouse_id',
        'user_id', 'requested_by', 'approved_by', 'received_by',
        'status', 'notes',
        'requested_at', 'approved_at', 'in_transit_at', 'received_at', 'completed_at', 'discrepancy_notes',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime', 'approved_at' => 'datetime', 'in_transit_at' => 'datetime',
            'received_at' => 'datetime', 'completed_at' => 'datetime',
        ];
    }

    public function fromOutlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'from_outlet_id');
    }

    public function toOutlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'to_outlet_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stockTransferItems(): HasMany
    {
        return $this->hasMany(StockTransferItem::class);
    }
}
