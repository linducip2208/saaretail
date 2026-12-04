<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Taut audit split-bill: order anak menunjuk ke order induk.
     * Additive + nullable — aman untuk instalasi lama.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'parent_order_id')) {
                $table->foreignId('parent_order_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('orders')
                    ->nullOnDelete();
                $table->index('parent_order_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'parent_order_id')) {
                $table->dropConstrainedForeignId('parent_order_id');
            }
        });
    }
};
