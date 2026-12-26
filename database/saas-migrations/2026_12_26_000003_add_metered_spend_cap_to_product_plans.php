<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_plans')) {
            return;
        }
        Schema::table('product_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('product_plans', 'max_overage_amount')) {
                $table->unsignedBigInteger('max_overage_amount')->nullable()->after('overage_transaction_price');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_plans')) {
            return;
        }
        Schema::table('product_plans', function (Blueprint $table) {
            if (Schema::hasColumn('product_plans', 'max_overage_amount')) {
                $table->dropColumn('max_overage_amount');
            }
        });
    }
};
