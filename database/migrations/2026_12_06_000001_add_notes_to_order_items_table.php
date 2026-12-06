<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD 3.1.2: catatan per item kasir ("size XL warna merah").
     * Additive + nullable — aman untuk instalasi lama & tenant aktif.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'notes')) {
                $table->text('notes')->nullable()->after('subtotal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'notes')) {
                $table->dropColumn('notes');
            }
        });
    }
};
