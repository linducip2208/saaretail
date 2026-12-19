<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add-on dapat dibatasi ke produk tertentu (mis. white-label hanya POS Retail)
 * atau global (product_slug null = semua produk). Harga & aktivasi tetap
 * dikelola katalog billing pusat.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('plan_addons', 'product_slug')) {
            Schema::table('plan_addons', function (Blueprint $table) {
                $table->string('product_slug', 60)->nullable()->after('code');
                $table->index(['product_slug', 'active'], 'plan_addons_product_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('plan_addons', 'product_slug')) {
            Schema::table('plan_addons', function (Blueprint $table) {
                $table->dropIndex('plan_addons_product_active');
                $table->dropColumn('product_slug');
            });
        }
    }
};
