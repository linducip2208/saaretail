<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductOutletPrice;
use App\Models\ProductVariant;

/**
 * Resolusi harga produk per outlet:
 * 1) Override outlet (`product_outlet_prices`) bila ada dan > 0.
 * 2) Harga varian (bila varian dipilih dan > 0).
 * 3) Harga jual produk dasar.
 */
class ProductPriceResolver
{
    public function override(int $productId, int $outletId): ?ProductOutletPrice
    {
        return ProductOutletPrice::where('product_id', $productId)
            ->where('outlet_id', $outletId)->first();
    }

    public function sellingPrice(Product $product, ?ProductVariant $variant, int $outletId): float
    {
        $override = $this->override((int) $product->getKey(), $outletId);
        if ($override && (float) $override->selling_price > 0) {
            return (float) $override->selling_price;
        }
        if ($variant && (float) $variant->selling_price > 0) {
            return (float) $variant->selling_price;
        }

        return (float) $product->selling_price;
    }

    public function memberPrice(Product $product, int $outletId): float
    {
        $override = $this->override((int) $product->getKey(), $outletId);
        if ($override && $override->member_price !== null && (float) $override->member_price > 0) {
            return (float) $override->member_price;
        }

        return (float) ($product->member_price ?: $product->selling_price);
    }

    public function wholesalePrice(Product $product, int $outletId): float
    {
        $override = $this->override((int) $product->getKey(), $outletId);
        if ($override && $override->wholesale_price !== null && (float) $override->wholesale_price > 0) {
            return (float) $override->wholesale_price;
        }

        return (float) ($product->wholesale_price ?: $product->selling_price);
    }
}
