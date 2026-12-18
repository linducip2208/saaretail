<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SAAS CORE v2.36.0 — quota/overage fields untuk plan per aplikasi.
 * Kompatibel MySQL 8 & SQLite test harness.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_plans', function (Blueprint $table) {
            $table->unsignedBigInteger('overage_transaction_price')->default(0)->after('max_transactions_monthly');
            $table->unsignedInteger('soft_limit_percent')->default(80)->after('overage_transaction_price');
        });
    }

    public function down(): void
    {
        Schema::table('product_plans', function (Blueprint $table) {
            $table->dropColumn(['overage_transaction_price', 'soft_limit_percent']);
        });
    }
};
