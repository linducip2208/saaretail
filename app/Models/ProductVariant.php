<?php

namespace App\Models;

use App\Support\SafeNumber;
use App\Support\Saas\TenantFiles;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'name', 'sku', 'barcode', 'image',
        'cost_price', 'selling_price', 'current_stock',
    ];

    protected $appends = ['image_url'];

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => TenantFiles::publicUrl($this->attributes['image'] ?? null));
    }

    protected static function booted(): void
    {
        static::saving(function (ProductVariant $variant) {
            // Guard angka PERTAMA: cegah error 500 "out of range".
            SafeNumber::guardVariantAttributes($variant->getAttributes());

            if (blank($variant->sku)) {
                $last = static::where('sku', 'like', 'SKU%')
                    ->orderByRaw('LENGTH(sku) DESC, sku DESC')->first();
                $num = $last ? (int) substr($last->sku, 3) + 1 : 1;
                $variant->sku = 'SKU' . str_pad($num, 6, '0', STR_PAD_LEFT);
            }

            if (blank($variant->barcode)) {
                $variant->barcode = Product::generateBarcode();
            }

            if ($variant->isDirty('image')) {
                $img = $variant->image;
                if (is_string($img) && $img !== '' && ! TenantFiles::isExternal($img) && ! TenantFiles::pathAllowed($img)) {
                    throw new \InvalidArgumentException('Path foto varian berada di luar cakupan tenant/produk aktif.');
                }
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockOpnameItems(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }
}
